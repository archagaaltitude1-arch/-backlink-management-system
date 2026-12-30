<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Website;
use App\Services\Customer\NicheListingService;
use App\Services\DomainMetrics\RapidApiDomainMetricsClient;
use App\Services\DomainMetrics\WebsiteMetricsSynchronizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublisherMetricsController extends Controller
{
    public function __invoke(
        Request $request,
        WebsiteMetricsSynchronizer $synchronizer,
        NicheListingService $listings,
    ): JsonResponse {
        $validated = $request->validate([
            'domains' => ['required', 'array', 'max:25'],
            'domains.*' => ['string', 'max:255'],
        ]);

        if (! (bool) config('services.domain_metrics.on_demand', true)
            || ! $synchronizer->client->isConfigured()) {
            return response()->json([
                'rows' => [],
                'rate_limited' => false,
                'stopped' => true,
            ]);
        }

        if (Cache::has(RapidApiDomainMetricsClient::RATE_LIMIT_CACHE_KEY)) {
            return response()->json([
                'rows' => [],
                'rate_limited' => true,
                'stopped' => true,
            ]);
        }

        $domains = collect($validated['domains'])
            ->map(function (string $value): string {
                $clean = mb_strtolower(trim($value));
                $clean = preg_replace('#^(?:https?://)?(?:www\.)?#i', '', $clean) ?? $clean;
                $clean = explode('/', $clean, 2)[0];

                return rtrim($clean, '.');
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($domains === []) {
            return response()->json([
                'rows' => [],
                'rate_limited' => false,
                'stopped' => false,
            ]);
        }

        $websites = Website::query()
            ->listedPublicly()
            ->where('status', 'active')
            ->whereIn('domain', $domains)
            ->get();

        $budget = max(1, (int) config('services.domain_metrics.visible_limit', 5));
        $checked = 0;
        $updatedDomains = [];
        $rateLimited = false;
        $stopped = false;

        foreach ($websites as $website) {
            if (! $synchronizer->needsRefresh($website)) {
                $updatedDomains[] = (string) $website->domain;

                continue;
            }

            if ($checked >= $budget) {
                break;
            }

            if (Cache::has(RapidApiDomainMetricsClient::RATE_LIMIT_CACHE_KEY)) {
                $rateLimited = true;
                $stopped = true;
                break;
            }

            $checked++;

            if ($synchronizer->syncIfNeeded($website)) {
                $updatedDomains[] = (string) $website->domain;
            }

            if (Cache::has(RapidApiDomainMetricsClient::RATE_LIMIT_CACHE_KEY)) {
                $rateLimited = true;
                $stopped = true;
                break;
            }
        }

        $rows = $updatedDomains === []
            ? []
            : $listings->rowsForDomains(array_values(array_unique($updatedDomains)));

        return response()->json([
            'rows' => $rows,
            'rate_limited' => $rateLimited,
            'stopped' => $stopped,
        ]);
    }
}
