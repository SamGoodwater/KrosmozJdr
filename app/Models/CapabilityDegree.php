<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\NullableBoolean;
use App\Models\Entity\Capability;
use App\Models\Entity\Condition;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Palier d’une capacité : niveau requis et surcharges (null = hérite du palier précédent).
 *
 * @property int $id
 * @property int $capability_id
 * @property int $position
 * @property int $required_level
 * @property string|null $pa
 * @property bool|null $pa_from_wakfu_reserve
 * @property string|null $po
 * @property bool|null $po_editable
 * @property string|null $time_before_use_again
 * @property string|null $casting_time
 * @property string|null $duration
 * @property bool|null $ritual_available
 * @property string|null $powerful
 * @property string|null $effect
 * @property string|null $note
 * @property bool $inherits_conditions
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Capability $capability
 * @property-read Collection<int, Condition> $conditions
 * @property-read int|null $conditions_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereCapabilityId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereCastingTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereDuration($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereEffect($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereInheritsConditions($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree wherePa($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree wherePaFromWakfuReserve($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree wherePo($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree wherePoEditable($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree wherePowerful($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereRequiredLevel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereRitualAvailable($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereTimeBeforeUseAgain($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CapabilityDegree whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class CapabilityDegree extends Model
{
    protected $table = 'capability_degrees';

    /**
     * Paramètres d’usage surchargeables (null = héritage du palier précédent).
     *
     * @var list<string>
     */
    public const PROPERTY_KEYS = [
        'pa',
        'pa_from_wakfu_reserve',
        'po',
        'po_editable',
        'time_before_use_again',
        'casting_time',
        'duration',
        'ritual_available',
        'powerful',
    ];

    /**
     * @var list<string>
     */
    public const BOOL_PROPERTY_KEYS = [
        'pa_from_wakfu_reserve',
        'po_editable',
        'ritual_available',
    ];

    protected $fillable = [
        'capability_id',
        'position',
        'required_level',
        'pa',
        'pa_from_wakfu_reserve',
        'po',
        'po_editable',
        'time_before_use_again',
        'casting_time',
        'duration',
        'ritual_available',
        'powerful',
        'effect',
        'note',
        'inherits_conditions',
    ];

    protected $casts = [
        'capability_id' => 'integer',
        'position' => 'integer',
        'required_level' => 'integer',
        'pa_from_wakfu_reserve' => NullableBoolean::class,
        'po_editable' => NullableBoolean::class,
        'ritual_available' => NullableBoolean::class,
        'inherits_conditions' => 'boolean',
    ];

    /**
     * @return BelongsTo<Capability, $this>
     */
    public function capability(): BelongsTo
    {
        return $this->belongsTo(Capability::class);
    }

    /**
     * États propres à ce palier (ignorés si inherits_conditions).
     *
     * @return BelongsToMany<Condition, $this>
     */
    public function conditions(): BelongsToMany
    {
        return $this->belongsToMany(Condition::class, 'capability_degree_condition')
            ->withTimestamps();
    }
}
