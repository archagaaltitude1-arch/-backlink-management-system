<?php

namespace Tests\Feature\Customer;

use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\StoresCatalogueWebsites;
use Tests\TestCase;

class PackageWebsiteSelectionTest extends TestCase
{
    use RefreshDatabase;
    use StoresCatalogueWebsites;

    public function test_packages_page_opens_website_selection_for_starter(): void
    {
        $selection = route('packages.websites', 'display-starter');
        $this->storeCatalogueWebsites(['ledgerfilters.test']);

        $this->get(route('packages.index'))
            ->assertOk()
            ->assertDontSee('Choose Backlinks', false)
            ->assertDontSee('Starter Backlink Package', false)
            ->assertDontSee($selection, false);

        $this->get(route('packages.show', 'display-starter'))
            ->assertOk()
            ->assertSee('Choose Backlinks', false)
            ->assertSee($selection, false)
            ->assertDontSee('Add to cart', false);

        $this->get($selection)
            ->assertOk()
            ->assertSee('Select Backlink Websites', false)
            ->assertSee('Starter – 5 Backlinks', false)
            ->assertSee('Choose 5 websites', false)
            ->assertSee('name="websites[]"', false);
    }

    #[TestWith(['display-professional', 'Professional – 25 Backlinks', 'Choose 25 websites'])]
    #[TestWith(['pro-text-link', 'Pro – 10 Backlinks', 'Choose 10 websites'])]
    #[TestWith(['enterprise-guest-post', 'Enterprise – Custom Backlinks', 'Choose the websites'])]
    public function test_package_selection_names_the_chosen_tier(string $slug, string $choice, string $instruction): void
    {
        $this->get(route('packages.show', $slug))
            ->assertOk()
            ->assertSee('Choose Backlinks', false)
            ->assertDontSee('Add to cart', false);

        $this->get(route('packages.websites', $slug))
            ->assertOk()
            ->assertSee('Select Backlink Websites', false)
            ->assertSee($choice, false)
            ->assertSee($instruction, false);
    }

    public function test_two_starter_packages_ask_for_ten_websites(): void
    {
        $this->get(route('packages.websites', ['slug' => 'display-starter', 'quantity' => 2]))
            ->assertOk()
            ->assertSee('Starter – 5 Backlinks', false)
            ->assertSee('Choose 10 websites', false);
    }

    public function test_starter_package_enters_the_cart_after_five_websites_are_chosen(): void
    {
        $websites = [
            'farmpulse.test',
            'agrarblatt.test',
            'greenfieldsjournal.test',
            'cosechadiaria.test',
            'campoforte.test',
        ];
        $this->storeCatalogueWebsites($websites);
        $selection = route('packages.websites', 'display-starter');

        $this->from($selection)
            ->post(route('shopping.store'), [
                'package_slug' => 'display-starter',
                'quantity' => 1,
                'order_type' => 'package',
                'websites' => $websites,
            ])
            ->assertRedirect($selection)
            ->assertSessionHas('shopping_status');

        $line = array_values(session('shopping_cart'))[0];

        $this->assertSame('Starter Backlink Package', $line['display_name']);
        $this->assertSame($websites, $line['websites']);
    }

    public function test_package_without_websites_returns_to_selection(): void
    {
        $this->post(route('shopping.store'), [
            'package_slug' => 'display-starter',
            'quantity' => 1,
        ])->assertRedirect(route('packages.websites', ['slug' => 'display-starter', 'quantity' => 1]))
            ->assertSessionHas('shopping_error', 'Choose the websites for this package before adding it to your cart.');

        $this->assertNull(session('shopping_cart'));
    }

    public function test_package_with_too_few_websites_stays_off_the_cart(): void
    {
        $this->storeCatalogueWebsites(['farmpulse.test']);

        $this->post(route('shopping.store'), [
            'package_slug' => 'display-starter',
            'quantity' => 1,
            'websites' => ['farmpulse.test'],
        ])->assertRedirect(route('packages.websites', ['slug' => 'display-starter', 'quantity' => 1]))
            ->assertSessionHas('shopping_error', 'Choose 5 websites for this package.');

        $this->assertNull(session('shopping_cart'));
    }

    public function test_unknown_website_is_rejected(): void
    {
        $this->storeCatalogueWebsites([
            'farmpulse.test',
            'agrarblatt.test',
            'greenfieldsjournal.test',
            'cosechadiaria.test',
        ]);

        $this->post(route('shopping.store'), [
            'package_slug' => 'display-starter',
            'quantity' => 1,
            'websites' => [
                'farmpulse.test',
                'agrarblatt.test',
                'greenfieldsjournal.test',
                'cosechadiaria.test',
                'not-listed.example',
            ],
        ])->assertRedirect(route('packages.websites', ['slug' => 'display-starter', 'quantity' => 1]))
            ->assertSessionHas('shopping_error', 'That website is not on the list.');

        $this->assertNull(session('shopping_cart'));
    }

    public function test_unknown_package_selection_page_is_not_found(): void
    {
        $this->get('/packages/missing-package/websites')->assertNotFound();
    }

    public function test_live_publishers_still_open_website_selection(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Ledger Filters',
            'domain' => 'ledgerfilters.test',
            'url' => 'https://ledgerfilters.test',
            'niche' => 'Technology',
            'domain_rating' => 44,
            'domain_authority' => 38,
            'trust_flow' => 20,
            'page_authority' => 22,
            'monthly_traffic' => 18000,
            'price' => 120,
            'status' => 'active',
        ]);
        Website::query()->create([
            'website_name' => 'Tech Ledger',
            'domain' => 'techledger.example',
            'url' => 'https://techledger.example',
            'niche' => 'Technology',
            'domain_rating' => 62,
            'domain_authority' => 54,
            'trust_flow' => 41,
            'page_authority' => 38,
            'monthly_traffic' => 85000,
            'price' => 180,
            'status' => 'active',
        ]);

        $this->get(route('packages.websites', ['slug' => 'display-starter', 'quantity' => 1, 'order_type' => 'package']))
            ->assertOk()
            ->assertSee('Select Backlink Websites', false)
            ->assertSee('Choose 5 websites', false)
            ->assertSee('ledgerfilters.test', false)
            ->assertDontSee('signaldesk-technology.example', false)
            ->assertDontSee('harborstack-unassigned.example', false)
            ->assertDontSee('farmpulse.example', false)
            ->assertDontSee('techledger.example', false)
            ->assertDontSee('class="c-price"', false);
    }

    public function test_publisher_list_still_shows_the_price_column(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Ledger Filters',
            'domain' => 'ledgerfilters.test',
            'url' => 'https://ledgerfilters.test',
            'niche' => 'Technology',
            'domain_rating' => 44,
            'domain_authority' => 38,
            'trust_flow' => 20,
            'page_authority' => 22,
            'monthly_traffic' => 18000,
            'price' => 12,
            'status' => 'active',
        ]);

        $this->get(route('publishers.index'))
            ->assertSee('class="c-price"', false)
            ->assertSee('$12.00', false);
    }
}
