<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Generates server-side SEO, AEO, and GEO metadata (meta tags, canonical URLs,
 * Open Graph, Twitter Cards, and JSON-LD structured data) for public SPA routes.
 */
class SeoMetadata
{
    private const INDEX_ROBOTS = 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    private const NOINDEX_ROBOTS = 'noindex, nofollow';

    /**
     * Build metadata and structured data for the given request path.
     *
     * @return array{
     *     title: string,
     *     description: string,
     *     canonical: string,
     *     robots: string,
     *     og_type: string,
     *     og_image: string,
     *     schemas: list<array<string, mixed>>
     * }
     */
    public static function forPath(string $path): array
    {
        $normalized = trim($path, '/');
        $isHome = $normalized === '' || $normalized === 'home';
        $canonical = $isHome ? url('/') : url('/'.$normalized);
        $ogImage = asset('images/brand/linksbee-logo.png');

        if (self::isNoindex($normalized)) {
            return [
                'title' => self::noindexTitle($normalized),
                'description' => 'Access your LinksBee account, cart, and order workspace.',
                'canonical' => $canonical,
                'robots' => self::NOINDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => [],
            ];
        }

        $organization = self::organizationSchema($ogImage);
        $schemas = [$organization];

        if ($isHome) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'LinksBee',
                'url' => url('/'),
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => url('/publishers').'?search={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ];
            $schemas[] = FaqContent::schema();

            return [
                'title' => 'LinksBee · Trusted Backlink Marketplace for Guest Posts, Contextual & Text Links',
                'description' => 'Buy verified backlink placements from real publisher websites. Browse guest posts, contextual links, niche edits, and text links with live URL verification and transparent metrics.',
                'canonical' => url('/'),
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        if ($normalized === 'faq') {
            $schemas[] = FaqContent::schema();
            $schemas[] = self::breadcrumbSchema([
                ['name' => 'Home', 'url' => url('/')],
                ['name' => 'FAQ', 'url' => $canonical],
            ]);

            return [
                'title' => FaqContent::TITLE,
                'description' => FaqContent::DESCRIPTION,
                'canonical' => $canonical,
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        if ($normalized === 'services') {
            $schemas[] = self::breadcrumbSchema([
                ['name' => 'Home', 'url' => url('/')],
                ['name' => 'Services', 'url' => $canonical],
            ]);

            return [
                'title' => 'Backlink Services · LinksBee',
                'description' => 'Explore LinksBee backlink services including Guest Posts, Contextual Links, Niche Edits, and Text Links on vetted publisher websites.',
                'canonical' => $canonical,
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        if (str_starts_with($normalized, 'services/')) {
            $slug = Str::after($normalized, 'services/');
            $service = config('backlink_services.'.$slug, []);
            $menuItem = collect(config('backlink_services.menu', []))->firstWhere('slug', $slug);
            $serviceName = (string) ($menuItem['name'] ?? $service['title'] ?? Str::headline($slug));
            $description = (string) ($service['lead'] ?? $service['summary'] ?? $menuItem['line'] ?? "Order high-quality {$serviceName} placements from vetted publisher websites on LinksBee.");

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                'name' => $serviceName,
                'serviceType' => $serviceName,
                'description' => $description,
                'url' => $canonical,
                'areaServed' => 'Worldwide',
                'provider' => [
                    '@type' => 'Organization',
                    'name' => 'LinksBee',
                    'url' => url('/'),
                ],
            ];
            $schemas[] = self::breadcrumbSchema([
                ['name' => 'Home', 'url' => url('/')],
                ['name' => 'Services', 'url' => url('/services')],
                ['name' => $serviceName, 'url' => $canonical],
            ]);

            return [
                'title' => "{$serviceName} · LinksBee",
                'description' => $description,
                'canonical' => $canonical,
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        if ($normalized === 'packages' || str_starts_with($normalized, 'packages/')) {
            $isDetail = str_starts_with($normalized, 'packages/');
            $slug = $isDetail ? Str::after($normalized, 'packages/') : '';
            $packageName = $isDetail ? Str::headline(str_replace('display-', '', $slug)).' Package' : 'Backlink Packages';
            $crumbs = [
                ['name' => 'Home', 'url' => url('/')],
                ['name' => 'Packages', 'url' => url('/packages')],
            ];

            if ($isDetail) {
                $crumbs[] = ['name' => $packageName, 'url' => $canonical];
            }

            $schemas[] = self::breadcrumbSchema($crumbs);

            return [
                'title' => "{$packageName} · LinksBee",
                'description' => 'Choose scalable backlink packages with transparent pricing, real publisher websites, and live link verification reports.',
                'canonical' => $canonical,
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        if ($normalized === 'publishers' || $normalized === 'sites' || str_starts_with($normalized, 'sites/')) {
            $schemas[] = self::breadcrumbSchema([
                ['name' => 'Home', 'url' => url('/')],
                ['name' => 'Publishers', 'url' => $canonical],
            ]);

            return [
                'title' => 'Publisher Websites Directory · LinksBee',
                'description' => 'Filter vetted publisher websites by DA, DR, organic traffic, niche, country, and price. Find authoritative backlink placements for your SEO campaigns.',
                'canonical' => $canonical,
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        if ($normalized === 'niches' || str_starts_with($normalized, 'niches/')) {
            $isDetail = str_starts_with($normalized, 'niches/');
            $nicheName = $isDetail ? Str::headline(Str::after($normalized, 'niches/')) : 'Niches';
            $crumbs = [
                ['name' => 'Home', 'url' => url('/')],
                ['name' => 'Niches', 'url' => url('/niches')],
            ];

            if ($isDetail) {
                $crumbs[] = ['name' => $nicheName, 'url' => $canonical];
            }

            $schemas[] = self::breadcrumbSchema($crumbs);

            return [
                'title' => $isDetail ? "{$nicheName} Backlinks & Publishers · LinksBee" : 'Backlink Niches Directory · LinksBee',
                'description' => $isDetail
                    ? "Browse verified {$nicheName} publisher websites for guest posts, contextual links, and niche edits on LinksBee."
                    : 'Browse backlink placement categories across Technology, Finance, Health, Travel, Business, E-commerce, and more.',
                'canonical' => $canonical,
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        $staticPages = [
            'contact' => [
                'label' => 'Contact',
                'title' => 'Contact LinksBee · Backlink Campaign Support',
                'description' => 'Contact the LinksBee team about guest posts, niche edits, packages, or custom link-building campaigns. Replies within one business day.',
            ],
            'tools' => [
                'label' => 'SEO Tools',
                'title' => 'SEO & Backlink Tools · LinksBee',
                'description' => 'Explore LinksBee tools designed to streamline publisher discovery, campaign planning, and backlink verification.',
            ],
            'privacy-policy' => [
                'label' => 'Privacy Policy',
                'title' => 'Privacy Policy · LinksBee',
                'description' => 'Read how LinksBee collects, protects, and uses customer and publisher information.',
            ],
            'terms-and-conditions' => [
                'label' => 'Terms & Conditions',
                'title' => 'Terms & Conditions · LinksBee',
                'description' => 'Review the terms and conditions governing orders, placements, and use of the LinksBee marketplace.',
            ],
            'return-refund-policy' => [
                'label' => 'Return & Refund Policy',
                'title' => 'Return & Refund Policy · LinksBee',
                'description' => 'Understand LinksBee refund eligibility, placement guarantees, and order dispute policies.',
            ],
        ];

        if (isset($staticPages[$normalized])) {
            $meta = $staticPages[$normalized];
            $schemas[] = self::breadcrumbSchema([
                ['name' => 'Home', 'url' => url('/')],
                ['name' => $meta['label'], 'url' => $canonical],
            ]);

            return [
                'title' => $meta['title'],
                'description' => $meta['description'],
                'canonical' => $canonical,
                'robots' => self::INDEX_ROBOTS,
                'og_type' => 'website',
                'og_image' => $ogImage,
                'schemas' => $schemas,
            ];
        }

        $schemas[] = self::breadcrumbSchema([
            ['name' => 'Home', 'url' => url('/')],
            ['name' => Str::headline($normalized), 'url' => $canonical],
        ]);

        return [
            'title' => Str::headline($normalized).' · LinksBee',
            'description' => 'Discover verified backlink placements, guest posts, contextual links, and text links on LinksBee.',
            'canonical' => $canonical,
            'robots' => self::INDEX_ROBOTS,
            'og_type' => 'website',
            'og_image' => $ogImage,
            'schemas' => $schemas,
        ];
    }

    /**
     * Render escaped HTML meta, canonical, Open Graph, Twitter Card, and JSON-LD tags.
     */
    public static function renderHeadTags(string $path): string
    {
        $meta = self::forPath($path);

        $tags = [
            '<meta name="description" content="'.e($meta['description']).'">',
            '<meta name="robots" content="'.e($meta['robots']).'">',
            '<link rel="canonical" href="'.e($meta['canonical']).'">',
            '<meta property="og:site_name" content="LinksBee">',
            '<meta property="og:type" content="'.e($meta['og_type']).'">',
            '<meta property="og:title" content="'.e($meta['title']).'">',
            '<meta property="og:description" content="'.e($meta['description']).'">',
            '<meta property="og:url" content="'.e($meta['canonical']).'">',
            '<meta property="og:image" content="'.e($meta['og_image']).'">',
            '<meta name="twitter:card" content="summary_large_image">',
            '<meta name="twitter:title" content="'.e($meta['title']).'">',
            '<meta name="twitter:description" content="'.e($meta['description']).'">',
            '<meta name="twitter:image" content="'.e($meta['og_image']).'">',
        ];

        foreach ($meta['schemas'] as $schema) {
            $json = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

            if ($json !== false) {
                $tags[] = '<script type="application/ld+json">'.$json.'</script>';
            }
        }

        return implode("\n", $tags)."\n";
    }

    /**
     * Determine whether a path should be excluded from search indexing.
     */
    private static function isNoindex(string $normalized): bool
    {
        if (in_array($normalized, ['login', 'register', 'forgot-password', 'cart', 'wishlist', 'ui-kit'], true)) {
            return true;
        }

        foreach (['reset-password/', 'cart/', 'customer/', 'orders/', 'admin/', 'seo/'] as $prefix) {
            if (str_starts_with($normalized, $prefix) || $normalized === rtrim($prefix, '/')) {
                return true;
            }
        }

        return false;
    }

    private static function noindexTitle(string $normalized): string
    {
        return match (true) {
            $normalized === 'login' => 'Sign in · LinksBee',
            $normalized === 'register' => 'Create account · LinksBee',
            $normalized === 'forgot-password' => 'Forgot password · LinksBee',
            str_starts_with($normalized, 'reset-password/') => 'Reset password · LinksBee',
            $normalized === 'cart' || str_starts_with($normalized, 'cart/') => 'Cart · LinksBee',
            $normalized === 'wishlist' => 'Wishlist · LinksBee',
            default => 'Account · LinksBee',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function organizationSchema(string $logoUrl): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'LinksBee',
            'url' => url('/'),
            'logo' => $logoUrl,
            'description' => 'LinksBee is an online backlink marketplace offering guest posts, contextual links, niche edits, and text links on vetted publisher websites.',
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     * @return array<string, mixed>
     */
    private static function breadcrumbSchema(array $items): array
    {
        $elements = [];

        foreach ($items as $index => $item) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }
}
