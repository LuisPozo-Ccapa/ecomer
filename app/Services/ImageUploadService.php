<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use WebPConvert\WebPConvert;

class ImageUploadService
{
    /**
     * Devuelve el perfil óptimo (maxWidth, maxSizeKb, minQuality) según el directorio de destino.
     *
     * @return array{maxWidth: int, maxSizeKb: int, minQuality: int}
     */
    public static function profileForDirectory(string $directory): array
    {
        $dir = strtolower($directory);

        if (str_contains($dir, 'marcas')) {
            return ['maxWidth' => 400, 'maxSizeKb' => 60, 'minQuality' => 80];
        }

        if (str_contains($dir, 'productos') || str_contains($dir, 'variantes')) {
            return ['maxWidth' => 800, 'maxSizeKb' => 100, 'minQuality' => 80];
        }

        if (str_contains($dir, 'categorias') || str_contains($dir, 'subcategorias')) {
            return ['maxWidth' => 600, 'maxSizeKb' => 80, 'minQuality' => 80];
        }

        if (str_contains($dir, 'servicios')) {
            return ['maxWidth' => 800, 'maxSizeKb' => 120, 'minQuality' => 78];
        }

        return ['maxWidth' => 1920, 'maxSizeKb' => 180, 'minQuality' => 75];
    }

