<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeedbackMessageRequest;
use App\Http\Requests\UpdateFeedbackThreadStatusRequest;
use App\Models\FeedbackMessage;
use App\Models\FeedbackThread;
use App\Services\Feedback\FeedbackAttachmentService;
use App\Services\Feedback\FeedbackConversationService;
use App\Support\Feedback\FeedbackThreadPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Inbox admin des conversations de feedback.
 *
 * @example
 * Route::get('/admin/feedback', [FeedbackThreadController::class, 'index']);
 */
class FeedbackThreadController extends Controller
{
    public function __construct(
        private readonly FeedbackConversationService $conversations,
        private readonly FeedbackAttachmentService $attachments,
    ) {}

    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $query = FeedbackThread::query()
            ->with('user')
            ->latest('last_message_at');

        if (in_array($status, FeedbackThread::STATUSES, true)) {
            $query->where('status', $status);
        } else {
            $query->where('status', '!=', FeedbackThread::STATUS_ARCHIVED);
        }

        $threads = $query
            ->paginate(20)
            ->withQueryString()
            ->through(fn (FeedbackThread $thread): array => FeedbackThreadPresenter::summary($thread, true));

        return Inertia::render('Admin/feedback/Index', [
            'threads' => $threads,
            'filters' => [
                'status' => in_array($status, FeedbackThread::STATUSES, true) ? $status : '',
            ],
        ]);
    }

    public function show(FeedbackThread $feedback): Response
    {
        $this->authorize('view', $feedback);

        if ($feedback->staff_unread_count > 0) {
            $feedback->forceFill(['staff_unread_count' => 0])->save();
        }

        $feedback->load(['messages.author', 'user']);

        return Inertia::render('Admin/feedback/Show', [
            'thread' => FeedbackThreadPresenter::payload($feedback, request()->user(), true),
        ]);
    }

    public function reply(StoreFeedbackMessageRequest $request, FeedbackThread $feedback): RedirectResponse
    {
        $this->authorize('replyAsStaff', $feedback);

        $validated = $request->validated();
        $this->conversations->postStaffMessage(
            $feedback,
            $request->user(),
            (string) $validated['message'],
            $validated['attachment'] ?? null,
            (bool) ($validated['show_identity'] ?? false),
            (bool) ($validated['notify_email'] ?? false),
        );

        return back()->with('success', 'Réponse envoyée.');
    }

    public function updateStatus(UpdateFeedbackThreadStatusRequest $request, FeedbackThread $feedback): RedirectResponse
    {
        $this->authorize('updateStatus', $feedback);

        $feedback->forceFill([
            'status' => $request->validated('status'),
        ])->save();

        return back()->with('success', 'Statut du retour mis à jour.');
    }

    public function downloadAttachment(FeedbackThread $feedback, FeedbackMessage $message): StreamedResponse
    {
        $this->authorize('downloadAttachment', $feedback);
        abort_unless($message->feedback_thread_id === $feedback->id, 404);
        abort_unless($this->attachments->exists($message), 404);

        return $this->attachments->download($message);
    }
}
