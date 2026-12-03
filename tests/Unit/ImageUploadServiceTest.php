<?php

namespace Tests\Unit;

use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Tests\TestCase;

class ImageUploadServiceTest extends TestCase
{
    public function test_image_upload_service_stores_file()
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('test_product.jpg', 100, 'image/jpeg');

        // Create a temporary uploaded file mock
        $tempFile = $this->createMock(TemporaryUploadedFile::class);
        $tempFile->method('getRealPath')->willReturn($file->getRealPath());
        $tempFile->method('getClientOriginalName')->willReturn('test_product.jpg');
        $tempFile->method('store')->willReturnCallback(function ($dir, $disk) use ($file) {
            return Storage::disk($disk)->putFile($dir, $file);
        });

        $path = ImageUploadService::processAndSave($tempFile, 'productos', 'public');

        $this->assertNotEmpty($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_webp_image_is_stored_without_compression_or_resizing()
    {
        Storage::fake('public');

        $rawWebp = "RIFF\x24\x00\x00\x00WEBPVP8 \x18\x00\x00\x00\x30\x01\x00\x9d\x01\x2a\x01\x00\x01\x00\x02\x00\x34\x25\xa4\x00\x03\x70\x00\xfe\xfb\xfd\x50\x00";
        $tmpPath = sys_get_temp_dir().'/test_original_'.uniqid().'.webp';
        file_put_contents($tmpPath, $rawWebp);

        try {
            $tempFile = $this->createMock(TemporaryUploadedFile::class);
            $tempFile->method('getRealPath')->willReturn($tmpPath);
            $tempFile->method('getClientOriginalName')->willReturn('banner.webp');
            $tempFile->method('getClientOriginalExtension')->willReturn('webp');
            $tempFile->method('getMimeType')->willReturn('image/webp');

            $path = ImageUploadService::processAndSave($tempFile, 'productos', 'public');

            $this->assertStringEndsWith('.webp', $path);
            Storage::disk('public')->assertExists($path);
            $this->assertSame($rawWebp, Storage::disk('public')->get($path));
        } finally {
            @unlink($tmpPath);
        }
    }
}
