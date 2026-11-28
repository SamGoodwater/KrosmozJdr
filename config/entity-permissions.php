<?php

/**
 * Registry des permissions par entité.
 *
 * @description
 * Mappe les `entityType` utilisés côté frontend (ex: 'items', 'resources', 'resource-types')
 * vers les classes Eloquent correspondantes. Ce fichier sert de source de vérité
 * pour exposer au front des permissions globales (create/updateAny/deleteAny/viewAny...).
 *
 * NB: Les permissions "par instance" restent exposées via les API Resources (champ `can`).
 */

use App\Models\Entity\Aptitude;
use App\Models\Entity\Breed;
use App\Models\Entity\Campaign;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use App\Models\Entity\Consumable;
use App\Models\Entity\Creature;
use App\Models\Entity\CreatureTrait;
use App\Models\Entity\Item;
use App\Models\Entity\Language;
use App\Models\Entity\Monster;
use App\Models\Entity\Npc;
use App\Models\Entity\Panoply;
use App\Models\Entity\Resource;
use App\Models\Entity\Scenario;
use App\Models\Entity\Shop;
use App\Models\Entity\Specialization;
use App\Models\Entity\Spell;
use App\Models\Page;
use App\Models\Type\ConsumableType;
use App\Models\Type\ItemType;
use App\Models\Type\MonsterRace;
use App\Models\Type\ResourceType;
use App\Models\Type\SpellType;
use App\Models\User;

return [
    /**
     * Entités "core" (EntityTable entity-type)
     */
    'conditions' => Condition::class,
    'campaigns' => Campaign::class,
    'aptitudes' => Aptitude::class,
    'capabilities' => Capability::class,
    'breeds' => Breed::class,
    'consumables' => Consumable::class,
    'creatures' => Creature::class,
    'creature-traits' => CreatureTrait::class,
    'items' => Item::class,
    'languages' => Language::class,
    'monsters' => Monster::class,
    'npcs' => Npc::class,
    'panoplies' => Panoply::class,
    'resources' => Resource::class,
    'scenarios' => Scenario::class,
    'shops' => Shop::class,
    'spells' => Spell::class,
    'specializations' => Specialization::class,

    /**
     * Types
     */
    'item-types' => ItemType::class,
    'consumable-types' => ConsumableType::class,
    'spell-types' => SpellType::class,
    'monster-races' => MonsterRace::class,
    'resource-types' => ResourceType::class,

    /**
     * Admin / contenu
     */
    'users' => User::class,
    'pages' => Page::class,
];
