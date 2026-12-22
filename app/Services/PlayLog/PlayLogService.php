<?php

declare(strict_types=1);

namespace App\Services\PlayLog;

use App\Models\Entity\Creature;
use App\Models\Entity\Scenario;
use App\Models\PlayLogMessage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Journal de table : liste, texte, jets, édition et relance.
 *
 * @example $service->listFor($user, null, null)
 */
final class PlayLogService
{
    public const LIST_LIMIT = 80;

    public const BODY_MAX = 2000;

    public function __construct(
        private readonly PlayLogRoller $roller,
        private readonly PlayLogSheetBonus $sheetBonus,
    ) {}

    /**
     * Scénarios dont l’utilisateur peut ouvrir le journal.
     *
     * @return list<array{id: int, name: string}>
     *
     * @example $service->accessibleScenarios($user)
     */
    public function accessibleScenarios(User $user): array
    {
        $query = Scenario::query()->orderBy('name');
        if (! $user->isAdmin()) {
            $query->where(function (Builder $inner) use ($user): void {
                $inner->where('created_by', $user->id)
                    ->orWhereHas('users', fn (Builder $users) => $users->where('users.id', $user->id));
            });
        }

        return $query->get(['id', 'name'])
            ->map(fn (Scenario $scenario): array => [
                'id' => (int) $scenario->id,
                'name' => (string) $scenario->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{
     *     messages: list<array<string, mixed>>,
     *     scenarios: list<array{id: int, name: string}>,
     *     scenario_id: int|null
     * }
     *
     * @example $service->listFor($user, 3, 40)
     */
    public function listFor(User $user, ?int $scenarioId, ?int $afterId): array
    {
        $this->assertCanAccess($user, $scenarioId);

        $query = $this->journalQuery($user, $scenarioId)->with('user:id,name');
        if ($afterId !== null && $afterId > 0) {
            $messages = $query->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit(self::LIST_LIMIT)
                ->get();
        } else {
            $messages = $query->orderByDesc('id')
                ->limit(self::LIST_LIMIT)
                ->get()
                ->sortBy('id')
                ->values();
        }

        return [
            'messages' => $messages->map(fn (PlayLogMessage $message): array => $this->serialize($message, $user))->all(),
            'scenarios' => $this->accessibleScenarios($user),
            'scenario_id' => $scenarioId,
        ];
    }

    /**
     * Texte libre, ou commande `/r` / `/roll`.
     *
     * @example $service->post($user, null, '/r 1d20+5', 'normal')
     */
    public function post(User $user, ?int $scenarioId, string $body, ?string $mode): PlayLogMessage
    {
        $this->assertCanAccess($user, $scenarioId);
        $trimmed = trim($body);
        if ($trimmed === '') {
            throw ValidationException::withMessages(['body' => 'Le message est vide.']);
        }
        if (mb_strlen($trimmed) > self::BODY_MAX) {
            throw ValidationException::withMessages(['body' => 'Le message est trop long.']);
        }

        $formula = $this->formulaFromCommand($trimmed);
        if ($formula !== null) {
            return $this->storeRoll(
                $user,
                $scenarioId,
                null,
                $formula,
                $this->roller->normalizeMode($mode),
                'Jet',
                [
                    'source' => 'formula',
                    'key' => null,
                    'display_name' => 'Formule',
                ],
            );
        }

        return $this->storeText($user, $scenarioId, $trimmed);
    }

    /**
     * Jet de fiche : le serveur relit le bonus, le client n’envoie pas le total.
     *
     * @param  array{
     *     creature_id: int,
     *     source: string,
     *     key?: string|null,
     *     mode?: string|null,
     *     scenario_id?: int|null,
     *     level?: int|null,
     *     body?: string|null
     * }  $input
     *
     * @example $service->postSheetRoll($user, ['creature_id' => 12, 'source' => 'skill', 'key' => 'perception_creature'])
     */
    public function postSheetRoll(User $user, array $input): PlayLogMessage
    {
        $scenarioId = isset($input['scenario_id']) ? $this->nullableInt($input['scenario_id']) : null;
        $this->assertCanAccess($user, $scenarioId);

        $creature = Creature::query()->find($input['creature_id'] ?? 0);
        if ($creature === null) {
            throw ValidationException::withMessages(['creature_id' => 'Créature introuvable.']);
        }
        if (! $user->can('viewResolvedStats', $creature)) {
            throw new AuthorizationException('Cette fiche n’est pas lisible.');
        }

        $level = isset($input['level']) && is_numeric($input['level']) ? (int) $input['level'] : null;
        try {
            $resolved = $this->sheetBonus->resolve(
                $creature,
                (string) ($input['source'] ?? ''),
                isset($input['key']) ? (string) $input['key'] : null,
                $level,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['source' => $e->getMessage()]);
        }

        $formula = $resolved['death_save']
            ? '1d20'
            : $this->roller->d20Formula($resolved['bonus']);
        $label = $this->sheetLabel($input, $resolved);

        return $this->storeRoll(
            $user,
            $scenarioId,
            (int) $creature->id,
            $formula,
            $this->roller->normalizeMode(isset($input['mode']) ? (string) $input['mode'] : null),
            $label,
            [
                'source' => (string) $input['source'],
                'key' => $resolved['key'],
                'display_name' => $label,
                'bonus' => $resolved['bonus'],
                'death_save' => $resolved['death_save'],
                'origin_roll_id' => isset($input['origin_roll_id']) ? (int) $input['origin_roll_id'] : null,
            ],
            $creature,
        );
    }

    /**
     * @example $service->updateText($user, $message, 'Corrigé')
     */
    public function updateText(User $user, PlayLogMessage $message, string $body): PlayLogMessage
    {
        $this->assertCanAccess($user, $message->scenario_id, $message);
        $this->assertCanMutate($user, $message);
        if ($message->kind !== PlayLogMessage::KIND_TEXT) {
            throw ValidationException::withMessages(['body' => 'Un jet ne se modifie pas.']);
        }

        $trimmed = trim($body);
        if ($trimmed === '') {
            throw ValidationException::withMessages(['body' => 'Le message est vide.']);
        }
        if (mb_strlen($trimmed) > self::BODY_MAX) {
            throw ValidationException::withMessages(['body' => 'Le message est trop long.']);
        }

        $message->body = $trimmed;
        $message->edited_at = now();
        $message->save();

        return $message->fresh(['user:id,name']) ?? $message;
    }

    /**
     * Relance : nouveau message lié, l’original reste.
     *
     * @example $service->reroll($user, $message, 'advantage')
     */
    public function reroll(User $user, PlayLogMessage $message, ?string $mode): PlayLogMessage
    {
        $this->assertCanAccess($user, $message->scenario_id, $message);
        if ($message->kind !== PlayLogMessage::KIND_ROLL) {
            throw ValidationException::withMessages(['mode' => 'Seul un jet se relance.']);
        }

        $payload = is_array($message->payload) ? $message->payload : [];
        $source = (string) ($payload['source'] ?? 'formula');
        $normalized = $this->roller->normalizeMode($mode ?? ($payload['mode'] ?? null));

        if ($source !== 'formula' && $message->creature_id) {
            return $this->postSheetRoll($user, [
                'creature_id' => (int) $message->creature_id,
                'source' => $source,
                'key' => $payload['key'] ?? null,
                'mode' => $normalized,
                'scenario_id' => $message->scenario_id,
                'body' => $message->body,
                'origin_roll_id' => $message->id,
            ]);
        }

        $formula = (string) ($payload['formula'] ?? '');
        $created = $this->storeRoll(
            $user,
            $message->scenario_id,
            $message->creature_id,
            $formula,
            $normalized,
            $message->body !== '' ? $message->body : 'Jet',
            [
                'source' => $source,
                'key' => $payload['key'] ?? null,
                'display_name' => $payload['display_name'] ?? $message->body,
                'origin_roll_id' => $message->id,
            ],
        );

        return $created;
    }

    public function canAccess(User $user, ?int $scenarioId): bool
    {
        if ($scenarioId === null) {
            return true;
        }
        if ($user->isAdmin()) {
            return Scenario::query()->whereKey($scenarioId)->exists();
        }
        $scenario = Scenario::query()->find($scenarioId);
        if ($scenario === null) {
            return false;
        }
        if ((int) $scenario->created_by === (int) $user->id) {
            return true;
        }

        return $scenario->users()->where('users.id', $user->id)->exists();
    }

    public function canMutate(User $user, PlayLogMessage $message): bool
    {
        return $user->isAdmin() || (int) $message->user_id === (int) $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function serialize(PlayLogMessage $message, User $viewer): array
    {
        $message->loadMissing('user:id,name');

        return [
            'id' => (int) $message->id,
            'user_id' => (int) $message->user_id,
            'author_name' => (string) ($message->user?->name ?? 'Joueur'),
            'scenario_id' => $message->scenario_id !== null ? (int) $message->scenario_id : null,
            'creature_id' => $message->creature_id !== null ? (int) $message->creature_id : null,
            'kind' => (string) $message->kind,
            'body' => (string) $message->body,
            'payload' => $message->payload,
            'edited_at' => $message->edited_at?->toIso8601String(),
            'created_at' => $message->created_at?->toIso8601String(),
            'can_edit' => $message->kind === PlayLogMessage::KIND_TEXT && $this->canMutate($viewer, $message),
            'can_reroll' => $message->kind === PlayLogMessage::KIND_ROLL,
        ];
    }

    private function assertCanAccess(User $user, ?int $scenarioId, ?PlayLogMessage $message = null): void
    {
        if (! $this->canAccess($user, $scenarioId)) {
            throw new AuthorizationException('Journal inaccessible.');
        }
        if ($scenarioId === null && $message !== null && (int) $message->user_id !== (int) $user->id && ! $user->isAdmin()) {
            throw new AuthorizationException('Journal inaccessible.');
        }
        if ($scenarioId === null && $message === null) {
            return;
        }
    }

    private function assertCanMutate(User $user, PlayLogMessage $message): void
    {
        if (! $this->canMutate($user, $message)) {
            throw new AuthorizationException('Seul l’auteur peut modifier ce message.');
        }
    }

    /**
     * @return Builder<PlayLogMessage>
     */
    private function journalQuery(User $user, ?int $scenarioId): Builder
    {
        $query = PlayLogMessage::query();
        if ($scenarioId === null) {
            return $query->whereNull('scenario_id')->where('user_id', $user->id);
        }

        return $query->where('scenario_id', $scenarioId);
    }

    private function storeText(User $user, ?int $scenarioId, string $body): PlayLogMessage
    {
        $message = PlayLogMessage::query()->create([
            'user_id' => $user->id,
            'scenario_id' => $scenarioId,
            'creature_id' => null,
            'kind' => PlayLogMessage::KIND_TEXT,
            'body' => $body,
            'payload' => null,
            'created_at' => now(),
        ]);

        return $message->fresh(['user:id,name']) ?? $message;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function storeRoll(
        User $user,
        ?int $scenarioId,
        ?int $creatureId,
        string $formula,
        string $mode,
        string $label,
        array $extra,
        ?Creature $creature = null,
    ): PlayLogMessage {
        try {
            $rolled = $this->roller->roll($formula, $mode);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['body' => $e->getMessage()]);
        }

        $natural = $rolled['natural'];
        $critical = false;
        $failure = false;
        if ($natural !== null) {
            $critAt = $this->threshold($creature?->critical_hit, 20);
            $failAt = $this->threshold($creature?->failure_hit, 1);
            $critical = $natural >= $critAt;
            $failure = $natural <= $failAt;
        }

        $deathSuccess = null;
        if (! empty($extra['death_save'])) {
            $deathSuccess = ((float) $rolled['total']) >= 10;
        }

        $payload = [
            'formula' => $rolled['formula'],
            'mode' => $rolled['mode'],
            'dice' => $rolled['dice'],
            'rolls' => $rolled['rolls'],
            'kept_index' => $rolled['kept_index'],
            'total' => $rolled['total'],
            'detail' => implode(' · ', $rolled['dice']),
            'source' => $extra['source'] ?? 'formula',
            'key' => $extra['key'] ?? null,
            'display_name' => $extra['display_name'] ?? $label,
            'origin_roll_id' => $extra['origin_roll_id'] ?? null,
            'natural' => $natural,
            'critical' => $critical,
            'failure' => $failure,
            'death_save' => (bool) ($extra['death_save'] ?? false),
            'death_success' => $deathSuccess,
            'bonus' => $extra['bonus'] ?? null,
        ];

        $message = PlayLogMessage::query()->create([
            'user_id' => $user->id,
            'scenario_id' => $scenarioId,
            'creature_id' => $creatureId,
            'kind' => PlayLogMessage::KIND_ROLL,
            'body' => $label,
            'payload' => $payload,
            'created_at' => now(),
        ]);

        return $message->fresh(['user:id,name']) ?? $message;
    }

    public function formulaFromCommand(string $body): ?string
    {
        if (preg_match('/^\/(?:r|roll)\s+(.+)$/iu', $body, $match) !== 1) {
            return null;
        }

        return trim($match[1]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array{bonus: int, key: string, entity: string, death_save: bool}  $resolved
     */
    private function sheetLabel(array $input, array $resolved): string
    {
        $custom = isset($input['body']) ? trim((string) $input['body']) : '';
        if ($custom !== '') {
            return mb_substr($custom, 0, 120);
        }
        if ($resolved['death_save']) {
            return 'Jet contre la mort';
        }

        return match ((string) ($input['source'] ?? '')) {
            'characteristic' => 'Caractéristique',
            'save' => 'Sauvegarde',
            'skill' => 'Compétence',
            'initiative' => 'Initiative',
            'touch' => 'Touche',
            default => 'Jet',
        };
    }

    private function threshold(mixed $raw, int $fallback): int
    {
        if (is_numeric($raw)) {
            return (int) $raw;
        }
        if (is_string($raw) && preg_match('/-?\d+/', $raw, $match) === 1) {
            return (int) $match[0];
        }

        return $fallback;
    }

    private function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
