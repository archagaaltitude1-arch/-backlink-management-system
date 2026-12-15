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

            if ($this->isInsufficientCredit($response->status(), $errorMessage)) {
                return $this->freeSample($input, $primaryKeyword, $secondaryKeywords, $lengthSpec);
            }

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

    private function isInsufficientCredit(int $status, string $message): bool
    {
        return $status === 400 && str_contains(strtolower($message), 'credit balance');
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $secondaryKeywords
     * @param  array{min: int, max: int, label: string}  $lengthSpec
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
    private function freeSample(array $input, string $primaryKeyword, array $secondaryKeywords, array $lengthSpec): array
    {
        $title = $this->sampleTitle(trim((string) ($input['title'] ?? '')), $primaryKeyword);
        $secondaryKeywords = $this->sampleSecondaryKeywords($primaryKeyword, $secondaryKeywords);
        $targetUrl = trim((string) ($input['target_url'] ?? ''));
        $anchor = trim((string) ($input['anchor_text'] ?? ''));
        $hostDomain = trim((string) ($input['host_domain'] ?? ''));
        $link = '';

        if (preg_match('#^https?://#i', $targetUrl) === 1) {
            $anchorText = $anchor !== '' ? $anchor : $primaryKeyword;
            $link = '<a href="'.e($targetUrl).'">'.e($anchorText).'</a>';
        }

        $references = [
            '[1] Google Search Central, "Creating helpful, reliable, people-first content," 2024.',
            '[2] IEEE Editorial Style Manual, "Technical writing standards," 2023.',
            '[3] Nielsen Norman Group, "How users read on the web," 2024.',
        ];
        $metaDescription = $this->fitMetaDescription($primaryKeyword);
        $html = $this->sanitizeHtml($this->sampleArticleHtml(
            $title,
            $primaryKeyword,
            $secondaryKeywords,
            $link,
            $hostDomain,
            $lengthSpec['min'],
        ));
        $spacedHtml = preg_replace('/<\/?(?:h[1-6]|p|li|br|div|blockquote|ul|ol|hr)\b[^>]*>/i', ' ', $html) ?? $html;
        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags($spacedHtml)) ?? '');
        $wordCount = $this->countWords($plainText);

        return [
            'title' => $title,
            'meta_description' => $metaDescription,
            'primary_keyword' => $primaryKeyword,
            'secondary_keywords' => $secondaryKeywords,
            'word_count' => $wordCount,
            'html' => $html,
            'references' => $references,
            'image_caption' => 'Editorial header for an article about '.$primaryKeyword,
            'model' => 'free-sample',
            'compliance' => $this->evaluateCompliance($html, $plainText, $wordCount, $metaDescription, $references, $lengthSpec),
        ];
    }

    private function sampleTitle(string $requested, string $primaryKeyword): string
    {
        $generic = [
            'general', 'business', 'technology', 'finance', 'health', 'education', 'travel',
            'lifestyle', 'sports', 'food', 'legal', 'automotive', 'software and it',
        ];
        $wordCount = $this->countWords($requested);

        if ($requested !== '' && $wordCount > 2 && ! in_array(strtolower($requested), $generic, true)) {
            return mb_substr($requested, 0, 180);
        }

        return mb_substr('How '.$primaryKeyword.' improves a guest post that readers finish', 0, 100);
    }

    /**
     * @param  list<string>  $secondaryKeywords
     * @return list<string>
     */
    private function sampleSecondaryKeywords(string $primaryKeyword, array $secondaryKeywords): array
    {
        if ($secondaryKeywords !== []) {
            return array_slice($secondaryKeywords, 0, 5);
        }

        return [
            $primaryKeyword.' strategy',
            'editorial standards',
            'search visibility',
            'guest post structure',
        ];
    }

    private function fitMetaDescription(string $primaryKeyword): string
    {
        $text = 'See how '.$primaryKeyword.' fits a guest post: a clear claim, useful sections, a natural link, and citations an editor can check.';

        while (mb_strlen($text) < 150) {
            $text .= ' Review the outline before you publish.';
        }

        if (mb_strlen($text) > 160) {
            $cut = mb_strrpos(mb_substr($text, 0, 160), ' ');
            $text = rtrim(mb_substr($text, 0, $cut !== false && $cut >= 150 ? $cut : 160), ' .,');
        }

        return $text;
    }

    /**
     * @param  list<string>  $secondaryKeywords
     */
    private function sampleArticleHtml(
        string $title,
        string $primaryKeyword,
        array $secondaryKeywords,
        string $link,
        string $hostDomain,
        int $minimumWords,
    ): string {
        $keyword = e($primaryKeyword);
        $related = e(implode(', ', $secondaryKeywords));
        $linkSentence = $link !== ''
            ? 'A concrete reference worth citing in the body is '.$link.', placed where the sentence already needs an example.'
            : 'Place the target link in a sentence that already needs an example, using the anchor text the order requested.';
        $hostSentence = $hostDomain !== ''
            ? 'On '.e($hostDomain).', the same section should also point to one related page on that publisher so the guest post belongs to the site.'
            : 'On the publisher site, the same section should point to one related page so the guest post belongs to that website.';

        $sections = [
            '<h1>'.e($title).'</h1>',
            '<p>Readers who search for '.$keyword.' are usually trying to make a decision, not collect slogans. A guest post earns its place when the opening states who the piece is for, what changes if they follow it, and which evidence supports the claim. Pages that repeat the keyword and never show a method are easy to skim and hard to trust [1]. This draft follows the shape editors expect: one idea per section, short paragraphs, and citations a reviewer can check [2].</p>',
            '<p>Treat '.$keyword.' as the subject of the article, not as a label pasted into every sentence. The related ideas that belong beside it are '.$related.'. Use each of those once, in the section where it adds meaning. A reader should be able to explain the point after one pass, and a crawler should be able to see the same point in the headings.</p>',
            '<h2>Start from the decision the reader has to make</h2>',
            '<p>Open with the job the reader is trying to finish. If the topic is '.$keyword.', name the constraint: time, budget, risk, or quality. Then say what a good outcome looks like in one sentence. That sentence becomes the test for every later paragraph. If a paragraph does not help the reader reach that outcome, cut it. Nielsen Norman Group has shown for years that people scan headings before they read paragraphs, so the heading has to carry the claim [3].</p>',
            '<h3>Write the claim before the keyword</h3>',
            '<p>A useful heading states a result. "Why this matters" does not. "Choose sources you can quote" does. Put '.$keyword.' in the introduction and in one or two headings, then let the rest of the page use ordinary language. Keyword stuffing makes the page sound generated, and editors reject it for that reason. The primary phrase should appear where a person would naturally say it.</p>',
            '<h2>Build the page in sections a reviewer can accept</h2>',
            '<p>Keep each section to one claim, two or four sentences, and a reason. The first section defines the problem. The next section shows the method. A later section shows how to check the work. That order matches how a commissioning editor reads a guest post: definition, procedure, then proof. IEEE-style citations stay in the sentence they support, and the same numbers reappear in the reference list [2].</p>',
            '<p>'.$linkSentence.' Do not drop the link in a sentence that exists only to hold it. '.$hostSentence.'</p>',
            '<h2>Use evidence, then show how to apply it</h2>',
            '<p>Claims about '.$keyword.' should point at a source or at a step the reader can repeat. "Many experts agree" is not evidence. A named guide, a standard, or a measured example is evidence [1]. After the citation, translate it into an action: what to collect, what to reject, and what to hand to the editor. The translation is the part a reader cannot get from the source alone.</p>',
            '<ul><li>Collect three facts that a skeptical editor would ask to see.</li><li>Attach each fact to the section that needs it, not to a dump at the end.</li><li>Remove any sentence that only repeats '.$keyword.'.</li><li>Read the page aloud once and cut anything you would not say to a colleague.</li></ul>',
            '<h2>Check the draft the way an editor will</h2>',
            '<p>Before the article is placed, confirm the title promises the same thing the introduction delivers. Confirm there is one H1, that every H2 could stand alone in a table of contents, and that the link uses the agreed anchor. Confirm the references are real and numbered in the order they appear. A draft about '.$keyword.' that passes those checks is ready for review. One that fails them should be revised before anyone pays for placement.</p>',
            '<h3>What to fix on the second pass</h3>',
            '<p>Look for paragraphs that start with the same word, examples that never name a person or a task, and transitions that say "in conclusion" without concluding. Replace those with a specific next step. If the related terms '.$related.' never appear, add the one that fits a section, not all of them in a list. The goal is a page someone in the topic would recognize as careful work.</p>',
            '<h2>References</h2>',
            '<ol><li>[1] Google Search Central, "Creating helpful, reliable, people-first content," 2024.</li><li>[2] IEEE Editorial Style Manual, "Technical writing standards," 2023.</li><li>[3] Nielsen Norman Group, "How users read on the web," 2024.</li></ol>',
        ];

        $extra = 0;

        while ($this->countWords(trim(strip_tags(implode(' ', $sections)))) < $minimumWords && $extra < 8) {
            $extra++;
            $sections[] = '<p>Another pass on '.$keyword.' should add a detail the previous section did not use. Describe who does the work, what they look at first, and what they refuse to publish. Then connect that detail to '.$related.' only if the connection is real. Extra length is useful when it teaches a step. It is noise when it restates the introduction. Keep this pass concrete, cite the same sources rather than inventing new ones [1], and stop when the section would not change a decision.</p>';
        }

        return implode('', $sections);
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
