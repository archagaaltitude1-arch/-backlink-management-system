<?php

namespace App\Support;

use App\Models\Niche;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class DemoNicheData
{
    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return [
            'AI Agents & Automation',
            'Data Analytics & Business Intelligence',
            'Data Engineering & AI Integration',
            'AI Infrastructure & MLOps',
            'Software Development & DevOps',
            'IoT & Industrial AI',
            'Cybersecurity & Compliance',
            'Computer Vision & Visual AI',
            'Voice & Conversational AI',
            'Energy & Climate Technology',
            'Marketing & E-Commerce AI',
            'FinTech & Financial AI',
            'Education Technology (EdTech)',
            'Health, Fitness & Wellness Technology',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function descriptions(): array
    {
        return [
            'AI Agents & Automation' => 'Agent workflows, copilots, and process automation.',
            'Data Analytics & Business Intelligence' => 'Dashboards, reporting, and decision intelligence.',
            'Data Engineering & AI Integration' => 'Pipelines, warehouses, and AI-ready data platforms.',
            'AI Infrastructure & MLOps' => 'Model serving, evaluation, and production ML operations.',
            'Software Development & DevOps' => 'Engineering teams, CI/CD, and developer platforms.',
            'IoT & Industrial AI' => 'Connected devices, factories, and industrial intelligence.',
            'Cybersecurity & Compliance' => 'Security operations, risk, and regulatory compliance.',
            'Computer Vision & Visual AI' => 'Image, video, and visual inspection systems.',
            'Voice & Conversational AI' => 'Speech, chat, and conversational assistants.',
            'Energy & Climate Technology' => 'Energy systems, climate software, and sustainability tech.',
            'Marketing & E-Commerce AI' => 'Growth, retail, and commerce automation.',
            'FinTech & Financial AI' => 'Banking, payments, investing, and financial intelligence.',
            'Education Technology (EdTech)' => 'Learning platforms, classrooms, and training tools.',
            'Health, Fitness & Wellness Technology' => 'Care, fitness, and wellness products and platforms.',
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function intros(): array
    {
        return [
            'ai-agents-automation' => [
                'Reach teams building agents, copilots and workflow automation with guest posts and links on AI operations websites.',
                'Compare AI agent publishers by DR, DA, traffic and price, then choose the sites that fit your product or campaign.',
            ],
            'data-analytics-business-intelligence' => [
                'Place links on websites read by analysts, BI teams and operators who compare dashboards, reporting and decision tools.',
                'Compare analytics publishers by DR, DA, traffic and price, and pick the sites that match your data product.',
            ],
            'data-engineering-ai-integration' => [
                'Reach data engineers and platform teams on websites about pipelines, warehouses and AI-ready data stacks.',
                'Compare data engineering publishers by DR, DA, traffic and price, then choose the sites that suit your integration story.',
            ],
            'ai-infrastructure-mlops' => [
                'Publish on websites covering model serving, evaluation, GPUs and production ML operations.',
                'Compare MLOps publishers by DR, DA, traffic and price, and choose the sites that fit your infrastructure offer.',
            ],
            'software-development-devops' => [
                'Reach developers and platform teams with guest posts and links on software engineering and DevOps websites.',
                'Compare software and DevOps publishers by DR, DA, traffic and price, then choose the sites that match your product.',
            ],
            'iot-industrial-ai' => [
                'Place links on websites about connected devices, factories and industrial intelligence.',
                'Compare IoT and industrial AI publishers by DR, DA, traffic and price, and pick the sites that suit your campaign.',
            ],
            'cybersecurity-compliance' => [
                'Reach security and compliance readers on websites covering risk, operations and regulatory controls.',
                'Compare cybersecurity publishers by DR, DA, traffic and price, then choose the sites that fit your offer.',
            ],
            'computer-vision-visual-ai' => [
                'Publish on websites about image, video and visual inspection systems used by product and operations teams.',
                'Compare computer vision publishers by DR, DA, traffic and price, and choose the sites that match your brand.',
            ],
            'voice-conversational-ai' => [
                'Reach teams building speech, chat and conversational assistants with guest posts and contextual links.',
                'Compare conversational AI publishers by DR, DA, traffic and price, then choose the sites that fit your product.',
            ],
            'energy-climate-technology' => [
                'Place links on websites about energy systems, climate software and sustainability technology.',
                'Compare energy and climate publishers by DR, DA, traffic and price, and pick the sites that suit your campaign.',
            ],
            'marketing-e-commerce-ai' => [
                'Reach growth, retail and commerce teams on websites about marketing automation and online stores.',
                'Compare marketing and e-commerce AI publishers by DR, DA, traffic and price, then choose the sites that fit your store or tool.',
            ],
            'fintech-financial-ai' => [
                'Publish on websites covering banking, payments, investing and financial intelligence.',
                'Compare FinTech publishers by DR, DA, traffic and price, and choose the sites that match your offer.',
            ],
            'education-technology-edtech' => [
                'Reach educators and learning teams on websites about classrooms, courses and training platforms.',
                'Compare EdTech publishers by DR, DA, traffic and price, then choose the sites that suit your programme.',
            ],
            'health-fitness-wellness-technology' => [
                'Place links on websites about care, fitness and wellness products used by consumers and providers.',
                'Compare health and wellness technology publishers by DR, DA, traffic and price, and pick the sites that match your topic.',
            ],
        ];
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public static function introFor(string $name): ?array
    {
        $intros = self::intros();

        foreach (self::slugsFor($name) as $slug) {
            if (isset($intros[$slug])) {
                return $intros[$slug];
            }
        }

        return null;
    }

    /**
     * Slugs for both "and" and "&" names, so menu links and stored names open the same niche.
     *
     * @return list<string>
     */
    public static function slugsFor(string $name): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $name) ?? $name);
        $withAnd = trim(preg_replace('/\s*&\s*/', ' and ', $normalized) ?? $normalized);
        $withAmpersand = trim(preg_replace('/\band\b/i', '&', $normalized) ?? $normalized);

        return array_values(array_unique(array_filter([
            Str::slug($normalized),
            Str::slug($withAnd),
            Str::slug($withAmpersand),
        ])));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $domain): ?array
    {
        $domain = mb_strtolower(trim($domain));

        foreach (self::catalogueNames() as $name) {
            foreach (self::rowsFor($name) as $row) {
                if (mb_strtolower((string) $row['domain']) === $domain) {
                    return $row;
                }
            }
        }

        foreach (self::rowsFor(self::names()[0]) as $row) {
            if (mb_strtolower((string) $row['domain']) === $domain) {
                return $row;
            }
        }

        return self::extraFor($domain);
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function extraFor(string $domain): ?array
    {
        if (! preg_match('/^([a-z0-9]+)-([a-z0-9-]+)\.example$/', $domain, $matches)) {
            return null;
        }

        $stems = ['signaldesk', 'northbyte', 'harborstack', 'pixelroute', 'brightcircuit', 'fieldnote', 'orbitpress', 'lanternlab'];

        if (! in_array($matches[1], $stems, true)) {
            return null;
        }

        $name = self::nameForExtraSlug($matches[2]);

        if ($name === null) {
            return null;
        }

        foreach (self::extraRows($name) as $row) {
            if (mb_strtolower((string) $row['domain']) === $domain) {
                return $row;
            }
        }

        return null;
    }

    /**
     * The domain slug has to match the niche name that generated the row.
     * Ampersand and "and" names share menu slugs but not publisher domains.
     */
    private static function nameForExtraSlug(string $slug): ?string
    {
        foreach (self::candidateNames() as $name) {
            if (Str::slug($name) === $slug) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private static function candidateNames(): array
    {
        return array_values(array_unique([
            ...self::storedNames(),
            ...self::names(),
        ]));
    }

    /**
     * @return list<string>
     */
    private static function storedNames(): array
    {
        if (! class_exists(Niche::class) || ! Schema::hasTable('niches')) {
            return [];
        }

        try {
            $query = Niche::query();

            if (Schema::hasColumn('niches', 'status')) {
                $query->where('status', 'active');
            }

            return $query->pluck('niche_name')
                ->filter(fn ($name) => is_string($name) && $name !== '')
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function profileKey(array $row): string
    {
        $id = $row['id'] ?? null;

        if (is_numeric($id)) {
            return (string) $id;
        }

        return (string) ($row['domain'] ?? '');
    }

    public static function hasCatalogue(string $niche): bool
    {
        return self::rawFor($niche) !== null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function rowsFor(string $niche): array
    {
        $rows = [];

        foreach (self::rawFor($niche) ?? self::raw() as $index => $row) {
            $niches = array_values(array_unique(array_merge([$niche], $row['extras'])));

            $linkTypes = ['Guest post', 'Niche edit', 'Contextual', 'Text link'];
            $validity = ['Permanent', '12 months', '6 months'];

            $rows[] = [
                'id' => null,
                'domain' => $row['domain'],
                'niches' => $niches,
                'language' => $row['language'],
                'dr' => $row['dr'],
                'da' => $row['da'],
                'as' => max(1, (int) $row['da'] - ($index % 8)),
                'spam' => $row['spam'],
                'traffic' => $row['traffic'],
                'semrush_traffic' => max(100, (int) round($row['traffic'] * (0.4 + ($index % 5) * 0.1))),
                'keywords' => $row['keywords'],
                'top_countries' => $row['countries'],
                'referring_domains' => $row['referring'],
                'backlinks' => max(1, (int) round($row['referring'] / 3)),
                'price' => $row['price'],
                'credits' => $row['credits'],
                'sports_allowed' => $index % 3 !== 0,
                'pharmacy_allowed' => $index % 4 !== 0,
                'crypto_allowed' => $index % 5 === 0,
                'link_type' => $linkTypes[$index % 4],
                'link_validity' => $validity[$index % 3],
                'google_news' => $index % 2 === 0,
                'sponsored' => $index % 3 === 1,
                'foreign_language' => $row['language'] !== 'English',
                'added_at' => Carbon::now()->subDays($index),
                'demo' => true,
            ];
        }

        return $rows;
    }

    /**
     * Extra sample publishers so a niche comparison still shows several charts
     * when only a few websites are stored.
     *
     * @return list<array<string, mixed>>
     */
    public static function extraRows(string $niche): array
    {
        $slug = Str::slug($niche);
        $stems = ['signaldesk', 'northbyte', 'harborstack', 'pixelroute', 'brightcircuit', 'fieldnote', 'orbitpress', 'lanternlab'];
        $languages = ['English', 'German', 'Portuguese', 'Spanish', 'French', 'Dutch', 'Italian', 'English'];
        $types = ['Guest post', 'Niche edit', 'Contextual', 'Text link'];
        $validity = ['Permanent', '12 months', '6 months'];
        $countries = [
            [['US', 54.0], ['UK', 18.0], ['CA', 9.0]],
            [['DE', 71.0], ['AT', 12.0], ['CH', 6.0]],
            [['BR', 74.0], ['PT', 8.0], ['US', 6.0]],
            [['FR', 68.0], ['BE', 11.0], ['CA', 7.0]],
            [['IN', 62.0], ['US', 14.0], ['AE', 8.0]],
            [['NL', 66.0], ['BE', 13.0], ['DE', 8.0]],
            [['ES', 69.0], ['MX', 12.0], ['AR', 7.0]],
            [['AU', 58.0], ['NZ', 16.0], ['UK', 9.0]],
        ];
        $traffic = [186000, 74200, 1280000, 24600, 410000, 9800, 305000, 56300];
        $rows = [];

        foreach ($stems as $index => $stem) {
            $dr = 28 + ($index * 7) % 45;
            $da = 24 + ($index * 5) % 40;
            $language = $languages[$index];

            $rows[] = [
                'id' => null,
                'domain' => $stem.'-'.$slug.'.example',
                'niches' => [$niche],
                'language' => $language,
                'dr' => $dr,
                'da' => $da,
                'pa' => max(1, $da - 4),
                'tf' => max(1, (int) round(($dr + $da) / 2) - 3),
                'as' => max(1, $da - ($index % 6)),
                'spam' => 1 + ($index % 8),
                'traffic' => $traffic[$index],
                'semrush_traffic' => (int) round($traffic[$index] * (0.55 + ($index % 4) * 0.12)),
                'keywords' => 900 + ($index * 3400),
                'top_countries' => $countries[$index],
                'referring_domains' => 80 + ($index * 210),
                'backlinks' => 400 + ($index * 1800),
                'price' => 75 + ($index * 45),
                'credits' => 8 + $index,
                'sports_allowed' => $index % 2 === 0,
                'pharmacy_allowed' => $index % 3 !== 0,
                'crypto_allowed' => $index % 4 === 0,
                'link_type' => $types[$index % 4],
                'link_validity' => $validity[$index % 3],
                'google_news' => $index % 2 === 0,
                'sponsored' => $index % 3 === 1,
                'foreign_language' => $language !== 'English',
                'added_at' => Carbon::now()->subDays($index + 2),
                'demo' => true,
                'sample_metrics' => true,
            ];
        }

        return $rows;
    }

    public static function compact(?int $value): string
    {
        if ($value === null) {
            return '';
        }

        if ($value >= 1000000) {
            return self::trimNumber($value / 1000000).'M';
        }

        if ($value >= 1000) {
            return self::trimNumber($value / 1000).'K';
        }

        return (string) $value;
    }

    private static function trimNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }

    /**
     * @return list<string>
     */
    private static function catalogueNames(): array
    {
        return [
            'FinTech & Financial AI',
            'Data Analytics & Business Intelligence',
            'Marketing & E-Commerce AI',
            'Computer Vision & Visual AI',
        ];
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private static function rawFor(string $niche): ?array
    {
        $slugs = self::slugsFor($niche);

        return match (true) {
            in_array('fintech-financial-ai', $slugs, true) || in_array('fintech-and-financial-ai', $slugs, true) => self::financeRaw(),
            in_array('data-analytics-business-intelligence', $slugs, true) || in_array('data-analytics-and-business-intelligence', $slugs, true) => self::businessRaw(),
            in_array('marketing-e-commerce-ai', $slugs, true) || in_array('marketing-and-e-commerce-ai', $slugs, true) => self::ecommerceRaw(),
            in_array('computer-vision-visual-ai', $slugs, true) || in_array('computer-vision-and-visual-ai', $slugs, true) => self::fashionRaw(),
            default => null,
        };
    }

    /**
     * Fictional .example publishers. The first niche pill is replaced with the current niche.
     *
     * @return list<array<string, mixed>>
     */
    private static function raw(): array
    {
        return [
            ['domain' => 'farmpulse.example', 'extras' => ['Gardening'], 'language' => 'English', 'dr' => 49, 'da' => 39, 'spam' => 2, 'traffic' => 211700, 'keywords' => 24600, 'countries' => [['US', 54], ['UK', 13], ['NL', 7]], 'referring' => 1860, 'price' => 433.90, 'credits' => 145],
            ['domain' => 'agrarblatt.example', 'extras' => ['Environment'], 'language' => 'German', 'dr' => 53, 'da' => 46, 'spam' => 1, 'traffic' => 65100, 'keywords' => 11100, 'countries' => [['DE', 99], ['US', 1], ['CH', 1]], 'referring' => 4200, 'price' => 771.90, 'credits' => 257],
            ['domain' => 'greenfieldsjournal.example', 'extras' => ['Education', 'News'], 'language' => 'English', 'dr' => 40, 'da' => 32, 'spam' => 3, 'traffic' => 30300, 'keywords' => 3200, 'countries' => [['US', 70], ['BR', 11], ['IN', 7]], 'referring' => 980, 'price' => 129.90, 'credits' => 43],
            ['domain' => 'cosechadiaria.example', 'extras' => ['Education', 'Sports'], 'language' => 'Spanish', 'dr' => 35, 'da' => 49, 'spam' => 4, 'traffic' => 18900, 'keywords' => 1400, 'countries' => [['ES', 96], ['RO', 1], ['CH', 1]], 'referring' => 1275, 'price' => 220.90, 'credits' => 74],
            ['domain' => 'campoforte.example', 'extras' => [], 'language' => 'Portuguese', 'dr' => 43, 'da' => 42, 'spam' => 2, 'traffic' => 18000, 'keywords' => 5400, 'countries' => [['BR', 97], ['PT', 1], ['US', 1]], 'referring' => 1335, 'price' => 362.90, 'credits' => 121],
            ['domain' => 'agromercado.example', 'extras' => ['Business', 'Travel'], 'language' => 'Spanish', 'dr' => 39, 'da' => 48, 'spam' => 3, 'traffic' => 15900, 'keywords' => 5100, 'countries' => [['AR', 73], ['MX', 11], ['UY', 2]], 'referring' => 539, 'price' => 124.90, 'credits' => 42],
            ['domain' => 'terraviva.example', 'extras' => ['Energy', 'Environment'], 'language' => 'Portuguese', 'dr' => 36, 'da' => 62, 'spam' => 2, 'traffic' => 11800, 'keywords' => 37600, 'countries' => [['BR', 78], ['JP', 5], ['US', 4]], 'referring' => 80, 'price' => 376.90, 'credits' => 126],
            ['domain' => 'voedselvandaag.example', 'extras' => ['Food', 'Health'], 'language' => 'Dutch', 'dr' => 34, 'da' => 52, 'spam' => 2, 'traffic' => 8700, 'keywords' => 3900, 'countries' => [['NL', 93], ['US', 2], ['IT', 1]], 'referring' => 195, 'price' => 520.90, 'credits' => 174],
            ['domain' => 'shambanews.example', 'extras' => ['Finance', 'Business'], 'language' => 'English', 'dr' => 29, 'da' => 44, 'spam' => 5, 'traffic' => 8000, 'keywords' => 2700, 'countries' => [['KE', 71], ['US', 10], ['PK', 5]], 'referring' => 467, 'price' => 157.90, 'credits' => 53],
            ['domain' => 'soilandseed.example', 'extras' => ['Gardening', 'Outdoors'], 'language' => 'English', 'dr' => 31, 'da' => 28, 'spam' => 4, 'traffic' => 7600, 'keywords' => 734, 'countries' => [['US', 64], ['NP', 9], ['KE', 5]], 'referring' => 59, 'price' => 260.90, 'credits' => 87],
            ['domain' => 'mezogazdasag.example', 'extras' => ['Food'], 'language' => 'Hungarian', 'dr' => 26, 'da' => 30, 'spam' => 6, 'traffic' => 6400, 'keywords' => 347, 'countries' => [['HU', 58], ['RO', 33], ['BR', 4]], 'referring' => 89, 'price' => 227.90, 'credits' => 76],
            ['domain' => 'gadoemfoco.example', 'extras' => [], 'language' => 'Portuguese', 'dr' => 35, 'da' => 48, 'spam' => 2, 'traffic' => 5300, 'keywords' => 1000, 'countries' => [['BR', 97], ['CO', 2], ['UK', 1]], 'referring' => 69, 'price' => 2066.90, 'credits' => 689],
            ['domain' => 'taniharian.example', 'extras' => ['Family', 'Travel'], 'language' => 'Indonesian', 'dr' => 11, 'da' => 18, 'spam' => 9, 'traffic' => 4900, 'keywords' => 601, 'countries' => [['ID', 89], ['ES', 11]], 'referring' => 10, 'price' => 74.90, 'credits' => 25],
            ['domain' => 'agronegociohoje.example', 'extras' => [], 'language' => 'Portuguese', 'dr' => 43, 'da' => 51, 'spam' => 1, 'traffic' => 4300, 'keywords' => 16100, 'countries' => [['BR', 92], ['TW', 2], ['JP', 2]], 'referring' => 342, 'price' => 504.90, 'credits' => 168],
            ['domain' => 'streekboer.example', 'extras' => ['Culture', 'Sports'], 'language' => 'Dutch', 'dr' => 32, 'da' => 29, 'spam' => 3, 'traffic' => 4000, 'keywords' => 748, 'countries' => [['NL', 98], ['NG', 1], ['PL', 1]], 'referring' => 248, 'price' => 391.90, 'credits' => 131],
            ['domain' => 'veehouderij.example', 'extras' => [], 'language' => 'Dutch', 'dr' => 29, 'da' => 37, 'spam' => 2, 'traffic' => 3600, 'keywords' => 618, 'countries' => [['NL', 70], ['KW', 13], ['BE', 12]], 'referring' => 34, 'price' => 605.90, 'credits' => 202],
            ['domain' => 'fieldandfarm.example', 'extras' => ['News', 'Sports'], 'language' => 'English', 'dr' => 35, 'da' => 49, 'spam' => 2, 'traffic' => 3500, 'keywords' => 1600, 'countries' => [['IE', 55], ['UK', 24], ['US', 6]], 'referring' => 268, 'price' => 605.90, 'credits' => 202],
            ['domain' => 'groundtruthagri.example', 'extras' => ['Environment', 'Health'], 'language' => 'English', 'dr' => 32, 'da' => 67, 'spam' => 3, 'traffic' => 3300, 'keywords' => 750, 'countries' => [['IN', 78], ['UK', 11], ['US', 3]], 'referring' => 125, 'price' => 88.90, 'credits' => 30],
            ['domain' => 'outbackfarmer.example', 'extras' => ['Animals', 'Machinery'], 'language' => 'English', 'dr' => 36, 'da' => 61, 'spam' => 2, 'traffic' => 2900, 'keywords' => 684, 'countries' => [['AU', 67], ['US', 21], ['IN', 6]], 'referring' => 127, 'price' => 1186.90, 'credits' => 396],
            ['domain' => 'morningharvest.example', 'extras' => [], 'language' => 'English', 'dr' => 36, 'da' => 54, 'spam' => 1, 'traffic' => 2800, 'keywords' => 1400, 'countries' => [['US', 53], ['BD', 27], ['IN', 5]], 'referring' => 389, 'price' => 88.90, 'credits' => 30],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function financeRaw(): array
    {
        return [
            ['domain' => 'ledgerwire.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 58, 'da' => 51, 'spam' => 2, 'traffic' => 246000, 'keywords' => 31200, 'countries' => [['US', 61], ['UK', 14], ['CA', 8]], 'referring' => 2840, 'price' => 489.90, 'credits' => 163],
            ['domain' => 'capitalbrief.example', 'extras' => ['News'], 'language' => 'English', 'dr' => 54, 'da' => 48, 'spam' => 1, 'traffic' => 198400, 'keywords' => 22100, 'countries' => [['UK', 52], ['US', 21], ['IE', 7]], 'referring' => 1960, 'price' => 412.90, 'credits' => 138],
            ['domain' => 'investordaily.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 51, 'da' => 46, 'spam' => 2, 'traffic' => 154200, 'keywords' => 18400, 'countries' => [['US', 58], ['IN', 12], ['SG', 6]], 'referring' => 1710, 'price' => 368.90, 'credits' => 123],
            ['domain' => 'banknotejournal.example', 'extras' => [], 'language' => 'English', 'dr' => 47, 'da' => 43, 'spam' => 3, 'traffic' => 121800, 'keywords' => 14600, 'countries' => [['US', 49], ['CA', 16], ['AU', 9]], 'referring' => 1320, 'price' => 329.90, 'credits' => 110],
            ['domain' => 'wealthcircle.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 45, 'da' => 41, 'spam' => 2, 'traffic' => 98600, 'keywords' => 12800, 'countries' => [['US', 55], ['UK', 13], ['AE', 8]], 'referring' => 1180, 'price' => 294.90, 'credits' => 98],
            ['domain' => 'finanzheute.example', 'extras' => ['Business'], 'language' => 'German', 'dr' => 49, 'da' => 44, 'spam' => 1, 'traffic' => 74200, 'keywords' => 9800, 'countries' => [['DE', 78], ['AT', 11], ['CH', 6]], 'referring' => 1540, 'price' => 356.90, 'credits' => 119],
            ['domain' => 'creditcompass.example', 'extras' => [], 'language' => 'English', 'dr' => 42, 'da' => 38, 'spam' => 3, 'traffic' => 67300, 'keywords' => 9100, 'countries' => [['US', 64], ['UK', 11], ['IN', 7]], 'referring' => 860, 'price' => 248.90, 'credits' => 83],
            ['domain' => 'portfoliohour.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 40, 'da' => 37, 'spam' => 2, 'traffic' => 58900, 'keywords' => 7600, 'countries' => [['US', 51], ['CA', 14], ['UK', 10]], 'referring' => 790, 'price' => 226.90, 'credits' => 76],
            ['domain' => 'taxandtrade.example', 'extras' => ['Legal'], 'language' => 'English', 'dr' => 38, 'da' => 36, 'spam' => 2, 'traffic' => 51200, 'keywords' => 6800, 'countries' => [['US', 47], ['UK', 18], ['AU', 9]], 'referring' => 640, 'price' => 214.90, 'credits' => 71],
            ['domain' => 'fintechledger.example', 'extras' => ['Technology'], 'language' => 'English', 'dr' => 44, 'da' => 40, 'spam' => 2, 'traffic' => 86400, 'keywords' => 11200, 'countries' => [['US', 46], ['IN', 18], ['UK', 9]], 'referring' => 1020, 'price' => 278.90, 'credits' => 93],
            ['domain' => 'ahorrohoy.example', 'extras' => [], 'language' => 'Spanish', 'dr' => 36, 'da' => 39, 'spam' => 3, 'traffic' => 43800, 'keywords' => 5400, 'countries' => [['ES', 71], ['MX', 14], ['AR', 6]], 'referring' => 510, 'price' => 186.90, 'credits' => 62],
            ['domain' => 'equitywatch.example', 'extras' => ['News'], 'language' => 'English', 'dr' => 41, 'da' => 35, 'spam' => 2, 'traffic' => 47600, 'keywords' => 6200, 'countries' => [['US', 53], ['UK', 12], ['HK', 7]], 'referring' => 720, 'price' => 238.90, 'credits' => 79],
            ['domain' => 'cashflowweekly.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 35, 'da' => 33, 'spam' => 3, 'traffic' => 36400, 'keywords' => 4100, 'countries' => [['US', 59], ['CA', 12], ['UK', 8]], 'referring' => 430, 'price' => 164.90, 'credits' => 55],
            ['domain' => 'bondandbill.example', 'extras' => [], 'language' => 'English', 'dr' => 33, 'da' => 31, 'spam' => 4, 'traffic' => 29800, 'keywords' => 3600, 'countries' => [['UK', 44], ['US', 27], ['IE', 8]], 'referring' => 380, 'price' => 152.90, 'credits' => 51],
            ['domain' => 'moneymapdaily.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 32, 'da' => 30, 'spam' => 3, 'traffic' => 27100, 'keywords' => 3300, 'countries' => [['US', 62], ['IN', 10], ['PH', 6]], 'referring' => 310, 'price' => 139.90, 'credits' => 47],
            ['domain' => 'tresorjournal.example', 'extras' => [], 'language' => 'French', 'dr' => 37, 'da' => 34, 'spam' => 2, 'traffic' => 32500, 'keywords' => 4700, 'countries' => [['FR', 74], ['BE', 12], ['CA', 6]], 'referring' => 560, 'price' => 198.90, 'credits' => 66],
            ['domain' => 'rateandreturn.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 30, 'da' => 28, 'spam' => 4, 'traffic' => 21400, 'keywords' => 2800, 'countries' => [['US', 57], ['UK', 13], ['AU', 8]], 'referring' => 260, 'price' => 128.90, 'credits' => 43],
            ['domain' => 'fundfolio.example', 'extras' => [], 'language' => 'English', 'dr' => 29, 'da' => 27, 'spam' => 3, 'traffic' => 18600, 'keywords' => 2400, 'countries' => [['US', 54], ['CA', 15], ['UK', 9]], 'referring' => 220, 'price' => 118.90, 'credits' => 40],
            ['domain' => 'yieldreport.example', 'extras' => ['News'], 'language' => 'English', 'dr' => 28, 'da' => 26, 'spam' => 4, 'traffic' => 15200, 'keywords' => 1900, 'countries' => [['US', 48], ['UK', 16], ['SG', 9]], 'referring' => 190, 'price' => 109.90, 'credits' => 37],
            ['domain' => 'savingsdesk.example', 'extras' => [], 'language' => 'English', 'dr' => 26, 'da' => 24, 'spam' => 5, 'traffic' => 12800, 'keywords' => 1600, 'countries' => [['US', 66], ['CA', 11], ['UK', 7]], 'referring' => 150, 'price' => 96.90, 'credits' => 32],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function businessRaw(): array
    {
        return [
            ['domain' => 'founderdesk.example', 'extras' => ['Technology'], 'language' => 'English', 'dr' => 56, 'da' => 49, 'spam' => 2, 'traffic' => 221000, 'keywords' => 27400, 'countries' => [['US', 57], ['UK', 13], ['IN', 9]], 'referring' => 2460, 'price' => 454.90, 'credits' => 152],
            ['domain' => 'opsjournal.example', 'extras' => [], 'language' => 'English', 'dr' => 52, 'da' => 47, 'spam' => 1, 'traffic' => 176500, 'keywords' => 19800, 'countries' => [['US', 54], ['CA', 14], ['UK', 10]], 'referring' => 1880, 'price' => 398.90, 'credits' => 133],
            ['domain' => 'startupbrief.example', 'extras' => ['Technology'], 'language' => 'English', 'dr' => 50, 'da' => 45, 'spam' => 2, 'traffic' => 148200, 'keywords' => 17200, 'countries' => [['US', 49], ['IN', 16], ['UK', 8]], 'referring' => 1640, 'price' => 362.90, 'credits' => 121],
            ['domain' => 'boardroomnotes.example', 'extras' => ['Finance'], 'language' => 'English', 'dr' => 48, 'da' => 44, 'spam' => 2, 'traffic' => 119400, 'keywords' => 14100, 'countries' => [['UK', 46], ['US', 28], ['IE', 7]], 'referring' => 1410, 'price' => 334.90, 'credits' => 112],
            ['domain' => 'growthoperator.example', 'extras' => ['E-commerce'], 'language' => 'English', 'dr' => 46, 'da' => 42, 'spam' => 2, 'traffic' => 102800, 'keywords' => 12600, 'countries' => [['US', 52], ['UK', 12], ['AU', 8]], 'referring' => 1260, 'price' => 308.90, 'credits' => 103],
            ['domain' => 'wirtschaftplus.example', 'extras' => ['Finance'], 'language' => 'German', 'dr' => 47, 'da' => 43, 'spam' => 1, 'traffic' => 81200, 'keywords' => 10400, 'countries' => [['DE', 76], ['AT', 12], ['CH', 7]], 'referring' => 1490, 'price' => 348.90, 'credits' => 116],
            ['domain' => 'smeweekly.example', 'extras' => [], 'language' => 'English', 'dr' => 41, 'da' => 38, 'spam' => 3, 'traffic' => 69400, 'keywords' => 8700, 'countries' => [['UK', 51], ['US', 19], ['AU', 8]], 'referring' => 880, 'price' => 246.90, 'credits' => 82],
            ['domain' => 'leadershipledger.example', 'extras' => ['Education'], 'language' => 'English', 'dr' => 39, 'da' => 36, 'spam' => 2, 'traffic' => 57800, 'keywords' => 7300, 'countries' => [['US', 55], ['CA', 13], ['UK', 9]], 'referring' => 740, 'price' => 222.90, 'credits' => 74],
            ['domain' => 'vendorpulse.example', 'extras' => [], 'language' => 'English', 'dr' => 37, 'da' => 34, 'spam' => 3, 'traffic' => 49600, 'keywords' => 6100, 'countries' => [['US', 48], ['IN', 17], ['UK', 9]], 'referring' => 610, 'price' => 198.90, 'credits' => 66],
            ['domain' => 'workplacewire.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 36, 'da' => 33, 'spam' => 3, 'traffic' => 45200, 'keywords' => 5600, 'countries' => [['US', 58], ['UK', 12], ['CA', 8]], 'referring' => 540, 'price' => 184.90, 'credits' => 62],
            ['domain' => 'negocioshoy.example', 'extras' => [], 'language' => 'Spanish', 'dr' => 38, 'da' => 40, 'spam' => 2, 'traffic' => 52100, 'keywords' => 6800, 'countries' => [['ES', 68], ['MX', 16], ['CO', 6]], 'referring' => 690, 'price' => 206.90, 'credits' => 69],
            ['domain' => 'scaleandship.example', 'extras' => ['E-commerce'], 'language' => 'English', 'dr' => 34, 'da' => 32, 'spam' => 3, 'traffic' => 38700, 'keywords' => 4900, 'countries' => [['US', 53], ['UK', 14], ['AU', 8]], 'referring' => 470, 'price' => 172.90, 'credits' => 58],
            ['domain' => 'b2bbriefing.example', 'extras' => [], 'language' => 'English', 'dr' => 33, 'da' => 31, 'spam' => 3, 'traffic' => 34100, 'keywords' => 4200, 'countries' => [['US', 50], ['UK', 16], ['DE', 8]], 'referring' => 410, 'price' => 158.90, 'credits' => 53],
            ['domain' => 'operatornotes.example', 'extras' => ['Finance'], 'language' => 'English', 'dr' => 32, 'da' => 30, 'spam' => 4, 'traffic' => 30600, 'keywords' => 3800, 'countries' => [['US', 61], ['CA', 11], ['UK', 8]], 'referring' => 360, 'price' => 146.90, 'credits' => 49],
            ['domain' => 'companycompass.example', 'extras' => [], 'language' => 'English', 'dr' => 31, 'da' => 29, 'spam' => 3, 'traffic' => 27400, 'keywords' => 3400, 'countries' => [['UK', 43], ['US', 29], ['IE', 8]], 'referring' => 320, 'price' => 136.90, 'credits' => 46],
            ['domain' => 'affaireshebdo.example', 'extras' => ['Finance'], 'language' => 'French', 'dr' => 35, 'da' => 33, 'spam' => 2, 'traffic' => 31800, 'keywords' => 4500, 'countries' => [['FR', 73], ['BE', 11], ['CH', 6]], 'referring' => 520, 'price' => 188.90, 'credits' => 63],
            ['domain' => 'executivedesk.example', 'extras' => [], 'language' => 'English', 'dr' => 29, 'da' => 27, 'spam' => 4, 'traffic' => 22800, 'keywords' => 2700, 'countries' => [['US', 56], ['UK', 13], ['AE', 7]], 'referring' => 250, 'price' => 124.90, 'credits' => 42],
            ['domain' => 'marketentry.example', 'extras' => ['Travel'], 'language' => 'English', 'dr' => 28, 'da' => 26, 'spam' => 4, 'traffic' => 19600, 'keywords' => 2300, 'countries' => [['US', 47], ['SG', 14], ['UK', 11]], 'referring' => 210, 'price' => 114.90, 'credits' => 38],
            ['domain' => 'revenuejournal.example', 'extras' => ['Finance'], 'language' => 'English', 'dr' => 27, 'da' => 25, 'spam' => 4, 'traffic' => 16800, 'keywords' => 2000, 'countries' => [['US', 59], ['CA', 12], ['UK', 8]], 'referring' => 180, 'price' => 104.90, 'credits' => 35],
            ['domain' => 'strategyhour.example', 'extras' => [], 'language' => 'English', 'dr' => 25, 'da' => 23, 'spam' => 5, 'traffic' => 13400, 'keywords' => 1700, 'countries' => [['US', 63], ['UK', 10], ['IN', 7]], 'referring' => 140, 'price' => 92.90, 'credits' => 31],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function ecommerceRaw(): array
    {
        return [
            ['domain' => 'cartandcheckout.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 55, 'da' => 48, 'spam' => 2, 'traffic' => 208000, 'keywords' => 25600, 'countries' => [['US', 56], ['UK', 14], ['CA', 9]], 'referring' => 2320, 'price' => 438.90, 'credits' => 146],
            ['domain' => 'storefrontweekly.example', 'extras' => ['Technology'], 'language' => 'English', 'dr' => 51, 'da' => 46, 'spam' => 1, 'traffic' => 169400, 'keywords' => 19100, 'countries' => [['US', 53], ['UK', 13], ['AU', 8]], 'referring' => 1790, 'price' => 386.90, 'credits' => 129],
            ['domain' => 'merchantledger.example', 'extras' => ['Finance'], 'language' => 'English', 'dr' => 49, 'da' => 44, 'spam' => 2, 'traffic' => 141600, 'keywords' => 16400, 'countries' => [['US', 51], ['IN', 15], ['UK', 9]], 'referring' => 1580, 'price' => 354.90, 'credits' => 118],
            ['domain' => 'shopstacknews.example', 'extras' => ['Technology'], 'language' => 'English', 'dr' => 47, 'da' => 43, 'spam' => 2, 'traffic' => 116200, 'keywords' => 13800, 'countries' => [['US', 48], ['UK', 16], ['DE', 8]], 'referring' => 1360, 'price' => 322.90, 'credits' => 108],
            ['domain' => 'retailpulse.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 45, 'da' => 41, 'spam' => 2, 'traffic' => 99400, 'keywords' => 12100, 'countries' => [['UK', 44], ['US', 31], ['IE', 7]], 'referring' => 1210, 'price' => 296.90, 'credits' => 99],
            ['domain' => 'handelheute.example', 'extras' => ['Business'], 'language' => 'German', 'dr' => 46, 'da' => 42, 'spam' => 1, 'traffic' => 76800, 'keywords' => 9900, 'countries' => [['DE', 77], ['AT', 11], ['CH', 6]], 'referring' => 1470, 'price' => 342.90, 'credits' => 114],
            ['domain' => 'conversiondesk.example', 'extras' => [], 'language' => 'English', 'dr' => 40, 'da' => 37, 'spam' => 3, 'traffic' => 65200, 'keywords' => 8400, 'countries' => [['US', 60], ['UK', 12], ['CA', 8]], 'referring' => 840, 'price' => 242.90, 'credits' => 81],
            ['domain' => 'marketplacebrief.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 38, 'da' => 35, 'spam' => 2, 'traffic' => 54600, 'keywords' => 7100, 'countries' => [['US', 49], ['IN', 18], ['UK', 9]], 'referring' => 710, 'price' => 218.90, 'credits' => 73],
            ['domain' => 'fulfillmenthour.example', 'extras' => [], 'language' => 'English', 'dr' => 36, 'da' => 34, 'spam' => 3, 'traffic' => 47800, 'keywords' => 5900, 'countries' => [['US', 55], ['CA', 13], ['UK', 9]], 'referring' => 590, 'price' => 194.90, 'credits' => 65],
            ['domain' => 'productpagedaily.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 35, 'da' => 32, 'spam' => 3, 'traffic' => 42900, 'keywords' => 5300, 'countries' => [['US', 57], ['UK', 12], ['AU', 8]], 'referring' => 510, 'price' => 178.90, 'credits' => 60],
            ['domain' => 'tiendadigital.example', 'extras' => [], 'language' => 'Spanish', 'dr' => 37, 'da' => 39, 'spam' => 2, 'traffic' => 50300, 'keywords' => 6400, 'countries' => [['ES', 69], ['MX', 15], ['AR', 6]], 'referring' => 660, 'price' => 202.90, 'credits' => 68],
            ['domain' => 'dtcjournal.example', 'extras' => ['Fashion & Beauty'], 'language' => 'English', 'dr' => 34, 'da' => 31, 'spam' => 3, 'traffic' => 37200, 'keywords' => 4600, 'countries' => [['US', 54], ['UK', 14], ['CA', 9]], 'referring' => 450, 'price' => 166.90, 'credits' => 56],
            ['domain' => 'sellerops.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 32, 'da' => 30, 'spam' => 3, 'traffic' => 32800, 'keywords' => 4000, 'countries' => [['US', 52], ['IN', 16], ['UK', 8]], 'referring' => 390, 'price' => 154.90, 'credits' => 52],
            ['domain' => 'catalogweekly.example', 'extras' => [], 'language' => 'English', 'dr' => 31, 'da' => 29, 'spam' => 4, 'traffic' => 29100, 'keywords' => 3500, 'countries' => [['US', 58], ['UK', 13], ['AU', 7]], 'referring' => 340, 'price' => 142.90, 'credits' => 47],
            ['domain' => 'basketandbuy.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 30, 'da' => 28, 'spam' => 3, 'traffic' => 25600, 'keywords' => 3100, 'countries' => [['UK', 42], ['US', 30], ['IE', 8]], 'referring' => 300, 'price' => 132.90, 'credits' => 44],
            ['domain' => 'boutiquenews.example', 'extras' => ['Fashion & Beauty'], 'language' => 'French', 'dr' => 34, 'da' => 32, 'spam' => 2, 'traffic' => 30100, 'keywords' => 4300, 'countries' => [['FR', 72], ['BE', 12], ['CA', 6]], 'referring' => 500, 'price' => 182.90, 'credits' => 61],
            ['domain' => 'inventorywire.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 28, 'da' => 26, 'spam' => 4, 'traffic' => 21400, 'keywords' => 2600, 'countries' => [['US', 55], ['CA', 12], ['UK', 9]], 'referring' => 240, 'price' => 122.90, 'credits' => 41],
            ['domain' => 'shopperreport.example', 'extras' => [], 'language' => 'English', 'dr' => 27, 'da' => 25, 'spam' => 4, 'traffic' => 18200, 'keywords' => 2200, 'countries' => [['US', 61], ['UK', 11], ['AU', 7]], 'referring' => 200, 'price' => 112.90, 'credits' => 38],
            ['domain' => 'listinglab.example', 'extras' => ['Technology'], 'language' => 'English', 'dr' => 26, 'da' => 24, 'spam' => 4, 'traffic' => 15400, 'keywords' => 1800, 'countries' => [['US', 50], ['IN', 17], ['UK', 9]], 'referring' => 170, 'price' => 102.90, 'credits' => 34],
            ['domain' => 'storegrowth.example', 'extras' => ['Business'], 'language' => 'English', 'dr' => 24, 'da' => 22, 'spam' => 5, 'traffic' => 12600, 'keywords' => 1500, 'countries' => [['US', 64], ['CA', 10], ['UK', 7]], 'referring' => 130, 'price' => 89.90, 'credits' => 30],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function fashionRaw(): array
    {
        return [
            ['domain' => 'lookbookdaily.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 53, 'da' => 47, 'spam' => 2, 'traffic' => 192000, 'keywords' => 23800, 'countries' => [['US', 52], ['UK', 16], ['FR', 8]], 'referring' => 2140, 'price' => 416.90, 'credits' => 139],
            ['domain' => 'styleatelier.example', 'extras' => ['E-commerce'], 'language' => 'English', 'dr' => 50, 'da' => 45, 'spam' => 1, 'traffic' => 158600, 'keywords' => 18600, 'countries' => [['US', 49], ['UK', 15], ['IT', 8]], 'referring' => 1760, 'price' => 374.90, 'credits' => 125],
            ['domain' => 'runwayreport.example', 'extras' => ['News'], 'language' => 'English', 'dr' => 48, 'da' => 43, 'spam' => 2, 'traffic' => 134200, 'keywords' => 15900, 'countries' => [['US', 46], ['UK', 18], ['FR', 9]], 'referring' => 1520, 'price' => 346.90, 'credits' => 115],
            ['domain' => 'beautycounter.example', 'extras' => ['Health'], 'language' => 'English', 'dr' => 46, 'da' => 42, 'spam' => 2, 'traffic' => 111800, 'keywords' => 13400, 'countries' => [['US', 55], ['UK', 13], ['CA', 8]], 'referring' => 1290, 'price' => 314.90, 'credits' => 105],
            ['domain' => 'wardrobeweekly.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 44, 'da' => 40, 'spam' => 2, 'traffic' => 96400, 'keywords' => 11800, 'countries' => [['UK', 47], ['US', 26], ['IE', 7]], 'referring' => 1140, 'price' => 288.90, 'credits' => 96],
            ['domain' => 'modestil.example', 'extras' => [], 'language' => 'German', 'dr' => 45, 'da' => 41, 'spam' => 1, 'traffic' => 72600, 'keywords' => 9400, 'countries' => [['DE', 75], ['AT', 12], ['CH', 6]], 'referring' => 1380, 'price' => 332.90, 'credits' => 111],
            ['domain' => 'glowandgloss.example', 'extras' => ['Health'], 'language' => 'English', 'dr' => 39, 'da' => 36, 'spam' => 3, 'traffic' => 63800, 'keywords' => 8100, 'countries' => [['US', 58], ['UK', 12], ['AU', 8]], 'referring' => 810, 'price' => 236.90, 'credits' => 79],
            ['domain' => 'apparelbrief.example', 'extras' => ['E-commerce'], 'language' => 'English', 'dr' => 37, 'da' => 34, 'spam' => 2, 'traffic' => 53200, 'keywords' => 6900, 'countries' => [['US', 51], ['UK', 14], ['IN', 9]], 'referring' => 680, 'price' => 212.90, 'credits' => 71],
            ['domain' => 'couturenotes.example', 'extras' => [], 'language' => 'English', 'dr' => 36, 'da' => 33, 'spam' => 3, 'traffic' => 46700, 'keywords' => 5700, 'countries' => [['FR', 38], ['US', 29], ['UK', 14]], 'referring' => 570, 'price' => 192.90, 'credits' => 64],
            ['domain' => 'skincarehour.example', 'extras' => ['Health'], 'language' => 'English', 'dr' => 35, 'da' => 32, 'spam' => 3, 'traffic' => 41800, 'keywords' => 5100, 'countries' => [['US', 56], ['UK', 13], ['CA', 8]], 'referring' => 490, 'price' => 176.90, 'credits' => 59],
            ['domain' => 'modaybelleza.example', 'extras' => [], 'language' => 'Spanish', 'dr' => 36, 'da' => 38, 'spam' => 2, 'traffic' => 48900, 'keywords' => 6200, 'countries' => [['ES', 67], ['MX', 16], ['AR', 6]], 'referring' => 640, 'price' => 198.90, 'credits' => 66],
            ['domain' => 'trendfolio.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 33, 'da' => 31, 'spam' => 3, 'traffic' => 36100, 'keywords' => 4400, 'countries' => [['US', 53], ['UK', 15], ['AU', 8]], 'referring' => 430, 'price' => 162.90, 'credits' => 54],
            ['domain' => 'makeupdesk.example', 'extras' => [], 'language' => 'English', 'dr' => 32, 'da' => 30, 'spam' => 3, 'traffic' => 31900, 'keywords' => 3900, 'countries' => [['US', 59], ['UK', 12], ['IN', 8]], 'referring' => 370, 'price' => 148.90, 'credits' => 49],
            ['domain' => 'fabricandfit.example', 'extras' => ['E-commerce'], 'language' => 'English', 'dr' => 31, 'da' => 29, 'spam' => 4, 'traffic' => 28400, 'keywords' => 3400, 'countries' => [['US', 50], ['UK', 16], ['IT', 8]], 'referring' => 330, 'price' => 138.90, 'credits' => 46],
            ['domain' => 'vanityjournal.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 30, 'da' => 28, 'spam' => 3, 'traffic' => 24900, 'keywords' => 3000, 'countries' => [['US', 57], ['CA', 12], ['UK', 9]], 'referring' => 290, 'price' => 128.90, 'credits' => 43],
            ['domain' => 'beautehebdo.example', 'extras' => [], 'language' => 'French', 'dr' => 34, 'da' => 32, 'spam' => 2, 'traffic' => 29600, 'keywords' => 4200, 'countries' => [['FR', 74], ['BE', 11], ['CA', 6]], 'referring' => 480, 'price' => 178.90, 'credits' => 60],
            ['domain' => 'streetstylewire.example', 'extras' => ['Lifestyle'], 'language' => 'English', 'dr' => 28, 'da' => 26, 'spam' => 4, 'traffic' => 20800, 'keywords' => 2500, 'countries' => [['US', 54], ['UK', 14], ['JP', 7]], 'referring' => 230, 'price' => 118.90, 'credits' => 40],
            ['domain' => 'salonreport.example', 'extras' => ['Health'], 'language' => 'English', 'dr' => 27, 'da' => 25, 'spam' => 4, 'traffic' => 17600, 'keywords' => 2100, 'countries' => [['US', 60], ['UK', 11], ['AU', 7]], 'referring' => 190, 'price' => 108.90, 'credits' => 36],
            ['domain' => 'accessoryedit.example', 'extras' => ['E-commerce'], 'language' => 'English', 'dr' => 26, 'da' => 24, 'spam' => 4, 'traffic' => 14900, 'keywords' => 1800, 'countries' => [['US', 52], ['UK', 15], ['IT', 8]], 'referring' => 160, 'price' => 98.90, 'credits' => 33],
            ['domain' => 'closetcompass.example', 'extras' => [], 'language' => 'English', 'dr' => 24, 'da' => 22, 'spam' => 5, 'traffic' => 12100, 'keywords' => 1400, 'countries' => [['US', 63], ['CA', 11], ['UK', 7]], 'referring' => 120, 'price' => 86.90, 'credits' => 29],
        ];
    }
}
