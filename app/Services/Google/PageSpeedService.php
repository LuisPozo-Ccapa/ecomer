<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PageSpeedService
{
    /**
     * Consulta PageSpeed Insights v5 (Mobile o Desktop) con caché de 12 horas.
     *
     * @return array{score: int|null, lcp: string|null, cls: string|null, inp: string|null, fcp: string|null, error: string|null}
     */
    public static function analyze(string $url, string $strategy = 'mobile'): array
    {
        $cacheKey = 'pagespeed:'.md5($url.'|'.$strategy);

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($url, $strategy) {
            try {
                $params = [
                    'url' => $url,
                    'strategy' => $strategy,
                    'category' => 'performance',
                ];

                $apiKey = config('services.google_sitekit.pagespeed_api_key');
                if (filled($apiKey)) {
                    $params['key'] = $apiKey;
                }

                $response = Http::timeout(20)->get('https://www.googleapis.com/pagespeedonline/v5/runPagespeed', $params);
                if (! $response->successful()) {
                    return [
                        'score' => null,
                        'lcp' => null,
                        'cls' => null,
                        'inp' => null,
                        'fcp' => null,
                        'error' => 'No se pudo consultar PageSpeed Insights (HTTP '.$response->status().').',
                    ];
                }

                $json = $response->json();
                $lighthouse = $json['lighthouseResult'] ?? [];
                $rawScore = $lighthouse['categories']['performance']['score'] ?? null;
                $audits = $lighthouse['audits'] ?? [];

                return [
                    'score' => $rawScore !== null ? (int) round($rawScore * 100) : null,
                    'lcp' => $audits['largest-contentful-paint']['displayValue'] ?? null,
                    'cls' => $audits['cumulative-layout-shift']['displayValue'] ?? null,
                    'inp' => $audits['interaction-to-next-paint']['displayValue'] ?? null,
                    'fcp' => $audits['first-contentful-paint']['displayValue'] ?? null,
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                return [
                    'score' => null,
                    'lcp' => null,
                    'cls' => null,
                    'inp' => null,
                    'fcp' => null,
                    'error' => $e->getMessage(),
                ];
            }
        });
    }
}
