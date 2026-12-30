<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Entity\Creature;
use App\Models\Entity\Scenario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Attribution d’une créature à un joueur dans un scénario.
 *
 * @property int $id
 * @property int $scenario_id
 * @property int $creature_id
 * @property int $user_id
 * @property-read Scenario $scenario
 * @property-read Creature $creature
 * @property-read User $user
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser whereCreatureId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser whereScenarioId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ScenarioCreatureUser whereUserId($value)
 *
 * @mixin \Eloquent
 */
class ScenarioCreatureUser extends Model
{
    protected $table = 'scenario_creature_user';

    protected $fillable = [
        'scenario_id',
        'creature_id',
        'user_id',
    ];

    protected $casts = [
        'scenario_id' => 'integer',
        'creature_id' => 'integer',
        'user_id' => 'integer',
    ];

    /**
     * @return BelongsTo<Scenario, $this>
     */
    public function scenario(): BelongsTo
    {
        return $this->belongsTo(Scenario::class);
    }

    /**
     * @return BelongsTo<Creature, $this>
     */
    public function creature(): BelongsTo
    {
        return $this->belongsTo(Creature::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
