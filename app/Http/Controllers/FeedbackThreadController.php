<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedbackMessageRequest;
use App\Models\FeedbackMessage;
use App\Models\FeedbackThread;
use App\Services\Feedback\FeedbackAttachmentService;
use App\Services\Feedback\FeedbackConversationService;
use App\Support\Feedback\FeedbackThreadPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Espace utilisateur des conversations de feedback.
 *
 * @example
 * Route::get('/feedback', [FeedbackThreadController::class, 'index']);
 */
class FeedbackThreadController extends Controller
{
    public function __construct(
        private readonly FeedbackConversationService $conversations,
        private readonly FeedbackAttachmentService $attachments,
    ) {}

    public function index(): Response
    {
        $threads = FeedbackThread::query()
            ->where('user_id', Auth::id())
            ->latest('last_message_at')
            ->paginate(12)
            ->through(fn (FeedbackThread $thread): array => FeedbackThreadPresenter::summary($thread, false));

        return Inertia::render('Pages/feedback/Index', [
            'threads' => $threads,
        ]);
    }

    public function show(FeedbackThread $feedback): Response
    {
        $this->authorize('view', $feedback);

        if ($feedback->user_unread_count > 0) {
            $feedback->forceFill(['user_unread_count' => 0])->save();
        }

        $feedback->load(['messages.author', 'user']);

        return Inertia::render('Pages/feedback/Show', [
            'thread' => FeedbackThreadPresenter::payload($feedback, Auth::user(), false),
        ]);
    }

    public function storeMessage(StoreFeedbackMessageRequest $request, FeedbackThread $feedback): RedirectResponse
    {
        $this->authorize('reply', $feedback);

        $validated = $request->validated();
        $this->conversations->postUserMessage(
            $feedback,
            $request->user(),
            (string) $validated['message'],
            $validated['attachment'] ?? null,
            (bool) ($validated['show_identity'] ?? false),
            (bool) ($validated['notify_email'] ?? false),
        );

        return back()->with('success', 'Réponse envoyée.');
    }

    public function downloadAttachment(FeedbackThread $feedback, FeedbackMessage $message): StreamedResponse
    {
        $this->authorize('downloadAttachment', $feedback);
        abort_unless($message->feedback_thread_id === $feedback->id, 404);
        abort_unless($this->attachments->exists($message), 404);

        return $this->attachments->download($message);
    }
}
