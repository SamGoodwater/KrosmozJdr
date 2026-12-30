<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Feedback\FeedbackAttachmentInspector;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/**
 * Refuse les scripts web et n’accepte que les extensions listées pour les retours.
 *
 * @example
 * 'attachment' => ['nullable', 'file', new FeedbackAttachmentRule]
 */
class FeedbackAttachmentRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('La pièce jointe est invalide.');

            return;
        }

        try {
            FeedbackAttachmentInspector::inspect($value);
        } catch (ValidationException $exception) {
            $fail($exception->errors()['attachment'][0] ?? 'La pièce jointe est refusée.');
        }
    }
}
