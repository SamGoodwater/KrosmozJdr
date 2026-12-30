<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Message appartenant à une conversation de feedback.
 *
 * @example $message->attachment_kind;
 *
 * @property int $id
 * @property int $feedback_thread_id
 * @property int|null $author_id
 * @property string $author_role
 * @property bool $show_identity
 * @property string $body
 * @property string|null $attachment_path
 * @property string|null $attachment_name
 * @property string|null $attachment_disk
 * @property string|null $attachment_mime
 * @property string|null $attachment_kind
 * @property string|null $attachment_warning
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $author
 * @property-read FeedbackThread $thread
 */
class FeedbackMessage extends Model
{
    use HasFactory;

    public const AUTHOR_USER = 'user';

    public const AUTHOR_STAFF = 'staff';

    protected $fillable = [
        'feedback_thread_id',
        'author_id',
        'author_role',
        'show_identity',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_disk',
        'attachment_mime',
        'attachment_kind',
        'attachment_warning',
    ];

    protected $casts = [
        'show_identity' => 'boolean',
    ];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(FeedbackThread::class, 'feedback_thread_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
