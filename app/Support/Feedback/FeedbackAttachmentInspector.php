<?php

declare(strict_types=1);

namespace App\Support\Feedback;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Classe une pièce jointe de retour : aperçu, archive, exécutable ou refus.
 *
 * @example
 * $meta = FeedbackAttachmentInspector::inspect($file);
 */
final class FeedbackAttachmentInspector
{
    public const KIND_IMAGE = 'image';

    public const KIND_VIDEO = 'video';

    public const KIND_PDF = 'pdf';

    public const KIND_ARCHIVE = 'archive';

    public const KIND_EXECUTABLE = 'executable';

    public const KIND_FILE = 'file';

    public const WARNING_EXECUTABLE = 'executable';

    public const WARNING_ARCHIVE = 'archive';

    /**
     * @return array{extension: string, kind: string, warning: string|null, mime: string, original_name: string}
     *
     * @example
     * FeedbackAttachmentInspector::inspect($request->file('attachment'));
     */
    public static function inspect(UploadedFile $file): array
    {
        $original_name = $file->getClientOriginalName();
        $extensions = self::extensionsFromName($original_name);

        if ($extensions === []) {
            throw ValidationException::withMessages([
                'attachment' => 'La pièce jointe doit avoir une extension de fichier.',
            ]);
        }

        foreach ($extensions as $extension) {
            if (in_array($extension, self::blockedExtensions(), true)) {
                throw ValidationException::withMessages([
                    'attachment' => 'Ce type de fichier est refusé (scripts web, Python, PHP, JavaScript, etc.).',
                ]);
            }
        }

        $extension = $extensions[array_key_last($extensions)];
        if (! in_array($extension, self::allowedExtensions(), true)) {
            throw ValidationException::withMessages([
                'attachment' => 'Ce type de fichier n’est pas accepté.',
            ]);
        }

        $kind = self::kindForExtension($extension);
        $warning = null;
        if ($kind === self::KIND_EXECUTABLE) {
            $warning = self::WARNING_EXECUTABLE;
        } elseif ($kind === self::KIND_ARCHIVE) {
            $warning = self::WARNING_ARCHIVE;
        }

        return [
            'extension' => $extension,
            'kind' => $kind,
            'warning' => $warning,
            'mime' => (string) ($file->getMimeType() ?: 'application/octet-stream'),
            'original_name' => $original_name,
        ];
    }

    /**
     * @return list<string>
     */
    public static function allowedExtensions(): array
    {
        return array_values(array_unique(array_map('strval', config('feedback.attachment_allowed_extensions', []))));
    }

    /**
     * @return list<string>
     */
    public static function blockedExtensions(): array
    {
        return array_values(array_unique(array_map('strval', config('feedback.attachment_blocked_extensions', []))));
    }

    /**
     * @return list<string>
     */
    public static function extensionsFromName(string $filename): array
    {
        $basename = strtolower(basename(str_replace('\\', '/', $filename)));
        $parts = array_values(array_filter(explode('.', $basename), fn (string $part): bool => $part !== ''));
        if (count($parts) < 2) {
            return [];
        }

        array_shift($parts);

        return $parts;
    }

    public static function kindForExtension(string $extension): string
    {
        $extension = strtolower($extension);

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            return self::KIND_IMAGE;
        }
        if (in_array($extension, ['mp4', 'webm', 'ogv', 'mov'], true)) {
            return self::KIND_VIDEO;
        }
        if ($extension === 'pdf') {
            return self::KIND_PDF;
        }
        if (in_array($extension, config('feedback.attachment_archive_extensions', []), true)) {
            return self::KIND_ARCHIVE;
        }
        if (in_array($extension, config('feedback.attachment_executable_extensions', []), true)) {
            return self::KIND_EXECUTABLE;
        }

        return self::KIND_FILE;
    }

    public static function isInlinePreview(?string $kind): bool
    {
        return in_array($kind, [self::KIND_IMAGE, self::KIND_VIDEO, self::KIND_PDF], true);
    }

    public static function acceptAttribute(): string
    {
        return implode(',', array_map(
            fn (string $extension): string => '.'.$extension,
            self::allowedExtensions(),
        ));
    }
}
