<?php

namespace App\Services\DomainMetrics;

use App\Models\Website;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class WebsiteMetricsSynchronizer
{
    public function __construct(public RapidApiDomainMetricsClient $client) {}

    public function needsRefresh(Website $website, bool $force = false): bool
    {
        if (! $website->isListedPublicly()) {
            return false;
        }

        if ($force) {
            return true;
        }

        if (! Schema::hasColumn('websites', 'metrics_refreshed_at')) {
            return false;
        }

        if ($website->metrics_refreshed_at === null) {
            return true;
        }

        $ttlDays = max(1, (int) config('services.domain_metrics.ttl_days', 30));

        return $website->metrics_refreshed_at->lt(now()->subDays($ttlDays));
    }

    public function syncIfNeeded(Website $website, bool $onDemand = true): bool
    {
        if (! $this->client->isConfigured()) {
            return false;
        }

        if ($onDemand && ! (bool) config('services.domain_metrics.on_demand', true)) {
            return false;
        }

        if (! $this->needsRefresh($website)) {
            return false;
        }

        if (Cache::has(RapidApiDomainMetricsClient::RATE_LIMIT_CACHE_KEY)) {
            return false;
        }

        $cooldownKey = "domain_metrics:cooldown:{$website->id}";

        if (Cache::has($cooldownKey)) {
            return false;
        }

        $lock = Cache::lock("domain_metrics:sync:{$website->id}", 30);

        if (! $lock->get()) {
            return false;
        }

        try {
            $website->refresh();

            if (! $this->needsRefresh($website)) {
                return false;
            }

            $result = $this->sync($website, force: true);

            if (! $result['ok']) {
                Cache::put($cooldownKey, true, now()->addHours(6));

                return false;
            }

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array{ok: bool, error: string, skipped?: bool, target: string, da: int, pa: int, dr: int, tf: int, cf: int, spam_score: float|null, backlinks: int, referring_domains: int, monthly_traffic: int, organic_keywords: int, rate_limit_remaining: int|null}
     */
    public function sync(Website $website, bool $force = false): array
    {
        $target = $this->client->targetHost($website->url, (string) $website->domain);

        if (! $this->needsRefresh($website, $force)) {
            return [
                'ok' => true,
                'skipped' => true,
                'error' => '',
                'target' => $target,
                'da' => (int) $website->domain_authority,
                'pa' => (int) $website->page_authority,
                'dr' => (int) $website->domain_rating,
                'tf' => (int) $website->trust_flow,
                'cf' => (int) ($website->citation_flow ?? 0),
                'spam_score' => $website->spam_score !== null ? (float) $website->spam_score : null,
                'backlinks' => (int) $website->backlinks,
                'referring_domains' => (int) $website->referring_domains,
                'monthly_traffic' => (int) $website->monthly_traffic,
                'organic_keywords' => (int) ($website->organic_keywords ?? 0),
                'rate_limit_remaining' => null,
            ];
        }

        $result = $this->client->fetch($target);

        if (! $result['ok']) {
            return $result;
        }

        $now = now();
        $website->domain_authority = $result['da'];
        $website->domain_rating = $result['dr'];
        $website->page_authority = $result['pa'];
        $website->trust_flow = $result['tf'];

        if (Schema::hasColumn('websites', 'citation_flow')) {
            $website->citation_flow = $result['cf'];
        }

        if ($result['spam_score'] !== null) {
            $website->spam_score = $result['spam_score'];
        }

        $website->backlinks = $result['backlinks'];
        $website->referring_domains = $result['referring_domains'];
        $website->monthly_traffic = $result['monthly_traffic'];

        if (Schema::hasColumn('websites', 'organic_keywords')) {
            $website->organic_keywords = $result['organic_keywords'];
        }

        if (Schema::hasColumn('websites', 'metrics_refreshed_at')) {
            $website->metrics_refreshed_at = $now;
        }

        if (Schema::hasColumn('websites', 'backlinks_refreshed_at')) {
            $website->backlinks_refreshed_at = $now;
        }

        $website->save();

        $this->syncSeoMetric($website, $result);

        Cache::forget("domain_metrics:cooldown:{$website->id}");

        return $result;
    }

    /**
     * @return array{
     *     refreshed: list<array<string, mixed>>,
     *     failed: list<array{domain: string, error: string, status: int|null}>,
     *     stopped_reason: string|null,
     *     rate_limit_remaining: int|null
     * }
     */
    public function syncDailyBatch(?int $limit = null, bool $force = false): array
    {
        $batchSize = max(1, $limit ?? (int) config('services.domain_metrics.daily_limit', 15));
        $ttlDays = max(1, (int) config('services.domain_metrics.ttl_days', 30));

        $query = Website::query()
            ->listedPublicly()
            ->where('status', 'active');

        if (! $force && Schema::hasColumn('websites', 'metrics_refreshed_at')) {
            $cutoff = now()->subDays($ttlDays);
            $query->where(function ($websites) use ($cutoff): void {
                $websites->whereNull('metrics_refreshed_at')
                    ->orWhere('metrics_refreshed_at', '<', $cutoff);
            });
        }

        if (Schema::hasColumn('websites', 'metrics_refreshed_at')) {
            $query->orderByRaw('metrics_refreshed_at IS NOT NULL ASC')
                ->orderBy('metrics_refreshed_at', 'asc');
        }

        $websites = $query->orderBy('id', 'asc')->limit($batchSize)->get();

        $refreshed = [];
        $failed = [];
        $stoppedReason = null;
        $remaining = null;

        foreach ($websites as $website) {
            if (Cache::has(RapidApiDomainMetricsClient::RATE_LIMIT_CACHE_KEY)) {
                $stoppedReason = 'rate_limited';
                break;
            }

            $result = $this->sync($website, $force);

            if ($result['rate_limit_remaining'] !== null) {
                $remaining = $result['rate_limit_remaining'];
            }

            if ($result['ok']) {
                $refreshed[] = [
                    'domain' => $website->domain,
                    'da' => $result['da'],
                    'dr' => $result['dr'],
                    'pa' => $result['pa'],
                    'tf' => $result['tf'],
                    'cf' => $result['cf'],
                    'spam_score' => $result['spam_score'],
                    'backlinks' => $result['backlinks'],
                    'referring_domains' => $result['referring_domains'],
                    'monthly_traffic' => $result['monthly_traffic'],
                    'organic_keywords' => $result['organic_keywords'],
                    'rate_limit_remaining' => $result['rate_limit_remaining'],
                ];
            } else {
                $failed[] = [
                    'domain' => $website->domain,
                    'error' => $result['error'],
                    'status' => $result['status'],
                ];

                if ($result['error'] === 'rate_limited') {
                    $stoppedReason = 'rate_limited';
                    break;
                }
            }

            if ($remaining !== null && $remaining <= 1) {
                $stoppedReason = 'quota_low';
                break;
            }
        }

        return [
            'refreshed' => $refreshed,
            'failed' => $failed,
            'stopped_reason' => $stoppedReason,
            'rate_limit_remaining' => $remaining,
        ];
    }

    /**
     * @param  array{da: int, pa: int, dr: int, tf: int, cf: int, spam_score: float|null, backlinks: int, monthly_traffic: int}  $result
     */
    private function syncSeoMetric(Website $website, array $result): void
    {
        if (! Schema::hasTable('seo_metrics')) {
            return;
        }

        try {
            $website->seoMetric()->updateOrCreate(
                ['website_id' => $website->id],
                [
                    'DR' => $result['dr'],
                    'DA' => $result['da'],
                    'TF' => $result['tf'],
                    'CF' => $result['cf'],
                    'traffic' => $result['monthly_traffic'],
                    'spam_score' => $result['spam_score'] ?? (float) $website->spam_score,
                    'backlinks' => $result['backlinks'],
                ],
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
