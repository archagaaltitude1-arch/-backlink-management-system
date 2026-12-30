<?php

namespace App\Services\DomainMetrics;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RapidApiDomainMetricsClient
{
    public const RATE_LIMIT_CACHE_KEY = 'domain_metrics:rate_limited';

    public function isConfigured(): bool
    {
        return $this->host() !== '' && $this->key() !== '';
    }

    public function targetHost(?string $url, string $domain): string
    {
        $url = trim((string) $url);

        if ($url !== '') {
            $parsed = parse_url($url);
            $host = is_array($parsed) ? ($parsed['host'] ?? null) : null;

            if (is_string($host) && trim($host) !== '') {
                return mb_strtolower(rtrim(trim($host), '.'));
            }
        }

        return $this->cleanHost($domain);
    }

    private function cleanHost(string $value): string
    {
        $clean = mb_strtolower(trim($value));
        $clean = preg_replace('#^https?://#', '', $clean) ?? $clean;
        $clean = explode('/', $clean, 2)[0];
        $clean = explode('?', $clean, 2)[0];

        return rtrim($clean, '.');
    }

    /**
     * Fetch domain metrics (DA, DR, PA, TF, CF, spam, backlinks, traffic, keywords).
     *
     * @return array{
     *     ok: bool,
     *     error: string,
     *     status: int|null,
     *     target: string,
     *     da: int,
     *     pa: int,
     *     dr: int,
     *     tf: int,
     *     cf: int,
     *     spam_score: float|null,
     *     backlinks: int,
     *     referring_domains: int,
     *     monthly_traffic: int,
     *     organic_keywords: int,
     *     rate_limit_remaining: int|null
     * }
     */
    public function fetch(string $target): array
    {
        $normalized = $this->cleanHost($target);

        $failed = fn (string $error, ?int $status = null, ?int $remaining = null): array => [
            'ok' => false,
            'error' => $error,
            'status' => $status,
            'target' => $normalized,
            'da' => 0,
            'pa' => 0,
            'dr' => 0,
            'tf' => 0,
            'cf' => 0,
            'spam_score' => null,
            'backlinks' => 0,
            'referring_domains' => 0,
            'monthly_traffic' => 0,
            'organic_keywords' => 0,
            'rate_limit_remaining' => $remaining,
        ];

        if (! $this->isConfigured()) {
            return $failed('unconfigured');
        }

        if ($normalized === '') {
            return $failed('invalid_domain');
        }

        $endpoint = sprintf(
            'https://%s/domain-metrics/%s/',
            $this->host(),
            rawurlencode($normalized),
        );

        try {
            $response = $this->client()->get($endpoint);
        } catch (ConnectionException) {
            return $failed('connection');
        }

        $remainingHeader = $response->header('x-ratelimit-requests-remaining');
        $remaining = is_numeric($remainingHeader) ? (int) $remainingHeader : null;

        if ($response->status() === 429) {
            Cache::put(self::RATE_LIMIT_CACHE_KEY, true, now()->addHour());

            return $failed('rate_limited', 429, 0);
        }

        if ($remaining !== null && $remaining <= 0) {
            Cache::put(self::RATE_LIMIT_CACHE_KEY, true, now()->addHour());
        }

        if (! $response->successful()) {
            return $failed('http_error', $response->status(), $remaining);
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return $failed('invalid_payload', $response->status(), $remaining);
        }

        $hasCoreMetric = is_numeric($payload['mozDA'] ?? null)
            || is_numeric($payload['ahrefsDR'] ?? null)
            || is_numeric($payload['mozPA'] ?? null)
            || is_numeric($payload['majesticTF'] ?? null);

        if (! $hasCoreMetric) {
            return $failed('missing_metrics', $response->status(), $remaining);
        }

        $spamRaw = $payload['mozSpam'] ?? null;
        $spam = is_numeric($spamRaw) && (float) $spamRaw >= 0
            ? round(min(100.0, (float) $spamRaw), 1)
            : null;

        return [
            'ok' => true,
            'error' => '',
            'status' => $response->status(),
            'target' => $normalized,
            'da' => $this->score($payload['mozDA'] ?? null),
            'pa' => $this->score($payload['mozPA'] ?? null),
            'dr' => $this->score($payload['ahrefsDR'] ?? null),
            'tf' => $this->score($payload['majesticTF'] ?? null),
            'cf' => $this->score($payload['majesticCF'] ?? null),
            'spam_score' => $spam,
            'backlinks' => $this->firstPositiveOrZeroInt([
                $payload['ahrefsBacklinks'] ?? null,
                $payload['mozLinks'] ?? null,
                $payload['majesticLinks'] ?? null,
            ]),
            'referring_domains' => $this->firstPositiveOrZeroInt([
                $payload['ahrefsRefDomains'] ?? null,
                $payload['majesticRefDomains'] ?? null,
            ]),
            'monthly_traffic' => $this->nonNegativeRoundedInt($payload['ahrefsTraffic'] ?? null),
            'organic_keywords' => $this->nonNegativeRoundedInt($payload['ahrefsOrganicKeywords'] ?? null),
            'rate_limit_remaining' => $remaining,
        ];
    }

    private function client(): PendingRequest
    {
        return Http::withHeaders([
            'Accept' => 'application/json',
            'x-rapidapi-host' => $this->host(),
            'x-rapidapi-key' => $this->key(),
        ])
            ->withOptions(['verify' => (bool) config('services.domain_metrics.verify', true)])
            ->withoutRedirecting()
            ->connectTimeout(5)
            ->timeout((int) config('services.domain_metrics.timeout', 15));
    }

    private function host(): string
    {
        return trim((string) config('services.domain_metrics.host', ''));
    }

    private function key(): string
    {
        return trim((string) config('services.domain_metrics.key', ''));
    }

    private function score(mixed $value): int
    {
        if (! is_numeric($value)) {
            return 0;
        }

        return max(0, min(100, (int) round((float) $value)));
    }

    /**
     * @param  list<mixed>  $candidates
     */
    private function firstPositiveOrZeroInt(array $candidates): int
    {
        foreach ($candidates as $candidate) {
            if (is_numeric($candidate) && (float) $candidate > 0) {
                return (int) round((float) $candidate);
            }
        }

        return 0;
    }

    private function nonNegativeRoundedInt(mixed $value): int
    {
        if (! is_numeric($value) || (float) $value < 0) {
            return 0;
        }

        return (int) round((float) $value);
    }
}
