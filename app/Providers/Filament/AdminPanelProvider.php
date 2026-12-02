<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Resources\Plantillas\Schemas\PlantillaForm;
use App\Filament\Widgets\ExecutiveStatsOverview;
use App\Filament\Widgets\QuickServerActionsWidget;
use App\Filament\Widgets\RecentContactosWidget;
use App\Helpers\IconRegistry;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    '<script>
                        (function() {
                            try {
                                var cg = JSON.parse(localStorage.getItem("collapsedGroups"));
                                if (!Array.isArray(cg)) {
                                    localStorage.setItem("collapsedGroups", "[]");
                                }
                            } catch (e) {
                                localStorage.setItem("collapsedGroups", "[]");
                            }
                        })();
                        function patchLivewireIntercept() {
                            if (window.Livewire && window.Livewire.interceptMessage && !window.__livewire_intercept_patched) {
                                window.__livewire_intercept_patched = true;
                                var originalIntercept = window.Livewire.interceptMessage;
                                window.Livewire.interceptMessage = function(callback) {
                                    return originalIntercept.call(this, function(params) {
                                        var originalOnSuccess = params.onSuccess;
                                        if (typeof originalOnSuccess === "function") {
                                            params.onSuccess = function(successCallback) {
                                                return originalOnSuccess.call(this, function(res) {
                                                    if (!res) res = {};
                                                    if (typeof res.onMorphed !== "function") {
                                                        res.onMorphed = function(cb) {
                                                            try {
                                                                if (typeof cb === "function") cb();
                                                            } catch (e) {
                                                                console.warn("Livewire onMorphed fallback caught error:", e);
                                                            }
                                                        };
                                                    }
                                                    return successCallback.call(this, res);
                                                });
                                            };
                                        }
                                        return callback(params);
                                    });
                                };
                            }
                        }
                        document.addEventListener("livewire:init", patchLivewireIntercept);
                        document.addEventListener("livewire:initialized", patchLivewireIntercept);
                        document.addEventListener("DOMContentLoaded", patchLivewireIntercept);
                        if (window.Livewire) { patchLivewireIntercept(); }
                        document.addEventListener("alpine:init", function() {
                            if (window.Alpine) {
                                var originalStore = window.Alpine.store.bind(window.Alpine);
                                window.Alpine.store = function(name, value) {
                                    if (name === "sidebar" && value) {
                                        value.groupIsCollapsed = function(t) {
                                            return Array.isArray(this.collapsedGroups) && this.collapsedGroups.includes(t);
                                        };
                                        value.collapseGroup = function(t) {
                                            if (!Array.isArray(this.collapsedGroups)) this.collapsedGroups = [];
                                            if (!this.collapsedGroups.includes(t)) this.collapsedGroups = this.collapsedGroups.concat(t);
                                        };
                                        value.toggleCollapsedGroup = function(t) {
                                            if (!Array.isArray(this.collapsedGroups)) this.collapsedGroups = [];
                                            this.collapsedGroups = this.collapsedGroups.includes(t)
                                                ? this.collapsedGroups.filter(function(n) { return n !== t; })
                                                : this.collapsedGroups.concat(t);
                                        };
                                    }
                                    return originalStore.apply(this, arguments);
                                };
                            }
                        });
                    </script>
                    <script>window.__ICON_PICKER_DATA__ = '.json_encode([
                        'svgs' => IconRegistry::getSvgs(),
                        'categories' => PlantillaForm::getIconOptions(),
                    ]).';</script>'
                )
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): View => view('filament.components.topbar-actions')
            )
            ->login(Login::class)
            ->brandName('CCAPA Tecnologías')
            ->brandLogo(fn () => asset('images/logo-ccapa.png'))
            ->brandLogoHeight('2.25rem')
            ->font('Plus Jakarta Sans')
            ->sidebarCollapsibleOnDesktop()
            ->globalSearchDebounce('500ms')
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
            ])
            ->navigationGroups([
                NavigationGroup::make('Catálogo & Almacén'),
                NavigationGroup::make('CMS & Diseño Web'),
                NavigationGroup::make('CRM & Atención'),
                NavigationGroup::make('Configuración')->collapsed(),
                NavigationGroup::make('Seguridad & Accesos')->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationItems([
                NavigationItem::make('sitemap.xml (Ver XML)')
                    ->url(fn (): string => url('/sitemap.xml'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedCodeBracket)
                    ->group('CMS & Diseño Web')
                    ->sort(4)
                    ->visible(fn (): bool => \App\Filament\Pages\Sitemap::canAccess()),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                ExecutiveStatsOverview::class,
                QuickServerActionsWidget::class,
                RecentContactosWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
