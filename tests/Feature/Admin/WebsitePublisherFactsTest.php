<?php

namespace Tests\Feature\Admin;

use App\Models\Niche;
use App\Models\Role;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsitePublisherFactsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_store_a_website(): void
    {
        $this->post(route('admin.websites.store'), [])
            ->assertRedirect(route('login'));
    }

    public function test_add_website_form_includes_publisher_facts(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.websites.create'))
            ->assertSee('Language')
            ->assertSee('Foreign-language anchors')
            ->assertSee('Google News')
            ->assertSee('Top countries')
            ->assertSee('AI Agents & Automation')
            ->assertSee('Health, Fitness & Wellness Technology')
            ->assertDontSee('Agriculture & Farming');
    }

    public function test_website_requires_a_language(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.websites.store'), $this->payload(['language' => '']))
            ->assertSessionHasErrors(['language' => 'The language field is required.']);
    }

    public function test_country_shares_cannot_exceed_100_percent(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.websites.store'), $this->payload([
                'countries' => [
                    ['code' => 'IN', 'percent' => 70],
                    ['code' => 'US', 'percent' => 40],
                ],
            ]))
            ->assertSessionHasErrors(['countries' => 'Country shares cannot add up to more than 100%.']);
    }

    public function test_saved_publisher_facts_appear_on_the_publish_page(): void
    {
        config(['marketplace.demo' => false]);
        $technology = Niche::query()->where('niche_name', 'AI Agents & Automation')->firstOrFail();

        $this->actingAs($this->admin())
            ->post(route('admin.websites.store'), $this->payload([
                'niche_ids' => [$technology->id],
                'language' => 'French',
                'foreign_language' => '0',
                'google_news' => '1',
                'countries' => [
                    ['code' => 'IN', 'percent' => 62],
                    ['code' => 'US', 'percent' => 14],
                    ['code' => 'AE', 'percent' => 8],
                    ['code' => 'DE', 'percent' => 8],
                    ['code' => 'FR', 'percent' => 4],
                ],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $website = Website::query()->where('domain', 'vision.example')->firstOrFail();

        $this->assertSame('French', $website->language);
        $this->assertFalse($website->foreign_language);
        $this->assertTrue($website->google_news);
        $this->assertSame([
            ['IN', 62],
            ['US', 14],
            ['AE', 8],
            ['DE', 8],
            ['FR', 4],
        ], $website->top_countries);

        $this->get(route('admin.websites.show', $website))
            ->assertSee('French')
            ->assertSee('Not accepted')
            ->assertSee('Included')
            ->assertSee('India')
            ->assertSee('62.00%');

        $this->get('/publish/'.$website->id)
            ->assertSeeInOrder([
                'French',
                'Language',
                'Not accepted',
                'Foreign-language anchors',
                'Included',
                'Google News',
                'India',
                '62.00%',
                'United States',
                '14.00%',
                'UAE',
                '8.00%',
                'Germany',
                '8.00%',
                'France',
                '4.00%',
                'Other countries',
                '4.00%',
            ]);
    }

    private function admin(): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Admin']);

        return User::factory()->create(['role_id' => $role->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace([
            'website_name' => 'Vision',
            'domain' => 'vision.example',
            'url' => 'https://vision.example',
            'price' => 0.50,
            'credit_cost' => 2,
            'status' => 'active',
            'DR' => 45,
            'DA' => 38,
            'TF' => 22,
            'CF' => 30,
            'traffic' => 12500,
            'spam_score' => 3,
            'backlinks' => 840,
            'language' => 'English',
            'google_news' => '0',
            'foreign_language' => '0',
            'countries' => [
                ['code' => 'IN', 'percent' => 62],
            ],
        ], $overrides);
    }
}
