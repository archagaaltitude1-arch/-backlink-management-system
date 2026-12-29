<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Website;
use Database\Seeders\DemoCustomerWorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_provides_exactly_forty_publisher_websites(): void
    {
        $this->seed(DemoCustomerWorkflowSeeder::class);

        $this->assertDatabaseCount('websites', 40);
        Website::query()->create([
            'website_name' => 'Ledger Filters',
            'domain' => 'ledgerfilters.test',
            'url' => 'https://ledgerfilters.test',
            'niche' => 'Technology',
            'domain_rating' => 99,
            'domain_authority' => 90,
            'trust_flow' => 40,
            'page_authority' => 40,
            'monthly_traffic' => 50000,
            'price' => 120,
            'status' => 'active',
        ]);
        $this->get(route('customer.websites'))
            ->assertOk()
            ->assertSee('Browse websites')
            ->assertSee('Ledger Filters')
            ->assertDontSee('Clear Byte')
            ->assertSee('Publisher marketplace');
    }

    public function test_marketplace_filters_by_search_niche_and_minimum_domain_rating(): void
    {
        Website::query()->create([
            'website_name' => 'Clear Byte',
            'domain' => 'clear-byte.test',
            'url' => 'https://clear-byte.test',
            'niche' => 'Technology',
            'domain_rating' => 55,
            'domain_authority' => 40,
            'trust_flow' => 20,
            'page_authority' => 22,
            'monthly_traffic' => 18000,
            'price' => 90,
            'status' => 'active',
        ]);
        Website::query()->create([
            'website_name' => 'Metric Mint',
            'domain' => 'metric-mint.test',
            'url' => 'https://metric-mint.test',
            'niche' => 'Business',
            'domain_rating' => 50,
            'domain_authority' => 40,
            'trust_flow' => 20,
            'page_authority' => 22,
            'monthly_traffic' => 16000,
            'price' => 80,
            'status' => 'active',
        ]);

        $this->get(route('customer.websites', [
            'search' => 'Clear Byte',
            'niche' => 'Technology',
            'min_dr' => 40,
        ]))
            ->assertOk()
            ->assertSee('clear-byte.test')
            ->assertDontSee('Metric Mint');
    }

    public function test_publisher_cart_item_uses_database_price_and_credits(): void
    {
        $this->seed(DemoCustomerWorkflowSeeder::class);
        $customer = User::where('email', 'customer@example.test')->firstOrFail();
        $website = Website::where('domain', 'clear-byte.example')->firstOrFail();

        $this->actingAs($customer)->post(route('orders.cart.items.store'), [
            'product_key' => 'guest_post',
            'website_id' => $website->id,
            'quantity' => 1,
            'unit_price' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('cart_items', [
            'item_name' => 'Clear Byte — Guest Post Placement',
            'website_id' => $website->id,
            'unit_price' => $website->price,
            'credit_cost' => $website->credit_cost,
        ]);
    }
}
