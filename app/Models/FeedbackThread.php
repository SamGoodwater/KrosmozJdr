<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Fil de conversation créé depuis un retour utilisateur connecté.
 *
 * @example $thread = FeedbackThread::query()->with('messages.author')->find(1);
 *
 * @property int $id
 * @property int $user_id
 * @property string $type
 * @property string $status
 * @property string|null $url
 * @property string $subject_preview
 * @property Carbon|null $last_message_at
 * @property int $user_unread_count
 * @property int $staff_unread_count
 * @property bool $user_notify_email
 * @property bool $staff_notify_email
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, FeedbackMessage> $messages
 * @property-read int|null $messages_count
 * @property-read User|null $user
 */
class FeedbackThread extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_AWAITING_INFO = 'awaiting_info';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_ARCHIVED = 'archived';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_OPEN,
        self::STATUS_AWAITING_INFO,
        self::STATUS_IN_PROGRESS,
        self::STATUS_CLOSED,
        self::STATUS_ARCHIVED,
    ];

    protected $fillable = [
        'user_id',
        'type',
        'status',
        'url',
        'subject_preview',
        'last_message_at',
        'user_unread_count',
        'staff_unread_count',
        'user_notify_email',
        'staff_notify_email',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'user_unread_count' => 'integer',
        'staff_unread_count' => 'integer',
        'user_notify_email' => 'boolean',
        'staff_notify_email' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(FeedbackMessage::class)->orderBy('created_at');
    }

    /**
     * @example $thread->isClosed();
     */
    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    /**
     * @example $thread->isArchived();
     */
    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    /**
     * L’utilisateur ne peut plus écrire si le fil est fermé ou archivé.
     *
     * @example $thread->isLockedForUser();
     */
    public function isLockedForUser(): bool
    {
        return $this->isClosed() || $this->isArchived();
    }
}
