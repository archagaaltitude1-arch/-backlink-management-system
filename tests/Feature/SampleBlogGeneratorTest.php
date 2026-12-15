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
            'services.anthropic.model' => 'claude-sonnet-4-20250514',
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
                && str_contains((string) $request['system'], 'IEEE')
                && str_contains((string) $request['system'], 'LSI');
        });
    }

    public function test_it_returns_a_free_sample_when_anthropic_has_no_credits(): void
    {
        config([
            'services.anthropic.key' => 'test-anthropic-key',
            'services.anthropic.model' => 'claude-sonnet-4-20250514',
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
            'services.anthropic.model' => 'claude-sonnet-4-20250514',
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
            ->assertJsonPath('article.word_count', 16);
    }
}
