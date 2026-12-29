<?php

namespace Tests\Concerns;

use App\Models\Website;

trait StoresCatalogueWebsites
{
    /**
     * @param  list<string>  $domains
     */
    protected function storeCatalogueWebsites(array $domains): void
    {
        foreach ($domains as $domain) {
            Website::query()->firstOrCreate(
                ['domain' => $domain],
                [
                    'website_name' => $domain,
                    'url' => 'https://'.$domain,
                    'niche' => 'Technology',
                    'domain_rating' => 40,
                    'domain_authority' => 35,
                    'trust_flow' => 20,
                    'page_authority' => 22,
                    'monthly_traffic' => 12000,
                    'price' => 100,
                    'status' => 'active',
                ],
            );
        }
    }
}
