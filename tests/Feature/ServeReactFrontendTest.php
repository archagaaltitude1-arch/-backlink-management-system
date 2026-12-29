<?php

namespace Tests\Feature;

use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServeReactFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_the_boot_loader_while_react_starts(): void
    {
        config(['frontend.serve' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="root"', false)
            ->assertSee('lb-boot-loader', false)
            ->assertSee('Loading', false);
    }

    public function test_packages_page_shows_the_boot_loader_while_react_starts(): void
    {
        config(['frontend.serve' => true]);

        $this->get('/packages')
            ->assertOk()
            ->assertSee('id="root"', false)
            ->assertSee('lb-boot-loader', false)
            ->assertSee('Loading', false);
    }

    public function test_contact_page_shows_the_boot_loader_while_react_starts(): void
    {
        config(['frontend.serve' => true]);

        $this->get('/contact')
            ->assertOk()
            ->assertSee('id="root"', false)
            ->assertSee('lb-boot-loader', false)
            ->assertSee('Loading', false);
    }

    public function test_publishers_page_shows_the_boot_loader_while_react_starts(): void
    {
        config(['frontend.serve' => true]);

        $this->get('/publishers')
            ->assertOk()
            ->assertSee('id="root"', false)
            ->assertSee('lb-boot-loader', false)
            ->assertSee('Loading', false);
    }

    public function test_spa_request_still_returns_the_packages_payload(): void
    {
        config(['frontend.serve' => true]);

        $this->withHeader('X-Backlink-Spa', '1')
            ->get('/packages')
            ->assertOk()
            ->assertJsonPath('view', 'customer.packages.index');
    }

    public function test_spa_publishers_payload_includes_live_rows(): void
    {
        config(['frontend.serve' => true, 'marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Ledger Filters',
            'domain' => 'ledgerfilters.test',
            'url' => 'https://ledgerfilters.test',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 44,
            'domain_authority' => 38,
            'trust_flow' => 20,
            'page_authority' => 22,
            'monthly_traffic' => 18000,
            'price' => 120,
            'status' => 'active',
        ]);

        $this->withHeader('X-Backlink-Spa', '1')
            ->get('/publishers')
            ->assertOk()
            ->assertJsonPath('view', 'customer.publishers.index')
            ->assertJsonPath('data.rows.0.domain', 'ledgerfilters.test');
    }
}
