<?php

declare(strict_types=1);

namespace App\Infrastructure\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class FileUploadService
{
    private const ALLOWED_IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const ALLOWED_DOC_TYPES   = ['application/pdf'];
    private const MAX_IMAGE_SIZE      = 5 * 1024 * 1024;   // 5 MB
    private const MAX_DOC_SIZE        = 20 * 1024 * 1024;  // 20 MB

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads')]
        private readonly string $uploadDir,
    ) {}

    /**
     * Uploads a course thumbnail (JPEG/PNG/WebP, max 5 MB).
     * Returns the public URL path (e.g. /uploads/courses/abc123.jpg).
     */
    public function uploadCourseThumbnail(UploadedFile $file): string
    {
        $this->assertMimeType($file, self::ALLOWED_IMAGE_TYPES);
        $this->assertSize($file, self::MAX_IMAGE_SIZE);

        return $this->moveFile($file, 'courses');
    }

    /**
     * Uploads a lesson attachment (PDF, max 20 MB).
     * Returns the public URL path.
     */
    public function uploadLessonAttachment(UploadedFile $file): string
    {
        $this->assertMimeType($file, self::ALLOWED_DOC_TYPES);
        $this->assertSize($file, self::MAX_DOC_SIZE);

        return $this->moveFile($file, 'lessons');
    }

    /**
     * Deletes a previously uploaded file given its public path.
     */
    public function delete(string $publicPath): void
    {
        // Strip leading slash so we can build the absolute path
        $relative  = ltrim($publicPath, '/');
        $absolute  = $this->uploadDir . '/' . ltrim($relative, 'uploads/');

        if (is_file($absolute)) {
            unlink($absolute);
        }
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function moveFile(UploadedFile $file, string $subDir): string
    {
        $targetDir = $this->uploadDir . '/' . $subDir;

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();

        try {
            $file->move($targetDir, $filename);
        } catch (FileException $e) {
            throw new \RuntimeException("Erreur lors de l'envoi du fichier : " . $e->getMessage(), 0, $e);
        }

        return '/uploads/' . $subDir . '/' . $filename;
    }

    /** @param string[] $allowed */
    private function assertMimeType(UploadedFile $file, array $allowed): void
    {
        if (!in_array($file->getMimeType(), $allowed, true)) {
            throw new \InvalidArgumentException(
                sprintf('Type de fichier non autorisé : %s. Autorisés : %s', $file->getMimeType(), implode(', ', $allowed))
            );
        }
    }

    private function assertSize(UploadedFile $file, int $maxBytes): void
    {
        if ($file->getSize() > $maxBytes) {
            throw new \InvalidArgumentException(
                sprintf('Fichier trop volumineux (%d Mo max).', intdiv($maxBytes, 1024 * 1024))
            );
        }
    }
}
