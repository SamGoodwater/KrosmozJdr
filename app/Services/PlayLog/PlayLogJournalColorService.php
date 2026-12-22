<?php

declare(strict_types=1);

namespace App\Services\PlayLog;

use App\Models\PlayLogJournalColor;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Couleurs de bulles propres à un journal (personnel ou scénario).
 *
 * @example $colors->resolve($viewer, 3, 12, 40, [1, 4])
 */
final class PlayLogJournalColorService
{
    public function __construct(
        private readonly PlayLogSpeakerService $speakers,
    ) {}

    public static function scenarioKey(?int $scenarioId): int
    {
        return $scenarioId !== null && $scenarioId > 0 ? $scenarioId : 0;
    }

    /**
     * @return array{users: array<int, string>, creatures: array<int, string>}
     */
    public function mapFor(?int $scenarioId): array
    {
        $users = [];
        $creatures = [];
        $rows = PlayLogJournalColor::query()
            ->where('scenario_key', self::scenarioKey($scenarioId))
            ->get(['speaker_user_id', 'speaker_creature_id', 'color']);

        foreach ($rows as $row) {
            if (! PlayLogColorPalette::isValid($row->color)) {
                continue;
            }
            if ((int) $row->speaker_creature_id > 0) {
                $creatures[(int) $row->speaker_creature_id] = (string) $row->color;
            } elseif ((int) $row->speaker_user_id > 0) {
                $users[(int) $row->speaker_user_id] = (string) $row->color;
            }
        }

        return ['users' => $users, 'creatures' => $creatures];
    }

    /**
     * @param  array{users: array<int, string>, creatures: array<int, string>}  $map
     * @param  list<int>  $memberIds
     */
    public function resolve(
        ?User $author,
        ?int $scenarioId,
        ?int $speakerCreatureId,
        array $map,
        array $memberIds,
    ): string {
        if ($speakerCreatureId !== null && $speakerCreatureId > 0) {
            $picked = $map['creatures'][$speakerCreatureId] ?? null;
            if (PlayLogColorPalette::isValid($picked)) {
                return (string) $picked;
            }
        }

        if ($author !== null) {
            $picked = $map['users'][(int) $author->id] ?? null;
            if (PlayLogColorPalette::isValid($picked)) {
                return (string) $picked;
            }

            return PlayLogColorPalette::resolve($author, $memberIds !== [] ? $memberIds : [(int) $author->id]);
        }

        return PlayLogColorPalette::DEFAULT;
    }

    public function chosenSelfColor(User $user, ?int $scenarioId): ?string
    {
        $map = $this->mapFor($scenarioId);
        $picked = $map['users'][(int) $user->id] ?? null;
        if (PlayLogColorPalette::isValid($picked)) {
            return (string) $picked;
        }
        if (PlayLogColorPalette::isValid($user->play_log_color ?? null)) {
            return (string) $user->play_log_color;
        }

        return null;
    }

    /**
     * @throws ValidationException
     */
    public function save(User $actor, ?int $scenarioId, ?int $creatureId, ?string $color): ?string
    {
        if ($color !== null && $color !== '' && ! PlayLogColorPalette::isValid($color)) {
            throw ValidationException::withMessages(['play_log_color' => 'Couleur inconnue.']);
        }

        $scenarioKey = self::scenarioKey($scenarioId);
        $speakerUserId = $creatureId ? 0 : (int) $actor->id;
        $speakerCreatureId = $creatureId && $creatureId > 0 ? $creatureId : 0;

        if ($speakerCreatureId > 0) {
            $this->speakers->assertCanSpeakAs($actor, $scenarioId, $speakerCreatureId);
        }

        if ($color === null || $color === '') {
            PlayLogJournalColor::query()
                ->where('scenario_key', $scenarioKey)
                ->where('speaker_user_id', $speakerUserId)
                ->where('speaker_creature_id', $speakerCreatureId)
                ->delete();

            if ($speakerCreatureId === 0 && $scenarioId === null) {
                $actor->play_log_color = null;
                $actor->save();
            }

            return $speakerCreatureId === 0 ? $this->chosenSelfColor($actor, $scenarioId) : null;
        }

        PlayLogJournalColor::query()->updateOrCreate(
            [
                'scenario_key' => $scenarioKey,
                'speaker_user_id' => $speakerUserId,
                'speaker_creature_id' => $speakerCreatureId,
            ],
            [
                'color' => $color,
                'updated_by' => $actor->id,
            ],
        );

        if ($speakerCreatureId === 0 && $scenarioId === null) {
            $actor->play_log_color = $color;
            $actor->save();
        }

        return $color;
    }
}
