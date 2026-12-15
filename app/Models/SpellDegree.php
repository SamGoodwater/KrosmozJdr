<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Entity\Spell;
use Database\Factories\SpellDegreeFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Degré d’effet : sort ou équipement (morph degreeable), propriétés de lancement, sous-effets.
 *
 * @property int $id
 * @property int|null $spell_id
 * @property string|null $degreeable_type
 * @property int|null $degreeable_id
 * @property int $position
 * @property int|null $required_level
 * @property bool $inherits_effects
 * @property string $properties_source
 * @property string|null $pa
 * @property bool|null $pa_from_wakfu_reserve
 * @property string|null $po_min
 * @property string|null $po_max
 * @property bool|null $po_editable
 * @property bool|null $sight_line
 * @property bool|null $cast_in_line
 * @property bool|null $cast_in_diagonal
 * @property string|null $area
 * @property bool|null $exclude_allies
 * @property bool|null $exclude_enemies
 * @property string|null $cast_per_turn
 * @property string|null $cast_per_target
 * @property string|null $number_between_two_cast
 * @property int|null $global_cooldown
 * @property int|null $max_stack
 * @property string|null $duration
 * @property bool|null $allows_reaction
 * @property string|null $casting_time
 * @property string|null $resolution_mode
 * @property string|null $attack_characteristic_key
 * @property string|null $save_characteristic_key
 * @property string|null $save_dc_formula
 * @property string|null $save_success_note
 * @property bool|null $spares_chosen_targets
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Spell|null $spell
 * @property-read Model|null $degreeable
 * @property-read Collection<int, SpellDegreeEffect> $effects
 * @property-read int|null $effects_count
 * @method static SpellDegreeFactory factory($count = null, $state = [])
 * @mixin \Eloquent
 */
class SpellDegree extends Model
{
    /** @use HasFactory<SpellDegreeFactory> */
    use HasFactory;

    protected $table = 'spell_degrees';

    /**
     * Clés de propriétés de lancement résolues avec repli sur le porteur.
     *
     * @var list<string>
     */
    public const PROPERTY_KEYS = [
        'pa',
        'pa_from_wakfu_reserve',
        'po_min',
        'po_max',
        'po_editable',
        'sight_line',
        'cast_in_line',
        'cast_in_diagonal',
        'area',
        'exclude_allies',
        'exclude_enemies',
        'cast_per_turn',
        'cast_per_target',
        'number_between_two_cast',
        'global_cooldown',
        'max_stack',
        'duration',
        'casting_time',
    ];

    /** Sources du bloc de propriétés de lancement. */
    public const PROPERTIES_SOURCE_OWN = 'own';

    public const PROPERTIES_SOURCE_PREVIOUS = 'previous';

    public const PROPERTIES_SOURCE_SPELL = 'spell';

    /** @var list<string> */
    public const PROPERTIES_SOURCES = [
        self::PROPERTIES_SOURCE_OWN,
        self::PROPERTIES_SOURCE_PREVIOUS,
        self::PROPERTIES_SOURCE_SPELL,
    ];

    protected $fillable = [
        'spell_id',
        'degreeable_type',
        'degreeable_id',
        'position',
        'required_level',
        'inherits_effects',
        'properties_source',
        'pa',
        'pa_from_wakfu_reserve',
        'po_min',
        'po_max',
        'po_editable',
        'sight_line',
        'cast_in_line',
        'cast_in_diagonal',
        'area',
        'exclude_allies',
        'exclude_enemies',
        'cast_per_turn',
        'cast_per_target',
        'number_between_two_cast',
        'global_cooldown',
        'max_stack',
        'duration',
        'allows_reaction',
        'casting_time',
        'resolution_mode',
        'attack_characteristic_key',
        'save_characteristic_key',
        'save_dc_formula',
        'save_success_note',
        'spares_chosen_targets',
    ];

    protected $casts = [
        'spell_id' => 'integer',
        'degreeable_id' => 'integer',
        'position' => 'integer',
        'required_level' => 'integer',
        'inherits_effects' => 'boolean',
        'properties_source' => 'string',
        'pa_from_wakfu_reserve' => 'boolean',
        'po_editable' => 'boolean',
        'sight_line' => 'boolean',
        'cast_in_line' => 'boolean',
        'cast_in_diagonal' => 'boolean',
        'exclude_allies' => 'boolean',
        'exclude_enemies' => 'boolean',
        'global_cooldown' => 'integer',
        'max_stack' => 'integer',
        'allows_reaction' => 'boolean',
        'spares_chosen_targets' => 'boolean',
    ];

    protected static function newFactory(): SpellDegreeFactory
    {
        return SpellDegreeFactory::new();
    }

    /**
     * Porteur du degré (Spell ou Item).
     *
     * @return MorphTo<Model, $this>
     */
    public function degreeable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * True si ce degré est rattaché au porteur (alias morphMap ou FQCN).
     */
    public function belongsToDegreeable(Model $owner): bool
    {
        if ((int) $this->degreeable_id !== (int) $owner->getKey()) {
            return false;
        }

        $type = (string) $this->degreeable_type;

        return $type === $owner->getMorphClass() || $type === $owner::class;
    }

    /**
     * @return BelongsTo<Spell, $this>
     */
    public function spell(): BelongsTo
    {
        return $this->belongsTo(Spell::class);
    }

    /**
     * Effets matérialisés sur ce degré (vides si inherits_effects).
     *
     * @return HasMany<SpellDegreeEffect, $this>
     */
    public function effects(): HasMany
    {
        return $this->hasMany(SpellDegreeEffect::class)->orderBy('order');
    }
}
