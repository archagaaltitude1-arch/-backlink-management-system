<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SampleBlogGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_an_lsi_and_ieee_sample_blog_using_anthropic_claude(): void
    {
        config([
            'services.anthropic.key' => 'test-anthropic-key',
            'services.anthropic.model' => 'claude-sonnet-4-6',
            'services.anthropic.version' => '2023-06-01',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [
                    [
                        'type' => 'text',
                        'text' => json_encode([
                            'title' => 'Can AI-Generated Content Be Indexed by Google? Technical SEO Guide',
                            'meta_description' => 'Learn how Google indexes AI-generated content using LSI keywords, formal IEEE-grade structure, and authoritative E-E-A-T editorial standards.',
                            'secondary_keywords' => ['search engine indexing', 'LSI semantics', 'content quality signals'],
                            'image_caption' => 'Search indexing pipeline illustration for technical SEO content.',
                            'references' => [
                                '[1] Google Search Central, "Google Search Guidance About AI-Generated Content," 2024.',
                                '[2] IEEE Editorial Style Manual, "Technical Writing Standards," 2023.',
                            ],
                            'html' => '<h1>Can AI-Generated Content Be Indexed by Google? Technical SEO Guide</h1>'
                                .'<p>Search engines evaluate page usefulness and technical accuracy rather than authorship tools [1].</p>'
                                .'<h2>Core Indexing Signals</h2>'
                                .'<p>Using semantically related LSI terms and a <a href="https://example.com/seo-guide">contextual SEO resource</a> improves clarity [2]. <a href="javascript:alert(1)" onclick="steal()">Unsafe</a></p>'
                                .'<script>alert("xss")</script>'
                                .'<h2>References</h2><ol><li>[1] Google Search Central, 2024.</li></ol>',
                        ]),
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'can ai generated content be indexed by google, search engine indexing, LSI semantics',
            'language' => 'English',
            'length' => 'medium',
            'writing_style' => 'seo-ieee',
            'title_length' => 'long',
            'model' => 'claude-haiku-4-5-20251001',
            'target_url' => 'https://example.com/seo-guide',
            'anchor_text' => 'contextual SEO resource',
            'host_domain' => 'harborstack-technology.example',
        ]);

        $response->assertOk()
            ->assertJsonPath('article.title', 'Can AI-Generated Content Be Indexed by Google? Technical SEO Guide')
            ->assertJsonPath('article.primary_keyword', 'can ai generated content be indexed by google')
            ->assertJsonPath('article.model', 'claude-haiku-4-5-20251001')
            ->assertJsonPath('article.compliance.has_h1', true)
            ->assertJsonPath('article.compliance.has_subheadings', true)
            ->assertJsonPath('article.compliance.has_ieee_citations', true);

        $html = (string) $response->json('article.html');
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('alert("xss")', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onclick=', $html);
        $this->assertStringContainsString('https://example.com/seo-guide', $html);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && $request->hasHeader('x-api-key', 'test-anthropic-key')
                && $request->hasHeader('anthropic-version', '2023-06-01')
                && $request['model'] === 'claude-haiku-4-5-20251001'
                && str_contains((string) $request['system'], 'Frequently Asked Questions')
                && str_contains((string) $request['system'], 'Challenges to Consider Before Deployment');
        });
    }

    public function test_it_sends_the_company_blog_prompt_to_the_current_sonnet_model(): void
    {
        config([
            'services.anthropic.key' => 'test-anthropic-key',
            'services.anthropic.model' => 'claude-sonnet-4-20250514',
            'services.anthropic.version' => '2023-06-01',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'title' => 'Clearer Checks: How Edge AI in Manufacturing Speeds Production',
                        'meta_description' => 'Discover how Edge AI in manufacturing improves inspection, monitoring and production efficiency with local, real-time decisions.',
                        'html' => '<h1>Clearer Checks: How Edge AI in Manufacturing Speeds Production</h1><p>Edge AI in manufacturing can flag a defect beside the line.</p><h2>Frequently Asked Questions</h2><p>Yes. Start with one machine.</p>',
                    ]),
                ]],
            ]),
        ]);

        $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'cloud security architecture',
            'language' => 'English',
            'length' => 'short',
            'writing_style' => 'seo-ieee',
            'title_length' => 'long',
            'model' => 'claude-sonnet-4-20250514',
        ])->assertOk()
            ->assertJsonPath('article.model', 'claude-sonnet-4-6');

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && $request['model'] === 'claude-sonnet-4-6'
                && str_contains((string) $request['system'], 'You are the staff writer for a company blog');
        });
    }

    public function test_it_returns_a_free_sample_when_anthropic_has_no_credits(): void
    {
        config([
            'services.anthropic.key' => 'test-anthropic-key',
            'services.anthropic.model' => 'claude-sonnet-4-6',
            'services.anthropic.version' => '2023-06-01',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'error' => [
                    'message' => 'Your credit balance is too low to access the Anthropic API. Please go to Plans & Billing to upgrade or purchase credits.',
                ],
            ], 400),
        ]);

        $response = $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'guest post sample, anchor text',
            'language' => 'English',
            'length' => 'short',
            'writing_style' => 'seo-ieee',
            'title_length' => 'medium',
            'title' => 'A free checkout preview',
            'target_url' => 'https://example.com/guide',
            'anchor_text' => 'contextual SEO resource',
        ]);

        $response->assertOk()
            ->assertJsonPath('article.model', 'free-sample')
            ->assertJsonPath('article.title', 'A free checkout preview')
            ->assertJsonPath('article.primary_keyword', 'guest post sample')
            ->assertJsonPath('article.compliance.has_h1', true)
            ->assertJsonPath('article.compliance.has_subheadings', true)
            ->assertJsonPath('article.compliance.meta_ok', true)
            ->assertJsonPath('article.compliance.word_count_ok', true);

        $html = (string) $response->json('article.html');
        $this->assertStringContainsString('<h2>', $html);
        $this->assertStringContainsString('https://example.com/guide', $html);
        $this->assertStringContainsString('contextual SEO resource', $html);
        $this->assertStringContainsString('guest post sample', $html);
        $this->assertStringNotContainsString('not a live Claude', $html);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.anthropic.com/v1/messages');
    }

    public function test_it_returns_a_clear_validation_error_when_anthropic_key_is_missing(): void
    {
        config(['services.anthropic.key' => '']);

        $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'cloud security architecture, zero trust',
            'language' => 'English',
            'length' => 'medium',
            'writing_style' => 'seo-ieee',
            'title_length' => 'long',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('generator');
    }

    public function test_it_validates_required_fields(): void
    {
        $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => '',
            'language' => 'English',
            'length' => 'invalid-size',
            'writing_style' => 'seo-ieee',
            'title_length' => 'long',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['keywords', 'length']);
    }

    public function test_it_handles_truncated_max_tokens_responses_and_counts_unicode_words(): void
    {
        config([
            'services.anthropic.key' => 'test-anthropic-key',
            'services.anthropic.model' => 'claude-sonnet-4-6',
            'services.anthropic.version' => '2023-06-01',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::sequence()
                ->push([
                    'stop_reason' => 'max_tokens',
                    'content' => [['type' => 'text', 'text' => '{"title":"Truncated']],
                ])
                ->push([
                    'stop_reason' => 'end_turn',
                    'content' => [[
                        'type' => 'text',
                        'text' => json_encode([
                            'title' => 'Guía Técnica de Optimización SEO',
                            'meta_description' => 'Guía técnica sobre optimización semántica LSI y citación IEEE para artículos invitados en publicaciones digitales autoritativas.',
                            'secondary_keywords' => ['optimización semántica', 'autoridad de dominio'],
                            'image_caption' => 'Ilustración técnica de indexación.',
                            'references' => ['[1] IEEE Editorial Style Manual, 2023.'],
                            'html' => '<h1>Guía Técnica de Optimización SEO</h1><p>Información técnica sobre indexación y evaluación semántica [1].</p><h2>Conclusión</h2><p>Resultados verificables.</p>',
                        ]),
                    ]],
                ]),
        ]);

        $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'optimización semántica',
            'language' => 'Spanish',
            'length' => 'extra',
            'writing_style' => 'seo-ieee',
            'title_length' => 'medium',
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'Claude reached the response length limit before finishing the article. Try selecting a shorter Content Length and generating again.');

        $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'optimización semántica',
            'language' => 'Spanish',
            'length' => 'short',
            'writing_style' => 'seo-ieee',
            'title_length' => 'medium',
        ])->assertOk()
            ->assertJsonPath('article.word_count', 20);
    }

    public function test_it_puts_a_real_commons_photo_at_the_top_of_a_company_blog(): void
    {
        config([
            'services.anthropic.key' => 'test-anthropic-key',
            'services.anthropic.model' => 'claude-sonnet-4-6',
            'services.anthropic.version' => '2023-06-01',
        ]);

        $photo = 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a1/Server_racks.jpg/1400px-Server_racks.jpg';

        Http::preventStrayRequests();
        Http::fake([
            'https://api.anthropic.com/v1/messages' => Http::response([
                'stop_reason' => 'end_turn',
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'title' => 'Safer Access: How Cloud Security Architecture Protects Shared Systems',
                        'meta_title' => 'Cloud Security Architecture: Practical Controls',
                        'meta_description' => 'Discover how cloud security architecture improves access control, monitoring and day-to-day protection through clearer operational checks.',
                        'slug' => 'cloud-security-architecture',
                        'secondary_keywords' => ['zero trust', 'identity access'],
                        'image_alt' => 'Server racks in a data hall',
                        'image_query' => 'server racks',
                        'references' => ['NIST AI Risk Management Framework, National Institute of Standards and Technology.'],
                        'html' => '<h1>Safer Access: How Cloud Security Architecture Protects Shared Systems</h1>'
                            .'<p>Teams use cloud security architecture to check access as systems change.</p>'
                            .'<h2>Challenges to Consider Before Deployment</h2><p>Hardware still has limits.</p>'
                            .'<table><thead><tr><th>Requirement</th><th>Local checks</th><th>Central review</th></tr></thead><tbody><tr><td>Real-time response</td><td>Local</td><td>Depends on the network</td></tr></tbody></table>'
                            .'<h2>Frequently Asked Questions</h2><h3>Is this useful for a smaller team?</h3><p>Yes. Start with one system.</p>'
                            .'<img src="https://evil.example/tracker.jpg" alt="injected">',
                    ]),
                ]],
            ]),
            'https://commons.wikimedia.org/*' => Http::response([
                'query' => [
                    'pages' => [
                        '10' => [
                            'title' => 'File:Company logo.svg',
                            'imageinfo' => [[
                                'mime' => 'image/svg+xml',
                                'thumburl' => 'https://upload.wikimedia.org/wikipedia/commons/logo.svg',
                            ]],
                        ],
                        '11' => [
                            'title' => 'File:Server_racks.jpg',
                            'imageinfo' => [[
                                'mime' => 'image/jpeg',
                                'thumburl' => $photo,
                                'thumbwidth' => 1400,
                                'thumbheight' => 800,
                                'extmetadata' => [
                                    'Artist' => ['value' => '<a href="https://commons.wikimedia.org/wiki/User:Alex">Alex Rivera</a>'],
                                ],
                            ]],
                        ],
                        '12' => [
                            'title' => 'File:Factory_worker_portrait.jpg',
                            'imageinfo' => [[
                                'mime' => 'image/jpeg',
                                'thumburl' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c1/Factory_worker_portrait.jpg/800px-Factory_worker_portrait.jpg',
                                'thumbwidth' => 800,
                                'thumbheight' => 1200,
                            ]],
                        ],
                        '13' => [
                            'title' => 'File:Assembly_line_closeup.jpg',
                            'imageinfo' => [[
                                'mime' => 'image/jpeg',
                                'thumburl' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d1/Assembly_line_closeup.jpg/600px-Assembly_line_closeup.jpg',
                                'thumbwidth' => 600,
                                'thumbheight' => 1600,
                            ]],
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'cloud security architecture, zero trust',
            'language' => 'English',
            'length' => 'medium',
            'writing_style' => 'seo-ieee',
            'title_length' => 'long',
            'author' => 'Michael K. Perez',
            'brand' => 'Aerbix',
            'host_domain' => 'harborstack-technology.example',
            'niche' => 'Technology',
            'image_quality' => 'high',
        ]);

        $response->assertOk()
            ->assertJsonPath('article.meta_title', 'Cloud Security Architecture: Practical Controls')
            ->assertJsonPath('article.slug', '/cloud-security-architecture/')
            ->assertJsonPath('article.author', 'Michael K. Perez')
            ->assertJsonPath('article.image_url', $photo)
            ->assertJsonPath('article.compliance.has_faq', true)
            ->assertJsonPath('article.compliance.has_table', true)
            ->assertJsonPath('article.compliance.has_image', true);

        $html = (string) $response->json('article.html');
        $this->assertStringStartsWith('<figure><img src="'.$photo.'" alt="Server racks in a data hall"></figure>', $html);
        $this->assertSame(1, substr_count(strtolower($html), '<img'));
        $this->assertStringNotContainsString('Factory_worker_portrait', $html);
        $this->assertStringNotContainsString('Assembly_line_closeup', $html);
        $this->assertStringContainsString('<strong>Author:</strong> Michael K. Perez', $html);
        $this->assertStringContainsString('<strong>Date:</strong>', $html);
        $this->assertStringContainsString('<div class="blog-table"><table>', $html);
        $this->assertStringNotContainsString('evil.example', $html);
        $this->assertStringContainsString('Alex Rivera', (string) $response->json('article.image_credit'));
        $this->assertStringNotContainsString('<a href', (string) $response->json('article.image_credit'));

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), 'commons.wikimedia.org')
                && str_contains(urldecode($request->url()), 'server racks')
                && str_contains(urldecode($request->url()), 'iiurlwidth=1600')
                && str_contains((string) $request->header('User-Agent')[0], 'SampleBlog');
        });

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && str_contains((string) $request['messages'][0]['content'], 'Aerbix')
                && str_contains((string) $request['messages'][0]['content'], 'Publisher niche: Technology')
                && str_contains((string) $request['messages'][0]['content'], 'harborstack-technology.example')
                && str_contains((string) $request['system'], 'one suitable header photograph');
        });
    }

    public function test_edge_ai_manufacturing_preview_returns_the_company_sample_with_one_factory_photo(): void
    {
        Http::preventStrayRequests();

        $response = $this->postJson(route('customer.sample-blog.generate'), [
            'keywords' => 'Edge AI in Manufacturing, Industrial AI, real-time quality inspection, predictive maintenance, smart manufacturing, machine vision, industrial automation, on-device AI processing',
            'language' => 'English',
            'length' => 'long',
            'writing_style' => 'seo-ieee',
            'title_length' => 'long',
            'title' => 'Smarter Production Lines: How Edge AI Is Changing Modern Manufacturing',
            'author' => 'Michael K. Perez',
            'brand' => 'Aerbix',
        ]);

        $response->assertOk()
            ->assertJsonPath('article.title', 'Smarter Production Lines: How Edge AI Is Changing Modern Manufacturing')
            ->assertJsonPath('article.meta_title', 'Edge AI in Manufacturing: Smarter, Faster Production')
            ->assertJsonPath('article.meta_description', 'Discover how Edge AI in manufacturing improves quality inspection, equipment monitoring and production efficiency through real-time intelligence.')
            ->assertJsonPath('article.slug', '/edge-ai-in-manufacturing/')
            ->assertJsonPath('article.author', 'Michael K. Perez')
            ->assertJsonPath('article.published_date', '12 May 2026')
            ->assertJsonPath('article.primary_keyword', 'Edge AI in Manufacturing')
            ->assertJsonPath('article.image_url', '/images/blog/factory-inspection.jpg')
            ->assertJsonPath('article.model', 'company-sample')
            ->assertJsonPath('article.compliance.has_faq', true)
            ->assertJsonPath('article.compliance.has_table', true)
            ->assertJsonPath('article.compliance.has_image', true)
            ->assertJsonPath('article.compliance.meta_ok', true);

        $html = (string) $response->json('article.html');
        $this->assertStringStartsWith('<figure><img src="/images/blog/factory-inspection.jpg" alt="Two factory engineers reviewing machine-vision inspection results beside a production line"></figure>', $html);
        $this->assertSame(1, substr_count(strtolower($html), '<img'));
        $this->assertStringContainsString('<strong>Author:</strong> Michael K. Perez', $html);
        $this->assertStringContainsString('<strong>Date:</strong> 12 May 2026', $html);
        $this->assertStringContainsString('What Does Edge AI Mean in Manufacturing?', $html);
        $this->assertStringContainsString('Five Practical Ways Manufacturers Can Use Edge AI', $html);
        $this->assertStringContainsString('Edge AI and Cloud AI: Why Manufacturing Needs Both', $html);
        $this->assertStringContainsString('Challenges to Consider Before Deployment', $html);
        $this->assertStringContainsString('Frequently Asked Questions', $html);
        $this->assertStringContainsString('Aerbix', $html);
        $this->assertStringContainsString('<div class="blog-table"><table>', $html);

        Http::assertNothingSent();
    }
}
