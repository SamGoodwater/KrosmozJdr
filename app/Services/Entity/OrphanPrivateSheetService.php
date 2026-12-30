<?php

declare(strict_types=1);

namespace App\Services\Entity;

use App\Models\Entity\Creature;
use App\Models\User;
use App\Support\Entity\LibraryEntityRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Fiches privées sans propriétaire : jamais supprimées seules, proposées aux admins.
 *
 * Sans propriétaire = aucun créateur, ou créateur dont le compte est supprimé.
 *
 * @example app(OrphanPrivateSheetService::class)->rows();
 */
final class OrphanPrivateSheetService
{
    public function __construct(
        private readonly EntityLibraryAccessService $library,
        private readonly EntityDeletionService $deletion,
    ) {}

    /**
     * @return list<array{entity_type: string, id: int, name: string, state: string|null, updated_at: string|null, shares_count: int, links_count: int}>
     */
    public function rows(): array
    {
        $rows = [];
        foreach (LibraryEntityRegistry::TYPES as $type => $class) {
            $query = $this->orphanQuery($class)->withCount(['libraryShares', 'campaigns', 'scenarios']);
            if (method_exists($class, 'creature')) {
                $query->with('creature:id,name');
            }

            foreach ($query->get() as $model) {
                $rows[] = [
                    'entity_type' => $type,
                    'id' => (int) $model->getKey(),
                    'name' => (string) ($model->getAttribute('name') ?? $model->creature?->name ?? '#'.$model->getKey()),
                    'state' => $model->getAttribute('state'),
                    'updated_at' => $model->getAttribute('updated_at')?->format('d/m/Y H:i'),
                    'shares_count' => (int) $model->getAttribute('library_shares_count'),
                    'links_count' => (int) $model->getAttribute('campaigns_count') + (int) $model->getAttribute('scenarios_count'),
                ];
            }
        }

        usort($rows, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        return $rows;
    }

    /**
     * La fiche, seulement si elle est encore privée et sans propriétaire.
     */
    public function find(string $entityType, int $id): ?Model
    {
        $class = LibraryEntityRegistry::modelClass($entityType);

        return $class === null ? null : $this->orphanQuery($class)->whereKey($id)->first();
    }

    /**
     * Met les fiches à la corbeille. Une fiche qui a retrouvé un propriétaire est ignorée.
     *
     * @param  list<array{entity_type: string, id: int}>  $items
     * @return int Nombre de fiches mises à la corbeille
     */
    public function trash(array $items, User $actor): int
    {
        $count = 0;
        foreach ($items as $item) {
            $model = $this->find($item['entity_type'], (int) $item['id']);
            if ($model === null) {
                continue;
            }
            $this->deletion->softDelete($model, $actor);
            $count++;
        }

        return $count;
    }

    public function assign(Model $model, User $owner): void
    {
        $this->library->assignLibraryOwner($model, $owner);
    }

    /**
     * @param  class-string<Model>  $class
     * @return Builder<Model>
     */
    private function orphanQuery(string $class): Builder
    {
        $query = $class::query();
        $query->where($query->qualifyColumn('is_public'), false);

        if (Schema::hasColumn($query->getModel()->getTable(), 'created_by')) {
            $query->whereNotIn($query->qualifyColumn($query->getModel()->getKeyName()), $this->ownedIds($class::query()));

            return $query;
        }

        // PNJ et monstres : le propriétaire est porté par la créature.
        return $query->whereNotIn(
            $query->qualifyColumn($query->getModel()->getKeyName()),
            $class::query()
                ->select($query->getModel()->getKeyName())
                ->whereIn('creature_id', $this->ownedIds(Creature::query())),
        );
    }

    /**
     * Identifiants des lignes dont le créateur a encore un compte actif.
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    private function ownedIds(Builder $query): Builder
    {
        return $query
            ->select($query->qualifyColumn('id'))
            ->whereIn($query->qualifyColumn('created_by'), User::query()->select('id'));
    }
}
