<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies;

/**
 * Trusts only the load balancer / reverse proxy IPs listed in TRUSTED_PROXIES (config app.trusted_proxies),
 * so client IPs in the audit trail are correct and cannot be spoofed by other callers.
 */
class TrustConfiguredProxies extends TrustProxies
{
    protected function proxies()
    {
        $list = array_filter(array_map('trim', explode(',', (string) config('app.trusted_proxies'))));

        return $list ?: null;
    }
}
