<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Entity\Creature;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Effet temporaire posé sur une créature (consommable, sort ou capacité).
 *
 * @property int $id
 * @property int $creature_id
 * @property string $source_type
 * @property int $source_id
 * @property int|null $caster_creature_id
 * @property string $label
 * @property string|null $short_text
 * @property string|null $icon
 * @property string|null $duration
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Creature $creature
 * @property-read Creature|null $caster
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereCasterCreatureId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereCreatureId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereDuration($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereIcon($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereLabel($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect wherePayload($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereShortText($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereSourceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereSourceType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureTemporaryEffect whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class CreatureTemporaryEffect extends Model
{
    public const SOURCE_CONSUMABLE = 'consumable';

    public const SOURCE_SPELL = 'spell';

    public const SOURCE_CAPABILITY = 'capability';

    /** @var list<string> */
    public const SOURCE_TYPES = [
        self::SOURCE_CONSUMABLE,
        self::SOURCE_SPELL,
        self::SOURCE_CAPABILITY,
    ];

    protected $table = 'creature_temporary_effects';

    protected $fillable = [
        'creature_id',
        'source_type',
        'source_id',
        'caster_creature_id',
        'label',
        'short_text',
        'icon',
        'duration',
        'payload',
    ];

    protected $casts = [
        'creature_id' => 'integer',
        'source_id' => 'integer',
        'caster_creature_id' => 'integer',
        'payload' => 'array',
    ];

    /**
     * @return BelongsTo<Creature, $this>
     */
    public function creature(): BelongsTo
    {
        return $this->belongsTo(Creature::class);
    }

    /**
     * Créature qui a produit l’effet, si elle est connue.
     *
     * @return BelongsTo<Creature, $this>
     */
    public function caster(): BelongsTo
    {
        return $this->belongsTo(Creature::class, 'caster_creature_id');
    }
}
