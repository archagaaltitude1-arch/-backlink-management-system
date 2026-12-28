<?php

namespace Tests\Feature\Customer;

use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['marketplace.demo' => true]);
    }

    public function test_site_lists_show_niche_specifications_above_the_chart(): void
    {
        $premium = $this->get(route('sites.show', 'premium-guest-posting-sites'));

        $premium->assertOk()
            ->assertSee('>Preview</h2>', false)
            ->assertSee('>Categories</h2>', false)
            ->assertSee('site-chart-bar', false)
            ->assertSee('Semrush<br>traffic', false)
            ->assertSee('Ahrefs<br>traffic', false)
            ->assertSee('nd-spark', false);

        $this->get(route('sites.show', 'link-insertions-niche-edits'))
            ->assertOk()
            ->assertDontSee('>Preview</h2>', false)
            ->assertSee('Search by niche', false)
            ->assertSee('Semrush traffic', false)
            ->assertSee('Foreign lang. allowed?', false);

        $this->get(route('sites.show', 'favorite-websites'))
            ->assertOk()
            ->assertSee('>Preview</h2>', false)
            ->assertSee('Open favorite websites');
    }

    public function test_niche_edit_listing_prices_stay_between_six_and_twelve(): void
    {
        $page = $this->get(route('sites.show', 'link-insertions-niche-edits'));
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('Clear or change the Link type filter to see all sites.')
            ->assertSee('Up to $8', false)
            ->assertSee('Up to $12', false)
            ->assertDontSee('Up to $100', false)
            ->assertDontSee('$433.90');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertGreaterThanOrEqual(6.0, $price);
            $this->assertLessThanOrEqual(12.0, $price);
        }
    }

    public function test_live_niche_edit_listing_prices_stay_between_six_and_twelve(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Aged Ledger',
            'domain' => 'agedledger.example',
            'url' => 'https://agedledger.example',
            'niche' => 'Technology',
            'domain_rating' => 48,
            'domain_authority' => 41,
            'trust_flow' => 22,
            'page_authority' => 24,
            'monthly_traffic' => 24000,
            'price' => 120,
            'status' => 'active',
        ]);
        Website::query()->create([
            'website_name' => 'Archive Note',
            'domain' => 'archivenote.example',
            'url' => 'https://archivenote.example',
            'niche' => 'Technology',
            'domain_rating' => 36,
            'domain_authority' => 31,
            'trust_flow' => 18,
            'page_authority' => 20,
            'monthly_traffic' => 11000,
            'price' => 240,
            'status' => 'active',
        ]);

        $page = $this->get(route('sites.show', 'link-insertions-niche-edits'));
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('agedledger.example')
            ->assertSee('archivenote.example')
            ->assertDontSee('$120.00')
            ->assertDontSee('$240.00');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertGreaterThanOrEqual(6.0, $price);
            $this->assertLessThanOrEqual(12.0, $price);
        }
    }

    /**
     * @return list<float>
     */
    private function listedPrices(string $html): array
    {
        preg_match_all('/class="nd-metric">\$(\d+\.\d{2})</', $html, $matches);

        return array_map(fn (string $amount): float => (float) $amount, $matches[1]);
    }
}
