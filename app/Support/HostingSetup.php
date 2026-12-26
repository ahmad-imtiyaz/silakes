<?php

namespace App\Support;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;

/**
 * Penyesuaian saat SILAKES berjalan di hosting (docs/hosting.md):
 * - TRUSTED_PROXIES: percayai proxy/Cloudflare agar HTTPS dan IP pengunjung terbaca benar;
 * - APP_URL https di produksi: semua tautan dan aset dibuat https (mencegah "mixed content").
 */
class HostingSetup
{
    public static function apply(): void
    {
        $proxies = trim((string) config('silakes.trusted_proxies'));

        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', $proxies)))));
        }

        if (app()->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
