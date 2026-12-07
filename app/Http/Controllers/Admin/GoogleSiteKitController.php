<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\Sites\SiteResource;
use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteGoogleIntegration;
use App\Services\Google\GoogleClientFactory;
use App\Services\Google\GoogleSearchConsoleService;
use Filament\Notifications\Notification;
use Google\Service\Oauth2;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class GoogleSiteKitController extends Controller
{
    public function redirect(Site $site): RedirectResponse
    {
        try {
            $client = GoogleClientFactory::makeBaseClient();
            $state = Crypt::encryptString(json_encode([
                'site_id' => $site->id,
                'user_id' => auth()->id(),
                'ts' => time(),
            ], JSON_THROW_ON_ERROR));

            $client->setState($state);

            return redirect()->away($client->createAuthUrl());
        } catch (\Throwable $e) {
            Notification::make()
                ->title('No se pudo iniciar la conexión con Google')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return redirect()->to(SiteResource::getUrl('edit', ['record' => $site]));
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        $stateRaw = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        try {
            $state = json_decode(Crypt::decryptString($stateRaw), true, 512, JSON_THROW_ON_ERROR);
            $siteId = (int) ($state['site_id'] ?? 0);
            $userId = (int) ($state['user_id'] ?? 0);

            abort_unless($siteId > 0 && $userId === (int) auth()->id(), 403);
            $site = Site::findOrFail($siteId);

            if ($request->filled('error') || blank($code)) {
                throw new \RuntimeException('Autorización cancelada o código inválido.');
            }

            $client = GoogleClientFactory::makeBaseClient();
            $token = $client->fetchAccessTokenWithAuthCode($code);

            if (! is_array($token) || ! empty($token['error']) || empty($token['access_token'])) {
                throw new \RuntimeException($token['error_description'] ?? $token['error'] ?? 'Error al obtener token de Google.');
            }

            $client->setAccessToken($token);
            $oauth2 = new Oauth2($client);
            $userInfo = $oauth2->userinfo->get();

            SiteGoogleIntegration::updateOrCreate(
                ['site_id' => $site->id],
                [
                    'google_email' => $userInfo->getEmail(),
                    'access_token' => $token['access_token'],
                    'refresh_token' => $token['refresh_token'] ?? SiteGoogleIntegration::where('site_id', $site->id)->value('refresh_token'),
                    'token_expires_at' => isset($token['expires_in'])
                        ? Carbon::now()->addSeconds((int) $token['expires_in'])
                        : Carbon::now()->addHour(),
                    'scopes' => GoogleClientFactory::SCOPES,
                ]
            );

            Cache::forget("ga4_props:{$site->id}");
            Cache::forget("gsc_sites:{$site->id}");

            Notification::make()
                ->title('Cuenta de Google conectada')
                ->body('Ahora puedes seleccionar tu propiedad GA4 y dominio de Search Console.')
                ->success()
                ->send();

            return redirect()->to(SiteResource::getUrl('edit', ['record' => $site]));
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Error al conectar con Google')
                ->body($e->getMessage())
                ->danger()
                ->send();

            return redirect()->to(SiteResource::getUrl('index'));
        }
    }

    public function disconnect(Site $site): RedirectResponse
    {
        $integration = $site->googleIntegration;
        if ($integration) {
            try {
                $client = GoogleClientFactory::forSite($site);
                if ($client && filled($integration->access_token)) {
                    $client->revokeToken($integration->access_token);
                }
            } catch (\Throwable) {
                // Continuar con limpieza local aunque falle la revocación remota
            }

            $integration->delete();
        }

        Cache::forget("ga4_props:{$site->id}");
        Cache::forget("gsc_sites:{$site->id}");
        Cache::forget("ga4_summary:{$site->id}:28");
        Cache::forget("gsc_summary:{$site->id}:28");

        Notification::make()
            ->title('Cuenta de Google desconectada')
            ->success()
            ->send();

        return redirect()->to(SiteResource::getUrl('edit', ['record' => $site]));
    }

    public function submitSitemap(Site $site): RedirectResponse
    {
        $sitemapUrl = url('/sitemap.xml');
        $ok = GoogleSearchConsoleService::submitSitemap($site, $sitemapUrl);

        if ($ok) {
            Notification::make()
                ->title('Sitemap enviado a Google Search Console')
                ->body($sitemapUrl)
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('No se pudo enviar el sitemap')
                ->body('Verifica que la cuenta esté conectada y el dominio seleccionado en Search Console.')
                ->danger()
                ->send();
        }

        return redirect()->to(SiteResource::getUrl('edit', ['record' => $site]));
    }
}
