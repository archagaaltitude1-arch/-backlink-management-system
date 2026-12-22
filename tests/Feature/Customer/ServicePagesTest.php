<?php

namespace Tests\Feature\Customer;

use App\Models\Service;
use App\Support\PublicPackages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServicePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_overview_is_available(): void
    {
        $this->get('/services')
            ->assertOk()
            ->assertSee('Link Building Services for Every Goal and Budget', false)
            ->assertSee('Compare all services', false)
            ->assertSee('Best for', false)
            ->assertDontSee('Price from', false);
    }

    public function test_services_overview_cards_use_the_service_page_starting_prices(): void
    {
        Service::query()->create([
            'service_name' => 'Guest Post',
            'base_price' => 120,
        ]);
        Service::query()->create([
            'service_name' => 'Niche Edits',
            'base_price' => 90,
        ]);

        $this->get('/services')
            ->assertSee('From $9')
            ->assertSee('From $6')
            ->assertSee('From $7')
            ->assertSee('From $5')
            ->assertDontSee('From $120')
            ->assertDontSee('From $90');
    }

    public function test_each_service_page_shows_its_heading(): void
    {
        foreach (config('backlink_services.menu') as $item) {
            $slug = $item['slug'];
            $service = config('backlink_services.'.$slug);
            $response = $this->get('/services/'.$slug)->assertOk();
            $response->assertSee(Str::before($service['h1'], $service['h1_highlight']), false);
            $response->assertSee($service['h1_highlight'], false);
            $response->assertSee(Str::after($service['h1'], $service['h1_highlight']), false);
        }
    }

    public function test_each_pricing_card_lists_at_least_six_points(): void
    {
        foreach (config('backlink_services.menu') as $item) {
            $slug = $item['slug'];

            if ($slug === 'niche-edit') {
                continue;
            }

            $response = $this->get('/services/'.$slug)->assertOk();
            $usesTierTabs = in_array($slug, PublicPackages::tieredServices(), true);

            foreach (config('backlink_services.'.$slug.'.tiers') as $tier) {
                $features = $tier['features'];
                $this->assertGreaterThanOrEqual(6, count($features), $slug.' '.$tier['name']);

                if (! $usesTierTabs) {
                    foreach ($features as $feature) {
                        $response->assertSee($feature, false);
                    }
                }
            }

            if ($usesTierTabs) {
                foreach (PublicPackages::tabs($slug) as $tab) {
                    $response->assertSee($tab['label'], false)
                        ->assertSee($tab['summary'], false);
                }
            }
        }
    }

    public function test_niche_edit_service_lists_websites_instead_of_packages(): void
    {
        $this->get('/services/niche-edit')
            ->assertOk()
            ->assertSee('href="#publishers"', false)
            ->assertSee('Buy Niche Edits Backlinks', false)
            ->assertDontSee('Create project', false)
            ->assertSee('Website URL', false)
            ->assertSee('Link insertion', false)
            ->assertSee('Browse websites', false)
            ->assertDontSee('Niche Edit Packages', false);
    }

    public function test_niche_edit_service_listing_prices_stay_between_six_and_twelve(): void
    {
        $page = $this->get('/services/niche-edit');
        $prices = $this->listedPrices($page->getContent());

        $page->assertSee('Up to $8', false)
            ->assertSee('Up to $12', false)
            ->assertDontSee('Up to $100', false)
            ->assertDontSee('$433.90');
        $this->assertNotEmpty($prices);

        foreach ($prices as $price) {
            $this->assertGreaterThanOrEqual(6.0, $price);
            $this->assertLessThanOrEqual(12.0, $price);
        }
    }

    public function test_each_service_package_opens_its_own_product_page(): void
    {
        $this->get('/services/text-link')
            ->assertOk()
            ->assertSee('/packages/starter-text-link', false)
            ->assertSee('/packages/pro-text-link', false)
            ->assertSee('/packages/professional-text-link', false)
            ->assertSee('/packages/enterprise-text-link', false);

        $this->get('/services/contextual-link')
            ->assertOk()
            ->assertSee('/packages/starter-contextual-link', false)
            ->assertSee('/packages/pro-contextual-link', false)
            ->assertSee('/packages/professional-contextual-link', false)
            ->assertSee('/packages/enterprise-contextual-link', false);

        $this->get('/services/guest-post')
            ->assertOk()
            ->assertSee('href="#packages"', false)
            ->assertSee('/packages/starter-guest-post', false)
            ->assertSee('/packages/pro-guest-post', false)
            ->assertSee('/packages/professional-guest-post', false);

        $menu = $this->get('/')->assertOk();

        foreach (['starter', 'pro', 'professional', 'enterprise'] as $level) {
            foreach (['text-link', 'contextual-link', 'guest-post'] as $service) {
                $menu->assertSee('/packages/'.$level.'-'.$service, false);
            }
        }

        foreach (PublicPackages::serviceProducts() as $product) {
            $prefix = trim((string) ($product['price_prefix'] ?? ''));
            $price = ($prefix === '' ? '' : $prefix.' ').'$'.number_format((float) $product['amount'], 2);

            $this->get('/packages/'.$product['slug'])
                ->assertOk()
                ->assertSee($product['label'], false)
                ->assertSee($price, false)
                ->assertSee('Choose Backlinks', false)
                ->assertSee('/packages/'.$product['slug'].'/websites', false)
                ->assertDontSee('Add to cart', false)
                ->assertSee('Publishing rules', false);
        }

        $selection = route('packages.websites', ['slug' => 'pro-contextual-link', 'order_type' => 'placement']);

        $this->from($selection)
            ->post('/cart', [
                'package_slug' => 'pro-contextual-link',
                'quantity' => 1,
                'order_type' => 'placement',
                'websites' => [
                    'farmpulse.example',
                    'agrarblatt.example',
                    'greenfieldsjournal.example',
                    'cosechadiaria.example',
                    'campoforte.example',
                    'agromercado.example',
                    'terraviva.example',
                    'voedselvandaag.example',
                    'shambanews.example',
                    'soilandseed.example',
                ],
            ])
            ->assertRedirect($selection);

        $line = array_values(session('shopping_cart'))[0];
        $this->assertSame('Pro Contextual Link Package', $line['display_name']);
        $this->assertSame(12.0, (float) $line['price']);
        $this->assertSame('placement', $line['order_type']);
    }

    public function test_unknown_service_is_not_found(): void
    {
        $this->get('/services/unknown')->assertNotFound();
    }

    public function test_navbar_links_to_every_service_page(): void
    {
        $response = $this->get('/services')->assertOk();

        foreach (config('backlink_services.menu') as $item) {
            $response->assertSee('/services/'.$item['slug'], false);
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
