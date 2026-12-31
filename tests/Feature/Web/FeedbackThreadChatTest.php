<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use App\Models\FeedbackMessage;
use App\Models\FeedbackThread;
use App\Models\User;
use App\Notifications\FeedbackThreadNotification;
use App\Support\Feedback\FeedbackAttachmentInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeedbackThreadChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_reply_can_hide_identity_and_enable_email(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $thread = $this->makeThread($user);

        $this->actingAs($user)->post(route('feedback.messages.store', $thread), [
            'message' => 'Voici plus de détails',
            'show_identity' => false,
            'notify_email' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('feedback_messages', [
            'feedback_thread_id' => $thread->id,
            'body' => 'Voici plus de détails',
            'show_identity' => false,
        ]);
        $this->assertDatabaseHas('feedback_threads', [
            'id' => $thread->id,
            'user_notify_email' => true,
            'status' => FeedbackThread::STATUS_OPEN,
        ]);
        Notification::assertSentTo($admin, FeedbackThreadNotification::class);
    }

    public function test_php_attachment_is_refused_and_zip_is_accepted(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $thread = $this->makeThread($user);

        $this->actingAs($user)->post(route('feedback.messages.store', $thread), [
            'message' => 'script',
            'attachment' => UploadedFile::fake()->create('hack.php', 20, 'application/x-php'),
        ])->assertSessionHasErrors('attachment');

        $this->actingAs($user)->post(route('feedback.messages.store', $thread), [
            'message' => 'archive',
            'attachment' => UploadedFile::fake()->create('logs.zip', 20, 'application/zip'),
        ])->assertRedirect();

        $message = FeedbackMessage::query()->where('body', 'archive')->first();
        $this->assertNotNull($message);
        $this->assertSame('archive', $message->attachment_kind);
        $this->assertSame('archive', $message->attachment_warning);
        Storage::disk('local')->assertExists($message->attachment_path);
    }

    public function test_executable_attachment_is_kept_with_warning(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $thread = $this->makeThread($user);

        $this->actingAs($user)->post(route('feedback.messages.store', $thread), [
            'message' => 'outil',
            'attachment' => UploadedFile::fake()->create('setup.exe', 20, 'application/octet-stream'),
        ])->assertRedirect();

        $this->assertDatabaseHas('feedback_messages', [
            'body' => 'outil',
            'attachment_kind' => 'executable',
            'attachment_warning' => 'executable',
        ]);
    }

    public function test_attachment_download_requires_thread_access(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $other = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $thread = $this->makeThread($owner);

        $this->actingAs($owner)->post(route('feedback.messages.store', $thread), [
            'message' => 'photo',
            'attachment' => UploadedFile::fake()->image('shot.png'),
        ])->assertRedirect();

        $message = FeedbackMessage::query()->where('body', 'photo')->first();
        $this->assertNotNull($message);

        $this->actingAs($owner)
            ->get(route('feedback.attachment', [$thread, $message]))
            ->assertOk();

        $this->actingAs($other)
            ->get(route('feedback.attachment', [$thread, $message]))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('feedback.attachment', [$thread, $message]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_mismatched_pdf_attachment_is_not_served_inline(): void // pragma: allowlist secret
    {
        $disk = (string) config('feedback.attachment_disk');
        Storage::fake($disk);

        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $thread = $this->makeThread($user);
        $path = 'feedback/attachments/xss.bin';
        Storage::disk($disk)->put($path, '<!DOCTYPE html><script>document.cookie</script>');

        $message = FeedbackMessage::query()->create([
            'feedback_thread_id' => $thread->id,
            'author_id' => $user->id,
            'author_role' => FeedbackMessage::AUTHOR_USER,
            'show_identity' => $thread->messages()->value('show_identity'),
            'body' => 'voir PJ',
            'attachment_path' => $path,
            'attachment_name' => 'rapport.pdf',
            'attachment_disk' => $disk,
            'attachment_mime' => 'text/html',
            'attachment_kind' => 'pdf',
        ]);

        $response = $this->actingAs($user)
            ->get(route('feedback.attachment', [$thread, $message]))
            ->assertOk();

        $this->assertSame('application/octet-stream', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertNotSame('text/html', $response->headers->get('content-type'));
    }

    public function test_html_uploaded_as_pdf_is_stored_without_inline_kind(): void // pragma: allowlist secret
    {
        $disk = (string) config('feedback.attachment_disk');
        Storage::fake($disk);

        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $thread = $this->makeThread($user);
        $path = tempnam(sys_get_temp_dir(), 'feedback-att-');
        $handle = fopen($path, 'wb');
        fwrite($handle, '<!DOCTYPE html><html><body><script>document.cookie</script></body></html>');
        fclose($handle);
        $upload = new UploadedFile($path, 'rapport.pdf', null, null, true); // pragma: allowlist secret

        $this->actingAs($user)->post(route('feedback.messages.store', $thread), [
            'message' => 'html pdf',
            'attachment' => $upload,
        ])->assertRedirect();

        $message = FeedbackMessage::query()->where('body', 'html pdf')->first();
        $this->assertNotNull($message); // pragma: allowlist secret
        $this->assertSame('text/html', FeedbackAttachmentInspector::normalizedMime((string) $message->attachment_mime));
        $this->assertFalse(FeedbackAttachmentInspector::isInlinePreview($message->attachment_kind)); // pragma: allowlist secret

        $response = $this->actingAs($user)
            ->get(route('feedback.attachment', [$thread, $message]))
            ->assertOk();
        $this->assertSame('application/octet-stream', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
    }

    public function test_admin_can_set_new_statuses(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_PLAYER]);
        $thread = $this->makeThread($user);

        $this->actingAsConfirmed($admin)
            ->patch(route('admin.feedback.status', $thread), [
                'status' => FeedbackThread::STATUS_IN_PROGRESS,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('feedback_threads', [
            'id' => $thread->id,
            'status' => FeedbackThread::STATUS_IN_PROGRESS,
        ]);

        $this->actingAsConfirmed($admin)
            ->patch(route('admin.feedback.status', $thread), [
                'status' => FeedbackThread::STATUS_ARCHIVED,
            ])
            ->assertRedirect();

        $this->actingAs($user)->post(route('feedback.messages.store', $thread), [
            'message' => 'encore',
        ])->assertForbidden();
    }

    public function test_show_payload_hides_identity_when_not_requested(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Aventure']);
        $thread = $this->makeThread($user, false);

        $this->actingAs($user)
            ->get(route('feedback.show', $thread))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pages/feedback/Show')
                ->where('thread.messages.0.show_identity', false)
                ->where('thread.messages.0.author_name', 'Utilisateur')
                ->where('thread.messages.0.author_avatar', null)
                ->where('thread.last_show_identity', false));
    }

    public function test_show_payload_remembers_last_identity_choice(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PLAYER, 'name' => 'Aventure']);
        $thread = $this->makeThread($user, true);
        $thread->forceFill(['user_notify_email' => true])->save();

        $this->actingAs($user)
            ->get(route('feedback.show', $thread))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('thread.last_show_identity', true)
                ->where('thread.user_notify_email', true));
    }

    private function makeThread(User $user, bool $show_identity = true): FeedbackThread
    {
        $thread = FeedbackThread::query()->create([
            'user_id' => $user->id,
            'type' => 'bug',
            'status' => FeedbackThread::STATUS_OPEN,
            'subject_preview' => 'Bouton cassé',
            'last_message_at' => now(),
            'staff_unread_count' => 1,
        ]);

        FeedbackMessage::query()->create([
            'feedback_thread_id' => $thread->id,
            'author_id' => $user->id,
            'author_role' => FeedbackMessage::AUTHOR_USER,
            'show_identity' => $show_identity,
            'body' => 'Bouton cassé',
        ]);

        return $thread;
    }
}
