<?php

namespace App\Services\Google;

use App\Models\Site;
use Google\Service\AnalyticsData;
use Google\Service\AnalyticsData\DateRange;
use Google\Service\AnalyticsData\Dimension;
use Google\Service\AnalyticsData\Metric;
use Google\Service\AnalyticsData\RunReportRequest;
use Google\Service\GoogleAnalyticsAdmin;
use Illuminate\Support\Facades\Cache;

class GoogleAnalyticsService
{
    /**
     * Lista las propiedades GA4 accesibles por la cuenta conectada del sitio.
     *
     * @return array<string, string> [propertyId => label]
     */
    public static function listProperties(Site $site): array
    {
        $client = GoogleClientFactory::forSite($site);
        if (! $client) {
            return [];
        }

        return Cache::remember("ga4_props:{$site->id}", now()->addMinutes(30), function () use ($client) {
            try {
                $admin = new GoogleAnalyticsAdmin($client);
                $summaries = $admin->accountSummaries->listAccountSummaries();
                $options = [];

                foreach ($summaries->getAccountSummaries() as $account) {
                    $accountName = $account->getDisplayName();
                    foreach ($account->getPropertySummaries() as $prop) {
                        $propId = $prop->getProperty();
                        if ($propId) {
                            $options[$propId] = "{$prop->getDisplayName()} ({$accountName})";
                        }
                    }
                }

                return $options;
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * Obtiene métricas resumidas y serie diaria de GA4 para los últimos $days días.
     *
     * @return array{users: int, sessions: int, pageViews: int, daily: array<int, array{date: string, users: int, sessions: int}>, error: string|null}
     */
    public static function getSummary(Site $site, int $days = 28): array
    {
        $integration = $site->googleIntegration;
        $propertyId = $integration?->ga4_property_id;

        if (! $integration?->isConnected() || blank($propertyId)) {
            return ['users' => 0, 'sessions' => 0, 'pageViews' => 0, 'daily' => [], 'error' => null];
        }

        return Cache::remember("ga4_summary:{$site->id}:{$days}", now()->addHours(4), function () use ($site, $propertyId, $days) {
            $client = GoogleClientFactory::forSite($site);
            if (! $client) {
                return ['users' => 0, 'sessions' => 0, 'pageViews' => 0, 'daily' => [], 'error' => 'Cuenta no conectada.'];
            }

            try {
                $analytics = new AnalyticsData($client);
                $request = new RunReportRequest([
                    'dateRanges' => [new DateRange(['startDate' => "{$days}daysAgo", 'endDate' => 'today'])],
                    'dimensions' => [new Dimension(['name' => 'date'])],
                    'metrics' => [
                        new Metric(['name' => 'activeUsers']),
                        new Metric(['name' => 'sessions']),
                        new Metric(['name' => 'screenPageViews']),
                    ],
                ]);

                $response = $analytics->properties->runReport($propertyId, $request);
                $users = 0;
                $sessions = 0;
                $pageViews = 0;
                $daily = [];

                foreach ($response->getRows() as $row) {
                    $dateRaw = $row->getDimensionValues()[0]->getValue();
                    $metrics = $row->getMetricValues();
                    $u = (int) ($metrics[0]->getValue() ?? 0);
                    $s = (int) ($metrics[1]->getValue() ?? 0);
                    $pv = (int) ($metrics[2]->getValue() ?? 0);

                    $users += $u;
                    $sessions += $s;
                    $pageViews += $pv;

                    $daily[] = [
                        'date' => strlen($dateRaw) === 8
                            ? substr($dateRaw, 6, 2).'/'.substr($dateRaw, 4, 2)
                            : $dateRaw,
                        'users' => $u,
                        'sessions' => $s,
                    ];
                }

                usort($daily, fn ($a, $b) => strcmp($a['date'], $b['date']));

                return [
                    'users' => $users,
                    'sessions' => $sessions,
                    'pageViews' => $pageViews,
                    'daily' => $daily,
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                return ['users' => 0, 'sessions' => 0, 'pageViews' => 0, 'daily' => [], 'error' => $e->getMessage()];
            }
        });
    }
}
