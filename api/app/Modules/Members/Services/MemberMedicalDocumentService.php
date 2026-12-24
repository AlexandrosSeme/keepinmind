<?php

declare(strict_types=1);

namespace App\Modules\Members\Services;

use App\Modules\Members\Models\Member;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Doctor certificates for a member. Pages are stored as small JPEGs on the
 * private disk. The members row keeps only the relative paths.
 */
final class MemberMedicalDocumentService
{
    private const DISK = 'local';

    private const DIRECTORY = 'member-notes';

    /** Longest side of a stored page. Readable, and small across 1000+ members. */
    private const MAX_SIDE = 800;

    private const JPEG_QUALITY = 42;

    /** One page stays under this. A note is at most four pages. */
    private const MAX_BYTES = 160_000;

    /**
     * @param  array<int, UploadedFile>  $pages
     */
    public function store(Member $member, array $pages): Member
    {
        $jpegs = [];

        foreach (array_values($pages) as $page) {
            $jpeg = $this->toJpeg($page);

            if ($jpeg === null) {
                throw new \InvalidArgumentException('The medical document could not be compressed.');
            }

            $jpegs[] = $jpeg;
        }

        $this->deleteFiles($member);

        $stamp = Str::lower(Str::random(8));
        $paths = [];

        foreach ($jpegs as $index => $jpeg) {
            $path = self::DIRECTORY.'/'.$member->id.'-'.$stamp.'-'.($index + 1).'.jpg';
            Storage::disk(self::DISK)->put($path, $jpeg);
            $paths[] = $path;
        }

        $member->forceFill(['medical_document' => $paths])->save();

        return $member->refresh();
    }

    public function delete(Member $member): Member
    {
        $this->deleteFiles($member);
        $member->forceFill(['medical_document' => null])->save();

        return $member->refresh();
    }

    /**
     * @return array{content: string, mime: string}
     */
    public function read(Member $member, int $page): array
    {
        $paths = $this->paths($member);
        $path = $paths[$page - 1] ?? null;

        if ($path === null || ! Storage::disk(self::DISK)->exists($path)) {
            throw new \RuntimeException('Medical document not found.');
        }

        return [
            'content' => (string) Storage::disk(self::DISK)->get($path),
            'mime' => 'image/jpeg',
        ];
    }

    public function pageCount(Member $member): int
    {
        return count($this->paths($member));
    }

    /** @return array<int, string> */
    private function paths(Member $member): array
    {
        $stored = $member->medical_document;

        if (! is_array($stored)) {
            return [];
        }

        return array_values(array_filter($stored, fn ($path): bool => is_string($path) && $path !== ''));
    }

    private function deleteFiles(Member $member): void
    {
        $this->deletePaths($this->paths($member));

        $prefix = $member->id.'-';
        foreach (Storage::disk(self::DISK)->files(self::DIRECTORY) as $file) {
            if (str_starts_with(basename($file), $prefix)) {
                Storage::disk(self::DISK)->delete($file);
            }
        }
    }

    /** @param  array<int, string>  $paths */
    private function deletePaths(array $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /**
     * Longest side 800px. Quality drops until the page is under the byte cap.
     * Returns null when GD cannot decode the file.
     */
    private function toJpeg(UploadedFile $file): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring((string) $file->getContent());

        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height, 1));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height,
        );

        imagedestroy($source);

        $jpeg = $this->encodeJpeg($canvas);
        imagedestroy($canvas);

        return $jpeg;
    }

    /** @param  \GdImage  $canvas */
    private function encodeJpeg($canvas): ?string
    {
        $smallest = null;

        for ($quality = self::JPEG_QUALITY; $quality >= 28; $quality -= 7) {
            ob_start();
            imagejpeg($canvas, null, $quality);
            $jpeg = ob_get_clean();

            if (! is_string($jpeg) || $jpeg === '') {
                continue;
            }

            $smallest = $jpeg;

            if (strlen($jpeg) <= self::MAX_BYTES) {
                return $jpeg;
            }
        }

        return $smallest;
    }
}
