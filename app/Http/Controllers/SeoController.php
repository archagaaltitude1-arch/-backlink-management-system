<?php

namespace App\Http\Controllers;

use App\Services\Customer\NicheListingService;
use App\Support\FaqContent;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

class SeoController extends Controller
{
    /**
     * Generate a dynamic XML sitemap covering core pages, services, packages, and niches.
     */
    public function sitemap(NicheListingService $listings): Response
    {
        $lastmod = now()->toDateString();

        /** @var list<array{path: string, changefreq: string, priority: string}> $entries */
        $entries = [
            ['path' => '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['path' => '/services', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['path' => '/packages', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['path' => '/publishers', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['path' => '/niches', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['path' => '/tools', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['path' => '/faq', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['path' => '/contact', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['path' => '/privacy-policy', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['path' => '/terms-and-conditions', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['path' => '/return-refund-policy', 'changefreq' => 'yearly', 'priority' => '0.3'],
        ];

        foreach (config('backlink_services.menu', []) as $service) {
            $slug = (string) ($service['slug'] ?? '');

            if ($slug !== '') {
                $entries[] = [
                    'path' => '/services/'.$slug,
                    'changefreq' => 'weekly',
                    'priority' => '0.85',
                ];
            }
        }

        foreach (['display-starter', 'display-growth', 'display-professional', 'display-enterprise'] as $packageSlug) {
            $entries[] = [
                'path' => '/packages/'.$packageSlug,
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        try {
            foreach ($listings->catalog() as $nicheName) {
                $nicheSlug = Str::slug((string) $nicheName);

                if ($nicheSlug !== '') {
                    $entries[] = [
                        'path' => '/niches/'.$nicheSlug,
                        'changefreq' => 'weekly',
                        'priority' => '0.75',
                    ];
                }
            }
        } catch (Throwable) {
            // Skip dynamic niche entries when the database is unavailable.
        }

        $urls = collect($entries)
            ->unique('path')
            ->map(function (array $entry) use ($lastmod): string {
                return '<url>'
                    .'<loc>'.e(url($entry['path'])).'</loc>'
                    .'<lastmod>'.$lastmod.'</lastmod>'
                    .'<changefreq>'.$entry['changefreq'].'</changefreq>'
                    .'<priority>'.$entry['priority'].'</priority>'
                    .'</url>';
            })
            ->implode('');

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$urls
            .'</urlset>';

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    /**
     * Serve a machine-readable llms.txt summary for AI answer engines and crawlers.
     */
    public function llms(): Response
    {
        $lines = [
            '# LinksBee',
            '',
            '> LinksBee is an online backlink marketplace that helps businesses, agencies, and SEO professionals discover and purchase verified backlink placements on real publisher websites.',
            '',
            '## Core Services',
        ];

        foreach (config('backlink_services.menu', []) as $service) {
            $name = (string) ($service['name'] ?? '');
            $slug = (string) ($service['slug'] ?? '');
            $line = (string) ($service['line'] ?? '');

            if ($name !== '' && $slug !== '') {
                $lines[] = '- ['.$name.']('.url('/services/'.$slug).')'.($line !== '' ? ': '.$line : '');
            }
        }

        $lines = array_merge($lines, [
            '',
            '## Key Pages',
            '- [Publisher Websites Directory]('.url('/publishers').'): Filter vetted publisher websites by DA, DR, organic traffic, niche, country, and price.',
            '- [Backlink Packages]('.url('/packages').'): Scalable campaign packages with transparent pricing and live link reports.',
            '- [Niches Directory]('.url('/niches').'): Explore publisher categories across Technology, Finance, Health, Travel, Business, and more.',
            '- [FAQ]('.url('/faq').'): Common questions about backlinks, services, ordering, and SEO.',
            '- [Contact]('.url('/contact').'): Reach the LinksBee team for support or custom campaigns.',
            '- [Sitemap]('.url('/sitemap.xml').'): Full XML sitemap of public LinksBee pages.',
            '',
            '## Frequently Asked Questions',
        ]);

        foreach (FaqContent::items() as $faq) {
            $lines[] = '';
            $lines[] = '### '.$faq['question'];
            $lines[] = $faq['answer'];
        }

        $lines[] = '';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
