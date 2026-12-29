<?php

namespace Tests\Feature\Customer;

use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistHeartTest extends TestCase
{
    use RefreshDatabase;

    public function test_heart_adds_a_listed_website_to_the_wishlist_and_can_remove_it(): void
    {
        config(['marketplace.demo' => false]);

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

        $this->actingAs(User::factory()->create())
            ->get('/niches/ai-agents-automation')
            ->assertOk()
            ->assertSee('aria-label="Save ledgerfilters.test"', false);

        $this->from('/niches/ai-agents-automation')
            ->post(route('wishlist.store'), ['domain' => 'ledgerfilters.test'])
            ->assertRedirect(route('wishlist.index'))
            ->assertSessionHas('wishlist_status', 'ledgerfilters.test is on your wishlist.');

        $this->assertSame('ledgerfilters.test', session('wishlist')['ledgerfilters.test']['domain']);

        $this->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee('ledgerfilters.test', false);

        $this->from(route('wishlist.index'))
            ->delete(route('wishlist.destroy'), ['domain' => 'ledgerfilters.test'])
            ->assertRedirect(route('wishlist.index'));

        $this->assertArrayNotHasKey('ledgerfilters.test', session('wishlist', []));
    }

    public function test_unknown_domain_is_not_added_to_the_wishlist(): void
    {
        config(['marketplace.demo' => false]);

        $this->from('/wishlist')
            ->post(route('wishlist.store'), ['domain' => 'missing.example'])
            ->assertRedirect('/wishlist')
            ->assertSessionHas('wishlist_error', 'That publisher is not on the list.');

        $this->assertSame([], session('wishlist', []));
    }
}
