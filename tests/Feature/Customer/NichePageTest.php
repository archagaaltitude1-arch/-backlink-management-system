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
            ->assertDontSee('signaldesk-software-and-it.example');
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
            ->assertDontSee('signaldesk-education.example')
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
            ->assertDontSee('signaldesk-fashion-and-beauty.example')
            ->assertDontSee('farmpulse.example');
    }

    public function test_live_niche_index_shows_the_publisher_count(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->firstOrCreate(
            ['niche_name' => 'AI Agents & Automation'],
            ['description' => 'Agent workflows, copilots, and process automation.'],
        );

        Website::query()->create([
            'website_name' => 'Datalooms AI',
            'domain' => 'dataloomsai.test',
            'url' => 'https://dataloomsai.test',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 41,
            'domain_authority' => 38,
            'trust_flow' => 20,
            'page_authority' => 22,
            'monthly_traffic' => 18000,
            'price' => 120,
            'status' => 'active',
        ]);

        $this->get('/niches')
            ->assertSeeInOrder(['AI Agents & Automation', '1']);
    }

    public function test_live_niche_index_does_not_list_education_technology(): void
    {
        config(['marketplace.demo' => false]);

        $this->get('/niches')
            ->assertDontSee('Education Technology (EdTech)');
    }

    public function test_education_technology_niche_page_is_not_found(): void
    {
        config(['marketplace.demo' => false]);

        $this->get('/niches/education-technology-edtech')
            ->assertNotFound();
    }
}
