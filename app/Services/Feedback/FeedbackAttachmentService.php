<?php

declare(strict_types=1);

namespace App\Services\Feedback;

use App\Models\FeedbackMessage;
use App\Support\Feedback\FeedbackAttachmentInspector;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Stockage privé et téléchargement autorisé des pièces jointes de retours.
 *
 * @example
 * $stored = app(FeedbackAttachmentService::class)->store($file);
 */
class FeedbackAttachmentService
{
    /**
     * @return array{path: string, name: string, disk: string, mime: string, kind: string, warning: string|null}
     *
     * @example
     * $stored = $service->store($request->file('attachment'));
     */
    public function store(UploadedFile $file): array
    {
        $meta = FeedbackAttachmentInspector::inspect($file);
        $disk = (string) config('feedback.attachment_disk', 'local');
        $path = $file->store('feedback/attachments', $disk);

        return [
            'path' => $path,
            'name' => $meta['original_name'],
            'disk' => $disk,
            'mime' => $meta['mime'],
            'kind' => $meta['kind'],
            'warning' => $meta['warning'],
        ];
    }

    /**
     * @example
     * return $service->download($message);
     */
    public function download(FeedbackMessage $message): StreamedResponse
    {
        $disk_name = $this->resolveDisk($message);
        $path = (string) $message->attachment_path;
        $filename = $message->attachment_name ?: basename($path);
        $kind = $message->attachment_kind ?: FeedbackAttachmentInspector::kindForExtension(
            pathinfo($filename, PATHINFO_EXTENSION)
        );
        $mime = $message->attachment_mime ?: 'application/octet-stream';
        $inline = FeedbackAttachmentInspector::isInlinePreview($kind)
            && FeedbackAttachmentInspector::isSafeInlineMime($kind, $mime);

        $headers = [
            'Content-Type' => $inline
                ? FeedbackAttachmentInspector::normalizedMime($mime)
                : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ];

        if ($inline) {
            return Storage::disk($disk_name)->response($path, $filename, $headers);
        }

        return Storage::disk($disk_name)->download($path, $filename, $headers);
    }

    public function exists(FeedbackMessage $message): bool
    {
        if (! $message->attachment_path) {
            return false;
        }

        return Storage::disk($this->resolveDisk($message))->exists($message->attachment_path);
    }

    private function resolveDisk(FeedbackMessage $message): string
    {
        $preferred = $message->attachment_disk ?: (string) config('feedback.attachment_disk', 'local');
        if (Storage::disk($preferred)->exists((string) $message->attachment_path)) {
            return $preferred;
        }

        $legacy = (string) config('feedback.attachment_legacy_disk', 'public');
        if (Storage::disk($legacy)->exists((string) $message->attachment_path)) {
            return $legacy;
        }

        return $preferred;
    }
}
