<?php

declare(strict_types=1);

namespace App\Services\Entity;

use App\Models\Entity\Campaign;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\Entity\Item;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Entity\Resource;
use App\Models\Entity\Scenario;
use App\Models\Entity\Specialization;
use App\Models\Entity\Spell;
use App\Models\EntityUserShare;
use App\Models\User;
use App\Services\EntityDisplay\EntityDisplayVisibilityService;
use App\Support\Entity\LibraryEntityRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Droits grimoire : appartenance, partage, campagne/scénario, lecture nested, liaisons publiques.
 *
 * @example
 * app(EntityLibraryAccessService::class)->userCanViewPrivate($user, $spell);
 */
final class EntityLibraryAccessService
{
    public function supports(Model $model): bool
    {
        return LibraryEntityRegistry::supportsModel($model)
            && Schema::hasColumn($model->getTable(), 'is_public');
    }

    public function isPrivate(Model $model): bool
    {
        if (! $this->supports($model)) {
            return false;
        }

        return ! (bool) ($model->getAttribute('is_public') ?? true);
    }

    public function ownerId(Model $model): ?int
    {
        if (method_exists($model, 'libraryOwnerId')) {
            return $model->libraryOwnerId();
        }

        $createdBy = $model->getAttribute('created_by');

        return $createdBy !== null ? (int) $createdBy : null;
    }

    public function isOwner(?User $user, Model $model): bool
    {
        if ($user === null) {
            return false;
        }

        $ownerId = $this->ownerId($model);

        return $ownerId !== null && $ownerId === (int) $user->id;
    }

    /**
     * Partage reçu par la personne sur cette fiche (sa présence vaut lecture).
     */
    public function shareFor(?User $user, Model $model): ?EntityUserShare
    {
        if ($user === null || ! $this->supports($model) || ! $model->getKey()) {
            return null;
        }

        return EntityUserShare::query()
            ->where('shareable_type', $model->getMorphClass())
            ->where('shareable_id', $model->getKey())
            ->where('user_id', $user->id)
            ->first();
    }

    public function userCanViewPrivate(?User $user, Model $model): bool
    {
        if (! $this->isPrivate($model)) {
            return false;
        }

        if ($user?->isAdmin()) {
            return true;
        }

        if ($this->hasIndependentPrivateAccess($user, $model)) {
            return true;
        }

        return $this->isNestedVisibleViaParent($user, $model);
    }

    public function hasIndependentPrivateAccess(?User $user, Model $model): bool
    {
        if ($user === null || ! $this->isPrivate($model)) {
            return false;
        }

        if ($user->isAdmin() || $this->isOwner($user, $model)) {
            return true;
        }

        if ($this->shareFor($user, $model) !== null) {
            return true;
        }

        return $this->isLinkedToUserCampaignOrScenario($user, $model);
    }

    public function userCanEditPrivate(?User $user, Model $model): bool
    {
        if ($user === null || ! $this->isPrivate($model)) {
            return false;
        }

        if ($user->isAdmin() || $this->isOwner($user, $model)) {
            return true;
        }

        return $this->shareFor($user, $model)?->can_edit === true;
    }

    /**
     * Propriétaire, admin, ou personne à qui le droit de partage a été donné.
     */
    public function userCanShare(?User $user, Model $model): bool
    {
        if ($user === null || ! $this->isPrivate($model)) {
            return false;
        }

        if ($user->isAdmin() || $this->isOwner($user, $model)) {
            return true;
        }

        return $this->shareFor($user, $model)?->can_share === true;
    }

    /**
     * Donner ou retirer l’écriture : il faut pouvoir partager et écrire soi-même.
     */
    public function userCanGrantEdit(?User $user, Model $model): bool
    {
        return $this->userCanShare($user, $model) && $this->userCanEditPrivate($user, $model);
    }

    public function userCanDeletePrivate(?User $user, Model $model): bool
    {
        if ($user === null || ! $this->isPrivate($model)) {
            return false;
        }

        return $user->isAdmin() || $this->isOwner($user, $model);
    }

    /**
     * Branche privée de {@see constrainVisible} : indépendant ou nested.
     *
     * @param  Builder<Model>  $query
     */
    public function constrainVisiblePrivateOnly(Builder $query, ?User $user): void
    {
        $model = $query->getModel();
        $query->where(function (Builder $access) use ($user, $model): void {
            $this->constrainIndependentPrivateAccess($access, $user, $model);
            $this->orConstrainNestedPrivateAccess($access, $user, $model);
        });
    }

