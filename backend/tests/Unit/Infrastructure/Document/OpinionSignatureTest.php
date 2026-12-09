<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Document;

use App\Infrastructure\Document\OpinionSignature;
use PHPUnit\Framework\TestCase;

final class OpinionSignatureTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/ic-signatures-' . bin2hex(random_bytes(8));
        mkdir($this->directory, 0700);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $path) {
            unlink($path);
        }
        rmdir($this->directory);
    }

    public function testResolvesOnlyExactLoginAndEmbedsTheImage(): void
    {
        $png = file_get_contents(__DIR__ . '/../../../../resources/documents/shlz-logo.png');
        self::assertIsString($png);
        file_put_contents($this->directory . '/test.expert.png', $png);
        $signatures = new OpinionSignature($this->directory);
        self::assertSame('data:image/png;base64,' . base64_encode($png), $signatures->dataUri('TEST.EXPERT'));
        self::assertNull($signatures->dataUri('other.expert'));
        self::assertNull($signatures->dataUri('../test.expert'));
        self::assertNull($signatures->dataUri(''));
    }

    public function testTruncatedPngWithValidDimensionsCannotBePublished(): void
    {
        $png = file_get_contents(__DIR__ . '/../../../../resources/documents/shlz-logo.png');
        self::assertIsString($png);
        file_put_contents($this->directory . '/test.expert.png', substr($png, 0, 33));
        $this->expectException(\RuntimeException::class);
        (new OpinionSignature($this->directory))->dataUri('test.expert');
    }

    public function testRestoresCallerErrorHandlerAfterInvalidImage(): void
    {
        file_put_contents($this->directory . '/test.expert.png', "\x89PNG\r\n\x1a\n");
        $observed = false;
        set_error_handler(static function () use (&$observed): bool {
            $observed = true;
            return true;
        });
        try {
            try {
                (new OpinionSignature($this->directory))->dataUri('test.expert');
                self::fail('Image without pixel data must fail');
            } catch (\App\Infrastructure\Document\OpinionDocumentException) {
                // Decoding failed; the caller handler must still be restored.
            }
            trigger_error('Caller handler probe', E_USER_WARNING);
            self::assertTrue($observed);
        } finally {
            restore_error_handler();
        }
    }

    public function testCorruptedConfiguredSignatureFailsInsteadOfPublishingUnsigned(): void
    {
        file_put_contents($this->directory . '/test.expert.png', 'not an image');
        $this->expectException(\RuntimeException::class);
        (new OpinionSignature($this->directory))->dataUri('test.expert');
    }
}
