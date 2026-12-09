<?php

declare(strict_types=1);

namespace App\Infrastructure\Document;

/** Facsimiles are provisioned by AD login in private document storage, never by display name. */
final class OpinionSignature
{
    public function __construct(private readonly string $directory)
    {
    }

    public function dataUri(string $login): ?string
    {
        if (preg_match('/\A[a-z0-9][a-z0-9._-]{0,127}\z/iD', $login) !== 1) {
            return null;
        }
        $path = $this->directory . '/' . strtolower($login) . '.png';
        if (!is_file($path)) {
            return null;
        }
        $bytes = file_get_contents($path);
        if ($bytes === false || strlen($bytes) > 2 * 1024 * 1024 || !str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw new \RuntimeException('Cannot read configured opinion signature.');
        }
        // A readable IHDR does not prove that the PNG contains decodable pixels.
        set_error_handler(static function (int $severity, string $message): never {
            throw new \RuntimeException('Invalid opinion signature image.');
        });
        try {
            $dimensions = getimagesizefromstring($bytes);
            if ($dimensions === false || $dimensions[2] !== IMAGETYPE_PNG || $dimensions[0] > 4000 || $dimensions[1] > 4000) {
                throw new \RuntimeException('Invalid opinion signature image.');
            }
            $image = imagecreatefromstring($bytes);
            if ($image === false) {
                throw new \RuntimeException('Invalid opinion signature image.');
            }
            imagedestroy($image);
        } finally {
            restore_error_handler();
        }
        return 'data:image/png;base64,' . base64_encode($bytes);
    }
}