    /**
     * Restreint une liste aux fiches que le lecteur peut voir (public + privé accessible + nested).
     *
     * @param  Builder<Model>  $query
     */
    public function constrainVisible(Builder $query, ?User $user): void
    {
        $model = $query->getModel();
        if (! $this->supports($model)) {
            return;
        }

        if ($user?->isAdmin()) {
            return;
        }

        $isPublicCol = $query->qualifyColumn('is_public');

        $query->where(function (Builder $outer) use ($user, $isPublicCol): void {
            $outer->where($isPublicCol, true)
                ->orWhere(function (Builder $private) use ($user, $isPublicCol): void {
                    $private->where($isPublicCol, false);
                    $this->constrainVisiblePrivateOnly($private, $user);
                });
        });
    }

    /**
     * Catalogue Public : uniquement les fiches publiques.
     *
     * @param  Builder<Model>  $query
     */
    public function constrainPublicCatalog(Builder $query): void
    {
        if (! $this->supports($query->getModel())) {
            return;
        }

        $query->where($query->qualifyColumn('is_public'), true);
    }

    /**
     * Grimoire : fiches privées indépendamment accessibles (hors nested seul).
     *
     * @param  Builder<Model>  $query
     */
    public function constrainLibraryCatalog(Builder $query, ?User $user, ?int $creatorId = null): void
    {
        $model = $query->getModel();
        if (! $this->supports($model)) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where($query->qualifyColumn('is_public'), false);

        if ($user === null) {
            $query->whereRaw('0 = 1');

            return;
        }

        if (! $user->isAdmin()) {
            $query->where(function (Builder $access) use ($user, $model): void {
                $this->constrainIndependentPrivateAccess($access, $user, $model);
            });
        }

        if ($creatorId !== null && $creatorId > 0) {
            $this->constrainOwner($query, $creatorId);
        }
    }

    /**
     * @param  Builder<Model>  $query
     */
    public function applyTableScope(Builder $query, ?User $user, string $scope, ?int $creatorId = null): void
    {
        if (! $this->supports($query->getModel())) {
            return;
        }

        match ($scope) {
            'library' => $this->constrainLibraryCatalog($query, $user, $creatorId),
            'accessible' => $this->constrainVisible($query, $user),
            default => $this->constrainPublicCatalog($query),
        };
    }

    public function libraryCountFor(?User $user, string $entityType): int
    {
        $class = LibraryEntityRegistry::modelClass($entityType);
        if ($class === null || $user === null) {
            return 0;
        }

        $query = $class::query();
        $this->constrainLibraryCatalog($query, $user);

        return (int) $query->count();
    }

    /**
     * @return array<string, int>
     */
    public function libraryCountsFor(?User $user): array
    {
        $counts = [];
        foreach (LibraryEntityRegistry::typeKeys() as $type) {
            $counts[$type] = $this->libraryCountFor($user, $type);
        }

        return $counts;
    }

