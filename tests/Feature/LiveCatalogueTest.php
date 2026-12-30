<?php

namespace Tests\Feature;

use App\Models\Niche;
use App\Models\Website;
use App\Support\LiveCatalogue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_live_catalogue_lists_the_stored_publishers(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Hidden Dummy',
            'domain' => 'hiddendummy.example',
            'url' => 'https://hiddendummy.example',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 40,
            'domain_authority' => 35,
            'trust_flow' => 18,
            'page_authority' => 20,
            'monthly_traffic' => 12000,
            'price' => 120,
            'status' => 'active',
        ]);

        app(LiveCatalogue::class)->ensure();

        $this->get('/publishers?search=dataloomsai.com')
            ->assertSee('dataloomsai.com')
            ->assertDontSee('hiddendummy.example');

        $this->get('/sites/premium-guest-posting-sites')
            ->assertSee('dataloomsai.com');

        $this->assertSame(498, Website::query()->listedPublicly()->count());
        $this->assertTrue(Website::query()->where('domain', 'hiddendummy.example')->exists());
    }

    public function test_existing_catalogue_publishers_are_not_duplicated(): void
    {
        config(['marketplace.demo' => false]);

        app(LiveCatalogue::class)->ensure();
        app(LiveCatalogue::class)->ensure();

        $this->assertSame(1, Website::query()->where('domain', 'dataloomsai.com')->count());
        $this->assertSame(498, Website::query()->where('domain', 'not like', '%.example')->count());
    }

    public function test_education_technology_is_removed_from_the_live_niche_list(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Education Technology (EdTech)',
            'description' => 'Learning platforms, classrooms, and training tools.',
        ]);

        app(LiveCatalogue::class)->ensure();

        $this->get('/niches')
            ->assertDontSee('Education Technology (EdTech)');
        $this->assertFalse(Niche::query()->where('niche_name', 'Education Technology (EdTech)')->exists());
    }

    public function test_primeone_global_is_removed_from_the_live_website_list(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'PrimeOne Global',
            'domain' => 'primeone.global',
            'url' => 'https://www.primeone.global/',
            'niche' => 'Marketing & E-Commerce AI',
            'domain_rating' => 34,
            'domain_authority' => 59,
            'trust_flow' => 38,
            'page_authority' => 45,
            'monthly_traffic' => 82,
            'price' => 15,
            'status' => 'active',
        ]);

        app(LiveCatalogue::class)->ensure();

        $this->assertFalse(Website::query()->where('domain', 'primeone.global')->exists());
        $this->get('/publishers?search=primeone.global')
            ->assertOk()
            ->assertDontSee('primeone.global');
    }
}
