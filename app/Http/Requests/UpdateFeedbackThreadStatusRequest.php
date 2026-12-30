<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\FeedbackThread;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation d'un changement de statut de conversation feedback.
 *
 * @example
 * $status = $request->validated('status');
 */
class UpdateFeedbackThreadStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(FeedbackThread::STATUSES)],
        ];
    }
}
