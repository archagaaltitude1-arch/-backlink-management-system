<?php

namespace App\Services;

use App\Support\CompanyBlogSample;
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
     *     meta_title: string,
     *     meta_description: string,
     *     slug: string,
     *     author: string,
     *     published_date: string,
     *     primary_keyword: string,
     *     secondary_keywords: list<string>,
     *     word_count: int,
     *     html: string,
     *     references: list<string>,
     *     image_url: string,
     *     image_alt: string,
     *     image_credit: string,
     *     image_caption: string,
     *     model: string,
     *     compliance: array<string, mixed>
     * }
     */
    public function generate(array $input): array
    {
        $keywords = $this->parseKeywords((string) ($input['keywords'] ?? ''));
        $primaryKeyword = $keywords[0] ?? 'SEO link building';
        $secondaryKeywords = array_slice($keywords, 1, 7);
        $lengthKey = (string) ($input['length'] ?? 'medium');
        $lengthSpec = self::LENGTH_TARGETS[$lengthKey] ?? self::LENGTH_TARGETS['medium'];

        if (CompanyBlogSample::matches($input)) {
            return $this->companySampleArticle($input);
        }

        $apiKey = trim((string) config('services.anthropic.key', ''));

        if ($apiKey === '') {
            throw new RuntimeException('Anthropic Claude API key is not configured yet. Add ANTHROPIC_API_KEY to your .env file to enable live AI sample blog generation.');
        }

        $model = (string) (($input['model'] ?? null) ?: config('services.anthropic.model', 'claude-sonnet-4-6'));

        if ($model === '' || $model === 'claude-sonnet-4-20250514') {
            $model = 'claude-sonnet-4-6';
        }
        $version = (string) config('services.anthropic.version', '2023-06-01');
        $timeout = max(180, (int) config('services.anthropic.timeout', 180));
        $titleSpec = self::TITLE_LENGTH_TARGETS[(string) ($input['title_length'] ?? 'long')] ?? self::TITLE_LENGTH_TARGETS['long'];

        $maxTokens = match ($lengthKey) {
            'short' => 3600,
            'long' => 7000,
            'extra' => 8000,
            default => 5200,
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
        } catch (ConnectionException) {
            return $this->freeSample($input, $primaryKeyword, $secondaryKeywords, $lengthSpec);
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
        $metaTitle = trim((string) ($decoded['meta_title'] ?? ''));
        $metaDescription = trim((string) ($decoded['meta_description'] ?? ''));
        $html = $this->sanitizeHtml((string) ($decoded['html'] ?? ''));
        $references = $this->normalizeStringList($decoded['references'] ?? []);
        $usedSecondary = $this->normalizeStringList($decoded['secondary_keywords'] ?? $secondaryKeywords);
        $author = trim((string) ($input['author'] ?? ''));
        $publishedDate = now()->format('j F Y');
        $imageAlt = trim((string) ($decoded['image_alt'] ?? $decoded['image_caption'] ?? ''));
        $imageQuery = trim((string) ($decoded['image_query'] ?? ''));

        if ($metaTitle === '') {
            $metaTitle = mb_strlen($title) > 70 ? mb_substr($title, 0, 70) : $title;
        }

        if ($imageAlt === '') {
            $imageAlt = 'Photograph related to '.$primaryKeyword;
        }

        if ($html === '') {
            throw new RuntimeException('Claude returned an empty article body. Please try generating again.');
        }

        if (! str_contains(strtolower($html), '<h1')) {
            $html = '<h1>'.e($title).'</h1>'.$html;
        }

        $html = $this->insertByline($html, $author, $publishedDate);
        [$html, $headerImage] = $this->applyArticleImages($html, $input, $primaryKeyword, $imageQuery, $imageAlt);
        $html = $this->wrapComparisonTable($html);

        $spacedHtml = preg_replace('/<\/?(?:h[1-6]|p|li|br|div|blockquote|ul|ol|hr|table|thead|tbody|tr|td|th)\b[^>]*>/i', ' ', $html) ?? $html;
        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags($spacedHtml)) ?? '');
        $wordCount = $this->countWords($plainText);

        return [
            'title' => $title,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDescription,
            'slug' => $this->articleSlug(trim((string) ($decoded['slug'] ?? '')) !== '' ? (string) $decoded['slug'] : $primaryKeyword),
            'author' => $author,
            'published_date' => $publishedDate,
            'primary_keyword' => $primaryKeyword,
            'secondary_keywords' => $usedSecondary,
            'word_count' => $wordCount,
            'html' => $html,
            'references' => $references,
            'image_url' => $headerImage['url'],
            'image_alt' => $headerImage['alt'] !== '' ? $headerImage['alt'] : $imageAlt,
            'image_credit' => $headerImage['credit'],
            'image_caption' => $headerImage['credit'] !== '' ? $headerImage['credit'] : $imageAlt,
            'model' => $model,
            'compliance' => $this->evaluateCompliance($html, $plainText, $wordCount, $metaDescription, $references, $lengthSpec),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{
     *     title: string,
     *     meta_title: string,
     *     meta_description: string,
     *     slug: string,
     *     author: string,
     *     published_date: string,
     *     primary_keyword: string,
     *     secondary_keywords: list<string>,
     *     word_count: int,
     *     html: string,
     *     references: list<string>,
     *     image_url: string,
     *     image_alt: string,
     *     image_credit: string,
     *     image_caption: string,
     *     model: string,
     *     compliance: array<string, mixed>
     * }
     */
    private function companySampleArticle(array $input): array
    {
        $author = trim((string) ($input['author'] ?? ''));
        $author = $author !== '' ? $author : CompanyBlogSample::AUTHOR;
        $html = $this->sanitizeHtml(CompanyBlogSample::html());
        $html = $this->insertByline($html, $author, CompanyBlogSample::PUBLISHED_DATE);
        $html = $this->prependHeaderImage($html, CompanyBlogSample::IMAGE_PATH, CompanyBlogSample::IMAGE_ALT);
        $html = $this->wrapComparisonTable($html);
        $spacedHtml = preg_replace('/<\/?(?:h[1-6]|p|li|br|div|blockquote|ul|ol|hr|table|thead|tbody|tr|td|th)\b[^>]*>/i', ' ', $html) ?? $html;
        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags($spacedHtml)) ?? '');
        $wordCount = $this->countWords($plainText);
        $references = CompanyBlogSample::references();

        return [
            'title' => CompanyBlogSample::TITLE,
            'meta_title' => CompanyBlogSample::META_TITLE,
            'meta_description' => CompanyBlogSample::META_DESCRIPTION,
            'slug' => CompanyBlogSample::SLUG,
            'author' => $author,
            'published_date' => CompanyBlogSample::PUBLISHED_DATE,
            'primary_keyword' => CompanyBlogSample::PRIMARY_KEYWORD,
            'secondary_keywords' => CompanyBlogSample::secondaryKeywords(),
            'word_count' => $wordCount,
            'html' => $html,
            'references' => $references,
            'image_url' => CompanyBlogSample::IMAGE_PATH,
            'image_alt' => CompanyBlogSample::IMAGE_ALT,
            'image_credit' => CompanyBlogSample::IMAGE_CREDIT,
            'image_caption' => CompanyBlogSample::IMAGE_ALT,
            'model' => 'company-sample',
            'compliance' => $this->evaluateCompliance($html, $plainText, $wordCount, CompanyBlogSample::META_DESCRIPTION, $references, self::LENGTH_TARGETS['long']),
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
            'NIST AI Risk Management Framework, National Institute of Standards and Technology.',
            'NIST smart manufacturing research program, National Institute of Standards and Technology.',
        ];
        $metaDescription = $this->fitMetaDescription($primaryKeyword);
        $author = trim((string) ($input['author'] ?? ''));
        $publishedDate = now()->format('j F Y');
        $imageAlt = 'Photograph related to '.$primaryKeyword;
        $html = $this->sanitizeHtml($this->sampleArticleHtml(
            $title,
            $primaryKeyword,
            $secondaryKeywords,
            $link,
            $hostDomain,
            trim((string) ($input['brand'] ?? '')),
            $lengthSpec['min'],
        ));
        $html = $this->insertByline($html, $author, $publishedDate);
        [$html, $headerImage] = $this->applyArticleImages($html, $input, $primaryKeyword, $primaryKeyword, $imageAlt);
        $html = $this->wrapComparisonTable($html);
        $spacedHtml = preg_replace('/<\/?(?:h[1-6]|p|li|br|div|blockquote|ul|ol|hr|table|tr|td|th)\b[^>]*>/i', ' ', $html) ?? $html;
        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags($spacedHtml)) ?? '');
        $wordCount = $this->countWords($plainText);

        return [
            'title' => $title,
            'meta_title' => mb_strlen($title) > 70 ? mb_substr($title, 0, 70) : $title,
            'meta_description' => $metaDescription,
            'slug' => $this->articleSlug($primaryKeyword),
            'author' => $author,
            'published_date' => $publishedDate,
            'primary_keyword' => $primaryKeyword,
            'secondary_keywords' => $secondaryKeywords,
            'word_count' => $wordCount,
            'html' => $html,
            'references' => $references,
            'image_url' => $headerImage['url'],
            'image_alt' => $headerImage['alt'] !== '' ? $headerImage['alt'] : $imageAlt,
            'image_credit' => $headerImage['credit'],
            'image_caption' => $headerImage['credit'] !== '' ? $headerImage['credit'] : $imageAlt,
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

        return mb_substr('How '.$primaryKeyword.' changes day-to-day operations', 0, 100);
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
        $text = 'Discover how '.$primaryKeyword.' improves quality checks, monitoring and day-to-day efficiency through timely, practical information.';

        while (mb_strlen($text) < 150) {
            $text .= ' Start with one clear operational problem.';
        }

        if (mb_strlen($text) > 160) {
            $cut = mb_strrpos(mb_substr($text, 0, 160), ' ');
            $text = rtrim(mb_substr($text, 0, $cut !== false && $cut >= 140 ? $cut : 160), ' .,');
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
        string $brand,
        int $minimumWords,
    ): string {
        $keyword = e($primaryKeyword);
        $related = e(implode(', ', $secondaryKeywords));
        $linkSentence = $link !== ''
            ? 'A useful source to read with this work is '.$link.', placed where the sentence already needs an example.'
            : 'Place the target link in a sentence that already needs an example, using the anchor text the order requested.';
        $hostSentence = $hostDomain !== ''
            ? 'On '.e($hostDomain).', local checks can stay on site while a short summary is sent to the teams that compare locations.'
            : 'Local checks can stay on site while a short summary is sent to the teams that compare locations.';
        $brandSentence = $brand !== ''
            ? e($brand).' is one example of a platform built for connected devices, local analysis and central coordination.'
            : 'A practical setup keeps immediate checks close to the work and uses a central system for history, training and reporting.';

        $sections = [
            '<h1>'.e($title).'</h1>',
            '<p>Teams that depend on '.$keyword.' are usually trying to improve quality, reduce delays and make daily work easier to manage. At the same time, cameras, sensors and connected equipment are producing more information than a person can review by hand.</p>',
            '<p>Sending every reading to a distant system can support large reviews, but it can also add delay when a machine or a process needs a faster answer. '.$keyword.' is useful when suitable analysis runs closer to the equipment that created the data. Related ideas such as '.$related.' belong in the sections where they change a decision.</p>',
            '<h2>What Does '.$keyword.' Mean in Practice?</h2>',
            '<p>It means a model can review information on or near the device that produces it, instead of waiting for every item to travel to a remote service. A camera above a work area, for example, can flag a visible problem and hold the item for a person to check. The aim is not to remove central systems. It is to keep time-sensitive decisions local while those systems store history and coordinate the wider operation.</p>',
            '<h2>Five Practical Ways Teams Can Use '.$keyword.'</h2>',
            '<h3>1. Check work while it is happening</h3>',
            '<p>Visual checks can look for surface damage, missing pieces or inconsistent packaging as items move. When the model runs nearby, the result does not depend on a network round trip. Teams can also save the results and see where the same problem keeps appearing.</p>',
            '<h3>2. Notice equipment problems earlier</h3>',
            '<p>Unusual vibration, temperature or speed can be a sign that a machine needs attention. An alert is a reason to investigate. It is not, by itself, proof that the machine will fail. Maintenance records and local operating conditions still matter. '.$linkSentence.'</p>',
            '<h3>3. Help machines respond to what they see</h3>',
            '<p>Handling and assembly equipment often needs to recognize an object and estimate its position. Local analysis can support that, within the limits of the model, the sensors and the safety controls already built into the machine.</p>',
            '<h3>4. Compare conditions across locations</h3>',
            '<p>'.$hostSentence.' A distributed approach is especially useful when sites do not have the same network conditions.</p>',
            '<h3>5. Respond when conditions change</h3>',
            '<p>Product variations, material differences and equipment adjustments can change how a line behaves during the day. Local analysis can surface those patterns without waiting for a full transfer to a distant data center.</p>',
            '<h2>Local and Central Systems: Why Operations Need Both</h2>',
            '<p>The two approaches solve different problems. Choose the one that matches the job, and use both when the job has more than one requirement.</p>',
            '<table><thead><tr><th>Requirement</th><th>Local analysis</th><th>Central system</th></tr></thead><tbody><tr><td>Real-time response</td><td>Suitable for local, time-sensitive tasks</td><td>Depends on network and service latency</td></tr><tr><td>Large-scale storage</td><td>Usually more limited on the device</td><td>Strong centralized storage for history and reporting</td></tr><tr><td>Work during a disruption</td><td>Can continue when the application is designed for offline use</td><td>Remote services may become unavailable</td></tr><tr><td>Shared visibility</td><td>Handles the immediate decision beside the equipment</td><td>Supports organization-wide reporting and coordination</td></tr></tbody></table>',
            '<p>A practical arrangement uses both. Nearby devices handle the immediate check, and the central system supports history, model updates and organization-wide reporting.</p>',
            '<h2>Challenges to Consider Before Deployment</h2>',
            '<p>The approach can improve operations, but it needs planning.</p>',
            '<p><strong>Hardware limitations:</strong> Devices may have limited memory, processing capacity and power. The model has to fit the hardware that is actually available.</p>',
            '<p><strong>Data quality:</strong> Poor camera placement, inconsistent sensor readings and thin training data can weaken results.</p>',
            '<p><strong>Cybersecurity:</strong> Connected devices need secure communication, access controls, software updates and monitoring.</p>',
            '<p><strong>System integration:</strong> New analysis has to work with the equipment, controls and procedures already in use.</p>',
            '<p><strong>Model maintenance:</strong> Conditions change. Models need testing and updates when products, equipment or operating conditions change.</p>',
            '<h2>Building a Practical Starting Point</h2>',
            '<p>Useful programs combine local checks, central oversight and reliable infrastructure. '.$brandSentence.' Start with one operational problem, such as slow inspection or weak equipment monitoring. A controlled pilot can measure accuracy, response time, reliability and business value before the work expands. For organizations setting up an AI risk process, the NIST AI Risk Management Framework is a public guide for the AI lifecycle, and the NIST smart manufacturing research program covers intelligent industrial systems more broadly.</p>',
            '<h2>Conclusion</h2>',
            '<p>'.$keyword.' gives teams a way to make production and operating systems more responsive. Success depends on a clear use case, reliable data, suitable hardware and sound security. Used with central systems, it is a practical foundation rather than a replacement for the tools already in place.</p>',
            '<h2>Frequently Asked Questions</h2>',
            '<h3>Is this useful for a smaller operation?</h3>',
            '<p>Yes. A smaller team can start with one camera check or one important machine. A pilot shows whether the result is worth expanding.</p>',
            '<h3>Does this replace existing automation?</h3>',
            '<p>No. It can add image recognition, anomaly detection and decision support. Existing control and safety systems still do their jobs.</p>',
            '<h3>Can it work without a continuous internet connection?</h3>',
            '<p>A design that keeps inference local can perform some checks without continuous internet access. Remote reporting and software updates may still need a connection.</p>',
            '<h3>What hardware is required?</h3>',
            '<p>It depends on the task. Some checks run on an industrial computer or an embedded processor. Heavier vision workloads may need a GPU or a dedicated accelerator.</p>',
            '<h3>How should success be measured?</h3>',
            '<p>Measure inspection accuracy, false alerts, response time, downtime, maintenance cost and efficiency. The numbers should match the original business problem.</p>',
        ];

        $extra = 0;

        while ($this->countWords(trim(strip_tags(implode(' ', $sections)))) < $minimumWords && $extra < 4) {
            $extra++;
            $sections[] = '<p>Another pass on '.$keyword.' should add one operational detail the previous section did not use. Name who does the work, what they check first, and what they will not change without a person reviewing it. Extra length is useful when it teaches a step. It is noise when it repeats the introduction.</p>';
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
        $tone = match ($style) {
            'ieee-formal' => 'Use a formal third-person tone. Stay concrete and measured. Do not add academic citation numbers or a References section.',
            'seo-default' => 'Use a clear, approachable tone. Stay concrete and measured, with short sentences where they help.',
            default => 'Use the company blog voice: calm, practical, and third person. Prefer "can", "may", and "helps" over promises. No slang and no hype.',
        };
        $wayCount = $lengthSpec['min'] < 800 ? 'three' : 'five';
        $faqCount = $lengthSpec['min'] < 800 ? 'three' : 'five';

        return <<<PROMPT
You are the staff writer for a company blog. Write the way this sample is built. The sample topic is manufacturing, but you must write about the reader's topic. Do not copy its sentences or its product names.

Sample shape, in order:
1. Two or three short opening paragraphs. Start with the operational pressure, then the data or activity the organization already has, then why sending everything to a remote system can be too slow for a time-sensitive decision.
2. Introduce the primary keyword as the practical response. Say that local or immediate analysis does not have to replace the central system.
3. One <h2> in the form "What Does [primary keyword] Mean in [the reader's setting]?" Define it in plain language, give one concrete example (a camera, sensor, machine, record, or person at work), and state the objective.
4. One <h2> in the form "Five Practical Ways [the audience] Can Use [the topic]" (use "Three" when the shorter length below asks for three). Number the <h3> headings, starting at 1. Each way says what the task is, how the approach helps, and one example. At least two ways include a real limitation. One limitation must say that an alert or model result is not proof by itself.
5. One <h2> comparing the immediate or local approach with the centralized approach, and why the reader needs both. Include one HTML table with <thead> and <tbody>. The header row is Requirement, then the two approaches. Add four body rows: response time, storage or scale, operation during a disruption, and shared visibility. Every cell is one clear phrase of similar length, specific enough to compare. The first column names the requirement. Do not put a paragraph, a list, or a single vague word in a cell. Close the section with a paragraph that says a practical setup uses both.
6. One <h2> titled "Challenges to Consider Before Deployment". One short intro sentence, then five paragraphs whose first words are a <strong> label and a colon: Hardware limitations, Data quality, Cybersecurity, System integration, and Model maintenance. Adapt the explanation to the topic. Keep these five labels.
7. One <h2> about building the capability. Say the future depends on connected systems, not one model or one computing location. If the user message names a company or product, mention it once, in one sentence, as an example of that kind of architecture. Do not write a sales pitch, and do not invent a company. Tell the reader to start with one operational problem and a controlled pilot that measures accuracy, response time, reliability, and business value. When a real public program fits, name it in prose (for example the NIST AI Risk Management Framework). Do not invent a statistic, paper, quotation, or URL.
8. One <h2> titled "Conclusion". Summarize the opportunity, what successful adoption depends on, and the benefit of using both approaches together.
9. One <h2> titled "Frequently Asked Questions". Use {$faqCount} questions a smaller organization would ask, as <h3> headings: whether it is useful at a small scale, whether it replaces existing systems, whether it can work without a continuous connection, what is required to run it, and how to measure success. Adapt the wording to the topic. If the answer is yes or no, start with "Yes." or "No." and then give the limit.

Voice to copy: "Manufacturing companies are under constant pressure to improve product quality, reduce downtime and make production more efficient." "An AI alert should not automatically be treated as proof that a machine will fail." Specific, calm, and willing to state a limit.

Writing standard: {$tone}
- Word count target: {$lengthSpec['label']} ({$lengthSpec['min']} to {$lengthSpec['max']} words). For a short article use {$wayCount} practical ways and {$faqCount} questions, and keep every section.
- Title length target: {$titleSpec}. The <h1> is an editorial headline with a colon, not the keyword alone. The meta title is shorter and leads with the primary keyword.
- URL slug: lowercase words separated by hyphens, derived from the primary keyword.
- Exactly one <h1>, then <h2> and <h3> in the order above. Paragraphs are 2–4 sentences.
- Use the primary keyword in the <h1>, the first paragraph, and one <h2>. Use each related keyword once, in the section where it adds meaning. Do not stuff keywords and do not dump them in a list.
- If a customer target URL is provided, place 1–2 natural contextual links in the body with the requested anchor text, inside a sentence that already needs an example.
- If a host publisher or niche is provided, write for that site's readers. A healthcare site gets clinical or care-operations examples. A retail site gets store, inventory, or shopper examples. A finance site gets payments, risk, or reporting examples. Keep the primary keyword, and do not drift into an unrelated industry. Mention the host domain once, in a sentence that already belongs in the article.
- Meta description: 140–165 characters, includes the primary keyword, and says what the reader will learn.
- Do not use the words revolutionary, game-changer, unlock, seamless, cutting-edge, delve, or landscape.
- Do not include <img> tags, image URLs, an author name, or a date. The application adds one suitable header photograph, the author, and the date.
- image_alt describes the header photograph. image_query is two to four plain words for a real photograph of a place, equipment, or work that fits this publisher and topic. Do not request a portrait, a face, a logo, a map, or a diagram.
- Do not use numbered citations such as [1] or a References section.

Output ONLY a single valid JSON object (no markdown fences, no commentary) with these exact keys:
{
  "title": "string",
  "meta_title": "string",
  "meta_description": "string",
  "slug": "keyword-phrase",
  "secondary_keywords": ["keyword 1", "keyword 2", "keyword 3"],
  "image_alt": "factual description of a real photograph that fits the publisher and topic",
  "image_query": "two to four plain words for the header photograph",
  "references": ["Named public source, Organization."],
  "html": "<h1>...</h1><p>...</p><h2>...</h2><table>...</table><h2>Frequently Asked Questions</h2><h3>...</h3><p>...</p>"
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
        $niche = trim((string) ($input['niche'] ?? ''));
        $brand = trim((string) ($input['brand'] ?? ''));

        $lines = [
            "Write a complete company blog article in {$language}.",
            "Primary keyword: {$primaryKeyword}",
            'Related keywords: '.($secondaryKeywords !== [] ? implode(', ', $secondaryKeywords) : 'Choose 3–5 closely related phrases and use each one once, where it adds meaning.'),
            "Target word count: {$lengthSpec['label']}",
            "Target title length: {$titleSpec}",
        ];

        if ($optionalTitle !== '') {
            $lines[] = "Preferred headline (refine it into an editorial title with a colon if needed): {$optionalTitle}";
        }

        if ($brand !== '') {
            $lines[] = "Company or product to mention once, in the section about building the capability: {$brand}";
        }

        if ($targetUrl !== '') {
            $anchorNote = $anchorText !== '' ? " using the anchor text \"{$anchorText}\"" : '';
            $lines[] = "Customer contextual link: {$targetUrl}{$anchorNote}. Place 1–2 natural <a href=\"{$targetUrl}\" rel=\"noopener noreferrer\" target=\"_blank\"> links inside sentences that already need an example.";
        }

        if ($hostDomain !== '' || $niche !== '') {
            $publisher = $hostDomain !== '' ? $hostDomain : 'the publisher site';
            $nicheNote = $niche !== '' ? " Publisher niche: {$niche}." : '';
            $domainNote = $hostDomain !== '' ? " Mention https://{$hostDomain} once, inside a sentence that already belongs in the article." : '';
            $lines[] = "Write this as a guest post for {$publisher}.{$nicheNote} Use settings, examples, and comparisons a reader of that site would expect. Keep the primary keyword, and do not switch the article into an unrelated industry.{$domainNote}";
        }

        $lines[] = 'Return strictly valid JSON matching the requested schema.';

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function headerImageWidth(array $input): int
    {
        return match ((string) ($input['image_quality'] ?? 'medium')) {
            'low' => 800,
            'high' => 1600,
            default => 1200,
        };
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: string, 1: array{url: string, alt: string, credit: string}}
     */
    private function applyArticleImages(string $html, array $input, string $primaryKeyword, string $imageQuery, string $alt): array
    {
        $images = $this->findArticleImage(
            $primaryKeyword,
            $imageQuery,
            $alt,
            trim((string) ($input['host_domain'] ?? '')),
            trim((string) ($input['niche'] ?? '')),
            $this->headerImageWidth($input),
        );
        $html = $this->prependHeaderImage($html, $images['url'], $images['alt'] !== '' ? $images['alt'] : $alt);

        return [$html, $images];
    }

    /**
     * @return array{url: string, alt: string, credit: string}
     */
    private function findArticleImage(string $primaryKeyword, string $imageQuery, string $alt, string $hostDomain, string $niche, int $width): array
    {
        $local = $this->localArticleImage($primaryKeyword, $niche, $alt);

        if ($local !== null && $this->prefersLocalArticleImage($primaryKeyword, $niche, $imageQuery)) {
            return $local;
        }

        $queries = [];
        $shorter = $this->shorterImageQuery($primaryKeyword);
        $nicheQuery = $niche !== '' ? trim($niche.' '.$shorter) : '';

        foreach ([$imageQuery, $nicheQuery, $primaryKeyword, $shorter] as $candidate) {
            $term = $this->photoSearchQuery($candidate);

            if ($term !== '' && ! in_array($term, $queries, true)) {
                $queries[] = $term;
            }
        }

        $photos = [];

        foreach (array_slice($queries, 0, 2) as $term) {
            foreach ($this->searchWikimediaPhotos($term, $width) as $photo) {
                $existing = $photos[$photo['url']]['score'] ?? null;

                if (! is_int($existing) || $photo['score'] > $existing) {
                    $photos[$photo['url']] = $photo;
                }
            }
        }

        if ($photos === []) {
            return $local ?? ['url' => '', 'alt' => $alt, 'credit' => ''];
        }

        $ranked = array_values($photos);
        usort($ranked, static function (array $left, array $right): int {
            return $right['score'] <=> $left['score'] ?: strcmp($left['url'], $right['url']);
        });

        $bestScore = (int) $ranked[0]['score'];
        $pool = array_values(array_filter(
            $ranked,
            static fn (array $photo): bool => (int) $photo['score'] >= $bestScore - 3,
        ));
        $pool = array_slice($pool, 0, 4);

        if ($hostDomain !== '' && count($pool) > 1) {
            $offset = abs(crc32(mb_strtolower($hostDomain))) % count($pool);
            $pool = array_merge(array_slice($pool, $offset), array_slice($pool, 0, $offset));
        }

        $header = $pool[0];

        return [
            'url' => $header['url'],
            'alt' => $alt !== '' ? $alt : $header['alt'],
            'credit' => $header['credit'],
        ];
    }

    /**
     * @return array{url: string, alt: string, credit: string}|null
     */
    private function localArticleImage(string $primaryKeyword, string $niche, string $alt): ?array
    {
        if ($this->prefersLocalArticleImage($primaryKeyword, $niche, '') && is_file(public_path('images/blog/factory-inspection.jpg'))) {
            return [
                'url' => CompanyBlogSample::IMAGE_PATH,
                'alt' => $alt !== '' ? $alt : CompanyBlogSample::IMAGE_ALT,
                'credit' => CompanyBlogSample::IMAGE_CREDIT,
            ];
        }

        if (is_file(public_path('images/hero/hero-blog-writing.jpg'))) {
            return [
                'url' => '/images/hero/hero-blog-writing.jpg',
                'alt' => $alt !== '' ? $alt : 'Editor reviewing a draft article at a desk',
                'credit' => 'Editorial photograph',
            ];
        }

        return null;
    }

    private function prefersLocalArticleImage(string $primaryKeyword, string $niche, string $imageQuery): bool
    {
        $haystack = strtolower($primaryKeyword.' '.$niche.' '.$imageQuery);

        foreach (['manufactur', 'factory', 'industrial', 'edge ai', 'robot', 'production line', 'machine vision'] as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{url: string, alt: string, credit: string, score: int}>
     */
    private function searchWikimediaPhotos(string $term, int $width): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name').' SampleBlog/1.0 ('.config('app.url').')',
                'Accept' => 'application/json',
            ])
                ->connectTimeout(3)
                ->timeout(8)
                ->get('https://commons.wikimedia.org/w/api.php', [
                    'action' => 'query',
                    'format' => 'json',
                    'generator' => 'search',
                    'gsrsearch' => $term.' photograph filetype:bitmap',
                    'gsrnamespace' => 6,
                    'gsrlimit' => 12,
                    'prop' => 'imageinfo',
                    'iiprop' => 'url|mime|size|extmetadata',
                    'iiurlwidth' => $width,
                ]);
        } catch (\Throwable) {
            return [];
        }

        if ($response->failed()) {
            return [];
        }

        $pages = $response->json('query.pages');

        if (! is_array($pages)) {
            return [];
        }

        $photos = [];

        foreach ($pages as $page) {
            if (! is_array($page)) {
                continue;
            }

            $title = (string) ($page['title'] ?? '');

            if ($this->isUnsuitableImageTitle($title)) {
                continue;
            }

            $info = $page['imageinfo'][0] ?? null;

            if (! is_array($info)) {
                continue;
            }

            $mime = (string) ($info['mime'] ?? '');

            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                continue;
            }

            $url = (string) ($info['thumburl'] ?? '');

            if (preg_match('#^https://upload\.wikimedia\.org/#', $url) !== 1) {
                continue;
            }

            $frameWidth = is_numeric($info['thumbwidth'] ?? null) ? (int) $info['thumbwidth'] : null;
            $frameHeight = is_numeric($info['thumbheight'] ?? null) ? (int) $info['thumbheight'] : null;

            if ($this->isPortraitFrame($frameWidth, $frameHeight)) {
                continue;
            }

            $photos[] = [
                'url' => $url,
                'alt' => $this->imageAltFromTitle($title),
                'credit' => $this->imageCredit($info, $title),
                'score' => $this->imageScore($title, $term, $frameWidth, $frameHeight),
            ];
        }

        return $photos;
    }

    private function photoSearchQuery(string $value): string
    {
        $text = strtolower(trim($value));
        $text = preg_replace('/\b(illustration|icon|diagram|abstract|infographic|logo|vector)\b/', ' ', $text) ?? $text;
        $text = trim(preg_replace('/[^a-z0-9\s-]/', ' ', $text) ?? '');
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? '');

        if ($text === '') {
            return '';
        }

        $words = explode(' ', $text);

        return implode(' ', array_slice($words, 0, 4));
    }

    private function shorterImageQuery(string $value): string
    {
        $words = preg_split('/\s+/', trim($value)) ?: [];
        $words = array_values(array_filter(
            $words,
            static fn (string $word): bool => strlen($word) > 2,
        ));

        if (count($words) < 3) {
            return '';
        }

        return implode(' ', array_slice($words, 0, 2));
    }

    private function isUnsuitableImageTitle(string $title): bool
    {
        $lower = strtolower($title);

        foreach (['logo', 'icon', 'flag', 'map', 'diagram', 'chart', 'coat of arms', 'signature', 'symbol', 'emblem', 'seal', 'banner', 'button', '.svg', 'screenshot', 'portrait', 'headshot', 'selfie', 'mugshot', 'painting', 'statue', 'bust'] as $blocked) {
            if (str_contains($lower, $blocked)) {
                return true;
            }
        }

        return false;
    }

    private function isPortraitFrame(?int $width, ?int $height): bool
    {
        return $width !== null && $height !== null && $height > $width;
    }

    private function imageScore(string $title, string $term, ?int $width, ?int $height): int
    {
        $score = 1;
        $haystack = strtolower(str_replace('_', ' ', $title));

        foreach (explode(' ', $term) as $word) {
            if (strlen($word) > 2 && str_contains($haystack, $word)) {
                $score += 3;
            }
        }

        if ($width !== null && $height !== null && $height > 0 && $width >= (int) round($height * 1.15)) {
            $score += 4;
        }

        return $score;
    }

    /**
     * @param  array<string, mixed>  $info
     */
    private function imageCredit(array $info, string $title): string
    {
        $meta = $info['extmetadata'] ?? [];
        $artist = is_array($meta) ? trim(strip_tags((string) ($meta['Artist']['value'] ?? ''))) : '';
        $artist = trim(preg_replace('/\s+/', ' ', $artist) ?? '');
        $name = trim(str_replace('_', ' ', preg_replace('/^File:/', '', $title) ?? $title));

        if ($artist !== '') {
            return 'Photo: '.$name.' by '.mb_substr($artist, 0, 120).' via Wikimedia Commons';
        }

        return 'Photo: '.$name.' via Wikimedia Commons';
    }

    private function imageAltFromTitle(string $title): string
    {
        $name = trim(str_replace('_', ' ', preg_replace('/^File:/', '', $title) ?? $title));
        $name = preg_replace('/\.[a-z0-9]+$/i', '', $name) ?? $name;

        return trim($name);
    }

    private function articleSlug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/^\/+|\/+$/', '', $slug) ?? $slug;
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim((string) $slug, '-');

        return '/'.($slug !== '' ? $slug : 'article').'/';
    }

    private function insertByline(string $html, string $author, string $publishedDate): string
    {
        $parts = [];

        if ($author !== '') {
            $parts[] = '<strong>Author:</strong> '.e($author);
        }

        if ($publishedDate !== '') {
            $parts[] = '<strong>Date:</strong> '.e($publishedDate);
        }

        if ($parts === []) {
            return $html;
        }

        $byline = '<p>'.implode(' · ', $parts).'</p>';

        if (preg_match('/<h1\b/i', $html) === 1) {
            return preg_replace('/(<h1\b[^>]*>.*?<\/h1>)/is', '$1'.$byline, $html, 1) ?? $html;
        }

        return $byline.$html;
    }

    private function prependHeaderImage(string $html, string $url, string $alt): string
    {
        if ($url === '' || preg_match('/<img\b/i', $html) === 1) {
            return $html;
        }

        return '<figure><img src="'.e($url).'" alt="'.e($alt).'"></figure>'.$html;
    }

    private function wrapComparisonTable(string $html): string
    {
        if (preg_match('/<table\b/i', $html) !== 1 || str_contains($html, 'blog-table')) {
            return $html;
        }

        return preg_replace(
            '/<table\b[^>]*>.*?<\/table>/is',
            '<div class="blog-table">$0</div>',
            $html,
        ) ?? $html;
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
        $allowed = '<h1><h2><h3><h4><p><ul><ol><li><strong><b><em><i><a><blockquote><br><hr><table><thead><tbody><tr><th><td>';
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
            'has_faq' => preg_match('/frequently asked questions/i', $plainText) === 1,
            'has_table' => preg_match('/<table\b/i', $html) === 1,
            'has_image' => preg_match('/<img\b/i', $html) === 1,
            'has_ieee_citations' => preg_match('/\[\d+\]/', $plainText) === 1 || count($references) > 0,
            'meta_length' => $metaLength,
            'meta_ok' => $metaLength >= 130 && $metaLength <= 170,
            'link_count' => preg_match_all('/<a\b/i', $html) ?: 0,
        ];
    }
}
