<?php

namespace App\Models\Entity;

use App\Models\Concerns\HasEntityImageMedia;
use App\Models\Concerns\HasKamasPrice;
use App\Models\Concerns\HasLibraryVisibility;
use App\Models\Concerns\VisibleToViewer;
use App\Models\EffectUsage;
use App\Models\ObjectEffect;
use App\Models\SpellDegree;
use App\Models\Type\ConsumableType;
use App\Models\User;
use App\Services\Characteristic\Pricing\EntityPriceRecalculator;
use Database\Factories\ConsumableFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string|null $official_id
 * @property string|null $dofusdb_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string $name
 * @property string|null $description
 * @property string|null $effect
 * @property string|null $bonus
 * @property array<array-key, mixed>|null $bonus_entries
 * @property string|null $level
 * @property string|null $po_min Portée min (cases) — accès / usage du consommable
 * @property string|null $po_max Portée max (cases)
 * @property string|null $area Zone d’usage (notation sorts ; défaut unique/`point`)
 * @property string|null $duration Durée d’accès / d’effet du consommable (texte libre)
 * @property string|null $casting_time Délai avant application (texte libre)
 * @property string|null $recipe
 * @property int|null $price_calculated
 * @property int|null $price_custom
 * @property string|null $price_formula
 * @property bool $price_total_forced
 * @property bool $price_include_bonus
 * @property bool $price_include_resources
 * @property string|null $price Total kamas affiché (entier, synchronisé depuis calculé + personnalisé)
 * @property int $rarity
 * @property string $state
 * @property int $read_level
 * @property int $write_level
 * @property string $dofus_version
 * @property string|null $image
 * @property bool $auto_update
 * @property Carbon|null $deleted_at
 * @property int|null $consumable_type_id
 * @property int|null $created_by
 * @property-read Collection<int, Campaign> $campaigns
 * @property-read int|null $campaigns_count
 * @property-read ConsumableType|null $consumableType
 * @property-read User|null $createdBy
 * @property-read Collection<int, Creature> $creatures
 * @property-read int|null $creatures_count
 * @property-read Collection<int, resource> $resources
 * @property-read int|null $resources_count
 * @property-read Collection<int, Scenario> $scenarios
 * @property-read int|null $scenarios_count
 * @property-read Collection<int, Shop> $shops
 * @property-read int|null $shops_count
 * @method static \Database\Factories\Entity\ConsumableFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereAutoUpdate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereConsumableTypeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereDofusVersion($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereDofusdbId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereEffect($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereImage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereReadLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereOfficialId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePrice($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereRarity($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereRecipe($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereState($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereWriteLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable withoutTrashed()
 * @property-read Collection<int, EffectUsage> $effectUsages
 * @property-read int|null $effect_usages_count
 * @property-read MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read Collection<int, ObjectEffect> $objectEffects
 * @property-read int|null $object_effects_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable visibleToUser(?\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePriceCalculated($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePriceCustom($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereBonus($value)
 * @property-read Collection<int, SpellDegree> $degrees
 * @property-read int|null $degrees_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereArea($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereBonusEntries($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereCastingTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereDuration($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePoMax($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePoMin($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePriceFormula($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePriceIncludeBonus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePriceIncludeResources($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable wherePriceTotalForced($value)
 * @property bool $is_public
 * @property-read Collection<int, \App\Models\EntityUserShare> $libraryShares
 * @property-read int|null $library_shares_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable privateLibrary()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable publicCatalog()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Consumable whereIsPublic($value)
 * @mixin \Eloquent
 */
class Consumable extends Model implements HasMedia
{
    /** @use HasFactory<ConsumableFactory> */
    use HasEntityImageMedia, HasFactory, HasKamasPrice, HasLibraryVisibility, SoftDeletes, VisibleToViewer;

    public const STATE_RAW = 'raw';

    public const STATE_DRAFT = 'draft';

    public const STATE_AUTO = 'auto';

    public const STATE_PLAYABLE = 'playable';

    public const STATE_ARCHIVED = 'archived';

    /** Répertoire Media Library pour ce modèle. */
    public const MEDIA_PATH = 'images/entity/consumables';

    /** Motif de nommage pour la collection images (placeholders: [name], [date], [id]). */
    public const MEDIA_FILE_PATTERN_IMAGES = 'image-[id]-[name]';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'official_id',
        'dofusdb_id',
        'name',
        'description',
        'effect',
        'bonus',
        'bonus_entries',
        'level',
        'po_min',
        'po_max',
        'area',
        'duration',
        'casting_time',
        'recipe',
        'price_calculated',
        'price_custom',
        'price_formula',
        'price_total_forced',
        'price_include_bonus',
        'price_include_resources',
        'rarity',
        'state',
        'read_level',
        'write_level',
        'dofus_version',
        'image',
        'auto_update',
        'consumable_type_id',
        'created_by',
        'is_public',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'price_include_bonus' => false,
        'price_include_resources' => true,
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'bonus_entries' => 'array',
        'price_calculated' => 'integer',
        'price_custom' => 'integer',
        'price_total_forced' => 'boolean',
        'price_include_bonus' => 'boolean',
        'price_include_resources' => 'boolean',
        'rarity' => 'integer',
        'read_level' => 'integer',
        'write_level' => 'integer',
        'auto_update' => 'boolean',
        'is_public' => 'boolean',
    ];

    /**
     * Get the user that created the consumable.
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the type of the consumable.
     */
    public function consumableType()
    {
        return $this->belongsTo(ConsumableType::class, 'consumable_type_id');
    }

    /**
     * Les ressources nécessaires à ce consommable.
     */
    public function resources()
    {
        return $this->belongsToMany(Resource::class, 'consumable_resource')->withPivot('quantity');
    }

    /**
     * Somme qty × prix unitaire des ressources de craft (live).
     */
    public function resourcesPriceKamas(): int
    {
        return app(EntityPriceRecalculator::class)
            ->computeConsumable($this);
    }

    /**
     * Les créatures associées à ce consommable.
     */
    public function creatures()
    {
        return $this->belongsToMany(Creature::class, 'consumable_creature')->withPivot('quantity');
    }

    /**
     * Les scénarios associés à ce consommable.
     */
    public function scenarios()
    {
        return $this->belongsToMany(Scenario::class, 'consumable_scenario');
    }

    /**
     * Les campagnes associées à ce consommable.
     */
    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class, 'consumable_campaign');
    }

    /**
     * Les hotels de vente associées à ce consommable.
     */
    public function shops()
    {
        return $this->belongsToMany(Shop::class, 'consumable_shop')->withPivot('quantity', 'price', 'comment');
    }

    /**
     * Degrés d’effet natifs (durée, portée, zone — même table que sorts / équipements).
     *
     * @return MorphMany<SpellDegree, $this>
     */
    public function degrees()
    {
        return $this->morphMany(SpellDegree::class, 'degreeable')->orderBy('position');
    }

    /**
     * Usages d'effets unifiés (effect_usage) pour ce consommable.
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
