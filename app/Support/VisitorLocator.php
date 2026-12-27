<?php

namespace App\Support;

use App\Models\Visitor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Finds a visitor's country, city and internet provider from the IP address.
 */
class VisitorLocator
{
    public const LOCAL_NETWORK = 'Local network';

    public function locate(Visitor $visitor): void
    {
        if (! config('visitors.geo.enabled') || $visitor->located_at !== null) {
            return;
        }

        $location = $this->isPublic($visitor->ip)
            ? $this->lookUp($visitor->ip)
            : $this->location(['country' => self::LOCAL_NETWORK]);

        if ($location === null) {
            return;
        }

        // Skipped when the visitor's IP changed while the lookup was running.
        Visitor::whereKey($visitor->id)->where('ip', $visitor->ip)->update([...$location, 'located_at' => now()]);
    }

    private function isPublic(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false;
    }

    /**
     * The location from the cache or the lookup service. Null when the lookup failed;
     * failures are remembered for a few minutes so the service is not called on every page.
     *
     * @return array{country_code: string|null, country: string|null, region: string|null, city: string|null, isp: string|null}|null
     */
    private function lookUp(string $ip): ?array
    {
        $key = "visitor-location:{$ip}";
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached['location'];
        }

        try {
            $location = $this->fetch($ip);
            Cache::put($key, ['location' => $location], now()->addDays(config('visitors.geo.cache_days')));

            return $location;
        } catch (Throwable $exception) {
            Log::warning('Visitor location lookup failed.', ['ip' => $ip, 'error' => $exception->getMessage()]);
            Cache::put($key, ['location' => null], now()->addMinutes(config('visitors.geo.retry_minutes')));

            return null;
        }
    }

    /**
     * @return array{country_code: string|null, country: string|null, region: string|null, city: string|null, isp: string|null}
     */
    private function fetch(string $ip): array
    {
        $data = Http::connectTimeout(config('visitors.geo.timeout'))
            ->timeout(config('visitors.geo.timeout'))
            ->acceptJson()
            ->get(str_replace('{ip}', $ip, config('visitors.geo.url')))
            ->throw()
            ->json();

        if (! is_array($data) || ($data['success'] ?? null) !== true) {
            throw new RuntimeException((string) (data_get($data, 'message') ?? 'Unexpected answer from the lookup service.'));
        }

        return $this->location([
            ...$data,
            'isp' => data_get($data, 'connection.isp') ?: data_get($data, 'connection.org'),
        ]);
    }

    /**
     * Only the fields we store, cut to their column lengths.
     *
     * @param  array<string, mixed>  $data
     * @return array{country_code: string|null, country: string|null, region: string|null, city: string|null, isp: string|null}
     */
    private function location(array $data): array
    {
        $text = fn (string $field, int $length): ?string => is_string($data[$field] ?? null) && $data[$field] !== ''
            ? mb_substr($data[$field], 0, $length)
            : null;
        $code = $text('country_code', 80);

        return [
            'country_code' => $code !== null && preg_match('~^[a-z]{2}$~iD', $code) === 1 ? strtoupper($code) : null,
            'country' => $text('country', 80),
            'region' => $text('region', 80),
            'city' => $text('city', 80),
            'isp' => $text('isp', 150),
        ];
    }
}
