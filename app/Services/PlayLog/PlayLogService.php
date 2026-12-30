<?php

declare(strict_types=1);

namespace App\Services\PlayLog;

use App\Models\Entity\Creature;
use App\Models\Entity\Scenario;
use App\Models\PlayLogMessage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Journal de table : liste, texte, jets, messages privés, édition et relance.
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
        private readonly PlayLogSpeakerService $speakers,
        private readonly PlayLogJournalColorService $journalColors,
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
     * @return array<string, mixed>
     *
     * @example $service->listFor($user, 3, 40)
     */
    public function listFor(User $user, ?int $scenarioId, ?int $afterId): array
    {
        $this->assertCanAccess($user, $scenarioId);

        $query = $this->journalQuery($user, $scenarioId)
            ->with(['user', 'speakerCreature.npc.breed', 'speakerCreature.monster', 'recipient:id,name']);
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

        $memberIds = [];
        $members = [];
        if ($scenarioId !== null) {
            $scenario = Scenario::query()->find($scenarioId);
            if ($scenario !== null) {
                $members = $this->speakers->members($scenario);
                $memberIds = array_map(fn (array $row): int => $row['id'], $members);
            }
        }

        $colorMap = $this->journalColors->mapFor($scenarioId);
        $speakers = $this->speakers->speakersFor($user, $scenarioId);
        foreach ($speakers as &$speaker) {
            $creatureId = isset($speaker['creature_id']) ? (int) $speaker['creature_id'] : 0;
            $chosen = $creatureId > 0
                ? ($colorMap['creatures'][$creatureId] ?? null)
                : ($colorMap['users'][(int) $user->id] ?? null);
            $speaker['chosen_color'] = is_string($chosen) && $chosen !== '' ? $chosen : null;
            $speaker['color'] = $this->journalColors->resolve(
                $user,
                $scenarioId,
                $creatureId > 0 ? $creatureId : null,
                $colorMap,
                $memberIds !== [] ? $memberIds : [(int) $user->id],
            );
        }
        unset($speaker);

        return [
            'messages' => $messages->map(
                fn (PlayLogMessage $message): array => $this->serialize($message, $user, $memberIds, $colorMap),
            )->all(),
            'scenarios' => $this->accessibleScenarios($user),
            'scenario_id' => $scenarioId,
            'speakers' => $speakers,
            'members' => $members,
            'play_log_color' => $this->journalColors->chosenSelfColor($user, $scenarioId),
            'resolved_color' => $this->journalColors->resolve(
                $user,
                $scenarioId,
                null,
                $colorMap,
                $memberIds !== [] ? $memberIds : [(int) $user->id],
            ),
            'color_palette' => PlayLogColorPalette::KEYS,
        ];
    }

    /**
     * Texte libre, `/r` `/roll`, `/mp` ou `/mj`.
     *
     * @example $service->post($user, null, '/r 1d20+5', 'normal')
     */
    public function post(
        User $user,
        ?int $scenarioId,
        string $body,
        ?string $mode,
        ?int $speakerCreatureId = null,
    ): PlayLogMessage {
        $this->assertCanAccess($user, $scenarioId);
        $trimmed = trim($body);
        if ($trimmed === '') {
            throw ValidationException::withMessages(['body' => 'Le message est vide.']);
        }
        if (mb_strlen($trimmed) > self::BODY_MAX) {
            throw ValidationException::withMessages(['body' => 'Le message est trop long.']);
        }

        $this->speakers->assertCanSpeakAs($user, $scenarioId, $speakerCreatureId);

        $private = $this->parsePrivateCommand($trimmed, $scenarioId);
        if ($private !== null) {
            return $this->storeText(
                $user,
                $scenarioId,
                $private['body'],
                $speakerCreatureId,
                $private['recipient_user_id'],
            );
        }

        $parsed = $this->parseRollCommand($trimmed);
        if ($parsed !== null) {
            $rollMode = $parsed['mode'] ?? $this->roller->normalizeMode($mode);
            $recipientUserId = $this->recipientFromRollFlags($parsed, $scenarioId);

            return $this->storeRoll(
                $user,
                $scenarioId,
                $speakerCreatureId,
                $parsed['formula'],
                $rollMode,
                'Jet',
                [
                    'source' => 'formula',
                    'key' => null,
                    'display_name' => 'Formule',
                ],
                null,
                $speakerCreatureId,
                $recipientUserId,
            );
        }

        return $this->storeText($user, $scenarioId, $trimmed, $speakerCreatureId, null);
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
     *     body?: string|null,
     *     formula?: string|null,
     *     health_sign?: int|null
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

        $source = strtolower(trim((string) ($input['source'] ?? '')));
        if ($this->isSessionFormulaSource($source)) {
            return $this->postSessionFormulaRoll($user, $creature, $scenarioId, $source, $input);
        }

        $level = isset($input['level']) && is_numeric($input['level']) ? (int) $input['level'] : null;
        try {
            $resolved = $this->sheetBonus->resolve(
                $creature,
                $source,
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
        $mode = $resolved['death_save']
            ? PlayLogMessage::MODE_NORMAL
            : $this->roller->normalizeMode(isset($input['mode']) ? (string) $input['mode'] : null);

        return $this->storeRoll(
            $user,
            $scenarioId,
            (int) $creature->id,
            $formula,
            $mode,
            $label,
            [
                'source' => $source,
                'key' => $resolved['key'],
                'display_name' => $label,
                'bonus' => $resolved['bonus'],
                'death_save' => $resolved['death_save'],
                'origin_roll_id' => isset($input['origin_roll_id']) ? (int) $input['origin_roll_id'] : null,
            ],
            $creature,
            (int) $creature->id,
        );
    }

    /**
     * @example $service->updateText($user, $message, 'Corrigé')
     */
    public function updateText(User $user, PlayLogMessage $message, string $body): PlayLogMessage
    {
        $this->assertCanAccess($user, $message->scenario_id, $message);
        $this->assertCanSee($user, $message);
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

        return $message->fresh(['user', 'speakerCreature.npc', 'speakerCreature.monster', 'recipient:id,name']) ?? $message;
    }

    /**
     * Relance : nouveau message lié, l’original reste.
     *
     * @example $service->reroll($user, $message, 'advantage')
     */
    public function reroll(User $user, PlayLogMessage $message, ?string $mode): PlayLogMessage
    {
        $this->assertCanAccess($user, $message->scenario_id, $message);
        $this->assertCanSee($user, $message);
        if ($message->kind !== PlayLogMessage::KIND_ROLL) {
            throw ValidationException::withMessages(['mode' => 'Seul un jet se relance.']);
        }
        $this->assertCanReroll($user, $message);
        if ($message->speaker_creature_id) {
            $this->speakers->assertCanSpeakAs(
                $user,
                $message->scenario_id !== null ? (int) $message->scenario_id : null,
                (int) $message->speaker_creature_id,
            );
        }

        $payload = is_array($message->payload) ? $message->payload : [];
        $source = (string) ($payload['source'] ?? 'formula');
        $normalized = $this->roller->normalizeMode($mode ?? ($payload['mode'] ?? null));

        if ($this->isSessionFormulaSource($source) && $message->creature_id) {
            return $this->postSheetRoll($user, [
                'creature_id' => (int) $message->creature_id,
                'source' => $source,
                'key' => $payload['key'] ?? null,
                'mode' => PlayLogMessage::MODE_NORMAL,
                'scenario_id' => $message->scenario_id,
                'body' => $message->body,
                'formula' => (string) ($payload['formula'] ?? ''),
                'health_sign' => $payload['health_sign'] ?? null,
                'origin_roll_id' => $message->id,
            ]);
        }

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
            null,
            $message->speaker_creature_id,
            $message->recipient_user_id,
        );

        return $created;
    }

    /**
     * @example $service->updateColor($user, 'red-800')
     */
    public function updateColor(User $user, ?string $color, ?int $scenarioId = null, ?int $creatureId = null): ?string
    {
        $this->assertCanAccess($user, $scenarioId);

        return $this->journalColors->save($user, $scenarioId, $creatureId, $color);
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
     * Relance : auteur, meneur, ou admin.
     *
     * @example $service->canReroll($gm, $message)
     */
    public function canReroll(User $user, PlayLogMessage $message): bool
    {
        if ($message->kind !== PlayLogMessage::KIND_ROLL) {
            return false;
        }

        return $this->canMutate($user, $message) || $user->isGameMaster();
    }

    public function canSee(User $user, PlayLogMessage $message): bool
    {
        if ($message->recipient_user_id === null) {
            return true;
        }
        if ($user->isAdmin()) {
            return true;
        }
        if ((int) $message->user_id === (int) $user->id) {
            return true;
        }

        return (int) $message->recipient_user_id === (int) $user->id;
    }

    /**
     * @param  list<int>  $memberIds
     * @param  array{users: array<int, string>, creatures: array<int, string>}|null  $colorMap
     * @return array<string, mixed>
     */
    public function serialize(PlayLogMessage $message, User $viewer, array $memberIds = [], ?array $colorMap = null): array
    {
        $message->loadMissing(['user', 'speakerCreature.npc.breed', 'speakerCreature.monster', 'recipient:id,name']);

        if ($memberIds === [] && $message->scenario_id) {
            $scenario = Scenario::query()->find($message->scenario_id);
            if ($scenario !== null) {
                $memberIds = $this->speakers->memberIds($scenario);
            }
        }

        $author = $message->user;
        $speaker = $this->speakers->serializeSpeaker($message->speakerCreature);
        $displayName = $speaker['name'] ?? (string) ($author?->name ?? 'Joueur');
        $avatar = $speaker['image'] ?? ($author?->avatarPath() ?? null);
        $map = $colorMap ?? $this->journalColors->mapFor($message->scenario_id !== null ? (int) $message->scenario_id : null);
        $color = $this->journalColors->resolve(
            $author,
            $message->scenario_id !== null ? (int) $message->scenario_id : null,
            $message->speaker_creature_id !== null ? (int) $message->speaker_creature_id : null,
            $map,
            $memberIds,
        );

        $recipientName = $message->recipient?->name;
        $privateLabel = null;
        if ($message->recipient_user_id !== null) {
            $scenario = $message->scenario_id ? Scenario::query()->find($message->scenario_id) : null;
            $toGm = $scenario !== null && (int) $scenario->created_by === (int) $message->recipient_user_id;
            $privateLabel = $toGm ? 'au MJ' : ('à '.($recipientName ?: 'destinataire'));
        }

        return [
            'id' => (int) $message->id,
            'user_id' => (int) $message->user_id,
            'author_name' => (string) ($author?->name ?? 'Joueur'),
            'display_name' => $displayName,
            'avatar_url' => $avatar,
            'color' => $color,
            'scenario_id' => $message->scenario_id !== null ? (int) $message->scenario_id : null,
            'creature_id' => $message->creature_id !== null ? (int) $message->creature_id : null,
            'speaker_creature_id' => $message->speaker_creature_id !== null ? (int) $message->speaker_creature_id : null,
            'speaker' => $speaker,
            'recipient_user_id' => $message->recipient_user_id !== null ? (int) $message->recipient_user_id : null,
            'recipient_name' => $recipientName !== null ? (string) $recipientName : null,
            'is_private' => $message->recipient_user_id !== null,
            'private_label' => $privateLabel,
            'kind' => (string) $message->kind,
            'body' => (string) $message->body,
            'payload' => $message->payload,
            'edited_at' => $message->edited_at?->toIso8601String(),
            'created_at' => $message->created_at?->toIso8601String(),
            'can_edit' => $message->kind === PlayLogMessage::KIND_TEXT && $this->canMutate($viewer, $message),
            'can_reroll' => $this->canReroll($viewer, $message),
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

    private function assertCanReroll(User $user, PlayLogMessage $message): void
    {
        if (! $this->canReroll($user, $message)) {
            throw new AuthorizationException('Seul l’auteur ou un meneur peut relancer ce jet.');
        }
    }

    private function assertCanSee(User $user, PlayLogMessage $message): void
    {
        if (! $this->canSee($user, $message)) {
            throw new AuthorizationException('Message inaccessible.');
        }
    }

    /**
     * @return Builder<PlayLogMessage>
     */
    private function journalQuery(User $user, ?int $scenarioId): Builder
    {
        $query = PlayLogMessage::query();
        if ($scenarioId === null) {
            $query->whereNull('scenario_id')->where('user_id', $user->id);
        } else {
            $query->where('scenario_id', $scenarioId);
        }

        if (! $user->isAdmin()) {
            $query->where(function (Builder $inner) use ($user): void {
                $inner->whereNull('recipient_user_id')
                    ->orWhere('user_id', $user->id)
                    ->orWhere('recipient_user_id', $user->id);
            });
        }

        return $query;
    }

    private function storeText(
        User $user,
        ?int $scenarioId,
        string $body,
        ?int $speakerCreatureId,
        ?int $recipientUserId,
    ): PlayLogMessage {
        $message = PlayLogMessage::query()->create([
            'user_id' => $user->id,
            'scenario_id' => $scenarioId,
            'creature_id' => $speakerCreatureId,
            'speaker_creature_id' => $speakerCreatureId,
            'recipient_user_id' => $recipientUserId,
            'kind' => PlayLogMessage::KIND_TEXT,
            'body' => $body,
            'payload' => null,
            'created_at' => now(),
        ]);

        return $message->fresh(['user', 'speakerCreature.npc', 'speakerCreature.monster', 'recipient:id,name']) ?? $message;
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
        ?int $speakerCreatureId = null,
        ?int $recipientUserId = null,
    ): PlayLogMessage {
        try {
            $rolled = $this->roller->roll($formula, $mode);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['body' => $e->getMessage()]);
        }

        $natural = $rolled['natural'];
        $critical = false;
        $failure = false;
        $deathSave = ! empty($extra['death_save']);
        if ($natural !== null) {
            if ($deathSave) {
                $critical = $natural === 20;
                $failure = $natural === 1;
            } else {
                $critAt = $this->threshold($creature?->critical_hit, 20);
                $failAt = $this->threshold($creature?->failure_hit, 1);
                $critical = $natural >= $critAt;
                $failure = $natural <= $failAt;
            }
        }

        $deathSuccess = null;
        if ($deathSave) {
            $score = $natural ?? (int) round((float) $rolled['total']);
            $deathSuccess = $score >= 10;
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
            'death_save' => $deathSave,
            'death_success' => $deathSuccess,
            'bonus' => $extra['bonus'] ?? null,
            'health_sign' => $extra['health_sign'] ?? null,
        ];

        $message = PlayLogMessage::query()->create([
            'user_id' => $user->id,
            'scenario_id' => $scenarioId,
            'creature_id' => $creatureId,
            'speaker_creature_id' => $speakerCreatureId,
            'recipient_user_id' => $recipientUserId,
            'kind' => PlayLogMessage::KIND_ROLL,
            'body' => $label,
            'payload' => $payload,
            'created_at' => now(),
        ]);

        return $message->fresh(['user', 'speakerCreature.npc', 'speakerCreature.monster', 'recipient:id,name']) ?? $message;
    }

    /**
     * @return array{formula: string, mode: string|null, to_mj: bool, mp_name: string|null}|null
     */
    public function parseRollCommand(string $body): ?array
    {
        if (preg_match('/^\/(?:r|roll)\s+(.+)$/iu', $body, $match) !== 1) {
            return null;
        }

        $tokens = preg_split('/\s+/u', trim($match[1])) ?: [];
        $formulaParts = [];
        $mode = null;
        $toMj = false;
        $mpName = null;
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = (string) $tokens[$i];
            $flag = mb_strtolower($token);
            if ($flag === '-a') {
                $mode = PlayLogMessage::MODE_ADVANTAGE;

                continue;
            }
            if ($flag === '-d' || $flag === '-b') {
                $mode = PlayLogMessage::MODE_DISADVANTAGE;

                continue;
            }
            if ($flag === '-mj') {
                $toMj = true;

                continue;
            }
            if ($flag === '-mp') {
                $nameParts = [];
                while ($i + 1 < $count && ! str_starts_with((string) $tokens[$i + 1], '-')) {
                    $i++;
                    $nameParts[] = (string) $tokens[$i];
                }
                $mpName = trim(implode(' ', $nameParts));
                if (str_starts_with($mpName, '@')) {
                    $mpName = trim(mb_substr($mpName, 1));
                }
                if ($mpName === '') {
                    throw ValidationException::withMessages(['body' => 'Indique le destinataire après -mp.']);
                }

                continue;
            }
            $formulaParts[] = $token;
        }

        $formula = trim(implode(' ', $formulaParts));
        if ($formula === '') {
            throw ValidationException::withMessages(['body' => 'Formule de jet manquante.']);
        }
        if ($toMj && $mpName !== null) {
            throw ValidationException::withMessages(['body' => 'Choisis -mp ou -mj, pas les deux.']);
        }

        return [
            'formula' => $formula,
            'mode' => $mode,
            'to_mj' => $toMj,
            'mp_name' => $mpName,
        ];
    }

    /**
     * @param  array{to_mj?: bool, mp_name?: string|null}  $parsed
     */
    private function recipientFromRollFlags(array $parsed, ?int $scenarioId): ?int
    {
        $toMj = (bool) ($parsed['to_mj'] ?? false);
        $mpName = isset($parsed['mp_name']) ? trim((string) $parsed['mp_name']) : '';
        if (! $toMj && $mpName === '') {
            return null;
        }
        if ($scenarioId === null) {
            throw ValidationException::withMessages(['body' => 'Les messages privés demandent un scénario.']);
        }
        $scenario = Scenario::query()->find($scenarioId);
        if ($scenario === null) {
            throw ValidationException::withMessages(['scenario_id' => 'Scénario introuvable.']);
        }
        if ($toMj) {
            return (int) $scenario->created_by;
        }

        $members = User::query()
            ->whereIn('id', $this->speakers->memberIds($scenario))
            ->get(['id', 'name']);

        return $this->resolveMemberByName($members, $mpName);
    }

    public function formulaFromCommand(string $body): ?string
    {
        $parsed = $this->parseRollCommand($body);

        return $parsed['formula'] ?? null;
    }

    /**
     * @return array{recipient_user_id: int, body: string}|null
     */
    private function parsePrivateCommand(string $body, ?int $scenarioId): ?array
    {
        $isMp = preg_match('/^\/mp\s+(.+)$/ius', $body, $mp) === 1;
        $isMj = preg_match('/^\/mj\s+(.+)$/ius', $body, $mj) === 1;
        if (! $isMp && ! $isMj) {
            if (preg_match('/^\/(?:mp|mj)\b/iu', $body) === 1) {
                throw ValidationException::withMessages(['body' => 'Commande privée incomplète.']);
            }

            return null;
        }
        if ($scenarioId === null) {
            throw ValidationException::withMessages(['body' => 'Les messages privés demandent un scénario.']);
        }

        $scenario = Scenario::query()->find($scenarioId);
        if ($scenario === null) {
            throw ValidationException::withMessages(['scenario_id' => 'Scénario introuvable.']);
        }

        if ($isMj) {
            $text = trim($mj[1]);
            if ($text === '') {
                throw ValidationException::withMessages(['body' => 'Le message est vide.']);
            }

            return [
                'recipient_user_id' => (int) $scenario->created_by,
                'body' => $text,
            ];
        }

        $rest = trim($mp[1]);
        if (str_starts_with($rest, '@')) {
            $rest = trim(mb_substr($rest, 1));
        }
        $resolved = $this->resolveMemberAndBody($scenario, $rest);

        return [
            'recipient_user_id' => $resolved['recipient_user_id'],
            'body' => $resolved['body'],
        ];
    }

    /**
     * Nom exact (espaces compris) ou début unique, puis le texte.
     *
     * @return array{recipient_user_id: int, body: string}
     */
    private function resolveMemberAndBody(Scenario $scenario, string $rest): array
    {
        $members = User::query()
            ->whereIn('id', $this->speakers->memberIds($scenario))
            ->get(['id', 'name'])
            ->sortByDesc(fn (User $user): int => mb_strlen((string) $user->name))
            ->values();

        $lowerRest = mb_strtolower($rest);
        foreach ($members as $member) {
            $name = (string) $member->name;
            $lowerName = mb_strtolower($name);
            if ($lowerRest === $lowerName) {
                throw ValidationException::withMessages(['body' => 'Le message est vide.']);
            }
            if (str_starts_with($lowerRest, $lowerName.' ')) {
                $text = trim(mb_substr($rest, mb_strlen($name)));
                if ($text === '') {
                    throw ValidationException::withMessages(['body' => 'Le message est vide.']);
                }

                return [
                    'recipient_user_id' => (int) $member->id,
                    'body' => $text,
                ];
            }
        }

        if (preg_match('/^(\S+)\s+(.+)$/u', $rest, $parts) !== 1) {
            throw ValidationException::withMessages(['body' => 'Commande privée incomplète.']);
        }

        return [
            'recipient_user_id' => $this->resolveMemberByName($members, $parts[1]),
            'body' => trim($parts[2]),
        ];
    }

    /**
     * @param  Collection<int, User>  $members
     */
    private function resolveMemberByName($members, string $needle): int
    {
        $needle = trim($needle);
        if (str_starts_with($needle, '@')) {
            $needle = trim(mb_substr($needle, 1));
        }

        $exact = $members->filter(
            fn (User $user): bool => mb_strtolower((string) $user->name) === mb_strtolower($needle),
        );
        if ($exact->count() === 1) {
            return (int) $exact->first()->id;
        }

        $prefix = $members->filter(
            fn (User $user): bool => str_starts_with(mb_strtolower((string) $user->name), mb_strtolower($needle)),
        );
        if ($prefix->count() === 1) {
            return (int) $prefix->first()->id;
        }
        if ($prefix->count() > 1 || $exact->count() > 1) {
            throw ValidationException::withMessages(['body' => 'Plusieurs membres correspondent à ce nom.']);
        }

        throw ValidationException::withMessages(['body' => 'Aucun membre ne correspond à ce nom.']);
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
            'health' => 'Santé',
            'shield' => 'Bouclier',
            'temp' => 'PV temporaires',
            'hit_dice' => 'Dés de vie',
            default => 'Jet',
        };
    }

    /**
     * Formule libre de séance (santé, bouclier, dés de vie).
     *
     * @param  array<string, mixed>  $input
     */
    private function postSessionFormulaRoll(
        User $user,
        Creature $creature,
        ?int $scenarioId,
        string $source,
        array $input,
    ): PlayLogMessage {
        $formula = $this->normalizeSessionFormula(isset($input['formula']) ? (string) $input['formula'] : '');
        if (preg_match('/d\d+/i', $formula) !== 1) {
            throw ValidationException::withMessages(['formula' => 'Indique une formule de dés.']);
        }

        $label = $this->sheetLabel($input, ['death_save' => false]);
        $sign = isset($input['health_sign']) && is_numeric($input['health_sign'])
            ? ((int) $input['health_sign'] < 0 ? -1 : 1)
            : null;

        return $this->storeRoll(
            $user,
            $scenarioId,
            (int) $creature->id,
            $formula,
            PlayLogMessage::MODE_NORMAL,
            $label,
            [
                'source' => $source,
                'key' => isset($input['key']) ? (string) $input['key'] : $source,
                'display_name' => $label,
                'health_sign' => $sign,
                'origin_roll_id' => isset($input['origin_roll_id']) ? (int) $input['origin_roll_id'] : null,
            ],
            $creature,
            (int) $creature->id,
        );
    }

    private function isSessionFormulaSource(string $source): bool
    {
        return in_array($source, ['formula', 'health', 'shield', 'temp', 'hit_dice'], true);
    }

    private function normalizeSessionFormula(string $formula): string
    {
        $normalized = trim($formula);
        if (str_starts_with($normalized, '+') || str_starts_with($normalized, '-')) {
            $normalized = substr($normalized, 1);
        }

        return trim($normalized);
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
