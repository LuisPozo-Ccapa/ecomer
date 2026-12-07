<?php

namespace App\Services\Google;

use App\Models\Site;
use Google\Service\SearchConsole;
use Google\Service\SearchConsole\SearchAnalyticsQueryRequest;
use Illuminate\Support\Facades\Cache;

class GoogleSearchConsoleService
{
    /**
     * Lista las propiedades verificadas en Google Search Console para la cuenta conectada.
     *
     * @return array<string, string> [siteUrl => siteUrl]
     */
    public static function listSites(Site $site): array
    {
        $client = GoogleClientFactory::forSite($site);
        if (! $client) {
            return [];
        }

        return Cache::remember("gsc_sites:{$site->id}", now()->addMinutes(30), function () use ($client) {
            try {
                $service = new SearchConsole($client);
                $list = $service->sites->listSites();
                $options = [];

                foreach ($list->getSiteEntry() as $entry) {
                    $url = $entry->getSiteUrl();
                    if ($url) {
                        $options[$url] = $url;
                    }
                }

                return $options;
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * Obtiene clics, impresiones, CTR, posición media y top consultas (últimos $days días).
     *
     * @return array{clicks: int, impressions: int, ctr: float, position: float, queries: array<int, array{query: string, clicks: int, impressions: int, ctr: float, position: float}>, error: string|null}
     */
    public static function getSummary(Site $site, int $days = 28): array
    {
        $integration = $site->googleIntegration;
        $siteUrl = $integration?->search_console_site_url;

        if (! $integration?->isConnected() || blank($siteUrl)) {
            return ['clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0, 'queries' => [], 'error' => null];
        }

        return Cache::remember("gsc_summary:{$site->id}:{$days}", now()->addHours(6), function () use ($site, $siteUrl, $days) {
            $client = GoogleClientFactory::forSite($site);
            if (! $client) {
                return ['clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0, 'queries' => [], 'error' => 'Cuenta no conectada.'];
            }

            try {
                $service = new SearchConsole($client);
                $request = new SearchAnalyticsQueryRequest([
                    'startDate' => now()->subDays($days)->toDateString(),
                    'endDate' => now()->subDay()->toDateString(),
                    'dimensions' => ['query'],
                    'rowLimit' => 10,
                ]);

                $response = $service->searchanalytics->query($siteUrl, $request);
                $clicks = 0;
                $impressions = 0;
                $positionSum = 0.0;
                $queries = [];

                foreach ($response->getRows() as $row) {
                    $c = (int) ($row->getClicks() ?? 0);
                    $i = (int) ($row->getImpressions() ?? 0);
                    $pos = round((float) ($row->getPosition() ?? 0), 1);

                    $clicks += $c;
                    $impressions += $i;
                    $positionSum += $pos;

                    $queries[] = [
                        'query' => (string) ($row->getKeys()[0] ?? ''),
                        'clicks' => $c,
                        'impressions' => $i,
                        'ctr' => round(((float) ($row->getCtr() ?? 0)) * 100, 2),
                        'position' => $pos,
                    ];
                }

                $count = count($queries);
                $avgCtr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;
                $avgPos = $count > 0 ? round($positionSum / $count, 1) : 0.0;

                return [
                    'clicks' => $clicks,
                    'impressions' => $impressions,
                    'ctr' => $avgCtr,
                    'position' => $avgPos,
                    'queries' => $queries,
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                return ['clicks' => 0, 'impressions' => 0, 'ctr' => 0.0, 'position' => 0.0, 'queries' => [], 'error' => $e->getMessage()];
            }
        });
    }

    /**
     * Envía el sitemap.xml del sitio a Google Search Console.
     */
    public static function submitSitemap(Site $site, string $sitemapUrl): bool
    {
        $integration = $site->googleIntegration;
        $siteUrl = $integration?->search_console_site_url;

        if (! $integration?->isConnected() || blank($siteUrl)) {
            return false;
        }

        $client = GoogleClientFactory::forSite($site);
        if (! $client) {
            return false;
        }

        try {
            $service = new SearchConsole($client);
            $service->sitemaps->submit($siteUrl, $sitemapUrl);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
