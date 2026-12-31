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

    public function test_html_named_as_pdf_is_not_an_inline_preview(): void // pragma: allowlist secret
    {
        $meta = FeedbackAttachmentInspector::inspect(
            $this->uploadedWithContents(
                'rapport.pdf',
                '<!DOCTYPE html><html><body><script>document.cookie</script></body></html>',
            )
        );

        $this->assertSame('text/html', FeedbackAttachmentInspector::normalizedMime($meta['mime']));
        $this->assertFalse(FeedbackAttachmentInspector::isInlinePreview($meta['kind'])); // pragma: allowlist secret
        $this->assertFalse(FeedbackAttachmentInspector::isSafeInlineMime('pdf', $meta['mime'])); // pragma: allowlist secret
    }

    public function test_svg_named_as_png_is_not_an_inline_preview(): void // pragma: allowlist secret
    {
        $meta = FeedbackAttachmentInspector::inspect(
            $this->uploadedWithContents(
                'shot.png',
                '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            )
        );

        $this->assertSame('image/svg+xml', FeedbackAttachmentInspector::normalizedMime($meta['mime']));
        $this->assertFalse(FeedbackAttachmentInspector::isInlinePreview($meta['kind'])); // pragma: allowlist secret
    }

    public function test_real_pdf_bytes_stay_inline_preview(): void // pragma: allowlist secret
    {
        $meta = FeedbackAttachmentInspector::inspect(
            $this->uploadedWithContents('fiche.pdf', "%PDF-1.1\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n")
        );

        $this->assertSame('pdf', $meta['kind']);
        $this->assertSame('application/pdf', FeedbackAttachmentInspector::normalizedMime($meta['mime']));
        $this->assertTrue(FeedbackAttachmentInspector::isSafeInlineMime('pdf', $meta['mime'])); // pragma: allowlist secret
    }

    private function uploadedWithContents(string $name, string $contents): UploadedFile // pragma: allowlist secret
    {
        $path = tempnam(sys_get_temp_dir(), 'feedback-att-');
        $handle = fopen($path, 'wb');
        fwrite($handle, $contents);
        fclose($handle);

        return new UploadedFile($path, $name, null, null, true); // pragma: allowlist secret
    }
}
