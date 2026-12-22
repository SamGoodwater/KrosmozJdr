<?php

declare(strict_types=1);

namespace App\Services\Creature;

use App\Models\CreatureActionLog;
use App\Models\Entity\Creature;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Écrit et liste l’historique d’une créature.
 *
 * @example
 * app(CreatureActionLogService::class)->record($creature, $user, 'consumable', 'A consommé un pain.');
 */
final class CreatureActionLogService
{
    /**
     * Enregistre une action notable.
     *
     * @param  array<string, mixed>  $payload
     *
     * @example
     * $service->record($creature, $user, CreatureActionLog::KIND_VITALS, 'PV : 12 → 8', ['before' => 12, 'after' => 8]);
     */
    public function record(
        Creature $creature,
        ?User $actor,
        string $kind,
        string $summary,
        array $payload = [],
    ): CreatureActionLog {
        if (! in_array($kind, CreatureActionLog::KINDS, true)) {
            throw ValidationException::withMessages([
                'kind' => ['Ce type d’action n’est pas journalisé.'],
            ]);
        }

        $text = trim($summary);
        if ($text === '') {
            throw ValidationException::withMessages([
                'summary' => ['Le résumé de l’action est obligatoire.'],
            ]);
        }
        if (mb_strlen($text) > 255) {
            $text = mb_substr($text, 0, 252).'…';
        }

        return CreatureActionLog::query()->create([
            'creature_id' => $creature->id,
            'actor_user_id' => $actor?->id,
            'kind' => $kind,
            'summary' => $text,
            'payload' => $payload === [] ? null : $payload,
            'created_at' => now(),
        ]);
    }

    /**
     * Liste paginée, plus récent d’abord.
     *
     * @return array{logs: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int}}
     *
     * @example
     * $service->listFor($creature, 'effects')['logs'][0]['summary'] ?? null;
     */
    public function listFor(Creature $creature, string $filter = CreatureActionLog::FILTER_ALL, int $perPage = 40): array
    {
        if (! in_array($filter, CreatureActionLog::FILTERS, true)) {
            $filter = CreatureActionLog::FILTER_ALL;
        }

        $query = CreatureActionLog::query()
            ->with('actor:id,name')
            ->where('creature_id', $creature->id)
            ->orderByDesc('id');

        $kinds = CreatureActionLog::kindsForFilter($filter);
        if ($kinds !== null) {
            $query->whereIn('kind', $kinds);
        }

        /** @var LengthAwarePaginator<int, CreatureActionLog> $page */
        $page = $query->paginate(max(1, min(80, $perPage)));

        return [
            'logs' => $page->getCollection()
                ->map(fn (CreatureActionLog $log): array => $this->present($log))
                ->values()
                ->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(CreatureActionLog $log): array
    {
        return [
            'id' => $log->id,
            'kind' => $log->kind,
            'summary' => $log->summary,
            'payload' => $log->payload ?? [],
            'actor_name' => $log->actor?->name,
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }
}
