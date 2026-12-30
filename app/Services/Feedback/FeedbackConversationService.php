<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Models\FeedbackMessage;
use App\Models\FeedbackThread;
use App\Models\User;
use App\Notifications\FeedbackThreadNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Enregistre un message de conversation et notifie l’autre partie.
 *
 * @example
 * app(FeedbackConversationService::class)->postUserMessage($thread, $user, 'Merci', $file, true, true);
 */
class FeedbackConversationService
{
    public function __construct(
        private readonly FeedbackAttachmentService $attachments,
    ) {}

    /**
     * @example
     * $service->postUserMessage($thread, $user, $body, $file, true, false);
     */
    public function postUserMessage(
        FeedbackThread $thread,
        User $user,
        string $body,
        ?UploadedFile $attachment,
        bool $show_identity,
        bool $notify_email,
    ): FeedbackMessage {
        $stored = $attachment ? $this->attachments->store($attachment) : null;

        $message = DB::transaction(function () use ($thread, $user, $body, $stored, $show_identity, $notify_email): FeedbackMessage {
            $message = FeedbackMessage::create([
                'feedback_thread_id' => $thread->id,
                'author_id' => $user->id,
                'author_role' => FeedbackMessage::AUTHOR_USER,
                'show_identity' => $show_identity,
                'body' => $body,
                'attachment_path' => $stored['path'] ?? null,
                'attachment_name' => $stored['name'] ?? null,
                'attachment_disk' => $stored['disk'] ?? null,
                'attachment_mime' => $stored['mime'] ?? null,
                'attachment_kind' => $stored['kind'] ?? null,
                'attachment_warning' => $stored['warning'] ?? null,
            ]);

            $thread->forceFill([
                'status' => FeedbackThread::STATUS_OPEN,
                'last_message_at' => now(),
                'staff_unread_count' => $thread->staff_unread_count + 1,
                'user_notify_email' => $notify_email,
            ])->save();

            return $message;
        });

        $this->notifyAdmins($thread, $user, 'feedback_user_reply');

        return $message;
    }

    /**
     * @example
     * $service->postStaffMessage($thread, $admin, $body, $file, true, true);
     */
    public function postStaffMessage(
        FeedbackThread $thread,
        User $user,
        string $body,
        ?UploadedFile $attachment,
        bool $show_identity,
        bool $notify_email,
    ): FeedbackMessage {
        $stored = $attachment ? $this->attachments->store($attachment) : null;

        $message = DB::transaction(function () use ($thread, $user, $body, $stored, $show_identity, $notify_email): FeedbackMessage {
            $message = FeedbackMessage::create([
                'feedback_thread_id' => $thread->id,
                'author_id' => $user->id,
                'author_role' => FeedbackMessage::AUTHOR_STAFF,
                'show_identity' => $show_identity,
                'body' => $body,
                'attachment_path' => $stored['path'] ?? null,
                'attachment_name' => $stored['name'] ?? null,
                'attachment_disk' => $stored['disk'] ?? null,
                'attachment_mime' => $stored['mime'] ?? null,
                'attachment_kind' => $stored['kind'] ?? null,
                'attachment_warning' => $stored['warning'] ?? null,
            ]);

            $thread->forceFill([
                'status' => FeedbackThread::STATUS_AWAITING_INFO,
                'last_message_at' => now(),
                'user_unread_count' => $thread->user_unread_count + 1,
                'staff_notify_email' => $notify_email,
            ])->save();

            return $message;
        });

        $this->notifyThreadUser($thread, $user);

        return $message;
    }

    /**
     * @param  array{path: string, name: string, disk: string, mime: string, kind: string, warning: string|null}|null  $stored
     *
     * @example
     * $service->createThread($user, 'bug', 'Le bouton casse', null, '/x', false, false);
     */
    public function createThread(
        User $user,
        string $type,
        string $body,
        ?UploadedFile $attachment,
        ?string $url,
        bool $show_identity,
        bool $notify_email,
    ): FeedbackThread {
        $stored = $attachment ? $this->attachments->store($attachment) : null;

        $thread = DB::transaction(function () use ($user, $type, $body, $stored, $url, $show_identity, $notify_email): FeedbackThread {
            $thread = FeedbackThread::create([
                'user_id' => $user->id,
                'type' => $type,
                'status' => FeedbackThread::STATUS_OPEN,
                'url' => $url,
                'subject_preview' => str($body)->squish()->limit(160)->toString(),
                'last_message_at' => now(),
                'staff_unread_count' => 1,
                'user_notify_email' => $notify_email,
            ]);

            FeedbackMessage::create([
                'feedback_thread_id' => $thread->id,
                'author_id' => $user->id,
                'author_role' => FeedbackMessage::AUTHOR_USER,
                'show_identity' => $show_identity,
                'body' => $body,
                'attachment_path' => $stored['path'] ?? null,
                'attachment_name' => $stored['name'] ?? null,
                'attachment_disk' => $stored['disk'] ?? null,
                'attachment_mime' => $stored['mime'] ?? null,
                'attachment_kind' => $stored['kind'] ?? null,
                'attachment_warning' => $stored['warning'] ?? null,
            ]);

            return $thread;
        });

        $this->notifyAdmins($thread, $user, 'feedback_new_thread');

        return $thread;
    }

    private function notifyAdmins(FeedbackThread $thread, User $actor, string $config_type): void
    {
        try {
            User::query()
                ->where('role', '>=', User::ROLE_ADMIN)
                ->where('id', '!=', $actor->id)
                ->get()
                ->each(function (User $admin) use ($thread, $actor, $config_type): void {
                    $force_mail = (bool) $thread->staff_notify_email;
                    if ($force_mail || $admin->wantsNotificationForType($config_type)) {
                        $admin->notify(new FeedbackThreadNotification($thread, $actor, $config_type, $force_mail));
                    }
                });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function notifyThreadUser(FeedbackThread $thread, User $actor): void
    {
        try {
            $recipient = $thread->user;
            if (! $recipient) {
                return;
            }

            $force_mail = (bool) $thread->user_notify_email;
            if ($force_mail || $recipient->wantsNotificationForType('feedback_staff_reply')) {
                $recipient->notify(new FeedbackThreadNotification($thread, $actor, 'feedback_staff_reply', $force_mail));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
