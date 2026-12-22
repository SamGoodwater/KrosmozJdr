<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Couleur de bulle d’un locuteur dans un journal (0 = journal personnel / soi).
 *
 * @property int $id
 * @property int $scenario_key
 * @property int $speaker_user_id
 * @property int $speaker_creature_id
 * @property string $color
 * @property int $updated_by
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
