<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Models\Entity\Creature;
use App\Models\Entity\Item;
use App\Models\Entity\Npc;
use App\Models\User;
use App\Services\Creature\CreatureEquipmentKit;
use App\Services\Creature\CreatureKitSnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Mutations d’inventaire d’équipement (posséder, porter, retirer, supprimer).
 *
 * Chaque pièce touchée doit être `view` pour l’utilisateur : on n’ajoute
 * ni ne révèle un objet que la fiche lecture masquerait. Un `sync()` de
 * consommables / ressources réinjecte les lignes invisibles, sinon le
 * paperdoll (ids visibles seulement) les détacherait.
 */
trait MutatesCreatureEquipmentKit
{
    /**
     * Ajoute une ou plusieurs pièces à l’inventaire ; les porte si l’emplacement est libre.
     *
     * @example
     * POST /entities/npcs/38/items  `{ "item_ids": [12, 15], "equip": true }`
     */
    protected function possessCreatureItem(
        Request $request,
        ?Creature $creature,
        CreatureEquipmentKit $kit,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'items', 'Aucune créature associée.');
        }

        $validated = $request->validate([
            'item_id' => ['required_without:item_ids', 'integer', 'exists:items,id'],
            'item_ids' => ['sometimes', 'array', 'min:1', 'max:40'],
            'item_ids.*' => ['integer', 'exists:items,id'],
            'equip' => ['sometimes', 'boolean'],
            'slot_index' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:5'],
        ]);

        $ids = [];
        if (isset($validated['item_ids']) && is_array($validated['item_ids'])) {
            $ids = array_values(array_unique(array_map('intval', $validated['item_ids'])));
        } elseif (isset($validated['item_id'])) {
            $ids = [(int) $validated['item_id']];
        }

        $shouldEquip = array_key_exists('equip', $validated)
            ? (bool) $validated['equip']
            : true;
        $slotIndex = array_key_exists('slot_index', $validated) ? $validated['slot_index'] : null;

        foreach ($ids as $itemId) {
            $item = Item::query()->with('itemType')->findOrFail($itemId);
            $this->authorize('view', $item);
            $kit->possess($creature, $item);

            if (! $shouldEquip) {
                continue;
            }

            try {
                $kit->equip($creature, $item, count($ids) === 1 ? $slotIndex : null);
            } catch (ValidationException $exception) {
                $message = (string) ($exception->errors()['items'][0] ?? '');
                $keepPossessed = str_contains($message, 'deux anneaux')
                    || str_contains($message, 'six emplacements Dofus')
                    || str_contains($message, 'pas un équipement portable');
                if (! $keepPossessed) {
                    throw $exception;
                }
            }
        }

        $this->syncNpcKitPanoplies($npc, $kit);

        $message = count($ids) === 1
            ? 'Pièce ajoutée à l’inventaire.'
            : 'Pièces ajoutées à l’inventaire.';

        return $this->kitMutationResponse($request, $creature, $npc, $message);
    }

    /**
     * Porte une pièce déjà possédée (ou l’ajoute puis la porte).
     */
    protected function equipCreatureItem(
        Request $request,
        ?Creature $creature,
        Item $item,
        CreatureEquipmentKit $kit,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'items', 'Aucune créature associée.');
        }

        $validated = $request->validate([
            'slot_index' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:5'],
        ]);

        $this->authorize('view', $item);
        $item->loadMissing('itemType');
        $kit->equip(
            $creature,
            $item,
            array_key_exists('slot_index', $validated) ? $validated['slot_index'] : null,
        );
        $this->syncNpcKitPanoplies($npc, $kit);

        return $this->kitMutationResponse($request, $creature, $npc, 'Pièce équipée.');
    }

    /**
     * Retire la pièce de l’emplacement ; elle reste dans l’inventaire.
     */
    protected function unequipCreatureItem(
        Request $request,
        ?Creature $creature,
        Item $item,
        CreatureEquipmentKit $kit,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'items', 'Aucune créature associée.');
        }

        $this->authorize('view', $item);
        $kit->unequip($creature, $item);
        $this->syncNpcKitPanoplies($npc, $kit);

        return $this->kitMutationResponse($request, $creature, $npc, 'Pièce déséquipée.');
    }

    /**
     * Met à jour la quantité d’une pièce possédée.
     *
     * @example
     * PATCH /entities/npcs/38/items/12/quantity  `{ "quantity": 3 }`
     */
    protected function updateCreatureItemQuantity(
        Request $request,
        ?Creature $creature,
        Item $item,
        CreatureEquipmentKit $kit,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'items', 'Aucune créature associée.');
        }

        $this->authorize('view', $item);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        $kit->setQuantity($creature, $item, (int) $validated['quantity']);

        return $this->kitMutationResponse($request, $creature, $npc, 'Quantité mise à jour.');
    }

    /**
     * Retire la pièce de l’inventaire.
     */
    protected function removeCreatureItem(
        Request $request,
        ?Creature $creature,
        Item $item,
        CreatureEquipmentKit $kit,
        ?Npc $npc = null,
    ): RedirectResponse|JsonResponse {
        if ($creature === null) {
            return $this->kitMissingCreature($request, 'items', 'Aucune créature associée.');
        }

        $this->authorize('view', $item);
        $kit->remove($creature, $item);
        $this->syncNpcKitPanoplies($npc, $kit);

        return $this->kitMutationResponse($request, $creature, $npc, 'Pièce retirée de l’inventaire.');
    }

    /**
     * Réponse JSON du kit, ou redirection Inertia selon `Accept`.
     *
     * @param  Request  $request  Requête d’origine (`wantsJson` pour axios)
     * @param  Creature|null  $creature  Créature mise à jour
     * @param  Npc|null  $npc  PNJ pour les panoplies
     * @param  string  $message  Message de succès
     *
     * @example
     * return $this->kitMutationResponse($request, $npc->creature, $npc, 'Pièce équipée.');
     */
    protected function kitMutationResponse(
        Request $request,
        ?Creature $creature,
        ?Npc $npc,
        string $message,
    ): RedirectResponse|JsonResponse {
        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                ...app(CreatureKitSnapshot::class)->payload($creature, $npc, $request->user()),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Erreur « pas de créature » en JSON ou en redirection.
     *
     * @example
     * return $this->kitMissingCreature($request, 'items', 'Aucune créature associée.');
     */
    protected function kitMissingCreature(
        Request $request,
        string $errorKey,
        string $message,
    ): RedirectResponse|JsonResponse {
        if ($request->wantsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => [$errorKey => [$message]],
            ], 422);
        }

        return redirect()->back()->withErrors([$errorKey => $message]);
    }

    /**
     * Réinjecte les lignes du pivot que le visiteur ne voit pas.
     *
     * Le paperdoll Full n’envoie que les ids `visibleToUser`. Sans cette
     * fusion, `sync()` détacherait une potion `read_level` admin quand un
     * MJ change la quantité du pain. Les ids du payload invisibles sont
     * ignorés : on n’ajoute pas une fiche masquée.
     *
     * @param  object  $relation  BelongsToMany consumables ou resources
     * @param  array<int, array<string, mixed>>  $sync  Payload déjà validé
     * @param  User  $viewer  Visiteur de la mutation
     * @return array<int, array<string, mixed>>
     *
     * @example
     * $sync = $this->syncPayloadPreservingHidden($creature->consumables(), $sync, $request->user());
     */
    protected function syncPayloadPreservingHidden(object $relation, array $sync, ?User $viewer): array
    {
        $related = $relation->getRelated();
        $keyName = $related->getKeyName();

        $incomingIds = array_map('intval', array_keys($sync));
        if ($incomingIds !== []) {
            $visibleIncoming = $related->newQuery()
                ->whereIn($keyName, $incomingIds)
                ->visibleToUser($viewer)
                ->pluck($keyName)
                ->map(fn ($id) => (int) $id)
                ->all();
            $sync = array_intersect_key($sync, array_flip($visibleIncoming));
        }

        $current = $relation->get();
        if ($current->isEmpty()) {
            return $sync;
        }

        $visibleAttached = $related->newQuery()
            ->whereIn($keyName, $current->modelKeys())
            ->visibleToUser($viewer)
            ->pluck($keyName)
            ->map(fn ($id) => (int) $id)
            ->all();
        $visibleLookup = array_fill_keys($visibleAttached, 1);

        foreach ($current as $row) {
            $id = (int) $row->getKey();
            if (isset($visibleLookup[$id])) {
                continue;
            }
            $sync[$id] = $this->hiddenKitPivotAttributes($row);
        }

        return $sync;
    }

    /**
     * Pivot d’une ligne masquée, pour la réécrire à l’identique.
     *
     * @param  object  $row  Consommable ou ressource déjà liée
     * @return array<string, mixed>
     */
    private function hiddenKitPivotAttributes(object $row): array
    {
        $pivot = $row->pivot;
        $quantity = (int) ($pivot->quantity ?? 1);
        $attributes = ['quantity' => max(1, $quantity)];
        $raw = $pivot->getAttributes();
        if (array_key_exists('drop_rate', $raw)) {
            $attributes['drop_rate'] = $pivot->drop_rate;
        }

        return $attributes;
    }

    private function syncNpcKitPanoplies(?Npc $npc, CreatureEquipmentKit $kit): void
    {
        if ($npc !== null) {
            $kit->syncNpcPanoplies($npc);
        }
    }
}
