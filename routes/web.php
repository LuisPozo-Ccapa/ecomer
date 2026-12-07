<?php

use App\Http\Controllers\PlantillasController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitePageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\LibroReclamacionesController;
use App\Models\Site;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/robots.txt', [RobotsController::class, 'index'])->name('robots.txt');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap', [SitemapController::class, 'index']);
Route::get('/sitemap_index.xml', [SitemapController::class, 'index']);
Route::get('/sitemap.php', [SitemapController::class, 'index']);

Route::get('/producto/{slug}', function (string $slug) {
    return redirect('/productos?producto=' . urlencode($slug), 301);
})->name('producto.clean');



Route::get('/', function () {
    return app(SitePageController::class)->show('Inicio');
})->name('welcome');

Route::get('/plantillas', [PlantillasController::class, 'index'])->name('plantillas.index');

Route::get('/plantillas/{plantilla:slug}/catalogo/descargar-pdf', [PlantillasController::class, 'descargarCatalogo'])
    ->middleware('throttle:6,1')
    ->name('plantillas.descargarCatalogo');

Route::get('/plantillas/{plantilla:slug}/{seccion?}', [PlantillasController::class, 'preview'])
    ->where('seccion', '[a-zA-Z0-9\-]+')
    ->name('plantillas.preview');

Route::get('/storage/{path}', function (string $path) {
    // 1. Blindaje Fase 1: Detección y bloqueo inmediato de secuencias de escape de directorio o caracteres nulos
    if (str_contains($path, '..') || str_contains($path, "\0") || str_contains($path, '\\')) {
        abort(404);
    }

    $cleanPath = ltrim($path, '/');
    $extension = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));

    // 2. Lista blanca estricta de extensiones web públicas autorizadas
    $allowedExtensions = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'pdf', 'ico'];
    if (! in_array($extension, $allowedExtensions, true)) {
        abort(404);
    }

    $allowedBases = array_filter([
        realpath(storage_path('app/public')),
        realpath(public_path('storage')),
    ]);

    $candidatePaths = [
        storage_path('app/public/' . $cleanPath),
        public_path('storage/' . $cleanPath),
    ];

    foreach ($candidatePaths as $candidate) {
        $realPath = realpath($candidate);

        // 3. Verificación de frontera canónica estricta con realpath()
        if ($realPath !== false && is_file($realPath)) {
            $isAllowed = false;
            foreach ($allowedBases as $base) {
                if (str_starts_with($realPath, $base . DIRECTORY_SEPARATOR) || $realPath === $base) {
                    $isAllowed = true;
                    break;
                }
            }

            if ($isAllowed) {
                $mimeType = @mime_content_type($realPath) ?: match ($extension) {
                    'svg' => 'image/svg+xml',
                    'pdf' => 'application/pdf',
                    default => 'image/webp',
                };

                return response()->file($realPath, [
                    'Content-Type' => $mimeType,
                    'Cache-Control' => 'public, max-age=31536000, immutable',
                ]);
            }
        }
    }

    // 4. Si es imagen pero no existe físicamente en disco, servir placeholder SVG seguro
    if (in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'svg', 'gif'], true)) {
        $placeholderSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300"><rect width="400" height="300" fill="#F3F4F6"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9CA3AF" font-family="sans-serif" font-size="16">Imagen no encontrada</text></svg>';

        return response($placeholderSvg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-cache',
        ]);
    }

    abort(404);
})->where('path', '.*')->name('storage.local');

Route::get('/limpiar-cache-opcache', function () {
    abort_unless(app()->isLocal(), 404);

    if (function_exists('opcache_reset')) {
        @opcache_reset();
    }

    $compiledPaths = array_filter(array_unique([
        config('view.compiled'),
        env('VIEW_COMPILED_PATH'),
        storage_path('framework/views'),
        storage_path('framework/cache'),
        storage_path('framework/sessions'),
    ]));

    foreach ($compiledPaths as $path) {
        if ($path && is_dir($path)) {
            $files = glob($path . '/*');
            if (is_array($files)) {
                foreach ($files as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
            }
        }
    }

    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    return 'Caché de vistas compilaras (VIEW_COMPILED_PATH), OPcache y Laravel limpiados exitosamente.';
});

Route::get('/comprobar-archivos', function () {
    abort_unless(app()->isLocal(), 404);

    $filePath = app_path('Filament/Resources/Sites/Schemas/SiteForm.php');
    if (! file_exists($filePath)) {
        return response()->json(['error' => 'El archivo no existe en: ' . $filePath]);
    }
    $content = file_get_contents($filePath);
    $hasCheckboxList = str_contains($content, "CheckboxList::make('tiendas')");
    $hasSelectMultiple = str_contains($content, "Select::make('tiendas')");
    $hasOldMultiSelect = str_contains($content, "MultiSelect::make('tiendas')");

    return response()->json([
        'ruta_archivo_en_servidor' => $filePath,
        'fecha_ultima_modificacion' => date('Y-m-d H:i:s', filemtime($filePath)),
        'resultado' => $hasCheckboxList ? '✅ ARCHIVO NUEVO CON CHECKBOXLIST (Permite marcar/desmarcar con casillas)' : ($hasSelectMultiple ? 'SEPARADO' : ($hasOldMultiSelect ? '❌ ARCHIVO VIEJO' : 'DESCONOCIDO')),
    ]);
});

Route::get('/catalogo/descargar-pdf', [SitePageController::class, 'descargarCatalogo'])
    ->middleware('throttle:6,1')
    ->name('catalogo.descargar');
Route::get('/{dominio}/catalogo/descargar-pdf', [SitePageController::class, 'descargarCatalogo'])
    ->middleware('throttle:6,1')
    ->name('catalogo.descargar1');
Route::get('/{param1}/{param2}/catalogo/descargar-pdf', [SitePageController::class, 'descargarCatalogo'])
    ->middleware('throttle:6,1')
    ->name('catalogo.descargar2');

Route::post('/libro-de-reclamaciones', [LibroReclamacionesController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('libro-reclamaciones.store');
Route::post('/{dominio}/libro-de-reclamaciones', [LibroReclamacionesController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('libro-reclamaciones.store.dominio');
Route::post('/{param1}/{param2}/libro-de-reclamaciones', [LibroReclamacionesController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('libro-reclamaciones.store.slug');

Route::middleware(['web', 'auth'])
    ->prefix('admin/google-sitekit')
    ->name('admin.google-sitekit.')
    ->group(function () {
        Route::get('/redirect/{site}', [\App\Http\Controllers\Admin\GoogleSiteKitController::class, 'redirect'])->name('redirect');
        Route::get('/callback', [\App\Http\Controllers\Admin\GoogleSiteKitController::class, 'callback'])->name('callback');
        Route::post('/disconnect/{site}', [\App\Http\Controllers\Admin\GoogleSiteKitController::class, 'disconnect'])->name('disconnect');
        Route::post('/sitemap/{site}', [\App\Http\Controllers\Admin\GoogleSiteKitController::class, 'submitSitemap'])->name('sitemap');
    });

Route::get('/{seccion}', [SitePageController::class, 'show'])->name('sitios.seccion');
Route::get('/{dominio}/{seccion}', [SitePageController::class, 'show'])->name('sitios.show');
Route::get('/{param1}/{param2}/{param3}', [SitePageController::class, 'show'])->name('sitios.show3');

use App\Http\Controllers\DeployWebhookController;

Route::post('/api/deploy/run-tasks', [DeployWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->middleware('throttle:5,1');

Route::post('/deploy/run-tasks', [DeployWebhookController::class, 'handle'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->middleware('throttle:5,1');

