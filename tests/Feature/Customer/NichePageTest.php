<?php

namespace Tests\Feature\Customer;

use App\Models\Niche;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NichePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['marketplace.demo' => true]);
    }

    public function test_agriculture_niche_lists_sample_publishers(): void
    {
        $this->get('/niches/agriculture-farming')
            ->assertOk()
            ->assertSee('Agriculture & Farming Guest Posting Sites')
            ->assertSee('farmpulse.example');
    }

    public function test_minimum_dr_hides_lower_ratings(): void
    {
        $this->get('/niches/agriculture-farming?dr_min=40')
            ->assertOk()
            ->assertDontSee('taniharian.example')
            ->assertSee('farmpulse.example');
    }

    public function test_price_sort_puts_the_lowest_price_first(): void
    {
        $this->get('/niches/agriculture-farming?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['taniharian.example', 'farmpulse.example']);
    }

    public function test_niche_listing_prices_stay_between_five_and_fifteen(): void
    {
        $page = $this->get('/niches/agriculture-farming');
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('farmpulse.example');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertGreaterThanOrEqual(5.0, $price);
            $this->assertLessThanOrEqual(15.0, $price);
        }
    }

    public function test_sample_niche_listing_prices_stay_between_five_and_fifteen(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Education',
            'description' => 'Learning, schools, and training.',
        ]);

        $page = $this->get('/niches/education');
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('signaldesk-education.example')
            ->assertDontSee('$165.00');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertGreaterThanOrEqual(5.0, $price);
            $this->assertLessThanOrEqual(15.0, $price);
        }
    }

    public function test_price_range_hides_sites_above_the_limit(): void
    {
        $page = $this->get('/niches/agriculture-farming?price_max=8');
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('taniharian.example');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertLessThanOrEqual(8.0, $price);
        }
    }

    public function test_unknown_niche_is_not_found(): void
    {
        $this->get('/niches/unknown')->assertNotFound();
    }

    public function test_ampersand_menu_slug_opens_the_and_niche(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Software and IT',
            'description' => 'Software development, IT services, and infrastructure.',
        ]);

        $this->get('/niches/software-it')
            ->assertOk()
            ->assertSee('Software and IT Guest Posting Sites')
            ->assertSee('Place links on websites read by software buyers')
            ->assertSee('signaldesk-software-and-it.example');
    }

    public function test_niche_without_publishers_lists_its_own_sites(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Education',
            'description' => 'Learning, schools, and training.',
        ]);

        $this->get('/niches/education')
            ->assertOk()
            ->assertSee('Place links on websites about learning, schools and training')
            ->assertSee('signaldesk-education.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_fashion_menu_slug_opens_the_and_niche(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Fashion and Beauty',
            'description' => 'Apparel, style, and beauty products.',
        ]);

        $this->get('/niches/fashion-beauty')
            ->assertOk()
            ->assertSee('Fashion and Beauty Guest Posting Sites')
            ->assertSee('lookbookdaily.example')
            ->assertDontSee('signaldesk-fashion-and-beauty.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_finance_niche_lists_sample_publishers(): void
    {
        $this->get('/niches/finance')
            ->assertSee('Finance Guest Posting Sites')
            ->assertSee('ledgerwire.example')
            ->assertDontSee('farmpulse.example')
            ->assertDontSee('signaldesk-finance.example');
    }

    public function test_empty_finance_niche_lists_its_own_sites(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Finance',
            'description' => 'Banking, investing, and personal finance.',
        ]);

        $this->get('/niches/finance')
            ->assertSee('Publish on websites covering banking, investing and personal finance')
            ->assertSee('ledgerwire.example')
            ->assertDontSee('signaldesk-finance.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_empty_business_niche_lists_its_own_sites(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Business',
            'description' => 'Management, startups, and business operations.',
        ]);

        $this->get('/niches/business')
            ->assertSee('Reach founders, managers and operators')
            ->assertSee('founderdesk.example')
            ->assertDontSee('signaldesk-business.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_empty_ecommerce_niche_lists_its_own_sites(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'E-commerce',
            'description' => 'Online retail and digital storefronts.',
        ]);

        $this->get('/niches/e-commerce')
            ->assertSee('Reach shoppers and store owners')
            ->assertSee('cartandcheckout.example')
            ->assertDontSee('signaldesk-e-commerce.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_live_finance_niche_keeps_the_sample_table(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Finance',
            'description' => 'Banking, investing, and personal finance.',
        ]);

        Website::query()->create([
            'website_name' => 'Market Note',
            'domain' => 'marketnote.example',
            'url' => 'https://marketnote.example',
            'niche' => 'Finance',
            'domain_rating' => 48,
            'domain_authority' => 44,
            'trust_flow' => 33,
            'page_authority' => 29,
            'monthly_traffic' => 42000,
            'price' => 140,
            'status' => 'active',
        ]);

        $this->get('/niches/finance')
            ->assertSee('marketnote.example')
            ->assertSee('ledgerwire.example')
            ->assertDontSee('signaldesk-finance.example');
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
