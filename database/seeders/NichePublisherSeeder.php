<?php

namespace Database\Seeders;

use App\Models\Niche;
use App\Models\Service;
use App\Models\Website;
use App\Support\NichePublisherPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class NichePublisherSeeder extends Seeder
{
    /**
     * Seed the niche publisher catalogue from the committed domain list.
     */
    public function run(): void
    {
        $path = database_path('data/niche-publishers.tsv');

        if (! is_file($path)) {
            throw new RuntimeException('The niche publisher list is missing.');
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('The niche publisher list could not be read.');
        }

        try {
            $header = fgetcsv($handle, 0, "\t");

            if (! is_array($header) || $header === []) {
                throw new RuntimeException('The niche publisher list is missing its niche headings.');
            }

            $niches = array_map(fn (mixed $name): string => trim((string) $name), $header);
            $creditCost = $this->defaultCreditCost();

            DB::transaction(function () use ($handle, $niches, $creditCost): void {
                $nicheIds = $this->nicheIds($niches);
                $seen = [];

                while (($cells = fgetcsv($handle, 0, "\t")) !== false) {
                    foreach ($niches as $index => $nicheName) {
                        $url = trim((string) ($cells[$index] ?? ''));

                        if ($url === '') {
                            continue;
                        }

                        $parsed = $this->parsePublisher($url);

                        if ($parsed === null || isset($seen[$parsed['domain']])) {
                            continue;
                        }

                        $seen[$parsed['domain']] = true;
                        $this->storePublisher($parsed, $nicheName, $nicheIds[$nicheName], $creditCost);
                    }
                }
            });
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  list<string>  $niches
     * @return array<string, int>
     */
    private function nicheIds(array $niches): array
    {
        $ids = [];

        foreach ($niches as $name) {
            if ($name === '') {
                continue;
            }

            $niche = Niche::query()->firstOrCreate(
                ['niche_name' => $name],
                ['description' => $this->nicheDescription($name)],
            );
            $ids[$name] = $niche->id;
        }

        return $ids;
    }

    /**
     * @param  array{domain: string, url: string, website_name: string}  $parsed
     */
    private function storePublisher(array $parsed, string $nicheName, int $nicheId, int $creditCost): void
    {
        $website = Website::query()->firstOrNew(['domain' => $parsed['domain']]);
        $price = NichePublisherPrice::forDomain($parsed['domain']);

        if (! $website->exists) {
            $website->fill([
                'website_name' => $parsed['website_name'],
                'url' => $parsed['url'],
                'niche' => $nicheName,
                'domain_rating' => 0,
                'domain_authority' => 0,
                'trust_flow' => 0,
                'page_authority' => 0,
                'monthly_traffic' => 0,
                'spam_score' => 0,
                'backlinks' => 0,
                'referring_domains' => 0,
                'price' => $price,
                'credit_cost' => $creditCost,
                'status' => 'active',
            ]);
            $website->save();

            $website->seoMetric()->updateOrCreate(
                ['website_id' => $website->id],
                [
                    'DR' => 0,
                    'DA' => 0,
                    'TF' => 0,
                    'CF' => 0,
                    'traffic' => 0,
                    'spam_score' => 0,
                    'backlinks' => 0,
                ],
            );
        } else {
            $website->fill([
                'url' => $website->url ?: $parsed['url'],
                'niche' => $nicheName,
                'price' => $price,
                'status' => 'active',
            ]);
            $website->save();
        }

        $website->niches()->syncWithoutDetaching([$nicheId]);
    }

    /**
     * @return array{domain: string, url: string, website_name: string}|null
     */
    private function parsePublisher(string $url): ?array
    {
        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $domain = Str::of($host)->lower()->replaceStart('www.', '')->toString();
        $label = Str::before($domain, '.');

        return [
            'domain' => $domain,
            'url' => $url,
            'website_name' => Str::of($label)->replace(['-', '_'], ' ')->title()->toString(),
        ];
    }

    private function defaultCreditCost(): int
    {
        $guestPost = Service::query()->where('service_name', 'Guest Post')->first();

        return is_numeric($guestPost?->credit_cost) ? (int) $guestPost->credit_cost : 12;
    }

    private function nicheDescription(string $name): ?string
    {
        return match ($name) {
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
            'Health, Fitness & Wellness Technology' => 'Care, fitness, and wellness products and platforms.',
            default => null,
        };
    }
}