    /**
     * Process an uploaded file, limit size and convert to WebP format.
     */
    public static function processAndSave(
        TemporaryUploadedFile $file,
        string $directory = 'uploads',
        string $disk = 'public',
        ?int $maxWidth = null,
        ?int $maxSizeKb = null,
        ?int $minQuality = null
    ): string {
        $directory = trim($directory, '/');
        $profile = self::profileForDirectory($directory);
        $maxWidth ??= $profile['maxWidth'];
        $maxSizeKb ??= $profile['maxSizeKb'];
        $minQuality ??= $profile['minQuality'];

        try {
            $realPath = self::getAbsoluteFilePath($file);

            if ($realPath && file_exists($realPath) && is_file($realPath) && filesize($realPath) > 0) {
                // Si el archivo ya es WebP y cumple dimensiones y peso, conservarlo íntegro; si excede, optimizarlo
                if (self::isAlreadyWebp($file, $realPath)) {
                    $info = @getimagesize($realPath);
                    $currW = is_array($info) ? (int) ($info[0] ?? 0) : 0;
                    $currSize = (int) filesize($realPath);

                    if ($currW > $maxWidth || $currSize > ($maxSizeKb * 1024)) {
                        ImageOptimizerService::optimizeImage($realPath, $maxWidth, $maxSizeKb, $minQuality);
                    }

                    $contents = @file_get_contents($realPath);
                    if (is_string($contents) && strlen($contents) > 0) {
                        $filename = Str::random(40).'.webp';
                        $destinationPath = $directory.'/'.$filename;

                        Storage::disk($disk)->put($destinationPath, $contents);
                        self::syncToPublicPath($destinationPath, $contents);

                        return $destinationPath;
                    }
                }

                // Optimizar la imagen temporal manteniendo alta nitidez
                ImageOptimizerService::optimizeImage($realPath, $maxWidth, $maxSizeKb, $minQuality);

                $tmpWebp = sys_get_temp_dir().'/'.Str::random(40).'.webp';

                if (self::convertToWebp($realPath, $tmpWebp, 85)) {
                    if (file_exists($tmpWebp) && is_file($tmpWebp) && filesize($tmpWebp) > 0) {
                        ImageOptimizerService::optimizeImage($tmpWebp, $maxWidth, $maxSizeKb, $minQuality);
                        $contents = @file_get_contents($tmpWebp);
                        if (is_string($contents) && strlen($contents) > 0) {
                            $filename = Str::random(40).'.webp';
                            $destinationPath = $directory.'/'.$filename;

                            Storage::disk($disk)->put($destinationPath, $contents);

                            // Dual save: sync directly to public_path('storage/...') for servers without working symlinks (cPanel)
                            self::syncToPublicPath($destinationPath, $contents);

                            @unlink($tmpWebp);

                            return $destinationPath;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('ImageUploadService WebP processing exception: '.$e->getMessage());
        }

        // Fallback: store the file with its original format
        $storedPath = null;
        try {
            $storedPath = Storage::disk($disk)->putFile($directory, $file);
        } catch (\Throwable $e) {
            Log::error('ImageUploadService putFile fallback failed: '.$e->getMessage());
        }

        if (! $storedPath) {
            try {
                $storedPath = $file->store($directory, $disk);
            } catch (\Throwable $e) {
                Log::error('ImageUploadService file->store fallback failed: '.$e->getMessage());
            }
        }

        if ($storedPath) {
            try {
                $sourcePath = Storage::disk($disk)->path($storedPath);
                if (file_exists($sourcePath) && is_file($sourcePath)) {
                    ImageOptimizerService::optimizeImage($sourcePath, $maxWidth, $maxSizeKb);
                    $contents = @file_get_contents($sourcePath);
                    if (is_string($contents) && strlen($contents) > 0) {
                        self::syncToPublicPath($storedPath, $contents);
                    }
                }
            } catch (\Throwable $e) {
                // Ignore error if disk path cannot be read
            }

            return $storedPath;
        }

        return '';
    }

    /**
     * Copy file content to public_path('storage/...') if directory exists or can be created.
     */
    private static function syncToPublicPath(string $relativeDestination, string $contents): void
    {
        try {
            $normalized = ltrim($relativeDestination, '/');

            $publicDisk = Storage::disk('public');
            $directory = dirname($normalized);
            if ($directory !== '.' && $directory !== '/' && ! $publicDisk->exists($directory)) {
                $publicDisk->makeDirectory($directory);
            }
            $publicDisk->put($normalized, $contents);
        } catch (\Throwable $e) {
            // Ignore disk sync errors and continue with public mirror fallback
        }

        try {
            $targetPath = public_path('storage/'.ltrim($relativeDestination, '/'));
            $targetDir = dirname($targetPath);

            if (! file_exists($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }

            @file_put_contents($targetPath, $contents);
        } catch (\Throwable $e) {
            // Ignore sync errors
        }
    }

    /**
     * Determine whether the uploaded image is already in WebP format.
     */
    private static function isAlreadyWebp(TemporaryUploadedFile $file, string $realPath): bool
    {
        $imageInfo = @getimagesize($realPath);
        if (is_array($imageInfo) && ($imageInfo[2] ?? null) === IMAGETYPE_WEBP) {
            return true;
        }

        try {
            if (strtolower((string) $file->getMimeType()) === 'image/webp') {
                return true;
            }
        } catch (\Throwable $e) {
            // Ignore mime detection errors
        }

        try {
            if (strtolower((string) $file->getClientOriginalExtension()) === 'webp') {
                return true;
            }
        } catch (\Throwable $e) {
            // Ignore extension detection errors
        }

        return false;
    }

    /**
     * Resolve absolute file path on disk for TemporaryUploadedFile.
     */
    private static function getAbsoluteFilePath(TemporaryUploadedFile $file): ?string
    {
        $candidates = [
            $file->getRealPath(),
            $file->path(),
            $file->getPathname(),
        ];

        try {
            $fileDisk = $file->getDisk();
            if ($fileDisk && $file->getRealPath()) {
                $candidates[] = Storage::disk($fileDisk)->path($file->getRealPath());
            }
        } catch (\Throwable $e) {
            // Ignore if disk path cannot be resolved
        }

        foreach ($candidates as $candidate) {
            if ($candidate && is_string($candidate) && file_exists($candidate) && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Attempt WebP conversion using WebPConvert, Imagick, or GD.
     */
    private static function convertToWebp(string $sourcePath, string $targetPath, int $quality = 82): bool
    {
        try {
            // 1. Try WebPConvert library
            try {
                WebPConvert::convert($sourcePath, $targetPath, [
                    'quality' => $quality,
                    'max-quality' => min(100, $quality + 5),
                ]);
                if (file_exists($targetPath) && filesize($targetPath) > 0) {
                    return true;
                }
            } catch (\Throwable $e) {
                Log::warning('WebPConvert failed: '.$e->getMessage());
            }

            // 2. Try Imagick extension if available
            if (class_exists('\Imagick')) {
                try {
                    $im = new \Imagick($sourcePath);
                    $im->setImageFormat('webp');
                    $im->setImageCompressionQuality($quality);
                    $im->writeImage($targetPath);
                    $im->clear();
                    $im->destroy();
                    if (file_exists($targetPath) && filesize($targetPath) > 0) {
                        return true;
                    }
                } catch (\Throwable $e) {
                    Log::warning('Imagick WebP conversion failed: '.$e->getMessage());
                }
            }

            // 3. Try native GD extension if available and loaded
            if (extension_loaded('gd') && function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
                try {
                    $data = @file_get_contents($sourcePath);
                    if ($data !== false) {
                        $im = @imagecreatefromstring($data);
                        if ($im !== false) {
                            imagealphablending($im, false);
                            imagesavealpha($im, true);
                            $success = @imagewebp($im, $targetPath, $quality);
                            imagedestroy($im);
                            if ($success && file_exists($targetPath) && filesize($targetPath) > 0) {
                                return true;
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('GD WebP conversion failed: '.$e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            Log::warning('convertToWebp top-level exception: '.$e->getMessage());
        }

        return false;
    }
}
