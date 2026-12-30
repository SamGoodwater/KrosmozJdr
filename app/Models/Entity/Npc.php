<?php

namespace App\Models\Entity;

use App\Models\Concerns\HasLibraryVisibility;
use App\Models\Concerns\VisibleToViewer;
use App\Models\Pivots\NpcSpellPivot;
use App\Support\Npc\Career\NpcCareer;
use App\Support\Npc\NpcRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $creature_id
 * @property string|null $official_id
 * @property bool $auto_update
 * @property string|null $story
 * @property string|null $temperament
 * @property string|null $age
 * @property string|null $size
 * @property string|null $weight
 * @property string|null $npc_role
 * @property array<int, string>|null $stat_overrides
 * @property int|null $breed_id
 * @property int|null $specialization_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, Campaign> $campaigns
 * @property-read int|null $campaigns_count
 * @property-read Breed|null $breed
 * @property-read Creature|null $creature
 * @property-read Collection<int, Panoply> $panoplies
 * @property-read int|null $panoplies_count
 * @property-read Collection<int, Language> $languages
 * @property-read int|null $languages_count
 * @property-read Collection<int, Scenario> $scenarios
 * @property-read int|null $scenarios_count
 * @property-read Shop|null $shop
 * @property-read Specialization|null $specialization
 * @property-read Collection<int, Spell> $spells
 * @property-read int|null $spells_count
 * @method static \Database\Factories\Entity\NpcFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereAge($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereBreedId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereCreatureId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereHistorical($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereSize($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereSpecializationId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereStory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereUpdatedAt($value)
 * @property string $state
 * @property int $read_level
 * @property int $write_level
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereReadLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereState($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereWriteLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc withoutTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc visibleToUser(?\App\Models\User $user)
 * @property int|null $created_by
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereAutoUpdate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereNpcRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereOfficialId($value)
 * @property array<array-key, mixed>|null $career
 * @property array<string, int>|null $sheet_mastery
 * @property-read NpcSpellPivot|null $pivot
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereCareer($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereStatOverrides($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereTemperament($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereWeight($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereSheetMastery($value)
 * @property bool $is_public
 * @property-read Collection<int, \App\Models\EntityUserShare> $libraryShares
 * @property-read int|null $library_shares_count
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc privateLibrary()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc publicCatalog()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Npc whereIsPublic($value)
 * @mixin \Eloquent
 */
class Npc extends Model
{
    /** @use HasFactory<\\Database\\Factories\\NpcFactory> */
    use HasFactory, HasLibraryVisibility, VisibleToViewer;

    use SoftDeletes;

    public const STATE_RAW = 'raw';

    public const STATE_DRAFT = 'draft';

    public const STATE_AUTO = 'auto';

    public const STATE_PLAYABLE = 'playable';

    public const STATE_ARCHIVED = 'archived';

    public const ROLES = NpcRole::LABELS;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'creature_id',
        'official_id',
        'auto_update',
        'story',
        'temperament',
        'age',
        'size',
        'weight',
        'npc_role',
        'breed_id',
        'specialization_id',
        'career',
        'stat_overrides',
        'sheet_mastery',
        'state',
        'read_level',
        'write_level',
        'is_public',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'auto_update' => 'boolean',
        'read_level' => 'integer',
        'write_level' => 'integer',
        'is_public' => 'boolean',
        'career' => 'array',
        'stat_overrides' => 'array',
        'sheet_mastery' => 'array',
    ];

    /**
     * Style choisi au niveau 3, ou null tant qu’il n’est pas posé.
     */
    public function careerStyle(): ?string
    {
        return NpcCareer::fromArray(is_array($this->career) ? $this->career : null)->style();
    }

    /**
     * Get the creature associated with the NPC.
     */
    public function creature()
    {
        return $this->belongsTo(Creature::class, 'creature_id');
    }

    /**
     * Les panoplies associées à ce PNJ.
     */
    public function panoplies()
    {
        return $this->belongsToMany(Panoply::class, 'npc_panoply');
    }

    /**
     * Get the breed (affichée « Classe ») associated with the NPC.
     */
    public function breed()
    {
        return $this->belongsTo(Breed::class, 'breed_id');
    }

    /**
     * Grimoire de classe : une variante choisie par emplacement (niv. + slot).
     *
     * @return BelongsToMany<Spell, $this, NpcSpellPivot>
     */
    public function spells(): BelongsToMany
    {
        return $this->belongsToMany(Spell::class, 'npc_spell', 'npc_id', 'spell_id')
            ->using(NpcSpellPivot::class)
            ->withPivot(['character_level', 'slot_index']);
    }

    /**
     * Langues parlées par le PNJ.
     */
    public function languages()
    {
        return $this->belongsToMany(Language::class, 'npc_language')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    /**
     * Get the specialization associated with the NPC.
     */
    public function specialization()
    {
        return $this->belongsTo(Specialization::class, 'specialization_id');
    }

    /**
     * Les scénarios associés à ce PNJ.
     */
    public function scenarios()
    {
        return $this->belongsToMany(Scenario::class, 'npc_scenario');
    }

    /**
     * Les campagnes associées à ce PNJ.
     */
    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class, 'npc_campaign');
    }

    /**
     * La hotel de vente associée à ce PNJ.
     */
    public function shop()
    {
        return $this->hasOne(Shop::class, 'npc_id');
    }
}
