<?php

namespace Tests\Feature\Customer;

use App\Models\Niche;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PublisherReview;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublishPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['marketplace.demo' => true]);
    }

    public function test_demo_publish_page_shows_the_order_layout(): void
    {
        $this->get('/publish/farmpulse.example')
            ->assertOk()
            ->assertSee('Publish a <mark class="pb-type-highlight" data-publish-service>Guest Post</mark> on farmpulse.example', false)
            ->assertSee('pb-type-highlight', false)
            ->assertSee('Site ID')
            ->assertSee('Authority')
            ->assertSee('Trust')
            ->assertSee('Strength')
            ->assertSee('Link profile')
            ->assertSee('Publishing rules')
            ->assertSee('Restricted topics')
            ->assertSee('Order type')
            ->assertSee('Your article topic')
            ->assertSee('Subtotal')
            ->assertSee('Description')
            ->assertSee('Reviews (0)')
            ->assertSee('There are no reviews yet.')
            ->assertSee('Similar publishers');
    }

    public function test_unknown_publisher_is_not_found(): void
    {
        $this->get('/publish/unknown.example')->assertNotFound();
    }

    public function test_niche_sample_publisher_opens_the_publish_page(): void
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

        $this->get('/publish/classdesk.example')
            ->assertOk()
            ->assertSee('Publish a <mark class="pb-type-highlight" data-publish-service>Guest Post</mark> on classdesk.example', false);
    }

    public function test_and_niche_sample_publishers_open_the_publish_page(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Tech Ledger',
            'domain' => 'techledger.example',
            'url' => 'https://techledger.example',
            'niche' => 'Software Development & DevOps',
            'domain_rating' => 62,
            'domain_authority' => 54,
            'trust_flow' => 41,
            'page_authority' => 38,
            'monthly_traffic' => 85000,
            'price' => 180,
            'status' => 'active',
        ]);

        $page = $this->get('/niches/software-development-and-devops');

        $page->assertOk()
            ->assertSee('techledger.example');

        preg_match_all('#/publish/([a-z0-9.-]+)#', $page->getContent(), $matches);
        $sites = array_values(array_unique($matches[1]));

        $this->assertNotEmpty($sites);

        foreach ($sites as $site) {
            $this->get('/publish/'.$site)
                ->assertOk()
                ->assertSee('Publish a <mark class="pb-type-highlight" data-publish-service>Guest Post</mark> on techledger.example', false);
        }

        $this->get('/marketplace/techledger.example')
            ->assertOk()
            ->assertSee('techledger.example');

        $this->withHeader('X-Backlink-Spa', '1')
            ->get('/publish/techledger.example')
            ->assertOk()
            ->assertJsonPath('view', 'customer.publish.show')
            ->assertJsonPath('data.offer.domain', 'techledger.example');
    }

    public function test_sample_publishers_on_a_live_niche_open_the_publish_page(): void
    {
        config(['marketplace.demo' => false]);

        $website = Website::query()->create([
            'website_name' => 'Runway Note',
            'domain' => 'runwaynote.example',
            'url' => 'https://runwaynote.example',
            'niche' => 'Computer Vision & Visual AI',
            'domain_rating' => 39,
            'domain_authority' => 34,
            'trust_flow' => 24,
            'page_authority' => 22,
            'monthly_traffic' => 22000,
            'price' => 115,
            'status' => 'active',
        ]);

        $page = $this->get('/niches/computer-vision-visual-ai');

        $page->assertOk()
            ->assertSee('runwaynote.example')
            ->assertDontSee('lookbookdaily.example');

        $this->get(route('publishers.index'))
            ->assertOk()
            ->assertSee('href="'.route('publish.show', $website->id).'"', false);

        $this->get('/publish/'.$website->id)
            ->assertOk()
            ->assertSee('Publish a <mark class="pb-type-highlight" data-publish-service>Guest Post</mark> on runwaynote.example', false);

        preg_match_all('#/publish/([a-z0-9.-]+)#', $page->getContent(), $matches);

        foreach (array_unique($matches[1]) as $site) {
            $this->get('/publish/'.$site)
                ->assertOk()
                ->assertSee('Publish a <mark class="pb-type-highlight" data-publish-service>Guest Post</mark> on runwaynote.example', false);
        }
    }

    public function test_custom_niche_sample_publisher_opens_the_publish_page(): void
    {
        config(['marketplace.demo' => false]);

        Niche::query()->create([
            'niche_name' => 'Pets',
            'description' => 'Animal care and pet products.',
        ]);

        Website::query()->create([
            'website_name' => 'Pet Desk',
            'domain' => 'petdesk.example',
            'url' => 'https://petdesk.example',
            'niche' => 'Pets',
            'domain_rating' => 32,
            'domain_authority' => 28,
            'trust_flow' => 18,
            'page_authority' => 20,
            'monthly_traffic' => 9000,
            'price' => 80,
            'status' => 'active',
        ]);

        $this->get('/niches/pets')
            ->assertOk()
            ->assertSee('petdesk.example')
            ->assertDontSee('signaldesk-pets.example');

        $this->get('/publish/petdesk.example')
            ->assertOk()
            ->assertSee('Publish a <mark class="pb-type-highlight" data-publish-service>Guest Post</mark> on petdesk.example', false);
    }

    public function test_live_publisher_opens_the_publish_page_by_domain(): void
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

        $this->get('/publish/classdesk.example')
            ->assertOk()
            ->assertSee('Publish a <mark class="pb-type-highlight" data-publish-service>Guest Post</mark> on classdesk.example', false);
    }

    public function test_added_website_shows_language_and_publisher_flags(): void
    {
        config(['marketplace.demo' => false]);

        Website::query()->create([
            'website_name' => 'Added Site',
            'domain' => 'added-site.example',
            'url' => 'https://added-site.example',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 45,
            'domain_authority' => 38,
            'trust_flow' => 22,
            'page_authority' => 30,
            'monthly_traffic' => 12500,
            'price' => 0.50,
            'status' => 'active',
        ]);

        $this->get('/publish/added-site.example')
            ->assertSeeInOrder([
                'AI Agents & Automation',
                'Primary category',
                'Dutch',
                'Language',
                'Accepted',
                'Foreign-language anchors',
                'Included',
                'Google News',
            ]);
    }

    public function test_guest_review_redirects_to_login(): void
    {
        $this->post('/publish/farmpulse.example/reviews', [
            'rating' => 5,
            'comment' => 'Helpful publisher.',
        ])->assertRedirect(route('auth.login'));
    }

    public function test_user_without_a_paid_order_cannot_review(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/publish/farmpulse.example/reviews', [
                'rating' => 4,
                'comment' => 'Not eligible yet.',
            ])
            ->assertForbidden();
    }

    public function test_eligible_review_is_saved_as_pending_and_hidden(): void
    {
        $user = User::factory()->create();
        $website = Website::query()->create([
            'website_name' => 'Review Site',
            'domain' => 'reviewsite.example',
            'url' => 'https://reviewsite.example',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 40,
            'domain_authority' => 30,
            'trust_flow' => 20,
            'page_authority' => 25,
            'monthly_traffic' => 1000,
            'price' => 120,
            'status' => 'active',
        ]);
        $order = Order::query()->create([
            'order_number' => 'ORD-REVIEW-1',
            'customer_id' => $user->id,
            'session_id' => 'test-session',
            'total_amount' => 120,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'website_id' => $website->id,
            'item_name' => 'Guest post',
            'unit_price' => 120,
            'quantity' => 1,
            'target_url' => 'https://buyer.example',
            'anchor_text' => 'buyer',
            'article_topic' => 'Technology',
        ]);

        $this->actingAs($user)
            ->post('/publish/'.$website->id.'/reviews', [
                'rating' => 5,
                'title' => 'Solid placement',
                'comment' => 'The article went live as described.',
            ])
            ->assertRedirect()
            ->assertSessionHas('review_status', 'Thanks! Your review will appear after approval.');

        $this->assertDatabaseHas('publisher_reviews', [
            'user_id' => $user->id,
            'website_id' => $website->id,
            'status' => 'pending',
        ]);

        $this->assertSame(0, PublisherReview::query()->where('status', 'approved')->count());

        $this->actingAs($user)
            ->get('/publish/'.$website->id)
            ->assertOk()
            ->assertDontSee('The article went live as described.')
            ->assertSee('There are no reviews yet.');
    }
}
