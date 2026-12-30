<?php

declare(strict_types=1);

namespace App\Support\Feedback;

use App\Models\FeedbackMessage;
use App\Models\FeedbackThread;
use App\Models\User;

/**
 * Sérialise une conversation de retours pour Inertia (liste ou chat).
 *
 * @example
 * FeedbackThreadPresenter::payload($thread, $viewer, true);
 */
final class FeedbackThreadPresenter
{
    /**
     * @return array<string, mixed>
     *
     * @example
     * FeedbackThreadPresenter::summary($thread, false);
     */
    public static function summary(FeedbackThread $thread, bool $for_staff): array
    {
        $payload = [
            'id' => $thread->id,
            'type' => $thread->type,
            'status' => $thread->status,
            'subject_preview' => $thread->subject_preview,
            'last_message_at' => $thread->last_message_at?->toIso8601String(),
            'user_unread_count' => $thread->user_unread_count,
            'staff_unread_count' => $thread->staff_unread_count,
            'url' => $for_staff
                ? route('admin.feedback.show', $thread)
                : route('feedback.show', $thread),
        ];

        if ($for_staff) {
            $payload['user'] = $thread->user ? [
                'id' => $thread->user->id,
                'name' => $thread->user->name,
                'email' => $thread->user->email,
                'avatar' => $thread->user->avatarPath(),
            ] : null;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     *
     * @example
     * FeedbackThreadPresenter::payload($thread, $request->user(), true);
     */
    public static function payload(FeedbackThread $thread, User $viewer, bool $for_staff): array
    {
        $viewer_role = $for_staff ? FeedbackMessage::AUTHOR_STAFF : FeedbackMessage::AUTHOR_USER;
        $last_own_message = $thread->messages
            ->where('author_id', $viewer->id)
            ->where('author_role', $viewer_role)
            ->last();

        return [
            ...self::summary($thread, $for_staff),
            'source_url' => $thread->url,
            'user_notify_email' => (bool) $thread->user_notify_email,
            'staff_notify_email' => (bool) $thread->staff_notify_email,
            'last_show_identity' => $last_own_message ? (bool) $last_own_message->show_identity : null,
            'can_reply' => $for_staff
                ? $viewer->can('replyAsStaff', $thread)
                : $viewer->can('reply', $thread),
            'can_update_status' => $for_staff && $viewer->can('updateStatus', $thread),
            'attachment_accept' => FeedbackAttachmentInspector::acceptAttribute(),
            'attachment_max_kb' => (int) config('feedback.attachment_max_kb', 10240),
            'messages' => $thread->messages->map(
                fn (FeedbackMessage $message): array => self::message($message, $thread, $for_staff)
            )->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function message(FeedbackMessage $message, FeedbackThread $thread, bool $for_staff): array
    {
        $show_identity = (bool) $message->show_identity;
        $author = $message->author;
        $fallback_name = $message->author_role === FeedbackMessage::AUTHOR_STAFF ? 'Équipe' : 'Utilisateur';
        $download_route = $for_staff ? 'admin.feedback.attachment' : 'feedback.attachment';

        return [
            'id' => $message->id,
            'author_role' => $message->author_role,
            'show_identity' => $show_identity,
            'author_name' => $show_identity
                ? ($author?->name ?? 'Utilisateur supprimé')
                : $fallback_name,
            'author_avatar' => $show_identity ? ($author?->avatarPath() ?? null) : null,
            'body' => $message->body,
            'attachment_name' => $message->attachment_name,
            'attachment_kind' => $message->attachment_kind,
            'attachment_warning' => $message->attachment_warning,
            'attachment_url' => $message->attachment_path
                ? route($download_route, [$thread, $message])
                : null,
            'created_at' => $message->created_at?->toIso8601String(),
        ];
    }
}
