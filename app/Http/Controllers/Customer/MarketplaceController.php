<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Website;
use App\Services\Customer\WebsiteProfileService;
use App\Services\DomainMetrics\WebsiteMetricsSynchronizer;
use App\Support\DemoNicheData;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Schema;

class MarketplaceController extends Controller
{
    public function __construct(private WebsiteProfileService $profiles) {}

    public function show(string $website): View
    {
        $site = $this->storedWebsite($website);

        if ($site === null && config('marketplace.demo')) {
            $site = DemoNicheData::find($website);
        }

        abort_if($site === null, 404);

        if ($site instanceof Website) {
            app(WebsiteMetricsSynchronizer::class)->syncIfNeeded($site);
        }

        return view('customer.marketplace.show', [
            'profile' => $this->profiles->build($site),
        ]);
    }

    private function storedWebsite(string $website): ?Website
    {
        if (! class_exists(Website::class) || ! Schema::hasTable('websites')) {
            return null;
        }

        $query = Website::query()->listedPublicly();

        if (Schema::hasColumn('websites', 'status')) {
            $query->where('status', 'active');
        }

        if (ctype_digit($website)) {
            $stored = $query->find($website);

            return $stored?->isListedPublicly() ? $stored : null;
        }

        if (! Schema::hasColumn('websites', 'domain')) {
            return null;
        }

        return $query->where('domain', $website)->first();
    }
}
