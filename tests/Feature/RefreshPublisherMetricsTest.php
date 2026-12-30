<?php

namespace Tests\Feature;

use App\Models\Website;
use App\Services\DomainMetrics\RapidApiDomainMetricsClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RefreshPublisherMetricsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'marketplace.demo' => false,
            'services.domain_metrics.host' => 'domain-metrics-check.p.rapidapi.com',
            'services.domain_metrics.key' => 'test-rapidapi-key',
            'services.domain_metrics.daily_limit' => 15,
            'services.domain_metrics.ttl_days' => 30,
            'services.domain_metrics.on_demand' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleMetricsPayload(string $domain = 'featuredpublisher.test'): array
    {
        return [
            'domain' => $domain,
            'mozLinks' => 8849,
            'mozPA' => 45,
            'mozDA' => 59,
            'mozRank' => 4.5,
            'mozTrust' => 3.35,
            'mozSpam' => 1,
            'majesticStatReturned' => 'Highest',
            'majesticLinks' => 1176,
            'majesticRefDomains' => 152,
            'majesticCF' => 32,
            'majesticTF' => 38,
            'majesticRefIPs' => 122,
            'majesticRefSubnets' => 114,
            'majesticRefEdu' => 84,
            'majesticRefGov' => 0,
            'majesticTTF0Name' => 'Computers/Internet/Web Design and Development',
            'majesticTTF0Value' => 38,
            'majesticTTF1Name' => '',
            'majesticTTF1Value' => 0,
            'majesticTTF2Name' => '',
            'majesticTTF2Value' => 0,
            'prettyLinksIn' => 1224,
            'prettyLinksOut' => 56591,
            'prettyPageCount' => 6549,
            'prettyLinksEdu' => 0,
            'prettyLinksGov' => 0,
            'prettyLinksDofollow' => 1155,
            'ahrefsDR' => 34,
            'ahrefsRank' => 2914610,
            'ahrefsBacklinks' => 4343,
            'ahrefsRefDomains' => 1029,
            'ahrefsTraffic' => 81.69974,
            'ahrefsTrafficValue' => 15.35,
            'ahrefsOrganicKeywords' => 24,
        ];
    }

    public function test_single_domain_command_maps_and_stores_rapidapi_metrics(): void
    {
        $website = Website::query()->create([
            'website_name' => 'Featured Publisher',
            'domain' => 'featuredpublisher.test',
            'url' => 'https://www.featuredpublisher.test/',
            'niche' => 'Marketing & E-Commerce AI',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'spam_score' => 0,
            'backlinks' => 0,
            'referring_domains' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://domain-metrics-check.p.rapidapi.com/domain-metrics/www.featuredpublisher.test/' => Http::response(
                $this->sampleMetricsPayload(),
                200,
                ['x-ratelimit-requests-remaining' => '22'],
            ),
        ]);

        $this->artisan('publishers:refresh-metrics', ['domain' => 'www.featuredpublisher.test'])
            ->assertSuccessful();

        $website->refresh()->load('seoMetric');

        $this->assertSame(59, $website->domain_authority);
        $this->assertSame(45, $website->page_authority);
        $this->assertSame(34, $website->domain_rating);
        $this->assertSame(38, $website->trust_flow);
        $this->assertSame(32, $website->citation_flow);
        $this->assertSame('1.0', $website->spam_score);
        $this->assertSame(4343, $website->backlinks);
        $this->assertSame(1029, $website->referring_domains);
        $this->assertSame(82, $website->monthly_traffic);
        $this->assertSame(24, $website->organic_keywords);
        $this->assertNotNull($website->metrics_refreshed_at);
        $this->assertNotNull($website->backlinks_refreshed_at);

        $this->assertNotNull($website->seoMetric);
        $this->assertSame('59.00', $website->seoMetric->DA);
        $this->assertSame('34.00', $website->seoMetric->DR);
        $this->assertSame('38.00', $website->seoMetric->TF);
        $this->assertSame('32.00', $website->seoMetric->CF);
        $this->assertSame(82, $website->seoMetric->traffic);
        $this->assertSame('1.00', $website->seoMetric->spam_score);
        $this->assertSame(4343, $website->seoMetric->backlinks);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://domain-metrics-check.p.rapidapi.com/domain-metrics/www.featuredpublisher.test/'
            && $request->hasHeader('x-rapidapi-host', 'domain-metrics-check.p.rapidapi.com')
            && $request->hasHeader('x-rapidapi-key', 'test-rapidapi-key'));
    }

    public function test_daily_batch_only_checks_limit_and_skips_fresh_websites(): void
    {
        $fresh = Website::query()->create([
            'website_name' => 'Fresh Site',
            'domain' => 'fresh.test',
            'url' => 'https://www.fresh.test/',
            'niche' => 'Technology',
            'domain_rating' => 50,
            'domain_authority' => 55,
            'trust_flow' => 40,
            'page_authority' => 45,
            'monthly_traffic' => 1000,
            'price' => 10,
            'status' => 'active',
            'metrics_refreshed_at' => now()->subDays(2),
            'backlinks_refreshed_at' => now()->subDays(2),
        ]);

        $uncheckedOne = Website::query()->create([
            'website_name' => 'Unchecked One',
            'domain' => 'one.test',
            'url' => 'https://www.one.test/',
            'niche' => 'Technology',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        $uncheckedTwo = Website::query()->create([
            'website_name' => 'Unchecked Two',
            'domain' => 'two.test',
            'url' => 'https://www.two.test/',
            'niche' => 'Technology',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        $uncheckedThree = Website::query()->create([
            'website_name' => 'Unchecked Three',
            'domain' => 'three.test',
            'url' => 'https://www.three.test/',
            'niche' => 'Technology',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://domain-metrics-check.p.rapidapi.com/domain-metrics/*' => Http::response(
                $this->sampleMetricsPayload(),
                200,
                ['x-ratelimit-requests-remaining' => '20'],
            ),
        ]);

        $this->artisan('publishers:refresh-metrics', ['--limit' => 2])
            ->assertSuccessful();

        Http::assertSentCount(2);
        $this->assertNotNull($uncheckedOne->fresh()->metrics_refreshed_at);
        $this->assertNotNull($uncheckedTwo->fresh()->metrics_refreshed_at);
        $this->assertNull($uncheckedThree->fresh()->metrics_refreshed_at);
        $this->assertSame(55, $fresh->fresh()->domain_authority);
    }

    public function test_rate_limit_stops_batch_early_and_caches_pause(): void
    {
        Website::query()->create([
            'website_name' => 'Site A',
            'domain' => 'sitea.test',
            'url' => 'https://www.sitea.test/',
            'niche' => 'Technology',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        Website::query()->create([
            'website_name' => 'Site B',
            'domain' => 'siteb.test',
            'url' => 'https://www.siteb.test/',
            'niche' => 'Technology',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://domain-metrics-check.p.rapidapi.com/domain-metrics/*' => Http::response(
                ['message' => 'Too many requests'],
                429,
                ['x-ratelimit-requests-remaining' => '0'],
            ),
        ]);

        $this->artisan('publishers:refresh-metrics', ['--limit' => 2])
            ->assertFailed();

        Http::assertSentCount(1);
        $this->assertTrue(Cache::has(RapidApiDomainMetricsClient::RATE_LIMIT_CACHE_KEY));
    }

    public function test_marketplace_and_publish_pages_sync_single_site_on_demand_while_publishers_list_does_not(): void
    {
        $siteA = Website::query()->create([
            'website_name' => 'Featured Publisher',
            'domain' => 'featuredpublisher.test',
            'url' => 'https://www.featuredpublisher.test/',
            'niche' => 'Marketing & E-Commerce AI',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        $siteB = Website::query()->create([
            'website_name' => 'Other Site',
            'domain' => 'other.test',
            'url' => 'https://www.other.test/',
            'niche' => 'Marketing & E-Commerce AI',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://domain-metrics-check.p.rapidapi.com/domain-metrics/www.featuredpublisher.test/' => Http::response(
                $this->sampleMetricsPayload(),
                200,
                ['x-ratelimit-requests-remaining' => '21'],
            ),
        ]);

        $this->get(route('publishers.index'))->assertOk();
        Http::assertNothingSent();

        $this->get(route('marketplace.show', $siteA->id))
            ->assertOk()
            ->assertSee('59')
            ->assertSee('45')
            ->assertSee('34')
            ->assertSee('38');

        Http::assertSentCount(1);
        $this->assertNotNull($siteA->fresh()->metrics_refreshed_at);
        $this->assertNull($siteB->fresh()->metrics_refreshed_at);

        $this->get(route('publish.show', $siteA->id))->assertOk();
        Http::assertSentCount(1);
    }

    public function test_refreshed_publisher_appears_first_and_matches_www_search(): void
    {
        $featured = Website::query()->create([
            'website_name' => 'Featured Publisher',
            'domain' => 'featuredpublisher.test',
            'url' => 'https://www.featuredpublisher.test/',
            'niche' => 'Marketing & E-Commerce AI',
            'domain_rating' => 34,
            'domain_authority' => 59,
            'trust_flow' => 38,
            'citation_flow' => 32,
            'page_authority' => 45,
            'monthly_traffic' => 82,
            'organic_keywords' => 24,
            'spam_score' => 1,
            'backlinks' => 4343,
            'referring_domains' => 1029,
            'price' => 15,
            'status' => 'active',
            'metrics_refreshed_at' => now(),
            'backlinks_refreshed_at' => now(),
        ]);

        foreach (range(1, 5) as $index) {
            Website::query()->create([
                'website_name' => 'Unchecked '.$index,
                'domain' => 'unchecked-'.$index.'.test',
                'url' => 'https://unchecked-'.$index.'.test/',
                'niche' => 'Marketing & E-Commerce AI',
                'domain_rating' => 0,
                'domain_authority' => 0,
                'trust_flow' => 0,
                'page_authority' => 0,
                'monthly_traffic' => 0,
                'price' => 10,
                'status' => 'active',
            ]);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('featuredpublisher.test');

        $this->withHeader('X-Backlink-Spa', '1')
            ->get('/publishers')
            ->assertOk()
            ->assertJsonPath('data.rows.0.domain', 'featuredpublisher.test')
            ->assertJsonPath('data.rows.0.da', 59)
            ->assertJsonPath('data.rows.0.dr', 34);

        $this->get('/niches/marketing-e-commerce-ai?search=www.featuredpublisher.test')
            ->assertOk()
            ->assertSee('featuredpublisher.test')
            ->assertDontSee('unchecked-1.test');

        $this->get(route('customer.websites', ['search' => 'www.featuredpublisher.test']))
            ->assertOk()
            ->assertSee($featured->website_name)
            ->assertDontSee('Unchecked 1');
    }

    public function test_bare_domain_is_not_prefixed_with_www_and_parses_string_metrics(): void
    {
        $website = Website::query()->create([
            'website_name' => 'Akturion',
            'domain' => 'akturion.net',
            'url' => 'https://akturion.net/',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'spam_score' => 0,
            'backlinks' => 0,
            'referring_domains' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://domain-metrics-check.p.rapidapi.com/domain-metrics/akturion.net/' => Http::response([
                'domain' => 'akturion.net',
                'mozLinks' => 75,
                'mozPA' => '28.00',
                'mozDA' => '10.00',
                'mozSpam' => '0',
                'majesticCF' => 0,
                'majesticTF' => 0,
                'ahrefsDR' => 0,
                'ahrefsBacklinks' => 836,
                'ahrefsRefDomains' => 602,
                'ahrefsTraffic' => 0,
                'ahrefsOrganicKeywords' => 0,
            ], 200, ['x-ratelimit-requests-remaining' => '17']),
        ]);

        $this->artisan('publishers:refresh-metrics', ['domain' => 'akturion.net'])
            ->assertSuccessful();

        $website->refresh();
        $this->assertSame(10, $website->domain_authority);
        $this->assertSame(28, $website->page_authority);
        $this->assertSame(0, $website->domain_rating);
        $this->assertSame(836, $website->backlinks);
        $this->assertSame(602, $website->referring_domains);
        $this->assertNotNull($website->metrics_refreshed_at);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://domain-metrics-check.p.rapidapi.com/domain-metrics/akturion.net/');
    }

    public function test_refresh_visible_endpoint_checks_only_requested_unchecked_domains_up_to_limit(): void
    {
        config(['services.domain_metrics.visible_limit' => 2]);

        $first = Website::query()->create([
            'website_name' => 'Akturion',
            'domain' => 'akturion.net',
            'url' => 'https://akturion.net/',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);
        $second = Website::query()->create([
            'website_name' => 'Intentras',
            'domain' => 'intentras.com',
            'url' => 'https://intentras.com/',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);
        $third = Website::query()->create([
            'website_name' => 'Third Site',
            'domain' => 'third.test',
            'url' => 'https://third.test/',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);
        $offScreen = Website::query()->create([
            'website_name' => 'Off Screen',
            'domain' => 'offscreen.test',
            'url' => 'https://offscreen.test/',
            'niche' => 'AI Agents & Automation',
            'domain_rating' => 0,
            'domain_authority' => 0,
            'trust_flow' => 0,
            'page_authority' => 0,
            'monthly_traffic' => 0,
            'price' => 10,
            'status' => 'active',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://domain-metrics-check.p.rapidapi.com/domain-metrics/*' => Http::response([
                'mozDA' => '10.00',
                'mozPA' => '28.00',
                'ahrefsDR' => 5,
                'majesticTF' => 3,
                'majesticCF' => 4,
                'mozLinks' => 75,
                'ahrefsBacklinks' => 0,
                'ahrefsRefDomains' => 12,
                'ahrefsTraffic' => 0,
                'ahrefsOrganicKeywords' => 0,
            ], 200, ['x-ratelimit-requests-remaining' => '15']),
        ]);

        $response = $this->postJson(route('api.publishers.refresh-visible'), [
            'domains' => ['akturion.net', 'intentras.com', 'third.test'],
        ]);

        $response->assertOk()
            ->assertJsonPath('rate_limited', false)
            ->assertJsonCount(2, 'rows')
            ->assertJsonPath('rows.0.da', 10)
            ->assertJsonPath('rows.0.pa', 28)
            ->assertJsonPath('rows.0.backlinks', 75)
            ->assertJsonPath('rows.0.metrics_source', 'rapidapi');

        Http::assertSentCount(2);
        $this->assertNotNull($first->fresh()->metrics_refreshed_at);
        $this->assertNotNull($second->fresh()->metrics_refreshed_at);
        $this->assertNull($third->fresh()->metrics_refreshed_at);
        $this->assertNull($offScreen->fresh()->metrics_refreshed_at);
    }

    public function test_client_fails_over_to_next_key_when_first_key_is_rate_limited(): void
    {
        config([
            'services.domain_metrics.key' => 'key-one',
            'services.domain_metrics.keys' => ['key-one', 'key-two'],
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://domain-metrics-check.p.rapidapi.com/domain-metrics/*' => function ($request) {
                if ($request->header('x-rapidapi-key')[0] === 'key-one') {
                    return Http::response(['message' => 'Too many requests'], 429, ['x-ratelimit-requests-remaining' => '0']);
                }

                return Http::response([
                    'mozDA' => '22.00',
                    'mozPA' => '31.00',
                    'ahrefsDR' => 19,
                    'majesticTF' => 11,
                    'majesticCF' => 14,
                    'ahrefsBacklinks' => 420,
                    'ahrefsRefDomains' => 88,
                    'ahrefsTraffic' => 150,
                    'ahrefsOrganicKeywords' => 12,
                ], 200, ['x-ratelimit-requests-remaining' => '24']);
            },
        ]);

        $client = app(RapidApiDomainMetricsClient::class);
        $result = $client->fetch('example-failover.test');

        $this->assertTrue($result['ok']);
        $this->assertSame(22, $result['da']);
        $this->assertSame(31, $result['pa']);
        $this->assertSame(19, $result['dr']);
        $this->assertSame(11, $result['tf']);
        $this->assertSame(420, $result['backlinks']);
        $this->assertFalse(Cache::has(RapidApiDomainMetricsClient::RATE_LIMIT_CACHE_KEY));
        Http::assertSentCount(2);
    }
}