    /**
     * Lier une fiche privée à une campagne ou un scénario donne la lecture aux membres.
     * Il faut pouvoir partager la fiche, et voir chaque parent.
     *
     * @param  class-string<Model>  $parentClass
     * @param  list<int|string>  $ids
     *
     * @example
     * $this->assertMayBindToPlayTable($npc, Campaign::class, [3], $gm);
     */
    public function assertMayBindToPlayTable(Model $sheet, string $parentClass, array $ids, ?User $user = null): void
    {
        $user ??= auth()->user();
        if ($this->supports($sheet) && $this->isPrivate($sheet) && ! $this->userCanShare($user, $sheet)) {
            abort(403, 'Il faut pouvoir partager cette fiche pour la lier à une campagne ou un scénario.');
        }

        $normalized = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $ids),
            static fn (int $id): bool => $id > 0,
        )));
        if ($normalized === []) {
            return;
        }

        $parents = $parentClass::query()->whereIn('id', $normalized)->get()->keyBy(
            static fn (Model $model): int => (int) $model->getKey(),
        );

        foreach ($normalized as $id) {
            $parent = $parents->get($id);
            if ($parent === null) {
                abort(403, 'Tu ne peux lier que des campagnes ou scénarios que tu peux consulter.');
            }

            $allowed = $user === null
                ? Gate::allows('view', $parent)
                : Gate::forUser($user)->allows('view', $parent);
            if (! $allowed) {
                abort(403, 'Tu ne peux lier que des campagnes ou scénarios que tu peux consulter.');
            }
        }
    }

    /**
     * Une fiche publique ne peut lier que des fiches publiques.
     *
     * @param  list<int>  $ids
     */
    public function assertPublicParentMayLink(Model $parent, string $childType, array $ids): void
    {
        if ($parent instanceof Campaign || $parent instanceof Scenario) {
            return;
        }

        if ($this->supports($parent) && $this->isPrivate($parent)) {
            return;
        }

        $class = LibraryEntityRegistry::modelClass($childType);
        if ($class === null || $ids === []) {
            return;
        }

        $privateExists = $class::query()
            ->whereIn('id', $ids)
            ->where('is_public', false)
            ->exists();

        if ($privateExists) {
            throw ValidationException::withMessages([
                'ids' => 'Une fiche publique ne peut lier que des fiches publiques.',
            ]);
        }
    }

    /**
     * Publication : aucune liaison privée restante.
     */
    public function assertCanPublishToPublic(Model $model): void
    {
        if (! $this->supports($model) || ! $this->isPrivate($model)) {
            return;
        }

        if ($this->hasPrivateLibraryRelations($model)) {
            throw ValidationException::withMessages([
                'is_public' => 'Retire ou publie d’abord les fiches privées liées.',
            ]);
        }
    }

    /**
     * Passage au grimoire : aucun contenu public ne doit encore lier la fiche.
     */
    public function assertCanMoveToLibrary(Model $model): void
    {
        if (! $this->supports($model) || $this->isPrivate($model)) {
            return;
        }

        if ($this->hasPublicLibraryParents($model)) {
            throw ValidationException::withMessages([
                'is_public' => 'Retire d’abord cette fiche des contenus publics qui la lient.',
            ]);
        }
    }

    /**
     * Pose un propriétaire si la fiche publique n’en a pas (référentiel officiel).
     */
    public function assignLibraryOwnerIfMissing(Model $model, User $user): void
    {
        if ($this->ownerId($model) !== null) {
            return;
        }

        $this->assignLibraryOwner($model, $user);
    }

    /**
     * Donne la fiche à une personne. Son éventuel partage devient inutile.
     */
    public function assignLibraryOwner(Model $model, User $user): void
    {
        EntityUserShare::query()
            ->where('shareable_type', $model->getMorphClass())
            ->where('shareable_id', $model->getKey())
            ->where('user_id', $user->id)
            ->delete();

        if (($model instanceof Npc || $model instanceof Monster) && $model->creature) {
            $model->creature->forceFill(['created_by' => $user->id])->save();

            return;
        }

        if (Schema::hasColumn($model->getTable(), 'created_by')) {
            $model->forceFill(['created_by' => $user->id])->save();
        }
    }

    public function copyName(string $name): string
    {
        $base = trim($name);
        if ($base === '') {
            $base = 'Sans nom';
        }

        return $base.' (copie)';
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function constrainIndependentPrivateAccess(Builder $query, ?User $user, Model $model): void
    {
        $query->whereRaw('0 = 1');

        if ($user === null) {
            return;
        }

        $this->orConstrainOwner($query, (int) $user->id);
        $this->orConstrainShare($query, $user, $model);
        $this->orConstrainCampaignMembership($query, $user, $model);
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function constrainOwner(Builder $query, int $ownerId): void
    {
        $model = $query->getModel();
        if (Schema::hasColumn($model->getTable(), 'created_by')) {
            $query->where($query->qualifyColumn('created_by'), $ownerId);

            return;
        }

        if (in_array($model::class, [Npc::class, Monster::class], true)) {
            $query->whereHas('creature', fn (Builder $c) => $c->where('created_by', $ownerId));
        }
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function orConstrainOwner(Builder $query, int $ownerId): void
    {
        $model = $query->getModel();
        if (Schema::hasColumn($model->getTable(), 'created_by')) {
            $query->orWhere($query->qualifyColumn('created_by'), $ownerId);

            return;
        }

        if (in_array($model::class, [Npc::class, Monster::class], true)) {
            $query->orWhereHas('creature', fn (Builder $c) => $c->where('created_by', $ownerId));
        }
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function orConstrainShare(Builder $query, User $user, Model $model): void
    {
        $morph = $model->getMorphClass();
        $idCol = $query->qualifyColumn($model->getKeyName());

        $query->orWhereExists(function ($sub) use ($user, $morph, $idCol): void {
            $sub->select(DB::raw('1'))
                ->from('entity_user_shares')
                ->whereColumn('entity_user_shares.shareable_id', $idCol)
                ->where('entity_user_shares.shareable_type', $morph)
                ->where('entity_user_shares.user_id', $user->id);
        });
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function orConstrainCampaignMembership(Builder $query, User $user, Model $model): void
    {
        if (! method_exists($model, 'campaigns') || ! method_exists($model, 'scenarios')) {
            return;
        }

        $query->orWhereHas('campaigns', function (Builder $campaign) use ($user): void {
            $campaign->where(function (Builder $inner) use ($user): void {
                $inner->where('created_by', $user->id)
                    ->orWhereHas('users', fn (Builder $u) => $u->where('users.id', $user->id));
            });
        })->orWhereHas('scenarios', function (Builder $scenario) use ($user): void {
            $scenario->where(function (Builder $inner) use ($user): void {
                $inner->where('created_by', $user->id)
                    ->orWhereHas('users', fn (Builder $u) => $u->where('users.id', $user->id));
            });
        });
    }

    private function isLinkedToUserCampaignOrScenario(User $user, Model $model): bool
    {
        if (! method_exists($model, 'campaigns') || ! method_exists($model, 'scenarios')) {
            return false;
        }

        $campaign = $model->campaigns()
            ->where(function (Builder $inner) use ($user): void {
                $inner->where('created_by', $user->id)
                    ->orWhereHas('users', fn (Builder $u) => $u->where('users.id', $user->id));
            })
            ->exists();

        if ($campaign) {
            return true;
        }

        return $model->scenarios()
            ->where(function (Builder $inner) use ($user): void {
                $inner->where('created_by', $user->id)
                    ->orWhereHas('users', fn (Builder $u) => $u->where('users.id', $user->id));
            })
            ->exists();
    }

    /**
     * @param  Builder<Model>  $query
     */
    private function orConstrainNestedPrivateAccess(Builder $query, ?User $user, Model $model): void
    {
        foreach ($this->nestedParentConstraints($model) as $constraint) {
            $query->orWhere(function (Builder $nested) use ($constraint, $user): void {
                $constraint($nested, $user);
            });
        }
    }

    /**
     * @return list<callable(Builder<Model>, ?User): void>
     */
    private function nestedParentConstraints(Model $model): array
    {
        return match ($model::class) {
            Spell::class => [
                fn (Builder $q, ?User $user) => $q->whereHas('npcs', fn (Builder $p) => $this->constrainParentIndependent($p, $user)),
                fn (Builder $q, ?User $user) => $q->whereHas('creatures', function (Builder $creature) use ($user): void {
                    $creature->where(function (Builder $shell) use ($user): void {
                        $shell->whereHas('npc', fn (Builder $p) => $this->constrainParentIndependent($p, $user))
                            ->orWhereHas('monster', fn (Builder $p) => $this->constrainParentIndependent($p, $user));
                    });
                }),
            ],
            Capability::class => [
                fn (Builder $q, ?User $user) => $q->whereHas('creatures', function (Builder $creature) use ($user): void {
                    $creature->where(function (Builder $shell) use ($user): void {
                        $shell->whereHas('npc', fn (Builder $p) => $this->constrainParentIndependent($p, $user))
                            ->orWhereHas('monster', fn (Builder $p) => $this->constrainParentIndependent($p, $user));
                    });
                }),
            ],
            Item::class => [
                fn (Builder $q, ?User $user) => $q->whereHas('creatures', function (Builder $creature) use ($user): void {
                    $creature->where(function (Builder $shell) use ($user): void {
                        $shell->whereHas('npc', fn (Builder $p) => $this->constrainParentIndependent($p, $user))
                            ->orWhereHas('monster', fn (Builder $p) => $this->constrainParentIndependent($p, $user));
                    });
                }),
                fn (Builder $q, ?User $user) => $q->whereHas('panoplies', fn (Builder $p) => $this->constrainParentIndependent($p, $user)),
            ],
            Consumable::class => [
                fn (Builder $q, ?User $user) => $q->whereHas('creatures', function (Builder $creature) use ($user): void {
                    $creature->where(function (Builder $shell) use ($user): void {
                        $shell->whereHas('npc', fn (Builder $p) => $this->constrainParentIndependent($p, $user))
                            ->orWhereHas('monster', fn (Builder $p) => $this->constrainParentIndependent($p, $user));
                    });
                }),
            ],
            Condition::class => [
                fn (Builder $q, ?User $user) => $q->whereHas('creatures', function (Builder $creature) use ($user): void {
                    $creature->where(function (Builder $shell) use ($user): void {
                        $shell->whereHas('npc', fn (Builder $p) => $this->constrainParentIndependent($p, $user))
                            ->orWhereHas('monster', fn (Builder $p) => $this->constrainParentIndependent($p, $user));
                    });
                }),
                fn (Builder $q, ?User $user) => $q->whereHas('spells', fn (Builder $p) => $this->constrainParentIndependent($p, $user)),
                fn (Builder $q, ?User $user) => $q->whereHas('capabilities', fn (Builder $p) => $this->constrainParentIndependent($p, $user)),
            ],
            Panoply::class => [
                fn (Builder $q, ?User $user) => $q->whereHas('npcs', fn (Builder $p) => $this->constrainParentIndependent($p, $user)),
            ],
            default => [],
        };
    }

    /**
     * Parent visible sans passer par le nested (évite la récursion).
     *
     * @param  Builder<Model>  $query
     */
    private function constrainParentIndependent(Builder $query, ?User $user): void
    {
        $model = $query->getModel();
        if ($user?->isAdmin()) {
            return;
        }

        if (! $this->supports($model)) {
            app(EntityDisplayVisibilityService::class)
                ->constrainQueryToViewerLegacy($query, $user, app(EntityDisplayVisibilityService::class)->permissionKeyForModel($model) ?? '');

            return;
        }

        $isPublicCol = $query->qualifyColumn('is_public');
        $query->where(function (Builder $outer) use ($user, $isPublicCol, $model): void {
            $outer->where(function (Builder $public) use ($user, $isPublicCol, $model): void {
                $public->where($isPublicCol, true);
                $key = app(EntityDisplayVisibilityService::class)->permissionKeyForModel($model);
                if (is_string($key) && $key !== '') {
                    app(EntityDisplayVisibilityService::class)
                        ->constrainQueryToViewerLegacy($public, $user, $key);
                }
            })->orWhere(function (Builder $private) use ($user, $isPublicCol, $model): void {
                $private->where($isPublicCol, false);
                $private->where(function (Builder $access) use ($user, $model): void {
                    $this->constrainIndependentPrivateAccess($access, $user, $model);
                });
            });
        });
    }

    private function isNestedVisibleViaParent(?User $user, Model $model): bool
    {
        $constraints = $this->nestedParentConstraints($model);
        if ($constraints === []) {
            return false;
        }

        $query = $model->newQuery()->whereKey($model->getKey());
        $query->where(function (Builder $nested) use ($constraints, $user): void {
            $nested->whereRaw('0 = 1');
            foreach ($constraints as $constraint) {
                $nested->orWhere(function (Builder $one) use ($constraint, $user): void {
                    $constraint($one, $user);
                });
            }
        });

        return $query->exists();
    }

    /**
     * Parent créature : PNJ ou monstre lié.
     */
    public function libraryParentForCreature(Creature $creature): Model
    {
        $creature->loadMissing(['npc', 'monster']);

        return $creature->npc ?? $creature->monster ?? $creature;
    }

    /**
     * @param  list<int>  $ids
     */
    public function assertCreatureMayLink(Creature $creature, string $childType, array $ids): void
    {
        $this->assertPublicParentMayLink($this->libraryParentForCreature($creature), $childType, $ids);
    }

    private function hasPrivateLibraryRelations(Model $model): bool
    {
        $checks = [];

        if (method_exists($model, 'spells')) {
            $checks[] = $model->spells()->where('spells.is_public', false)->exists();
        }
        if (method_exists($model, 'capabilities')) {
            $checks[] = $model->capabilities()->where('capabilities.is_public', false)->exists();
        }
        if (method_exists($model, 'items')) {
            $checks[] = $model->items()->where('items.is_public', false)->exists();
        }
        if (method_exists($model, 'consumables')) {
            $checks[] = $model->consumables()->where('consumables.is_public', false)->exists();
        }
        if (method_exists($model, 'panoplies')) {
            $checks[] = $model->panoplies()->where('panoplies.is_public', false)->exists();
        }
        if ($model instanceof Creature) {
            return false;
        }

        if ($model instanceof Npc) {
            $checks[] = $model->panoplies()->where('panoplies.is_public', false)->exists();
        }

        if (($model instanceof Npc || $model instanceof Monster) && $model->creature) {
            $creature = $model->creature;
            $checks[] = $creature->spells()->where('spells.is_public', false)->exists();
            $checks[] = $creature->capabilities()->where('capabilities.is_public', false)->exists();
            $checks[] = $creature->items()->where('items.is_public', false)->exists();
            $checks[] = $creature->consumables()->where('consumables.is_public', false)->exists();
            if (method_exists($creature, 'conditions')) {
                $checks[] = $creature->conditions()->where('conditions.is_public', false)->exists();
            }
        }

        return in_array(true, $checks, true);
    }

    private function hasPublicLibraryParents(Model $model): bool
    {
        return match ($model::class) {
            Spell::class => $this->spellHasPublicParents($model),
            Capability::class => $this->capabilityHasPublicParents($model),
            Item::class => $this->itemHasPublicParents($model),
            Consumable::class => $this->consumableHasPublicParents($model),
            Condition::class => $this->conditionHasPublicParents($model),
            Panoply::class => $this->panoplyHasPublicParents($model),
            Npc::class => $model->shop()->exists(),
            default => false,
        };
    }

    private function spellHasPublicParents(Spell $spell): bool
    {
        return $spell->npcs()->where('npcs.is_public', true)->exists()
            || $this->creaturesHavePublicShell($spell)
            || $spell->breeds()->exists()
            || Specialization::query()->whereHas('spells', fn (Builder $q) => $q->whereKey($spell->getKey()))->exists();
    }

    private function capabilityHasPublicParents(Capability $capability): bool
    {
        return $this->creaturesHavePublicShell($capability)
            || $capability->breeds()->exists()
            || $capability->specializations()->exists();
    }

    private function itemHasPublicParents(Item $item): bool
    {
        return $this->creaturesHavePublicShell($item)
            || $item->panoplies()->where('panoplies.is_public', true)->exists()
            || $item->shops()->exists()
            || Resource::query()->whereHas('items', fn (Builder $q) => $q->whereKey($item->getKey()))->exists()
            || Specialization::query()->whereHas('items', fn (Builder $q) => $q->whereKey($item->getKey()))->exists();
    }

    private function consumableHasPublicParents(Consumable $consumable): bool
    {
        return $this->creaturesHavePublicShell($consumable)
            || $consumable->shops()->exists()
            || Resource::query()->whereHas('consumables', fn (Builder $q) => $q->whereKey($consumable->getKey()))->exists()
            || Specialization::query()->whereHas('consumables', fn (Builder $q) => $q->whereKey($consumable->getKey()))->exists();
    }

    private function conditionHasPublicParents(Condition $condition): bool
    {
        return $this->creaturesHavePublicShell($condition)
            || $condition->spells()->where('spells.is_public', true)->exists()
            || $condition->capabilities()->where('capabilities.is_public', true)->exists();
    }

    private function panoplyHasPublicParents(Panoply $panoply): bool
    {
        return $panoply->npcs()->where('npcs.is_public', true)->exists()
            || $panoply->shops()->exists();
    }

    private function creaturesHavePublicShell(Model $model): bool
    {
        if (! method_exists($model, 'creatures')) {
            return false;
        }

        return $model->creatures()
            ->where(function (Builder $creature): void {
                $creature->whereHas('npc', fn (Builder $npc) => $npc->where('npcs.is_public', true))
                    ->orWhereHas('monster', fn (Builder $monster) => $monster->where('monsters.is_public', true));
            })
            ->exists();
    }
}
