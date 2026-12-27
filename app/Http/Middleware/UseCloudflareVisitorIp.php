<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Behind Cloudflare, puts the visitor's real IP where TrustProxies looks for it.
 * The CF-Connecting-IP header is used only when the request really came through
 * Cloudflare, because anyone can send that header straight to the server.
 */
class UseCloudflareVisitorIp
{
    public const LOOPBACK = ['127.0.0.0/8', '::1'];

    /**
     * From https://www.cloudflare.com/ips/ (checked 27 December 2026).
     */
    public const CLOUDFLARE = [
        '173.245.48.0/20',
        '103.21.244.0/22',
        '103.22.200.0/22',
        '103.31.4.0/22',
        '141.101.64.0/18',
        '108.162.192.0/18',
        '190.93.240.0/20',
        '188.114.96.0/20',
        '197.234.240.0/22',
        '198.41.128.0/17',
        '162.158.0.0/15',
        '104.16.0.0/13',
        '104.24.0.0/14',
        '172.64.0.0/13',
        '131.0.72.0/22',
        '2400:cb00::/32',
        '2606:4700::/32',
        '2803:f800::/32',
        '2405:b500::/32',
        '2405:8100::/32',
        '2a06:98c0::/29',
        '2c0f:f248::/32',
    ];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $visitorIp = trim((string) $request->headers->get('CF-Connecting-IP'));

        if (filter_var($visitorIp, FILTER_VALIDATE_IP) !== false && $this->cameThroughCloudflare($request)) {
            $request->headers->set('X-Forwarded-For', $visitorIp);
        }

        return $next($request);
    }

    /**
     * The last address that is not this server itself must belong to Cloudflare.
     */
    private function cameThroughCloudflare(Request $request): bool
    {
        $forwardedFor = implode(',', $request->headers->all('X-Forwarded-For'));
        $addresses = array_filter(array_map(trim(...), explode(',', $forwardedFor)));
        $addresses[] = (string) $request->server->get('REMOTE_ADDR');

        $sender = array_find(array_reverse($addresses), fn (string $ip): bool => ! IpUtils::checkIp($ip, self::LOOPBACK));

        return $sender === null
            ? (bool) config('visitors.trust_cloudflare_via_loopback')
            : IpUtils::checkIp($sender, self::CLOUDFLARE);
    }
}
