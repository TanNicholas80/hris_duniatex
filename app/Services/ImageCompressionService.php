<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use RuntimeException;

class ImageCompressionService
{
    public const int MAX_BYTES = 2 * 1024 * 1024; // 2 MB

    public function compressAndStore(
        UploadedFile $file,
        int $userId,
        string $type,
        ?string $oldPath = null,
    ): string {
        $maxDimension = in_array($type, ['ktp', 'kk'], true) ? 1600 : 1200;

        $manager = ImageManager::usingDriver(GdDriver::class);
        $image = $manager->decodePath($file->getRealPath());
        $image->orient();
        $image->scaleDown(width: $maxDimension, height: $maxDimension);

        $binary = $this->encodeWithinLimit($image);
        $path = sprintf('employees/%d/%s-%s.jpg', $userId, $type, Str::uuid()->toString());

        Storage::disk('local')->put($path, $binary);

        if ($oldPath !== null && $oldPath !== '' && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return $path;
    }

    private function encodeWithinLimit(ImageInterface $image): string
    {
        $qualities = [85, 75, 65, 55, 45, 35];

        for ($pass = 0; $pass < 5; $pass++) {
            foreach ($qualities as $quality) {
                $encoded = $image->encodeUsingFormat(Format::JPEG, quality: $quality);
                $binary = $encoded->toString();

                if (strlen($binary) <= self::MAX_BYTES) {
                    return $binary;
                }
            }

            $nextWidth = max(300, (int) round($image->width() * 0.75));
            $nextHeight = max(300, (int) round($image->height() * 0.75));
            $image->scaleDown(width: $nextWidth, height: $nextHeight);
        }

        $finalBinary = $image->encodeUsingFormat(Format::JPEG, quality: 25)->toString();
        if (strlen($finalBinary) > self::MAX_BYTES) {
            throw new RuntimeException('Gambar tidak dapat dikompresi di bawah batas maksimal 2MB.');
        }

        return $finalBinary;
    }
}
