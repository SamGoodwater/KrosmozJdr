<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Partage nominatif d’une fiche privée.
 *
 * La ligne donne la lecture ; `can_edit` et `can_share` s’ajoutent séparément.
 *
 * @property int $id
 * @property string $shareable_type
 * @property int $shareable_id
 * @property int $user_id
 * @property bool $can_edit
 * @property bool $can_share
 * @property int|null $granted_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $grantedBy
 * @property-read Model|\Eloquent|null $shareable
 * @property-read User|null $user
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereGrantedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereCanEdit($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereCanShare($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereShareableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereShareableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereUserId($value)
 *
 * @mixin \Eloquent
 */
class EntityUserShare extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'shareable_type',
        'shareable_id',
        'user_id',
        'can_edit',
        'can_share',
        'granted_by',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'can_edit' => 'boolean',
        'can_share' => 'boolean',
    ];

    public function shareable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
