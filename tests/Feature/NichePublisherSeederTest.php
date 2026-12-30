<?php

namespace Tests\Feature;

use App\Models\Website;
use Database\Seeders\NichePublisherSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NichePublisherSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_publishers_are_stored_under_their_niche_columns(): void
    {
        $this->seed(NichePublisherSeeder::class);

        $agents = Website::query()->where('domain', 'dataloomsai.com')->firstOrFail();
        $analytics = Website::query()->where('domain', 'opticvance.com')->firstOrFail();
        $health = Website::query()->where('domain', 'justfit.lk')->firstOrFail();
        $marketing = Website::query()->where('domain', 'organicmediatech.com')->firstOrFail();

        $this->assertSame('AI Agents & Automation', $agents->niche);
        $this->assertTrue($agents->niches()->where('niche_name', 'AI Agents & Automation')->exists());
        $this->assertSame('Data Analytics & Business Intelligence', $analytics->niche);
        $this->assertTrue($analytics->niches()->where('niche_name', 'Data Analytics & Business Intelligence')->exists());
        $this->assertSame('Health, Fitness & Wellness Technology', $health->niche);
        $this->assertTrue($health->niches()->where('niche_name', 'Health, Fitness & Wellness Technology')->exists());
        $this->assertSame('Marketing & E-Commerce AI', $marketing->niche);
        $this->assertTrue(Website::query()->where('domain', 'primeone.global')->doesntExist());
        $this->assertSame(498, Website::query()->where('domain', 'not like', '%.example')->count());
    }

    public function test_seeded_publishers_are_priced_between_five_and_fifteen_dollars(): void
    {
        $this->seed(NichePublisherSeeder::class);

        $this->assertSame(0, Website::query()
            ->where('domain', 'not like', '%.example')
            ->where(function ($query): void {
                $query->where('price', '<', 5)->orWhere('price', '>', 15);
            })
            ->count());
        $this->assertGreaterThan(1, Website::query()
            ->where('domain', 'not like', '%.example')
            ->distinct()
            ->count('price'));
    }

    public function test_reseeding_publishers_does_not_duplicate_domains(): void
    {
        $this->seed(NichePublisherSeeder::class);
        $this->seed(NichePublisherSeeder::class);

        $this->assertSame(498, Website::query()->count());
        $this->assertSame(1, Website::query()->where('domain', 'dataloomsai.com')->count());
    }

    public function test_live_niche_and_package_pages_list_the_seeded_publishers(): void
    {
        config(['marketplace.demo' => false]);

        $this->seed(NichePublisherSeeder::class);

        $this->get('/niches/ai-agents-automation?search=dataloomsai.com')
            ->assertSee('dataloomsai.com')
            ->assertDontSee('opticvance.com');

        $this->get('/niches/health-fitness-wellness-technology?search=justfit.lk')
            ->assertSee('justfit.lk')
            ->assertDontSee('dataloomsai.com');

        $this->get(route('packages.websites', 'display-starter'))
            ->assertSee('dataloomsai.com')
            ->assertSee('justfit.lk')
            ->assertDontSee('techledger.example');
    }
}
