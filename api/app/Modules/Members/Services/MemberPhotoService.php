<?php

declare(strict_types=1);

namespace App\Modules\Members\Services;

use App\Modules\Members\Models\Member;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Member photo storage. Photos live on the private `local` disk and are
 * never exposed as static files — they stream only through authenticated
 * API endpoints (staff view endpoints, the member's own portal endpoints),
 * so a photo cannot be fetched by guessing a URL.
 */
final class MemberPhotoService
{
    private const DISK = 'local';

    private const DIRECTORY = 'member-photos';

    /** Longest side stored for a portrait. Small enough for 1000+ members. */
    private const MAX_SIDE = 480;

    private const JPEG_QUALITY = 70;

    /** Stored file stays under this even for a detailed photo. */
    private const MAX_BYTES = 90_000;

    /** Extension => MIME for the formats accepted on upload. */
    private const MIME_MAP = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /**
     * Store (or replace) the member's photo.
     */
    public function store(Member $member, UploadedFile $file): Member
    {
        $jpeg = $this->toJpeg($file);

        if ($jpeg === null) {
            throw new \InvalidArgumentException('The photo could not be compressed.');
        }

        $this->deleteFile($member);

        $path = self::DIRECTORY.'/'.$member->id.'-'.Str::lower(Str::random(10)).'.jpg';

        Storage::disk(self::DISK)->put($path, $jpeg);

        $member->forceFill(['photo_path' => $path])->save();

        return $member->refresh();
    }

    /**
     * Remove the member's photo.
     */
    public function delete(Member $member): Member
    {
        $this->deleteFile($member);

        $member->forceFill(['photo_path' => null])->save();

        return $member->refresh();
    }

    /**
     * @return array{content: string, mime: string}
     *
     * @throws \App\Modules\Members\Exceptions\PhotoNotFoundException
     */
    public function read(Member $member): array
    {
        if ($member->photo_path === null || ! Storage::disk(self::DISK)->exists($member->photo_path)) {
            throw new \App\Modules\Members\Exceptions\PhotoNotFoundException();
        }

        $extension = strtolower(pathinfo($member->photo_path, PATHINFO_EXTENSION));

        return [
            'content' => (string) Storage::disk(self::DISK)->get($member->photo_path),
            'mime' => self::MIME_MAP[$extension] ?? 'application/octet-stream',
        ];
    }

    public function hasPhoto(Member $member): bool
    {
        return $member->photo_path !== null;
    }

    private function deleteFile(Member $member): void
    {
        if ($member->photo_path !== null) {
            Storage::disk(self::DISK)->delete($member->photo_path);
        }
    }

    /**
     * Longest side 480px. Quality drops until the file is under the byte cap.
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

        for ($quality = self::JPEG_QUALITY; $quality >= 45; $quality -= 8) {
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
