<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Partage nominatif d’une fiche privée (lecture ou édition).
 *
 * @property int $id
 * @property string $shareable_type
 * @property int $shareable_id
 * @property int $user_id
 * @property string $permission
 * @property int|null $granted_by
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User|null $grantedBy
 * @property-read Model|\Eloquent|null $shareable
 * @property-read \App\Models\User|null $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereGrantedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare wherePermission($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereShareableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereShareableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|EntityUserShare whereUserId($value)
 * @mixin \Eloquent
 */
class EntityUserShare extends Model
{
    public const PERMISSION_READ = 'read';

    public const PERMISSION_EDIT = 'edit';

    /** @var list<string> */
    protected $fillable = [
        'shareable_type',
        'shareable_id',
        'user_id',
        'permission',
        'granted_by',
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
