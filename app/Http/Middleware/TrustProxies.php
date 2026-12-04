<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

class TrustProxies extends Middleware
{
    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    /**
     * Dynamically resolve trusted proxies from config (Cloudflare + on-prem).
     * Never returns '*' in production.
     */
    protected function proxies(): array|string|null
    {
        $proxies = (array) config('trustedproxy.proxies', []);

        if (config('trustedproxy.cloudflare', false)) {
            $proxies = array_merge($proxies, (array) config('trustedproxy.cloudflare_ips', []));
        }

        if (app()->environment('production')) {
            $proxies = array_values(array_filter($proxies, static fn (string $p): bool => $p !== '*'));
        }

        return $proxies !== [] ? $proxies : null;
    }

    /**
     * Trust CF-Connecting-IP ONLY when REMOTE_ADDR is a verified Cloudflare CIDR.
     */
    public function handle(Request $request, Closure $next)
    {
        if (config('trustedproxy.cloudflare', false)) {
            $remoteAddr = (string) $request->server->get('REMOTE_ADDR', '');
            $cfIps = (array) config('trustedproxy.cloudflare_ips', []);

            if ($remoteAddr !== '' && IpUtils::checkIp($remoteAddr, $cfIps)) {
                $cfConnectingIp = $request->headers->get('CF-Connecting-IP');
                if (is_string($cfConnectingIp) && filter_var($cfConnectingIp, FILTER_VALIDATE_IP)) {
                    $request->headers->set('X-Forwarded-For', $cfConnectingIp);
                }
            }
        }

        return parent::handle($request, $next);
    }
}
