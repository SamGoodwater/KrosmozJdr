<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Entity\Creature;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne d’historique d’une action notable sur une créature.
 *
 * @property int $id
 * @property int $creature_id
 * @property int|null $actor_user_id
 * @property string $kind
 * @property string $summary
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $created_at
 * @property-read Creature $creature
 * @property-read User|null $actor
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog whereActorUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog whereCreatureId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog whereKind($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog wherePayload($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|CreatureActionLog whereSummary($value)
 *
 * @mixin \Eloquent
 */
class CreatureActionLog extends Model
{
    public const KIND_CONSUMABLE = 'consumable';

    public const KIND_SPELL = 'spell';

    public const KIND_CAPABILITY = 'capability';

    public const KIND_APTITUDE = 'aptitude';

    public const KIND_SKILL = 'skill';

    public const KIND_DICE = 'dice';

    public const KIND_VITALS = 'vitals';

    public const KIND_SHEET = 'sheet';

    public const KIND_EFFECT = 'effect';

    /** @var list<string> */
    public const KINDS = [
        self::KIND_CONSUMABLE,
        self::KIND_SPELL,
        self::KIND_CAPABILITY,
        self::KIND_APTITUDE,
        self::KIND_SKILL,
        self::KIND_DICE,
        self::KIND_VITALS,
        self::KIND_SHEET,
        self::KIND_EFFECT,
    ];

    /** @var list<string> */
    public const SESSION_KINDS = [
        self::KIND_DICE,
        self::KIND_VITALS,
    ];

    public const FILTER_ALL = 'all';

    public const FILTER_EFFECTS = 'effects';

    public const FILTER_SESSION = 'session';

    public const FILTER_SHEET = 'sheet';

    /** @var list<string> */
    public const FILTERS = [
        self::FILTER_ALL,
        self::FILTER_EFFECTS,
        self::FILTER_SESSION,
        self::FILTER_SHEET,
    ];

    public $timestamps = false;

    protected $table = 'creature_action_logs';

    protected $fillable = [
        'creature_id',
        'actor_user_id',
        'kind',
        'summary',
        'payload',
        'created_at',
    ];

    protected $casts = [
        'creature_id' => 'integer',
        'actor_user_id' => 'integer',
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<Creature, $this>
     */
    public function creature(): BelongsTo
    {
        return $this->belongsTo(Creature::class);
    }

    /**
     * Utilisateur qui a déclenché l’action, s’il est connu.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * Kinds d’un onglet de filtre, ou null pour Tout.
     *
     * @return list<string>|null
     *
     * @example
     * CreatureActionLog::kindsForFilter('effects');
     */
    public static function kindsForFilter(string $filter): ?array
    {
        return match ($filter) {
            self::FILTER_EFFECTS => [
                self::KIND_CONSUMABLE,
                self::KIND_SPELL,
                self::KIND_CAPABILITY,
                self::KIND_EFFECT,
            ],
            self::FILTER_SESSION => [
                self::KIND_DICE,
                self::KIND_VITALS,
            ],
            self::FILTER_SHEET => [
                self::KIND_APTITUDE,
                self::KIND_SKILL,
                self::KIND_SHEET,
            ],
            default => null,
        };
    }
}
