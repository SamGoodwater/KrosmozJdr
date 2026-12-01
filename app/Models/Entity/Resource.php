<?php

namespace App\Models\Entity;

use App\Models\Concerns\HasEntityImageMedia;
use App\Models\Concerns\VisibleToViewer;
use App\Models\EffectUsage;
use App\Models\ObjectEffect;
use App\Models\Type\ResourceType;
use App\Models\User;
use App\Services\Seeder\Resource\ApplyPlayableResourceKamasPricing;
use Database\Factories\ResourceFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string|null $dofusdb_id
 * @property int|null $official_id
 * @property string $name
 * @property string|null $description
 * @property string|null $effect
 * @property string|null $bonus
 * @property string $level
 * @property string|null $price
 * @property string|null $weight
 * @property int $rarity
 * @property string $dofus_version
 * @property string $state
 * @property int $read_level
 * @property int $write_level
 * @property string|null $image
 * @property bool $auto_update
 * @property Carbon|null $deleted_at
 * @property int|null $resource_type_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $created_by
 * @property-read Collection<int, Consumable> $consumables
 * @property-read int|null $consumables_count
 * @property-read User|null $createdBy
 * @property-read Collection<int, Creature> $creatures
 * @property-read int|null $creatures_count
 * @property-read Collection<int, Item> $items
 * @property-read int|null $items_count
 * @property-read ResourceType|null $resourceType
 * @property-read Collection<int, Scenario> $scenarios
 * @property-read int|null $scenarios_count
 * @property-read Collection<int, Shop> $shops
 * @property-read int|null $shops_count
 * @method static \Database\Factories\Entity\ResourceFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereAutoUpdate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereEffect($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereDofusVersion($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereDofusdbId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereImage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereReadLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereOfficialId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereRarity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereResourceTypeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereState($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereWriteLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource withoutTrashed()
 * @property-read Collection<int, Campaign> $campaigns
 * @property-read int|null $campaigns_count
 * @property-read Collection<int, EffectUsage> $effectUsages
 * @property-read int|null $effect_usages_count
 * @property-read MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read Collection<int, ObjectEffect> $objectEffects
 * @property-read int|null $object_effects_count
 * @property-read Collection<int, resource> $recipeIngredients
 * @property-read int|null $recipe_ingredients_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource visibleToUser(?\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Resource whereBonus($value)
 * @mixin \Eloquent
 */
class Resource extends Model implements HasMedia
{
    /** @use HasFactory<ResourceFactory> */
    use HasEntityImageMedia, HasFactory, SoftDeletes, VisibleToViewer;

    public const STATE_RAW = 'raw';

    public const STATE_DRAFT = 'draft';

    public const STATE_AUTO = 'auto';

    public const STATE_PLAYABLE = 'playable';

    public const STATE_ARCHIVED = 'archived';

    /** Répertoire Media Library pour ce modèle. */
    public const MEDIA_PATH = 'images/entity/resources';

    /** Motif de nommage pour la collection images (placeholders: [name], [date], [id]). */
    public const MEDIA_FILE_PATTERN_IMAGES = 'image-[id]-[name]';

    const RARITY = [
        0 => 'Commun',
        1 => 'Peu commun',
        2 => 'Rare',
        3 => 'Très rare',
        4 => 'Légendaire',
        5 => 'Unique',
    ];

    public const RARITY_HELPER = 'Rareté, de Commun (0) à Unique (5).';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'dofusdb_id',
        'official_id',
        'name',
        'description',
        'effect',
        'bonus',
        'level',
        'price',
        'weight',
        'rarity',
        'dofus_version',
        'state',
        'read_level',
        'write_level',
        'image',
        'auto_update',
        'resource_type_id',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'official_id' => 'integer',
        'rarity' => 'integer',
        'read_level' => 'integer',
        'write_level' => 'integer',
        'auto_update' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Resource $resource): void {
            ApplyPlayableResourceKamasPricing::clampPriceOnResource($resource);
        });
    }

    /**
     * Get the user that created the resource.
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the type of the resource.
     */
    public function resourceType()
    {
        return $this->belongsTo(ResourceType::class, 'resource_type_id');
    }

    /**
     * Les consommables utilisant cette ressource.
     */
    public function consumables()
    {
        return $this->belongsToMany(Consumable::class, 'consumable_resource')->withPivot('quantity');
    }

    /**
     * Les créatures utilisant cette ressource.
     */
    public function creatures()
    {
        return $this->belongsToMany(Creature::class, 'creature_resource')->withPivot(['quantity', 'drop_rate']);
    }

    /**
     * Les objets utilisant cette ressource.
     */
    public function items()
    {
        return $this->belongsToMany(Item::class, 'item_resource')->withPivot('quantity');
    }

    /**
     * Recette de fabrication : ressources (ingrédients) nécessaires avec quantités.
     * Une ressource craftable est fabriquée à partir d'autres ressources.
     *
     * @return BelongsToMany<resource, resource>
     */
    public function recipeIngredients()
    {
        return $this->belongsToMany(
            Resource::class,
            'resource_recipe',
            'resource_id',
            'ingredient_resource_id'
        )->withPivot('quantity');
    }

    /**
     * Les scénarios associés à cette ressource.
     */
    public function scenarios()
    {
        return $this->belongsToMany(Scenario::class, 'resource_scenario');
    }

    /**
     * Les campagnes associées à cette ressource.
     */
    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class, 'resource_campaign');
    }

    /**
     * Les hotels de vente associées à cette ressource.
     */
    public function shops()
    {
        return $this->belongsToMany(Shop::class, 'resource_shop')->withPivot('quantity', 'price', 'comment');
    }

    /**
     * Usages d'effets unifiés (effect_usage) pour cette ressource.
     */
    public function effectUsages()
    {
        return $this->morphMany(EffectUsage::class, 'entity');
    }

    /**
     * Effets d’objet structurés (action + caractéristique ou monstre + valeur).
     */
    public function objectEffects()
    {
        return $this->morphMany(ObjectEffect::class, 'object_effectable');
    }
}
