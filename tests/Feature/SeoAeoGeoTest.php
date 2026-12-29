<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAeoGeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_lists_core_services_packages_and_metadata(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));
        $response->assertSee('<urlset', false);
        $response->assertSee('/services/guest-post', false);
        $response->assertSee('/faq', false);
        $response->assertSee('/niches', false);
        $response->assertSee('<lastmod>', false);
        $response->assertSee('<priority>', false);
    }

    public function test_llms_txt_exposes_machine_readable_site_summary(): void
    {
        $response = $this->get('/llms.txt');

        $response->assertOk();
        $this->assertStringContainsString('text/plain', (string) $response->headers->get('Content-Type'));
        $response->assertSee('# LinksBee', false);
        $response->assertSee('Guest Posts', false);
        $response->assertSee('What is LinksBee and how does it help improve SEO?', false);
        $response->assertSee('sitemap.xml', false);
    }

    public function test_robots_txt_allows_ai_crawlers_and_links_sitemap(): void
    {
        $contents = file_get_contents(public_path('robots.txt'));

        $this->assertIsString($contents);
        $this->assertStringContainsString('Sitemap: https://linksbee.io/sitemap.xml', $contents);
        $this->assertStringContainsString('GPTBot', $contents);
        $this->assertStringContainsString('PerplexityBot', $contents);
        $this->assertStringContainsString('ClaudeBot', $contents);
        $this->assertStringContainsString('Disallow: /admin/', $contents);
    }

    public function test_home_page_includes_seo_and_aeo_structured_data(): void
    {
        config(['frontend.serve' => true]);

        if (! is_file(public_path('app/index.html'))) {
            $this->markTestSkipped('React build index.html is not present.');
        }

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('data-cfasync="false"', false);
        $response->assertHeader('Cloudflare-CDN-Cache-Control', 'no-store');
        $response->assertSee('<link rel="canonical" href="'.e(url('/')).'">', false);
        $response->assertSee('<meta name="description"', false);
        $response->assertSee('<meta property="og:title"', false);
        $response->assertSee('<meta name="twitter:card"', false);
        $response->assertSee('"@type":"Organization"', false);
        $response->assertSee('"@type":"WebSite"', false);
        $response->assertSee('"@type":"FAQPage"', false);
    }

    public function test_faq_page_includes_canonical_and_faq_schema(): void
    {
        config(['frontend.serve' => true]);

        if (! is_file(public_path('app/index.html'))) {
            $this->markTestSkipped('React build index.html is not present.');
        }

        $response = $this->get('/faq');

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.e(url('/faq')).'">', false);
        $response->assertSee('"@type":"FAQPage"', false);
    }

    public function test_service_page_includes_service_and_breadcrumb_schemas(): void
    {
        config(['frontend.serve' => true]);

        if (! is_file(public_path('app/index.html'))) {
            $this->markTestSkipped('React build index.html is not present.');
        }

        $response = $this->get('/services/guest-post');

        $response->assertOk();
        $response->assertSee('<link rel="canonical" href="'.e(url('/services/guest-post')).'">', false);
        $response->assertSee('"@type":"Service"', false);
        $response->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_auth_and_cart_pages_are_marked_noindex(): void
    {
        config(['frontend.serve' => true]);

        if (! is_file(public_path('app/index.html'))) {
            $this->markTestSkipped('React build index.html is not present.');
        }

        $this->get('/login')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get('/cart')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
