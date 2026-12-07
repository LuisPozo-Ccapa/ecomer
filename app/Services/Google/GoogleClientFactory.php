<?php

namespace App\Services\Google;

use App\Models\Site;
use App\Models\SiteGoogleIntegration;
use Google\Client as GoogleClient;
use Illuminate\Support\Carbon;
use RuntimeException;

class GoogleClientFactory
{
    public const SCOPES = [
        'https://www.googleapis.com/auth/analytics.readonly',
        'https://www.googleapis.com/auth/webmasters.readonly',
        'https://www.googleapis.com/auth/userinfo.email',
    ];

    /**
     * Crea un cliente base de Google OAuth 2.0 configurado desde services.google_sitekit.
     */
    public static function makeBaseClient(): GoogleClient
    {
        $clientId = config('services.google_sitekit.client_id');
        $clientSecret = config('services.google_sitekit.client_secret');
        $redirectUri = config('services.google_sitekit.redirect_uri') ?: route('admin.google-sitekit.callback');

        if (blank($clientId) || blank($clientSecret)) {
            throw new RuntimeException('Faltan las credenciales GOOGLE_SITEKIT_CLIENT_ID / GOOGLE_SITEKIT_CLIENT_SECRET en .env.');
        }

        $client = new GoogleClient;
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirectUri);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);
        $client->setScopes(self::SCOPES);

        return $client;
    }

    /**
     * Construye un GoogleClient autenticado para un Site, refrescando el access_token si expiró.
     */
    public static function forSite(Site $site): ?GoogleClient
    {
        $integration = $site->googleIntegration;
        if (! $integration instanceof SiteGoogleIntegration || ! $integration->isConnected()) {
            return null;
        }

        $client = self::makeBaseClient();

        $tokenPayload = array_filter([
            'access_token' => $integration->access_token,
            'refresh_token' => $integration->refresh_token,
            'expires_in' => $integration->token_expires_at
                ? max(0, now()->diffInSeconds($integration->token_expires_at, false))
                : 0,
        ], fn ($v) => $v !== null);

        $client->setAccessToken($tokenPayload);

        if ($client->isAccessTokenExpired() && filled($integration->refresh_token)) {
            $refreshed = $client->fetchAccessTokenWithRefreshToken($integration->refresh_token);
            if (is_array($refreshed) && empty($refreshed['error']) && ! empty($refreshed['access_token'])) {
                $integration->update([
                    'access_token' => $refreshed['access_token'],
                    'refresh_token' => $refreshed['refresh_token'] ?? $integration->refresh_token,
                    'token_expires_at' => isset($refreshed['expires_in'])
                        ? Carbon::now()->addSeconds((int) $refreshed['expires_in'])
                        : Carbon::now()->addHour(),
                ]);
            }
        }

        return $client;
    }
}
