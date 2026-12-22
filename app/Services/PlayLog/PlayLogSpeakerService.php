<?php

declare(strict_types=1);

namespace App\Services\PlayLog;

use App\Models\Entity\Creature;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Scenario;
use App\Models\ScenarioCreatureUser;
use App\Models\User;
use App\Support\BreedImagePaths;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Locuteurs et attributions du journal de table.
 *
 * @example $speakers->speakersFor($user, 3)
 */
final class PlayLogSpeakerService
{
    /**
     * Membres du scénario : créateur + pivot `scenario_user`.
     *
     * @return list<array{id: int, name: string}>
     *
     * @example $this->members($scenario)
     */
    public function members(Scenario $scenario): array
    {
        $ids = [(int) $scenario->created_by];
        foreach ($scenario->users()->pluck('users.id') as $id) {
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique(array_filter($ids, fn (int $id): bool => $id > 0)));

        return User::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $user): array => [
                'id' => (int) $user->id,
                'name' => (string) $user->name,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<int>
     */
    public function memberIds(Scenario $scenario): array
    {
        return array_map(fn (array $row): int => $row['id'], $this->members($scenario));
    }

    public function isMember(User $user, Scenario $scenario): bool
    {
        if ((int) $scenario->created_by === (int) $user->id) {
            return true;
        }

        return $scenario->users()->where('users.id', $user->id)->exists();
    }

    /**
     * Locuteurs disponibles pour « Publier en tant que ».
     *
     * @return list<array<string, mixed>>
     *
     * @example $this->speakersFor($user, 3)
     */
    public function speakersFor(User $user, ?int $scenarioId): array
    {
        $speakers = [[
            'key' => 'self',
            'creature_id' => null,
            'entity_id' => null,
            'kind' => 'user',
            'name' => (string) $user->name,
            'creature_name' => (string) $user->name,
            'image' => $user->avatarPath(),
        ]];

        if ($scenarioId === null) {
            return $speakers;
        }

        $scenario = Scenario::query()->find($scenarioId);
        if ($scenario === null) {
            return $speakers;
        }

        foreach ($this->linkedCreatures($scenario) as $row) {
            if ($user->isGameMaster() || $this->assignedUserId($scenarioId, $row['creature_id']) === (int) $user->id) {
                $speakers[] = $row;
            }
        }

        return $speakers;
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function assertCanSpeakAs(User $user, ?int $scenarioId, ?int $creatureId): void
    {
        if ($creatureId === null) {
            return;
        }
        if ($scenarioId === null) {
            throw ValidationException::withMessages([
                'speaker_creature_id' => 'L’incarnation demande un scénario actif.',
            ]);
        }
        if (! $this->creatureLinkedToScenario($scenarioId, $creatureId)) {
            throw new AuthorizationException('Cette créature n’est pas liée au scénario.');
        }
        if ($user->isGameMaster()) {
            return;
        }
        if ($this->assignedUserId($scenarioId, $creatureId) !== (int) $user->id) {
            throw new AuthorizationException('Cette créature ne vous est pas attribuée.');
        }
    }

    public function creatureLinkedToScenario(int $scenarioId, int $creatureId): bool
    {
        $npc = Npc::query()->where('creature_id', $creatureId)->first();
        if ($npc !== null && $npc->scenarios()->where('scenarios.id', $scenarioId)->exists()) {
            return true;
        }
        $monster = Monster::query()->where('creature_id', $creatureId)->first();

        return $monster !== null && $monster->scenarios()->where('scenarios.id', $scenarioId)->exists();
    }

    public function assignedUserId(int $scenarioId, int $creatureId): ?int
    {
        $row = ScenarioCreatureUser::query()
            ->where('scenario_id', $scenarioId)
            ->where('creature_id', $creatureId)
            ->first();

        return $row !== null ? (int) $row->user_id : null;
    }

    /**
     * @return array{
     *     scenario_id: int,
     *     creature_id: int,
     *     linked: bool,
     *     assigned_user_id: int|null,
     *     assigned_name: string|null,
     *     can_assign_self: bool,
     *     can_assign_others: bool,
     *     can_unassign: bool,
     *     members: list<array{id: int, name: string}>
     * }
     *
     * @example $this->assignmentContext($user, 3, 12)
     */
    public function assignmentContext(User $user, int $scenarioId, int $creatureId): array
    {
        $scenario = Scenario::query()->find($scenarioId);
        $linked = $scenario !== null && $this->creatureLinkedToScenario($scenarioId, $creatureId);
        $member = $scenario !== null && ($user->isAdmin() || $this->isMember($user, $scenario));
        $assignedId = $linked ? $this->assignedUserId($scenarioId, $creatureId) : null;
        $assignedName = null;
        if ($assignedId !== null) {
            $assignedName = (string) (User::query()->whereKey($assignedId)->value('name') ?? '');
        }
        $canAssignSelf = $linked && $member && $user->role >= User::ROLE_PLAYER && $assignedId === null;
        $canAssignOthers = $linked && $member && $user->isGameMaster();
        $canUnassign = $linked && $member && $assignedId !== null
            && ($user->isGameMaster() || $assignedId === (int) $user->id);

        return [
            'scenario_id' => $scenarioId,
            'creature_id' => $creatureId,
            'linked' => $linked,
            'assigned_user_id' => $assignedId,
            'assigned_name' => $assignedName !== '' ? $assignedName : null,
            'can_assign_self' => $canAssignSelf,
            'can_assign_others' => $canAssignOthers,
            'can_unassign' => $canUnassign,
            'members' => $canAssignOthers && $scenario !== null ? $this->members($scenario) : [],
        ];
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function assign(User $actor, int $scenarioId, int $creatureId, ?int $targetUserId): ScenarioCreatureUser
    {
        $scenario = Scenario::query()->find($scenarioId);
        if ($scenario === null) {
            throw ValidationException::withMessages(['scenario_id' => 'Scénario introuvable.']);
        }
        if (! $actor->isAdmin() && ! $this->isMember($actor, $scenario)) {
            throw new AuthorizationException('Scénario inaccessible.');
        }
        if (! $this->creatureLinkedToScenario($scenarioId, $creatureId)) {
            throw ValidationException::withMessages(['creature_id' => 'Créature non liée au scénario.']);
        }

        $targetId = $targetUserId ?? (int) $actor->id;
        $target = User::query()->find($targetId);
        if ($target === null) {
            throw ValidationException::withMessages(['user_id' => 'Joueur introuvable.']);
        }

        if ($targetId === (int) $actor->id) {
            if ($actor->role < User::ROLE_PLAYER) {
                throw new AuthorizationException('Attribution réservée aux joueurs.');
            }
        } elseif (! $actor->isGameMaster()) {
            throw new AuthorizationException('Seul un meneur attribue une créature à un autre joueur.');
        }

        if (! $target->isAdmin() && ! $this->isMember($target, $scenario) && (int) $scenario->created_by !== $targetId) {
            throw ValidationException::withMessages(['user_id' => 'Ce compte n’est pas membre du scénario.']);
        }

        $existing = $this->assignedUserId($scenarioId, $creatureId);
        if ($existing !== null && $existing !== $targetId && ! $actor->isGameMaster()) {
            throw new AuthorizationException('Cette créature est déjà attribuée.');
        }

        return ScenarioCreatureUser::query()->updateOrCreate(
            [
                'scenario_id' => $scenarioId,
                'creature_id' => $creatureId,
            ],
            ['user_id' => $targetId],
        );
    }

    /**
     * @throws AuthorizationException
     */
    public function unassign(User $actor, int $scenarioId, int $creatureId): void
    {
        $scenario = Scenario::query()->find($scenarioId);
        if ($scenario === null) {
            throw new AuthorizationException('Scénario inaccessible.');
        }
        if (! $actor->isAdmin() && ! $this->isMember($actor, $scenario)) {
            throw new AuthorizationException('Scénario inaccessible.');
        }

        $assignedId = $this->assignedUserId($scenarioId, $creatureId);
        if ($assignedId === null) {
            return;
        }
        if (! $actor->isGameMaster() && $assignedId !== (int) $actor->id) {
            throw new AuthorizationException('Retrait d’attribution refusé.');
        }
        if ($actor->role < User::ROLE_PLAYER) {
            throw new AuthorizationException('Attribution réservée aux joueurs.');
        }

        ScenarioCreatureUser::query()
            ->where('scenario_id', $scenarioId)
            ->where('creature_id', $creatureId)
            ->delete();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function serializeSpeaker(?Creature $creature): ?array
    {
        if ($creature === null) {
            return null;
        }

        $creature->loadMissing(['npc.breed', 'monster']);
        $npc = $creature->npc;
        $monster = $creature->monster;
        $kind = $npc !== null ? 'npc' : ($monster !== null ? 'monster' : 'creature');
        $entityId = $npc !== null ? (int) $npc->id : ($monster !== null ? (int) $monster->id : null);
        $image = $this->creatureImage($creature);

        return [
            'creature_id' => (int) $creature->id,
            'entity_id' => $entityId,
            'kind' => $kind,
            'name' => (string) $creature->name,
            'creature_name' => (string) $creature->name,
            'image' => $image,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function linkedCreatures(Scenario $scenario): array
    {
        $rows = [];
        $npcs = $scenario->npcs()->with('creature.npc.breed', 'creature.monster')->get();
        foreach ($npcs as $npc) {
            $payload = $this->serializeSpeaker($npc->creature);
            if ($payload !== null) {
                $payload['key'] = 'npc-'.$npc->id;
                $payload['entity_id'] = (int) $npc->id;
                $payload['kind'] = 'npc';
                $rows[] = $payload;
            }
        }
        $monsters = $scenario->monsters()->with('creature.npc', 'creature.monster')->get();
        foreach ($monsters as $monster) {
            $payload = $this->serializeSpeaker($monster->creature);
            if ($payload !== null) {
                $payload['key'] = 'monster-'.$monster->id;
                $payload['entity_id'] = (int) $monster->id;
                $payload['kind'] = 'monster';
                $rows[] = $payload;
            }
        }

        usort($rows, fn (array $a, array $b): int => strcasecmp((string) $a['name'], (string) $b['name']));

        return $rows;
    }

    private function creatureImage(Creature $creature): ?string
    {
        $media = $creature->getFirstMediaUrl('images');
        if (is_string($media) && $media !== '') {
            return $media;
        }
        $image = $creature->image;
        if (is_string($image) && $image !== '') {
            return $image;
        }

        $breed = $creature->npc?->breed;
        if ($breed === null) {
            return null;
        }

        foreach (['logo_male', 'logo_female', 'symbol_full', 'icon', 'image'] as $column) {
            $value = $breed->{$column} ?? null;
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        $slug = BreedImagePaths::slugFor($breed);
        if ($slug === null || $slug === '') {
            return null;
        }
        $paths = BreedImagePaths::columnValuesForSlug($slug);
        foreach (['logo_male', 'logo_female', 'symbol_full', 'icon', 'image'] as $column) {
            $value = $paths[$column] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }
}
