<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\CreatureActionLog;
use App\Models\CreatureTemporaryEffect;
use App\Models\Entity\Capability;
use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\Entity\Npc;
use App\Models\Entity\Spell;
use App\Services\Creature\CreatureActionLogService;
use App\Services\Creature\CreatureKitSnapshot;
use App\Services\Creature\CreatureTemporaryEffectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Consommation et pose d’effets temporaires depuis une fiche PNJ ou monstre.
 */
trait MutatesCreatureTemporaryEffects
{
    /**
     * Consomme une unité et pose les effets sur la créature.
     *
     * @example
     * POST /entities/npcs/38/consumables/12/consume
     */
    protected function consumeCreatureConsumable(
        Request $request,
        ?Creature $creature,
        Consumable $consumable,
        CreatureTemporaryEffectService $effects,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'consumables', 'Aucune créature associée.');
        }

        $this->authorize('view', $consumable);
        $result = $effects->consume($creature, $consumable);
        $this->logCreatureAction(
            $request,
            $creature,
            CreatureActionLog::KIND_CONSUMABLE,
            $this->consumeSummary($consumable->name, $result),
            [
                'source_type' => 'consumable',
                'source_id' => $consumable->id,
                'source_name' => $consumable->name,
                'immediate_heal' => $result['immediate_heal'],
                'immediate_temp' => $result['immediate_temp'],
                'immediate_shield' => $result['immediate_shield'],
                'duration' => $consumable->duration,
            ],
        );

        return $this->temporaryEffectResponse($request, $creature, $npc, 'Consommable utilisé.', $result);
    }

    /**
     * Pose un sort ou une capacité sur la cible, éventuellement depuis un autre lanceur.
     *
     * @example
     * POST /entities/npcs/38/temporary-effects `{ "source_type": "spell", "source_id": 4, "caster_kind": "monster", "caster_id": 9 }`
     */
    protected function applyCreatureTemporaryEffect(
        Request $request,
        ?Creature $creature,
        CreatureTemporaryEffectService $effects,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'temporary_effects', 'Aucune créature associée.');
        }

        $validated = $request->validate([
            'source_type' => ['required', 'string', 'in:spell,capability'],
            'source_id' => ['required', 'integer', 'min:1'],
            'caster_kind' => ['sometimes', 'nullable', 'string', 'in:npc,monster'],
            'caster_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        $caster = $effects->casterFromShell(
            $validated['caster_kind'] ?? null,
            $validated['caster_id'] ?? null,
        );
        $result = $effects->applySource(
            $creature,
            (string) $validated['source_type'],
            (int) $validated['source_id'],
            $caster ?? $creature,
        );
        $kind = $validated['source_type'] === 'capability'
            ? CreatureActionLog::KIND_CAPABILITY
            : CreatureActionLog::KIND_SPELL;
        $sourceName = $validated['source_type'] === 'capability'
            ? Capability::query()->whereKey($validated['source_id'])->value('name')
            : Spell::query()->whereKey($validated['source_id'])->value('name');
        $label = is_string($sourceName) && $sourceName !== '' ? $sourceName : 'un effet';
        $this->logCreatureAction(
            $request,
            $creature,
            $kind,
            'A posé '.$label.'.',
            [
                'source_type' => $validated['source_type'],
                'source_id' => $validated['source_id'],
                'caster_kind' => $validated['caster_kind'] ?? null,
                'caster_id' => $validated['caster_id'] ?? null,
                'immediate_heal' => $result['immediate_heal'],
                'immediate_temp' => $result['immediate_temp'],
                'immediate_shield' => $result['immediate_shield'],
            ],
        );

        return $this->temporaryEffectResponse($request, $creature, $npc, 'Effet appliqué.', $result);
    }

    /**
     * Retire un effet temporaire de la cible.
     *
     * @example
     * DELETE /entities/npcs/38/temporary-effects/5
     */
    protected function removeCreatureTemporaryEffect(
        Request $request,
        ?Creature $creature,
        CreatureTemporaryEffect $effect,
        CreatureTemporaryEffectService $effects,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'temporary_effects', 'Aucune créature associée.');
        }

        $label = (string) $effect->label;
        $effects->remove($creature, $effect);
        $this->logCreatureAction(
            $request,
            $creature,
            CreatureActionLog::KIND_EFFECT,
            'A retiré '.$label.'.',
            [
                'effect_id' => $effect->id,
                'source_type' => $effect->source_type,
                'source_id' => $effect->source_id,
                'label' => $label,
            ],
        );

        return $this->temporaryEffectResponse($request, $creature, $npc, 'Effet retiré.', [
            'effects' => $effects->listFor($creature->fresh() ?? $creature),
            'immediate_heal' => 0,
            'immediate_temp' => 0,
            'immediate_shield' => 0,
        ]);
    }

    /**
     * Liste JSON des effets de la créature.
     *
     * @example
     * GET /entities/creatures/12/temporary-effects
     */
    protected function listCreatureTemporaryEffects(
        Creature $creature,
        CreatureTemporaryEffectService $effects,
    ): JsonResponse {
        return response()->json([
            'effects' => $effects->listFor($creature),
        ]);
    }

    /**
     * @param  array{effects: list<array<string, mixed>>, immediate_heal: int, immediate_temp: int, immediate_shield: int}  $result
     */
    private function temporaryEffectResponse(
        Request $request,
        Creature $creature,
        ?Npc $npc,
        string $message,
        array $result,
    ): RedirectResponse|JsonResponse {
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                ...app(CreatureKitSnapshot::class)->payload($creature, $npc, $request->user()),
                'temporary_effects' => $result['effects'],
                'immediate_heal' => $result['immediate_heal'],
                'immediate_temp' => $result['immediate_temp'],
                'immediate_shield' => $result['immediate_shield'],
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * @param  array{immediate_heal: int, immediate_temp: int, immediate_shield: int}  $result
     */
    private function consumeSummary(string $name, array $result): string
    {
        $parts = [];
        if ($result['immediate_heal'] > 0) {
            $parts[] = 'soin '.$result['immediate_heal'];
        }
        if ($result['immediate_temp'] > 0) {
            $parts[] = 'PV temporaires '.$result['immediate_temp'];
        }
        if ($result['immediate_shield'] > 0) {
            $parts[] = 'bouclier '.$result['immediate_shield'];
        }
        if ($parts === []) {
            return 'A consommé '.$name.'.';
        }

        return 'A consommé '.$name.' : '.implode(', ', $parts).'.';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function logCreatureAction(
        Request $request,
        Creature $creature,
        string $kind,
        string $summary,
        array $payload = [],
    ): void {
        app(CreatureActionLogService::class)->record(
            $creature,
            $request->user(),
            $kind,
            $summary,
            $payload,
        );
    }
}
