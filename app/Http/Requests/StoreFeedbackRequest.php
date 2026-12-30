<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\FeedbackAttachmentRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la soumission d'un retour utilisateur (bug, erreur, suggestion, autre).
 *
 * @see App\Http\Controllers\FeedbackController
 * @see docs/features/feedback/README.md
 */
class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $max_kb = (int) config('feedback.attachment_max_kb', 10240);

        return [
            'message' => 'required|string|max:2000',
            'type' => 'required|string|in:bug,error,suggestion,other',
            'url' => 'nullable|string|max:500',
            'pseudo' => 'nullable|string|max:100',
            'show_identity' => 'sometimes|boolean',
            'attachment' => [
                'nullable',
                'file',
                'max:'.$max_kb,
                new FeedbackAttachmentRule,
            ],
            /** Uniquement pris en compte pour un utilisateur authentifié (voir FeedbackController). */
            'email_recap' => 'sometimes|boolean',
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
            'message.max' => 'Le message ne peut pas dépasser 2000 caractères.',
            'type.required' => 'Le type de retour est requis.',
            'type.in' => 'Le type choisi n\'est pas valide.',
            'attachment.max' => 'La pièce jointe ne peut pas dépasser '.$max_mo.' Mo.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'show_identity' => $this->boolean('show_identity') || filled($this->input('pseudo')),
            'email_recap' => $this->boolean('email_recap'),
            'notify_email' => $this->boolean('notify_email') || $this->boolean('email_recap'),
        ]);
    }
}
