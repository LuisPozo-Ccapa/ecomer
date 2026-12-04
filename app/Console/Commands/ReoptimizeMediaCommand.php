<?php

namespace App\Console\Commands;

use App\Services\ImageOptimizerService;
use App\Services\ImageUploadService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ReoptimizeMediaCommand extends Command
{
    protected $signature = 'media:reoptimize
                            {--dry-run : Simula la optimización sin modificar archivos}
                            {--path= : Subcarpeta específica dentro de storage/app/public (ej. marcas, productos, sites)}';

    protected $description = 'Re-optimiza imágenes existentes en storage/app/public aplicando perfiles de ancho, peso y calidad mínima';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $subPath = trim((string) $this->option('path'), '/');
        $disk = Storage::disk('public');

        $files = $disk->allFiles($subPath ?: null);
        $extensions = ['webp', 'jpg', 'jpeg', 'png'];

        $scanned = 0;
        $optimized = 0;
        $savedBytes = 0;

        foreach ($files as $relativePath) {
            $ext = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
            if (! in_array($ext, $extensions, true)) {
                continue;
            }

            $scanned++;
            $absolutePath = $disk->path($relativePath);
            if (! file_exists($absolutePath) || ! is_file($absolutePath)) {
                continue;
            }

            $profile = ImageUploadService::profileForDirectory(dirname($relativePath));
            $info = @getimagesize($absolutePath);
            $width = is_array($info) ? (int) ($info[0] ?? 0) : 0;
            $size = (int) filesize($absolutePath);

            if ($width <= $profile['maxWidth'] && $size <= ($profile['maxSizeKb'] * 1024)) {
                continue;
            }

            if ($dryRun) {
                $this->line(sprintf(
                    '[DRY-RUN] %s (%dx%d, %.1f KB) -> máx %dpx / %d KB',
                    $relativePath,
                    $width,
                    is_array($info) ? (int) ($info[1] ?? 0) : 0,
                    $size / 1024,
                    $profile['maxWidth'],
                    $profile['maxSizeKb']
                ));
                $optimized++;
                continue;
            }

            $result = ImageOptimizerService::optimizeImage(
                $absolutePath,
                $profile['maxWidth'],
                $profile['maxSizeKb'],
                $profile['minQuality']
            );

            if (! empty($result['success'])) {
                $newSize = (int) ($result['new_size'] ?? filesize($absolutePath));
                $diff = max(0, $size - $newSize);
                $savedBytes += $diff;
                $optimized++;

                $contents = @file_get_contents($absolutePath);
                if (is_string($contents) && strlen($contents) > 0) {
                    $publicCopy = public_path('storage/'.$relativePath);
                    if (file_exists($publicCopy) && ! is_link(public_path('storage'))) {
                        @file_put_contents($publicCopy, $contents);
                    }
                }

                $this->info(sprintf(
                    'Optimizado: %s (%.1f KB -> %.1f KB)',
                    $relativePath,
                    $size / 1024,
                    $newSize / 1024
                ));
            }
        }

        $this->newLine();
        $this->info(sprintf(
            'Resumen: %d imágenes revisadas, %d %s, %.1f KB ahorrados.',
            $scanned,
            $optimized,
            $dryRun ? 'candidatas a optimizar' : 'optimizadas',
            $savedBytes / 1024
        ));

        return self::SUCCESS;
    }
}
