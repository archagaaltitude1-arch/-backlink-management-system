<?php

namespace Tests\Feature\Customer;

use App\Models\Role;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_the_home_page(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Trusted Websites', false)
            ->assertSee('href="'.route('customer.dashboard').'"', false)
            ->assertSee('href="'.route('auth.register').'">Start Your Order</a>', false)
            ->assertDontSee('farmpulse.example', false);

        $this->assertMatchesRegularExpression(
            '/href="'.preg_quote(route('customer.dashboard'), '/').'"[^>]*>\s*Start Building Links\s*</',
            $response->getContent(),
        );
    }

    public function test_mobile_home_endpoint_returns_the_existing_homepage_data(): void
    {
        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'publisherCount',
                    'nicheCount',
                    'servicesPublished',
                    'serviceCards' => [
                        ['slug', 'title', 'description', 'price'],
                    ],
                    'nicheTiles' => [
                        ['name', 'slug'],
                    ],
                ],
            ]);
    }

    public function test_logged_in_customer_still_sees_the_home_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Trusted Websites', false);
    }

    public function test_logged_in_admin_sees_the_public_home_page(): void
    {
        $adminRole = Role::query()->firstOrCreate(['role_name' => 'Admin'], ['permissions' => []]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertSee('Trusted Websites', false);
    }

    public function test_live_home_page_lists_a_stored_publisher(): void
    {
        config(['marketplace.demo' => false]);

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

        $this->get('/')
            ->assertSee('dataloomsai.test')
            ->assertDontSee('farmpulse.example');
    }

    public function test_live_home_page_does_not_list_education_technology(): void
    {
        config(['marketplace.demo' => false]);

        $this->get('/')
            ->assertDontSee('Education Technology (EdTech)');
    }

    public function test_live_home_page_stays_within_a_small_query_budget_when_many_publishers_exist(): void
    {
        config(['marketplace.demo' => false]);

        foreach (range(1, 25) as $index) {
            Website::query()->create([
                'website_name' => 'Publisher '.$index,
                'domain' => 'publisher-'.$index.'.test',
                'url' => 'https://publisher-'.$index.'.test',
                'niche' => 'AI Agents & Automation',
                'domain_rating' => 40,
                'domain_authority' => 35,
                'trust_flow' => 20,
                'page_authority' => 22,
                'monthly_traffic' => 12000,
                'price' => 120,
                'status' => 'active',
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get('/')->assertSee('publisher-1.test');

        $this->assertLessThan(40, count(DB::getQueryLog()));
    }
}
