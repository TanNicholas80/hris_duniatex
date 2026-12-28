<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ImageCompressionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageCompressionServiceTest extends TestCase
{
    public function test_compresses_high_resolution_image_to_at_most_2mb_on_private_local_disk(): void
    {
        Storage::fake('local');

        // Generate a noisy high-resolution PNG (> 2MB uncompressed/noisy) to prove real compression
        $tmpFile = tempnam(sys_get_temp_dir(), 'hris_img_');
        $pngPath = $tmpFile.'.png';
        rename($tmpFile, $pngPath);

        $gd = imagecreatetruecolor(2400, 1800);
        for ($y = 0; $y < 1800; $y += 4) {
            for ($x = 0; $x < 2400; $x += 4) {
                $color = imagecolorallocate($gd, ($x * 7 + $y) % 256, ($y * 5) % 256, (($x + $y) * 3) % 256);
                imagefilledrectangle($gd, $x, $y, $x + 3, $y + 3, $color);
            }
        }
        imagepng($gd, $pngPath, 0);
        imagedestroy($gd);

        $uploaded = new UploadedFile($pngPath, 'large-photo.png', 'image/png', null, true);

        $service = new ImageCompressionService();
        $storedPath = $service->compressAndStore($uploaded, 42, 'photo');

        Storage::disk('local')->assertExists($storedPath);
        $this->assertStringStartsWith('employees/42/photo-', $storedPath);
        $this->assertStringEndsWith('.jpg', $storedPath);
        $this->assertLessThanOrEqual(2 * 1024 * 1024, Storage::disk('local')->size($storedPath));

        // Replacing removes previous file
        $secondUpload = UploadedFile::fake()->image('next.jpg', 800, 600);
        $secondPath = $service->compressAndStore($secondUpload, 42, 'photo', $storedPath);

        Storage::disk('local')->assertMissing($storedPath);
        Storage::disk('local')->assertExists($secondPath);

        @unlink($pngPath);
    }
}
