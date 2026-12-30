<?php

namespace App\Models\Entity;

use App\Models\CapabilityDegree;
use App\Models\Concerns\HasEntityImageMedia;
use App\Models\Concerns\HasLibraryVisibility;
use App\Models\Concerns\VisibleToViewer;
use App\Models\User;
use Database\Factories\CapabilityFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Collections\MediaCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string|null $effect
 * @property string $level
 * @property string $pa
 * @property bool $pa_from_wakfu_reserve PA pris dans la réserve de Wakfu (sinon PA du tour)
 * @property string $po
 * @property bool $po_editable
 * @property string $time_before_use_again
 * @property string $casting_time
 * @property string $duration
 * @property string $element
 * @property bool $is_magic
 * @property bool $ritual_available
 * @property bool $is_passive
 * @property string|null $powerful
 * @property string $state
 * @property int $read_level
 * @property int $write_level
 * @property string|null $image
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property int|null $created_by
 * @property-read User|null $createdBy
 * @property-read Collection<int, Creature> $creatures
 * @property-read int|null $creatures_count
 * @property-read Collection<int, Specialization> $specializations
 * @property-read int|null $specializations_count
 * @method static \Database\Factories\Entity\CapabilityFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereCastingTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereDuration($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereEffect($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereElement($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereImage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereIsMagic($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereReadLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability wherePa($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability wherePo($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability wherePoEditable($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability wherePowerful($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereRitualAvailable($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereTimeBeforeUseAgain($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereState($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereWriteLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability withTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability withoutTrashed()
 * @property-read MediaCollection<int, Media> $media
 * @property-read int|null $media_count
 * @property-read Collection<int, Breed> $breeds
 * @property-read int|null $breeds_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereIsPassive($value)
 * @property-read Collection<int, Condition> $conditions
 * @property-read int|null $conditions_count
 * @property-read Collection<int, CapabilityDegree> $degrees
 * @property-read int|null $degrees_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability visibleToUser(?\App\Models\User $user)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability wherePaFromWakfuReserve($value)
 * @property bool $is_public
 * @property-read Collection<int, \App\Models\Entity\Campaign> $campaigns
 * @property-read int|null $campaigns_count
 * @property-read Collection<int, \App\Models\EntityUserShare> $libraryShares
 * @property-read int|null $library_shares_count
 * @property-read Collection<int, \App\Models\Entity\Scenario> $scenarios
 * @property-read int|null $scenarios_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability privateLibrary()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability publicCatalog()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Capability whereIsPublic($value)
 * @mixin \Eloquent
 */
class Capability extends Model implements HasMedia
{
    /** @use HasFactory<CapabilityFactory> */
    use HasEntityImageMedia, HasFactory, HasLibraryVisibility, SoftDeletes, VisibleToViewer;

    public const STATE_RAW = 'raw';

    public const STATE_DRAFT = 'draft';

    public const STATE_AUTO = 'auto';

    public const STATE_PLAYABLE = 'playable';

    public const STATE_ARCHIVED = 'archived';

    /** Répertoire Media Library pour ce modèle. */
    public const MEDIA_PATH = 'images/entity/capabilities';

    /** Motif de nommage pour la collection images (placeholders: [name], [date], [id]). */
    public const MEDIA_FILE_PATTERN_IMAGES = 'image-[id]-[slug]';

    /** Référentiel éléments (0-29) — partagé avec Spell. */
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'effect',
        'level',
        'pa',
        'pa_from_wakfu_reserve',
        'po',
        'po_editable',
        'time_before_use_again',
        'casting_time',
        'duration',
        'element',
        'is_magic',
        'ritual_available',
        'is_passive',
        'powerful',
        'state',
        'read_level',
        'write_level',
        'image',
        'created_by',
        'is_public',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'element' => 'integer',
        'read_level' => 'integer',
        'write_level' => 'integer',
        'po_editable' => 'boolean',
        'pa_from_wakfu_reserve' => 'boolean',
        'is_magic' => 'boolean',
        'ritual_available' => 'boolean',
        'is_passive' => 'boolean',
        'is_public' => 'boolean',
    ];

    /**
     * Get the user that created the capability.
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Les spécialisations associées à cette capacité.
     */
    public function specializations()
    {
        return $this->belongsToMany(Specialization::class, 'capability_specialization');
    }

    /**
     * Les créatures associées à cette capacité.
     */
    public function creatures()
    {
        return $this->belongsToMany(Creature::class, 'capability_creature');
    }

    public function conditions()
    {
        return $this->belongsToMany(Condition::class, 'condition_capability')
            ->withTimestamps();
    }

    /**
     * Paliers de progression (hors base : la fiche elle-même est le palier 0).
     *
     * @return HasMany<CapabilityDegree, $this>
     */
    public function degrees(): HasMany
    {
        return $this->hasMany(CapabilityDegree::class)->orderBy('position');
    }

    /**
     * Classes (breeds) qui référencent cette capacité.
     */
    public function breeds()
    {
        return $this->belongsToMany(Breed::class, 'breed_capability', 'capability_id', 'breed_id')
            ->withTimestamps();
    }

    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class, 'capability_campaign');
    }

    public function scenarios()
    {
        return $this->belongsToMany(Scenario::class, 'capability_scenario');
    }
}
