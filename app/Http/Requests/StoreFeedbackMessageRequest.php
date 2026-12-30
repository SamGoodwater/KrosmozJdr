<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\FeedbackAttachmentRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation d'une réponse dans une conversation de feedback.
 *
 * @example
 * $validated = $request->validated();
 */
class StoreFeedbackMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $max_kb = (int) config('feedback.attachment_max_kb', 10240);

        return [
            'message' => 'required|string|max:2000',
            'attachment' => [
                'nullable',
                'file',
                'max:'.$max_kb,
                new FeedbackAttachmentRule,
            ],
            'show_identity' => 'sometimes|boolean',
            'notify_email' => 'sometimes|boolean',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $max_mo = (int) ceil(((int) config('feedback.attachment_max_kb', 10240)) / 1024);

        return [
            'message.required' => 'Le message est requis.',
            'attachment.max' => 'La pièce jointe ne peut pas dépasser '.$max_mo.' Mo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'show_identity' => $this->boolean('show_identity'),
            'notify_email' => $this->boolean('notify_email'),
        ]);
    }
}
