<?php

namespace App\Providers;

use App\Services\ImageUploadService;
use App\Services\SiteCacheService;
use Filament\Forms\Components\FileUpload;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\ViewErrorBag;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production') || request()->header('X-Forwarded-Proto') === 'https' || request()->secure()) {
            URL::forceScheme('https');
        }

        // El rol 'super_admin' tiene acceso total e incondicional a todos los recursos y policies
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        View::share('errors', new ViewErrorBag);

        // Registro de Observers para gestión segura de archivos físicos en disco
        \App\Models\Producto::observe(\App\Observers\ProductoObserver::class);

        // Invalidación automática de caché pública (TTFB) al modificar contenido en Filament/BD
        $invalidateCache = static function (object $model): void {
            if ($model instanceof \App\Models\Site) {
                SiteCacheService::bumpSite($model->id);
                SiteCacheService::bumpAll();

                return;
            }

            if (isset($model->site_id) && $model->site_id) {
                SiteCacheService::bumpSite($model->site_id);

                return;
            }

            SiteCacheService::bumpAll();
        };

        foreach ([
            \App\Models\Site::class,
            \App\Models\Respuesta::class,
            \App\Models\Seccion::class,
            \App\Models\Pregunta::class,
            \App\Models\Plantilla::class,
            \App\Models\Producto::class,
            \App\Models\Variante::class,
            \App\Models\Categoria::class,
            \App\Models\Subcategoria::class,
            \App\Models\Marca::class,
            \App\Models\Servicio::class,
            \App\Models\Servicios::class,
            \App\Models\ProductoTienda::class,
        ] as $modelClass) {
            $modelClass::saved($invalidateCache);
            $modelClass::deleted($invalidateCache);
        }

        // Asegurar que las carpetas de subida temporal de Livewire existan y tengan permisos
        $tmpDirectories = [
            storage_path('app/livewire-tmp'),
            storage_path('app/public/livewire-tmp'),
            storage_path('app/private/livewire-tmp'),
            storage_path('app/public'),
            storage_path('app/private'),
        ];
        foreach ($tmpDirectories as $dir) {
            if (! file_exists($dir)) {
                @mkdir($dir, 0777, true);
            }
        }

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): HtmlString => new HtmlString('
                <script>
                    document.addEventListener("DOMContentLoaded", () => {
                        const showUploadErrorNotification = (msg) => {
                            const errorText = msg || "El archivo excede el tamaño máximo permitido de 5MB.";
                            if (window.FilamentNotification) {
                                new FilamentNotification()
                                    .title("Error al subir imagen")
                                    .body(errorText)
                                    .danger()
                                    .send();
                            } else {
                                alert(errorText);
                            }
                        };

                        window.addEventListener("livewire-upload-error", (e) => {
                            showUploadErrorNotification("El archivo excede el tamaño máximo permitido de 5MB.");
                        });

                        document.addEventListener("FilePond:error", (e) => {
                            showUploadErrorNotification("El archivo excede el tamaño máximo permitido de 5MB.");
                        });
                    });
                </script>
            ')
        );

        FileUpload::macro('webp5Mb', function (string|\Closure|null $directory = null, ?string $disk = null) {
            /** @var FileUpload $this */
            $component = $this
                ->image()
                ->maxSize(5120) // 5MB max limit (5120 KB)
                ->validationMessages([
                    'max' => 'El archivo excede el tamaño máximo permitido de 5MB.',
                ]);

            if ($directory !== null) {
                $component->directory($directory);
            }
            if ($disk) {
                $component->disk($disk);
            }

            return $component->saveUploadedFileUsing(function (TemporaryUploadedFile $file, FileUpload $comp) {
                $dir = $comp->getDirectory() ?? 'uploads';
                $diskName = $comp->getDiskName() ?? 'public';

                return ImageUploadService::processAndSave($file, $dir, $diskName);
            });
        });
    }
}
