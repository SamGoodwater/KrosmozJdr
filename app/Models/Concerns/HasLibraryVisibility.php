<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\EntityUserShare;
use App\Models\User;
use App\Services\Entity\EntityLibraryAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Fiche publique ou privée (grimoire), avec partages nominatifs.
 *
 * @method static Builder<static> publicCatalog()
 * @method static Builder<static> privateLibrary()
 */
trait HasLibraryVisibility
{
    public function initializeHasLibraryVisibility(): void
    {
        $this->casts['is_public'] = 'boolean';
    }

    protected static function bootHasLibraryVisibility(): void
    {
        static::updating(function (Model $model): void {
            if (! $model->isDirty('is_public')) {
                return;
            }

            $user = auth()->user();
            $library = app(EntityLibraryAccessService::class);

            if (! $user?->isAdmin()) {
                $model->setAttribute('is_public', $model->getOriginal('is_public'));

                return;
            }

            if ((bool) $model->getAttribute('is_public')) {
                $library->assertCanPublishToPublic($model);
            } else {
                $library->assertCanMoveToLibrary($model);
            }
        });
    }

    public function scopePublicCatalog(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_public'), true);
    }

    public function scopePrivateLibrary(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_public'), false);
    }

    public function isLibraryPublic(): bool
    {
        return (bool) ($this->is_public ?? true);
    }

    public function isLibraryPrivate(): bool
    {
        return ! $this->isLibraryPublic();
    }

    /**
     * @return MorphMany<EntityUserShare, $this>
     */
    public function libraryShares(): MorphMany
    {
        return $this->morphMany(EntityUserShare::class, 'shareable');
    }

    /**
     * Identifiant du créateur (créature liée pour PNJ / monstre).
     */
    public function libraryOwnerId(): ?int
    {
        if (isset($this->created_by) && $this->created_by !== null) {
            return (int) $this->created_by;
        }

        if (method_exists($this, 'creature')) {
            $owner = $this->creature?->created_by;

            return $owner !== null ? (int) $owner : null;
        }

        return null;
    }

    public function isLibraryOwner(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $ownerId = $this->libraryOwnerId();

        return $ownerId !== null && $ownerId === (int) $user->id;
    }
}
