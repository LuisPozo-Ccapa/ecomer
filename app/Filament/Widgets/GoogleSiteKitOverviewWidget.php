<?php

namespace App\Filament\Widgets;

use App\Models\Site;
use App\Services\Google\GoogleAnalyticsService;
use App\Services\Google\GoogleSearchConsoleService;
use App\Services\Google\PageSpeedService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GoogleSiteKitOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 10;

    public static function canView(): bool
    {
        return Site::whereHas('googleIntegration', fn ($q) => $q->whereNotNull('access_token'))->exists();
    }

    protected function getStats(): array
    {
        $site = Site::with('googleIntegration')
            ->whereHas('googleIntegration', fn ($q) => $q->whereNotNull('access_token'))
            ->first();

        if (! $site) {
            return [];
        }

        $ga4 = GoogleAnalyticsService::getSummary($site, 28);
        $gsc = GoogleSearchConsoleService::getSummary($site, 28);
        $psi = PageSpeedService::analyze(url('/'), 'mobile');

        return [
            Stat::make('Usuarios Activos (28d)', number_format($ga4['users']))
                ->description('Sesiones: '.number_format($ga4['sessions']).' | Vistas: '.number_format($ga4['pageViews']))
                ->color('primary'),

            Stat::make('Clics en Google (28d)', number_format($gsc['clicks']))
                ->description('Impresiones: '.number_format($gsc['impressions']).' | CTR: '.$gsc['ctr'].'%')
                ->color('success'),

            Stat::make('PageSpeed Móvil', $psi['score'] !== null ? $psi['score'].' / 100' : 'Sin datos')
                ->description($psi['lcp'] ? "LCP: {$psi['lcp']} | CLS: {$psi['cls']}" : 'Configura GOOGLE_PAGESPEED_API_KEY o dominio público')
                ->color(($psi['score'] ?? 0) >= 90 ? 'success' : (($psi['score'] ?? 0) >= 50 ? 'warning' : 'gray')),
        ];
    }
}
