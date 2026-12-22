<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Entity\Creature;
use App\Models\Entity\Scenario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ligne du journal de table (message texte ou jet de dés).
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $scenario_id
 * @property int|null $creature_id
 * @property int|null $recipient_user_id
 * @property int|null $speaker_creature_id
 * @property string $kind
 * @property string $body
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $edited_at
 * @property Carbon|null $created_at
 * @property-read User $user
 * @property-read User|null $recipient
 * @property-read Scenario|null $scenario
 * @property-read Creature|null $creature
 * @property-read Creature|null $speakerCreature
 */
class PlayLogMessage extends Model
{
    public const KIND_TEXT = 'text';

    public const KIND_ROLL = 'roll';

    /** @var list<string> */
    public const KINDS = [
        self::KIND_TEXT,
        self::KIND_ROLL,
    ];

    public const MODE_NORMAL = 'normal';

    public const MODE_ADVANTAGE = 'advantage';

    public const MODE_DISADVANTAGE = 'disadvantage';

    /** @var list<string> */
    public const MODES = [
        self::MODE_NORMAL,
        self::MODE_ADVANTAGE,
        self::MODE_DISADVANTAGE,
    ];

    public $timestamps = false;

    protected $table = 'play_log_messages';

    protected $fillable = [
        'user_id',
        'scenario_id',
        'creature_id',
        'recipient_user_id',
        'speaker_creature_id',
        'kind',
        'body',
        'payload',
        'edited_at',
        'created_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'scenario_id' => 'integer',
        'creature_id' => 'integer',
        'recipient_user_id' => 'integer',
        'speaker_creature_id' => 'integer',
        'payload' => 'array',
        'edited_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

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
     * @return BelongsTo<Creature, $this>
     */
    public function speakerCreature(): BelongsTo
    {
        return $this->belongsTo(Creature::class, 'speaker_creature_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }
}
