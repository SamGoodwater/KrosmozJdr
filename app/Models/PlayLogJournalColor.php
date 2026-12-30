<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Couleur de bulle d’un locuteur dans un journal (0 = journal personnel / soi).
 *
 * @property int $id
 * @property int $scenario_key
 * @property int $speaker_user_id
 * @property int $speaker_creature_id
 * @property string $color
 * @property int $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereColor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereScenarioKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereSpeakerCreatureId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereSpeakerUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|PlayLogJournalColor whereUpdatedBy($value)
 *
 * @mixin \Eloquent
 */
class PlayLogJournalColor extends Model
{
    protected $fillable = [
        'scenario_key',
        'speaker_user_id',
        'speaker_creature_id',
        'color',
        'updated_by',
    ];
}
