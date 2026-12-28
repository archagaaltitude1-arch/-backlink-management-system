<?php

namespace Tests\Feature\Customer;

use App\Models\Website;
use App\Support\DemoNicheData;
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

    public function test_niches_index_lists_the_new_categories(): void
    {
        $page = $this->get('/niches');

        $page->assertOk()
            ->assertSee('AI Agents & Automation')
            ->assertSee('Health, Fitness & Wellness Technology')
            ->assertDontSee('Agriculture & Farming')
            ->assertDontSee('Fashion and Beauty');

        foreach (DemoNicheData::names() as $name) {
            $page->assertSee($name);
        }
    }

    public function test_ai_agents_niche_lists_sample_publishers(): void
    {
        $this->get('/niches/ai-agents-automation')
            ->assertOk()
            ->assertSee('AI Agents & Automation Guest Posting Sites')
            ->assertSee('farmpulse.example');
    }

    public function test_minimum_dr_hides_lower_ratings(): void
    {
        $this->get('/niches/ai-agents-automation?dr_min=40')
            ->assertOk()
            ->assertDontSee('taniharian.example')
            ->assertSee('farmpulse.example');
    }

    public function test_price_sort_puts_the_lowest_price_first(): void
    {
        $this->get('/niches/ai-agents-automation?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['taniharian.example', 'farmpulse.example']);
    }

    public function test_niche_listing_prices_stay_between_five_and_fifteen(): void
    {
        $page = $this->get('/niches/ai-agents-automation');
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('farmpulse.example');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertGreaterThanOrEqual(5.0, $price);
            $this->assertLessThanOrEqual(15.0, $price);
        }
    }

    public function test_live_niche_listing_prices_stay_between_five_and_fifteen(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Class Desk',
            'domain' => 'classdesk.example',
            'url' => 'https://classdesk.example',
            'niche' => 'Education Technology (EdTech)',
            'domain_rating' => 46,
            'domain_authority' => 41,
            'trust_flow' => 30,
            'page_authority' => 27,
            'monthly_traffic' => 29000,
            'price' => 105,
            'status' => 'active',
        ]);

        $page = $this->get('/niches/education-technology-edtech');
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('classdesk.example')
            ->assertDontSee('signaldesk-education-technology-edtech.example')
            ->assertDontSee('$165.00');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertGreaterThanOrEqual(5.0, $price);
            $this->assertLessThanOrEqual(15.0, $price);
        }
    }

    public function test_price_range_hides_sites_above_the_limit(): void
    {
        $page = $this->get('/niches/ai-agents-automation?price_max=8');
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

        $this->get('/niches/ai-agents-and-automation')
            ->assertOk()
            ->assertSee('AI Agents & Automation Guest Posting Sites')
            ->assertSee('Reach teams building agents, copilots and workflow automation');
    }

    public function test_empty_live_niche_does_not_list_sample_sites(): void
    {
        config(['marketplace.demo' => false]);

        $this->get('/niches/education-technology-edtech')
            ->assertOk()
            ->assertSee('Reach educators and learning teams')
            ->assertDontSee('signaldesk-education-technology-edtech.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_computer_vision_menu_slug_opens_the_and_niche(): void
    {
        $this->get('/niches/computer-vision-and-visual-ai')
            ->assertOk()
            ->assertSee('Computer Vision & Visual AI Guest Posting Sites')
            ->assertSee('lookbookdaily.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_fintech_niche_lists_sample_publishers(): void
    {
        $this->get('/niches/fintech-financial-ai')
            ->assertSee('FinTech & Financial AI Guest Posting Sites')
            ->assertSee('ledgerwire.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_empty_fintech_niche_lists_its_own_sites(): void
    {
        $this->get('/niches/fintech-financial-ai')
            ->assertSee('Publish on websites covering banking, payments, investing and financial intelligence')
            ->assertSee('ledgerwire.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_analytics_niche_lists_its_own_sites(): void
    {
        $this->get('/niches/data-analytics-business-intelligence')
            ->assertSee('Place links on websites read by analysts, BI teams and operators')
            ->assertSee('founderdesk.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_marketing_niche_lists_its_own_sites(): void
    {
        $this->get('/niches/marketing-e-commerce-ai')
            ->assertSee('Reach growth, retail and commerce teams')
            ->assertSee('cartandcheckout.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_live_fintech_niche_lists_only_stored_websites(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Market Note',
            'domain' => 'marketnote.example',
            'url' => 'https://marketnote.example',
            'niche' => 'FinTech & Financial AI',
            'domain_rating' => 48,
            'domain_authority' => 44,
            'trust_flow' => 33,
            'page_authority' => 29,
            'monthly_traffic' => 42000,
            'price' => 140,
            'status' => 'active',
        ]);

        $this->get('/niches/fintech-financial-ai')
            ->assertSee('marketnote.example')
            ->assertDontSee('ledgerwire.example')
            ->assertDontSee('signaldesk-fintech-financial-ai.example');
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
