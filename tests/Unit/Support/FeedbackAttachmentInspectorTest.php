<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Feedback\FeedbackAttachmentInspector;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FeedbackAttachmentInspectorTest extends TestCase
{
    public function test_double_extension_php_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        FeedbackAttachmentInspector::inspect(
            UploadedFile::fake()->create('photo.php.jpg', 10, 'image/jpeg')
        );
    }

    public function test_zip_is_archive_with_warning(): void
    {
        $meta = FeedbackAttachmentInspector::inspect(
            UploadedFile::fake()->create('pack.zip', 10, 'application/zip')
        );

        $this->assertSame('archive', $meta['kind']);
        $this->assertSame('archive', $meta['warning']);
    }
}
