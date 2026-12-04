<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class SiteCacheService
{
    private const GLOBAL_VERSION_KEY = 'site_cache_global_v';

    private const SITE_VERSION_PREFIX = 'site_cache_v:';

    /**
     * Obtiene la versión global de caché para datos compartidos (plantillas, marcas, productos).
     */
    public static function getGlobalVersion(): int
    {
        return (int) Cache::get(self::GLOBAL_VERSION_KEY, 1);
    }

    /**
     * Obtiene la versión de caché específica de un sitio.
     */
    public static function getSiteVersion(int|string $siteId): int
    {
        return (int) Cache::get(self::SITE_VERSION_PREFIX.$siteId, 1);
    }

    /**
     * Construye una clave de caché versionada para un sitio dado.
     */
    public static function siteKey(int|string $siteId, string $suffix = 'payload'): string
    {
        return 'site_page:'.$siteId.':g'.self::getGlobalVersion().':s'.self::getSiteVersion($siteId).':'.$suffix;
    }

    /**
     * Construye una clave de caché versionada global (ej. resolución de sitio por slug).
     */
    public static function globalKey(string $suffix): string
    {
        return 'site_global:g'.self::getGlobalVersion().':'.$suffix;
    }

    /**
     * Invalida la caché de un sitio específico incrementando su versión.
     */
    public static function bumpSite(int|string $siteId): void
    {
        $key = self::SITE_VERSION_PREFIX.$siteId;
        $next = self::getSiteVersion($siteId) + 1;
        Cache::forever($key, $next);
    }

    /**
     * Invalida la caché de todos los sitios incrementando la versión global.
     */
    public static function bumpAll(): void
    {
        $next = self::getGlobalVersion() + 1;
        Cache::forever(self::GLOBAL_VERSION_KEY, $next);
    }
}
