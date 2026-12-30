<?php

declare(strict_types=1);

namespace App\Services\Entity;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\User;
use App\Rules\UniqueNpcName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Copie une fiche accessible (publique ou privée) vers le grimoire du MJ.
 */
final class EntityLibraryCopyService
{
    public function __construct(
        private readonly EntityLibraryAccessService $library,
    ) {}

    /**
     * Duplique la fiche dans le grimoire de l’utilisateur (privée, suffixe « (copie) »).
     *
     * @param  Model  $source  Fiche source (publique ou privée, déjà autorisée)
     * @param  User  $user  Destinataire de la copie
     * @return Model Copie privée appartenant à `$user`
     *
     * @example
     * $copy = $service->copyToLibrary($spell, $gm);
     */
    public function copyToLibrary(Model $source, User $user): Model
    {
        return DB::transaction(function () use ($source, $user): Model {
            if ($source instanceof Npc || $source instanceof Monster) {
                return $this->copyCreatureShell($source, $user);
            }

            $copy = $source->replicate();
            $copy->setAttribute('is_public', false);
            $copy->setAttribute('created_by', $user->id);
            $copy->setAttribute('state', $source->getAttribute('state') ?: 'draft');
            if ($copy->isFillable('official_id') || array_key_exists('official_id', $copy->getAttributes())) {
                $copy->setAttribute('official_id', null);
            }
            if (array_key_exists('dofusdb_id', $copy->getAttributes()) || isset($source->dofusdb_id)) {
                $copy->setAttribute('dofusdb_id', null);
            }
            if (array_key_exists('auto_update', $copy->getAttributes()) || isset($source->auto_update)) {
                $copy->setAttribute('auto_update', false);
            }
            $name = (string) ($source->getAttribute('name') ?? '');
            $copy->setAttribute('name', $this->uniqueCopyName($source, $name));
            $copy->save();

            return $copy->refresh();
        });
    }

    private function copyCreatureShell(Npc|Monster $source, User $user): Model
    {
        $source->loadMissing('creature');
        $creature = $source->creature;
        if (! $creature instanceof Creature) {
            throw new \RuntimeException('Créature liée introuvable.');
        }

        $creatureCopy = $creature->replicate();
        $creatureCopy->setAttribute('created_by', $user->id);
        $creatureCopy->setAttribute('name', $this->uniqueCreatureCopyName($source, (string) $creature->name));
        $creatureCopy->save();

        $shellCopy = $source->replicate();
        $shellCopy->setAttribute('creature_id', $creatureCopy->id);
        $shellCopy->setAttribute('is_public', false);
        $shellCopy->setAttribute('state', $source->getAttribute('state') ?: 'draft');
        if (isset($source->official_id)) {
            $shellCopy->setAttribute('official_id', null);
        }
        if (isset($source->dofusdb_id)) {
            $shellCopy->setAttribute('dofusdb_id', null);
        }
        $shellCopy->save();

        return $shellCopy->refresh();
    }

    private function uniqueCopyName(Model $source, string $name): string
    {
        $candidate = $this->library->copyName($name);
        $i = 2;
        while ($source->newQuery()->where('name', $candidate)->exists()) {
            $candidate = $this->library->copyName($name).' '.$i;
            $i++;
        }

        return $candidate;
    }

    private function uniqueCreatureCopyName(Npc|Monster $source, string $name): string
    {
        $candidate = $this->library->copyName($name);
        if ($source instanceof Npc) {
            $i = 2;
            while ($this->npcNameTaken($candidate)) {
                $candidate = $this->library->copyName($name).' '.$i;
                $i++;
            }
        }

        return $candidate;
    }

    private function npcNameTaken(string $name): bool
    {
        $failed = false;
        (new UniqueNpcName)->validate('name', $name, function () use (&$failed): void {
            $failed = true;
        });

        return $failed;
    }
}
