<?php

declare(strict_types=1);

namespace App\Support\Npc\Career;

use App\Models\Entity\Npc;
use App\Models\Entity\Specialization;
use Illuminate\Validation\ValidationException;

/**
 * Prépare la carrière d’un enregistrement : changement de classe / spé, style, barème.
 *
 * @example $career = app(NpcCareerPreparer::class)->prepare($npc, $data)
 */
final class NpcCareerPreparer
{
    public function __construct(
        private readonly SpecializationProgressionCatalog $specializations,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function prepare(Npc $npc, array $data): ?NpcCareer
    {
        $incoming = array_key_exists('career', $data);
        $styleIncoming = array_key_exists('specialization_style', $data);
        $breedChanged = array_key_exists('breed_id', $data) && (int) $data['breed_id'] !== (int) $npc->breed_id;
        $specChanged = array_key_exists('specialization_id', $data) && (int) $data['specialization_id'] !== (int) $npc->specialization_id;
        if (! $incoming && ! $breedChanged && ! $specChanged && ! $styleIncoming) {
            return null;
        }
        if (! $incoming && ! is_array($npc->career) && ! $styleIncoming) {
            return null;
        }

        if ($incoming) {
            $encoded = json_encode($data['career']);
            if (! is_string($encoded) || strlen($encoded) > 100_000) {
                throw ValidationException::withMessages([
                    'career' => 'La carrière est trop volumineuse.',
                ]);
            }
        }

        $career = NpcCareer::fromArray($incoming ? $data['career'] : (is_array($npc->career) ? $npc->career : null));
        if ($styleIncoming) {
            $style = $data['specialization_style'];
            $career = $career->withStyle(is_string($style) ? $style : null);
        }
        if ($breedChanged) {
            $career = $career->withoutClassChoices();
        }
        if ($specChanged) {
            $career = $career->withoutSpecializationChoices();
        }

        $specId = array_key_exists('specialization_id', $data) ? $data['specialization_id'] : $npc->specialization_id;
        $breedId = array_key_exists('breed_id', $data) ? $data['breed_id'] : $npc->breed_id;
        $specialization = $specId
            ? Specialization::query()->with(['capabilities', 'aptitudes'])->find($specId)
            : null;
        $progression = $this->specializations->forSpecialization(
            $specialization instanceof Specialization ? $specialization : null,
        );
        $career = $career->pruneStyle($progression);
        NpcCareerValidator::validate(
            $career,
            $breedId ? (int) $breedId : null,
            $progression,
        );

        return $career;
    }
}
