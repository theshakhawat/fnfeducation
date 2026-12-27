<?php

namespace Tests\Feature;

use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisitorIpTest extends TestCase
{
    use RefreshDatabase;

    private const VISITOR = '103.112.54.40';

    private const ATTACKER = '45.145.130.201';

    private const CLOUDFLARE = '172.68.1.1';

    /**
     * @return array<string, array{string, array<string, string>, string}>
     */
    public static function connections(): array
    {
        return [
            'no proxy' => [self::VISITOR, [], self::VISITOR],
            'Cloudflare to the server' => [self::CLOUDFLARE, ['CF-Connecting-IP' => self::VISITOR, 'X-Forwarded-For' => self::VISITOR], self::VISITOR],
            'Cloudflare, IPv6 visitor' => [self::CLOUDFLARE, ['CF-Connecting-IP' => '2001:4860:4860::8888'], '2001:4860:4860::8888'],
            'Cloudflare over IPv6' => ['2606:4700::1', ['CF-Connecting-IP' => self::VISITOR], self::VISITOR],
            'Cloudflare to a local web server' => ['127.0.0.1', ['CF-Connecting-IP' => self::VISITOR, 'X-Forwarded-For' => self::VISITOR.', '.self::CLOUDFLARE], self::VISITOR],
            'local web server without Cloudflare' => ['127.0.0.1', ['X-Forwarded-For' => self::VISITOR], self::VISITOR],
            'visitor adds a false address before Cloudflare' => [self::CLOUDFLARE, ['CF-Connecting-IP' => self::VISITOR, 'X-Forwarded-For' => '9.9.9.9, '.self::VISITOR], self::VISITOR],
            'spoofed headers sent straight to the server' => [self::ATTACKER, ['CF-Connecting-IP' => '9.9.9.9', 'X-Forwarded-For' => '9.9.9.9, '.self::CLOUDFLARE], self::ATTACKER],
            'spoofed headers sent through a local web server' => ['127.0.0.1', ['CF-Connecting-IP' => '9.9.9.9', 'X-Forwarded-For' => self::CLOUDFLARE.', '.self::ATTACKER], self::ATTACKER],
            'invalid Cloudflare header' => [self::CLOUDFLARE, ['CF-Connecting-IP' => 'nonsense', 'X-Forwarded-For' => self::VISITOR], self::VISITOR],
            'only local addresses' => ['127.0.0.1', ['CF-Connecting-IP' => '9.9.9.9'], '127.0.0.1'],
        ];
    }

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('connections')]
    public function test_the_real_ip_is_saved_and_spoofed_headers_are_ignored(string $connectingIp, array $headers, string $savedIp): void
    {
        config(['visitors.enabled' => true, 'visitors.geo.enabled' => false]);

        $this->withServerVariables(['REMOTE_ADDR' => $connectingIp])
            ->get('/', ['User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64; rv:148.0) Gecko/20100101 Firefox/148.0', ...$headers])
            ->assertOk();

        $this->assertSame($savedIp, Visitor::sole()->ip);
    }

    public function test_a_cloudflare_tunnel_is_trusted_only_when_switched_on(): void
    {
        config(['visitors.trust_cloudflare_via_loopback' => true]);
        Route::get('test-ip', fn (): string => request()->ip());

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/test-ip', ['CF-Connecting-IP' => self::VISITOR])
            ->assertContent(self::VISITOR);
    }

    public function test_a_proxy_cannot_change_the_host(): void
    {
        Route::get('test-host', fn (): string => request()->getHost());

        $this->withServerVariables(['REMOTE_ADDR' => self::CLOUDFLARE])
            ->get('/test-host', ['X-Forwarded-Host' => 'evil.example'])
            ->assertContent('localhost');
    }
}
