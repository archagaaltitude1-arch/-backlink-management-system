<?php

namespace App\Console\Commands;

use App\Models\Website;
use App\Services\DomainMetrics\RapidApiDomainMetricsClient;
use App\Services\DomainMetrics\WebsiteMetricsSynchronizer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('publishers:refresh-metrics {domain? : Specific publisher domain or URL} {--limit= : Max websites to refresh in batch mode} {--force : Refresh even if metrics are still fresh}')]
#[Description('Refresh DA, DR, PA, TF, traffic, and backlink metrics via RapidAPI (single domain or small daily batch)')]
class RefreshPublisherMetrics extends Command
{
    public function handle(RapidApiDomainMetricsClient $client, WebsiteMetricsSynchronizer $synchronizer): int
    {
        if (! $client->isConfigured()) {
            $this->error('RapidAPI domain metrics credentials are not configured. Set RAPIDAPI_DOMAIN_METRICS_HOST and RAPIDAPI_DOMAIN_METRICS_KEY in .env.');

            return self::FAILURE;
        }

        $domainArgument = trim((string) ($this->argument('domain') ?? ''));
        $force = (bool) $this->option('force');

        if ($domainArgument !== '') {
            return $this->refreshSingle($domainArgument, $synchronizer, $force);
        }

        return $this->refreshBatch($synchronizer, $force);
    }

    private function refreshSingle(string $input, WebsiteMetricsSynchronizer $synchronizer, bool $force): int
    {
        $domain = $this->normalizeDomain($input);
        $website = Website::query()->where('domain', $domain)->first();

        if (! $website) {
            $this->error("No website found in the database for domain [{$domain}].");

            return self::FAILURE;
        }

        $result = $synchronizer->sync($website, force: $force || true);

        if (! $result['ok']) {
            $this->error("Failed to fetch metrics for [{$result['target']}]: {$result['error']}"
                .($result['status'] !== null ? " (HTTP {$result['status']})" : ''));

            return self::FAILURE;
        }

        $this->table(
            ['Domain', 'Target', 'DA', 'DR', 'PA', 'TF', 'CF', 'Spam', 'Backlinks', 'Ref. Domains', 'Traffic', 'Keywords', 'Quota Left'],
            [[
                $website->domain,
                $result['target'],
                $result['da'],
                $result['dr'],
                $result['pa'],
                $result['tf'],
                $result['cf'],
                $result['spam_score'] ?? '—',
                $result['backlinks'],
                $result['referring_domains'],
                $result['monthly_traffic'],
                $result['organic_keywords'],
                $result['rate_limit_remaining'] ?? '—',
            ]],
        );

        $this->info("Metrics saved for [{$website->domain}].");

        return self::SUCCESS;
    }

    private function refreshBatch(WebsiteMetricsSynchronizer $synchronizer, bool $force): int
    {
        $limitOption = $this->option('limit');
        $limit = is_numeric($limitOption) ? max(1, (int) $limitOption) : null;

        $summary = $synchronizer->syncDailyBatch($limit, $force);

        if ($summary['refreshed'] !== []) {
            $this->table(
                ['Domain', 'DA', 'DR', 'PA', 'TF', 'CF', 'Spam', 'Backlinks', 'Ref. Domains', 'Traffic', 'Keywords', 'Quota Left'],
                array_map(fn (array $row): array => [
                    $row['domain'],
                    $row['da'],
                    $row['dr'],
                    $row['pa'],
                    $row['tf'],
                    $row['cf'],
                    $row['spam_score'] ?? '—',
                    $row['backlinks'],
                    $row['referring_domains'],
                    $row['monthly_traffic'],
                    $row['organic_keywords'],
                    $row['rate_limit_remaining'] ?? '—',
                ], $summary['refreshed']),
            );
        }

        foreach ($summary['failed'] as $failure) {
            $this->warn("Failed [{$failure['domain']}]: {$failure['error']}"
                .($failure['status'] !== null ? " (HTTP {$failure['status']})" : ''));
        }

        $refreshedCount = count($summary['refreshed']);
        $failedCount = count($summary['failed']);
        $this->info("Batch finished: {$refreshedCount} refreshed, {$failedCount} failed.");

        if ($summary['stopped_reason'] !== null) {
            $this->warn("Batch stopped early due to: {$summary['stopped_reason']}.");
        }

        return $failedCount > 0 && $refreshedCount === 0 ? self::FAILURE : self::SUCCESS;
    }

    private function normalizeDomain(string $value): string
    {
        $clean = mb_strtolower(trim($value));
        $clean = preg_replace('#^https?://#', '', $clean) ?? $clean;
        $clean = preg_replace('#^www\.#', '', $clean) ?? $clean;
        $clean = explode('/', $clean, 2)[0];
        $clean = explode('?', $clean, 2)[0];

        return rtrim($clean, '.');
    }
}
