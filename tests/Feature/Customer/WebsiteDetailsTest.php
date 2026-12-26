<?php

namespace Tests\Feature\Customer;

use App\Models\Website;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteDetailsModel extends Model
{
    protected $table = 'websites';

    protected $guarded = [];
}

if (! class_exists(Website::class)) {
    class_alias(WebsiteDetailsModel::class, Website::class);
}

class WebsiteDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['marketplace.demo' => true]);
    }

    public function test_demo_publisher_page_shows_the_profile(): void
    {
        $this->get('/marketplace/farmpulse.example')
            ->assertOk()
            ->assertSee('About farmpulse.example')
            ->assertSee('Categories')
            ->assertSee('role="img"', false)
            ->assertSee('<svg', false)
            ->assertSee('Also check these');
    }

    public function test_unknown_demo_domain_is_not_found(): void
    {
        $this->get('/marketplace/unknown.example')->assertNotFound();
    }

    public function test_niche_sample_publisher_opens_the_profile(): void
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

        $this->get('/marketplace/classdesk.example')
            ->assertOk()
            ->assertSee('About classdesk.example');
    }

    public function test_live_publisher_opens_the_profile_by_domain(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Class Desk',
            'domain' => 'classdesk.example',
            'url' => 'https://classdesk.example',
            'niche' => 'Education',
            'domain_rating' => 46,
            'domain_authority' => 41,
            'trust_flow' => 30,
            'page_authority' => 27,
            'monthly_traffic' => 29000,
            'price' => 105,
            'status' => 'active',
        ]);

        $this->get('/marketplace/classdesk.example')
            ->assertOk()
            ->assertSee('About classdesk.example');
    }

    public function test_inactive_website_is_not_found(): void
    {
        $id = Website::query()->create([
            'website_name' => 'Paused',
            'domain' => 'paused.example',
            'url' => 'https://paused.example',
            'niche' => 'Technology',
            'domain_rating' => 10,
            'domain_authority' => 10,
            'trust_flow' => 10,
            'page_authority' => 10,
            'monthly_traffic' => 100,
            'price' => 10,
            'status' => 'inactive',
        ])->id;

        $this->get('/marketplace/'.$id)->assertNotFound();
    }
}
