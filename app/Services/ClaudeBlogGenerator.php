<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClaudeBlogGenerator
{
    /**
     * @var array<string, array{min: int, max: int, label: string}>
     */
    private const LENGTH_TARGETS = [
        'short' => ['min' => 600, 'max' => 800, 'label' => '600–800 words'],
        'medium' => ['min' => 800, 'max' => 1200, 'label' => '800–1,200 words'],
        'long' => ['min' => 1200, 'max' => 1600, 'label' => '1,200–1,600 words'],
        'extra' => ['min' => 1600, 'max' => 2000, 'label' => '1,600–2,000 words'],
    ];

    /**
     * @var array<string, string>
     */
    private const TITLE_LENGTH_TARGETS = [
        'short' => '35–50 characters',
        'medium' => '50–65 characters',
        'long' => '50–90 characters',
        'extra' => '75–100 characters',
    ];

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     title: string,
     *     meta_description: string,
     *     primary_keyword: string,
     *     secondary_keywords: list<string>,
     *     word_count: int,
     *     html: string,
     *     references: list<string>,
     *     image_caption: string,
     *     model: string,
     *     compliance: array<string, mixed>
     * }
     */
    public function generate(array $input): array
    {
        $apiKey = trim((string) config('services.anthropic.key', ''));

        if ($apiKey === '') {
            throw new RuntimeException('Anthropic Claude API key is not configured yet. Add ANTHROPIC_API_KEY to your .env file to enable live AI sample blog generation.');
        }

        $model = (string) (($input['model'] ?? null) ?: config('services.anthropic.model', 'claude-sonnet-4-20250514'));
        $version = (string) config('services.anthropic.version', '2023-06-01');
        $timeout = max(15, (int) config('services.anthropic.timeout', 90));

        $keywords = $this->parseKeywords((string) ($input['keywords'] ?? ''));
        $primaryKeyword = $keywords[0] ?? 'SEO link building';
        $secondaryKeywords = array_slice($keywords, 1, 5);

        $lengthKey = (string) ($input['length'] ?? 'medium');
        $lengthSpec = self::LENGTH_TARGETS[$lengthKey] ?? self::LENGTH_TARGETS['medium'];
        $titleSpec = self::TITLE_LENGTH_TARGETS[(string) ($input['title_length'] ?? 'long')] ?? self::TITLE_LENGTH_TARGETS['long'];

        $maxTokens = match ($lengthKey) {
            'short' => 2400,
            'long' => 4800,
            'extra' => 6000,
            default => 3600,
        };

        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => $version,
                'content-type' => 'application/json',
            ])
                ->timeout($timeout)
                ->post('https://api.anthropic.com/v1/messages', [
                    'model' => $model,
                    'max_tokens' => $maxTokens,
                    'temperature' => 0.45,
                    'system' => $this->systemPrompt($input, $lengthSpec, $titleSpec),
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => $this->userPrompt($input, $primaryKeyword, $secondaryKeywords, $lengthSpec, $titleSpec),
                        ],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new RuntimeException('Could not reach the Anthropic Claude API. Please check your network connection and try again.', 0, $exception);
        }

        if ($response->failed()) {
            $errorMessage = (string) ($response->json('error.message') ?? 'Anthropic Claude API returned an error.');

            throw new RuntimeException("Claude API error ({$response->status()}): {$errorMessage}");
        }

        $rawText = $this->extractTextContent($response->json('content', []));
        $stopReason = (string) ($response->json('stop_reason') ?? '');

        try {
            $decoded = $this->decodeJsonPayload($rawText);
        } catch (RuntimeException $exception) {
            if ($stopReason === 'max_tokens') {
                throw new RuntimeException('Claude reached the response length limit before finishing the article. Try selecting a shorter Content Length and generating again.', 0, $exception);
            }

            throw $exception;
        }

        $title = trim((string) ($decoded['title'] ?? (($input['title'] ?? null) ?: $primaryKeyword)));
        $metaDescription = trim((string) ($decoded['meta_description'] ?? ''));
        $html = $this->sanitizeHtml((string) ($decoded['html'] ?? ''));
        $references = $this->normalizeStringList($decoded['references'] ?? []);
        $usedSecondary = $this->normalizeStringList($decoded['secondary_keywords'] ?? $secondaryKeywords);
        $imageCaption = trim((string) ($decoded['image_caption'] ?? "Editorial illustration for {$title}"));

        if ($html === '') {
            throw new RuntimeException('Claude returned an empty article body. Please try generating again.');
        }

        if (! str_contains(strtolower($html), '<h1')) {
            $html = '<h1>'.e($title).'</h1>'.$html;
        }

        $spacedHtml = preg_replace('/<\/?(?:h[1-6]|p|li|br|div|blockquote|ul|ol|hr)\b[^>]*>/i', ' ', $html) ?? $html;
        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags($spacedHtml)) ?? '');
        $wordCount = $this->countWords($plainText);

        return [
            'title' => $title,
            'meta_description' => $metaDescription,
            'primary_keyword' => $primaryKeyword,
            'secondary_keywords' => $usedSecondary,
            'word_count' => $wordCount,
            'html' => $html,
            'references' => $references,
            'image_caption' => $imageCaption,
            'model' => $model,
            'compliance' => $this->evaluateCompliance($html, $plainText, $wordCount, $metaDescription, $references, $lengthSpec),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array{min: int, max: int, label: string}  $lengthSpec
     */
    private function systemPrompt(array $input, array $lengthSpec, string $titleSpec): string
    {
        $style = (string) ($input['writing_style'] ?? 'seo-ieee');
        $ieeeRules = match ($style) {
            'ieee-formal' => 'Strictly follow IEEE technical publishing standards: formal third-person academic language, zero casual or conversational filler, high technical accuracy, evidence-based statements, and IEEE numbered inline citations [1], [2], [3] matching a References section at the end.',
            'seo-ieee' => 'Combine SEO-friendly LSI readability with IEEE-friendly rigor: formal yet clear language (avoid slang and fluff), technical accuracy, structured H1/H2/H3 hierarchy, original evidence-based claims, and IEEE numbered inline citations [1], [2], [3] matched to a References section.',
            default => 'Write clean, authoritative SEO-friendly LSI guest post content: clear, engaging, original, avoiding keyword stuffing, and supporting key technical or industry claims with credible numbered references [1], [2], [3].',
        };

        return <<<PROMPT
You are a senior technical SEO editor and IEEE-compliant editorial writer for a premium backlink & guest-post marketplace.

Follow every content standard strictly:
1. LSI-Format SEO Content: Use 1 primary keyword and 3–5 semantically related LSI secondary keywords naturally across the title, introduction, headings, and body. Never stuff or awkwardly repeat the primary keyword.
2. Writing Standard: {$ieeeRules}
3. Structure & Readability:
   - Word count target: {$lengthSpec['label']} ({$lengthSpec['min']} to {$lengthSpec['max']} words).
   - Title length target: {$titleSpec}.
   - Exactly ONE <h1> matching the article title, followed by logical <h2> and <h3> subheadings.
   - Introduction: 100–150 words right after <h1>, naturally introducing the primary keyword.
   - Paragraph length: 2–4 concise sentences per <p> tag.
   - Include 1–2 natural contextual backlinks to the customer target URL (if provided) using the requested anchor text.
   - Include 1–2 natural internal link placeholders referencing the host publisher website (if provided).
   - Include 1–3 trustworthy external evidence references formatted in IEEE style ([1], [2], [3]) inside the body and listed in a final <h2>References</h2> section.
   - Meta description: 150–160 characters summarizing the article and containing the primary keyword.

Output ONLY a single valid JSON object (no markdown fences, no commentary before or after) with these exact keys:
{
  "title": "string",
  "meta_description": "string (150-160 characters)",
  "secondary_keywords": ["keyword 1", "keyword 2", "keyword 3"],
  "image_caption": "short editorial caption describing a relevant copyright-safe header illustration",
  "references": ["[1] Author/Org, \"Title,\" Source, Year.", "[2] ..."],
  "html": "<h1>...</h1><p>...</p><h2>...</h2>..."
}
PROMPT;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $secondaryKeywords
     * @param  array{min: int, max: int, label: string}  $lengthSpec
     */
    private function userPrompt(array $input, string $primaryKeyword, array $secondaryKeywords, array $lengthSpec, string $titleSpec): string
    {
        $language = (string) ($input['language'] ?? 'English');
        $optionalTitle = trim((string) ($input['title'] ?? ''));
        $targetUrl = trim((string) ($input['target_url'] ?? ''));
        $anchorText = trim((string) ($input['anchor_text'] ?? ''));
        $hostDomain = trim((string) ($input['host_domain'] ?? ''));

        $lines = [
            "Generate a complete guest-post sample article in {$language}.",
            "Primary keyword: {$primaryKeyword}",
            'Secondary LSI keywords: '.($secondaryKeywords !== [] ? implode(', ', $secondaryKeywords) : 'Generate 3–5 closely related LSI keywords naturally.'),
            "Target word count: {$lengthSpec['label']}",
            "Target title length: {$titleSpec}",
        ];

        if ($optionalTitle !== '') {
            $lines[] = "Preferred title (refine if needed): {$optionalTitle}";
        }

        if ($targetUrl !== '') {
            $anchorNote = $anchorText !== '' ? " using the anchor text \"{$anchorText}\"" : '';
            $lines[] = "Customer contextual backlink target: {$targetUrl}{$anchorNote} (place 1–2 natural contextual <a href=\"{$targetUrl}\" rel=\"noopener noreferrer\" target=\"_blank\"> links in the body).";
        }

        if ($hostDomain !== '') {
            $lines[] = "Host publisher website: {$hostDomain} (include 1–2 natural internal link references to relevant topic pages on https://{$hostDomain}).";
        }

        $lines[] = 'Return strictly valid JSON matching the requested schema.';

        return implode("\n", $lines);
    }

    /**
     * @return list<string>
     */
    private function parseKeywords(string $raw): array
    {
        $parts = array_map(
            static fn (string $item): string => trim($item),
            explode(',', $raw),
        );

        return array_values(array_filter($parts, static fn (string $item): bool => $item !== ''));
    }

    private function extractTextContent(mixed $contentBlocks): string
    {
        if (! is_array($contentBlocks)) {
            return '';
        }

        $chunks = [];

        foreach ($contentBlocks as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                $chunks[] = $block['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonPayload(string $raw): array
    {
        $clean = trim($raw);

        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $clean, $matches) === 1) {
            $clean = $matches[1];
        } elseif (! str_starts_with($clean, '{')) {
            $start = strpos($clean, '{');
            $end = strrpos($clean, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $clean = substr($clean, $start, ($end - $start) + 1);
            }
        }

        $decoded = json_decode($clean, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);

        if (! is_array($decoded)) {
            throw new RuntimeException('Claude returned an unexpected response format. Please try generating again.');
        }

        return $decoded;
    }

    private function countWords(string $text): int
    {
        if ($text === '') {
            return 0;
        }

        $matches = preg_match_all('/[\p{L}\p{N}]+(?:[\'\-\x{2019}][\p{L}\p{N}]+)*/u', $text);

        return is_int($matches) ? $matches : 0;
    }

    /**
     * @return list<string>
     */
    private function normalizeStringList(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $result = [];

        foreach ($items as $item) {
            $text = trim((string) $item);
            if ($text !== '') {
                $result[] = $text;
            }
        }

        return $result;
    }

    private function sanitizeHtml(string $html): string
    {
        $withoutDangerousBlocks = preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $html) ?? $html;
        $allowed = '<h1><h2><h3><h4><p><ul><ol><li><strong><b><em><i><a><blockquote><br><hr>';
        $stripped = strip_tags($withoutDangerousBlocks, $allowed);
        $withoutHandlers = preg_replace('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $stripped) ?? $stripped;

        return preg_replace(
            '/\bhref\s*=\s*(?:"\s*(?:javascript|vbscript|data):[^"]*"|\'\s*(?:javascript|vbscript|data):[^\']*\'|\s*(?:javascript|vbscript|data):[^\s>]+)/i',
            'href="#"',
            $withoutHandlers,
        ) ?? $withoutHandlers;
    }

    /**
     * @param  list<string>  $references
     * @param  array{min: int, max: int, label: string}  $lengthSpec
     * @return array<string, mixed>
     */
    private function evaluateCompliance(
        string $html,
        string $plainText,
        int $wordCount,
        string $metaDescription,
        array $references,
        array $lengthSpec,
    ): array {
        $metaLength = mb_strlen($metaDescription);

        return [
            'word_count_ok' => $wordCount >= $lengthSpec['min'] && $wordCount <= $lengthSpec['max'] + 250,
            'has_h1' => preg_match('/<h1\b/i', $html) === 1,
            'has_subheadings' => preg_match('/<h2\b/i', $html) === 1,
            'has_ieee_citations' => preg_match('/\[\d+\]/', $plainText) === 1 || count($references) > 0,
            'meta_length' => $metaLength,
            'meta_ok' => $metaLength >= 130 && $metaLength <= 170,
            'link_count' => preg_match_all('/<a\b/i', $html) ?: 0,
        ];
    }
}
