<?php

namespace App\Services\Customer;

use App\Models\Niche;
use App\Models\Website;
use App\Support\DemoNicheData;
use App\Support\PublisherFacts;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class NicheListingService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>|null
     */
    public function forNiche(string $slug, array $filters = []): ?array
    {
        $name = $this->nameForSlug($slug);

        if ($name === null) {
            return null;
        }

        $listing = $this->publicRows($name);
        $demo = $listing['demo'];
        $rows = $this->withListingPrices($listing['rows']);

        $all = collect($rows);
        $filtered = $this->sortRows($this->applyFilters($all, $filters), (string) ($filters['sort'] ?? 'traffic_desc'));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = (int) ($filters['per_page'] ?? 20);
        $perPage = in_array($perPage, [20, 25, 50, 100], true) ? $perPage : 20;
        $slice = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $filtered->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath(), 'pageName' => 'page']
        );
        $paginator->withQueryString();

        $related = $this->related($name, 6);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'demo' => $demo,
            'websites' => $paginator,
            'total' => $filtered->count(),
            'languages' => $all->pluck('language')->filter(fn ($language) => $language && $language !== '—')->unique()->sort()->values()->all(),
            'countries' => $all->flatMap(fn (array $row) => collect($row['top_countries'])->pluck(0))->unique()->sort()->values()->all(),
            'related' => $related,
            'intro_related' => array_slice($related, 0, 3),
            'custom_intro' => DemoNicheData::introFor($name) ?? $this->storedIntro($name),
            'sample_metrics' => $all->contains(fn (array $row): bool => ! empty($row['sample_metrics'])),
        ];
    }

    /**
     * @return list<string>
     */
    public function catalog(): array
    {
        return $this->knownNames();
    }

    /**
     * Every niche name the public site can open, including the full sample list.
     *
     * @return list<string>
     */
    public function categoryNames(): array
    {
        return $this->knownNames();
    }

    public function countFor(string $name): int
    {
        return count($this->publicRows($name)['rows']);
    }

    /**
     * Unique publisher rows for the public checkers.
     * Live rows are used when demo mode is off and active websites exist.
     *
     * @return array{demo: bool, rows: list<array<string, mixed>>}
     */
    public function catalogRows(): array
    {
        if (! config('marketplace.demo')) {
            $live = $this->allLiveRows();

            if ($live !== []) {
                return ['demo' => false, 'rows' => $this->withCatalogComparisonRows($live)];
            }
        }

        $rows = [];
        $seen = [];

        foreach (DemoNicheData::rowsFor('Technology') as $row) {
            $key = mb_strtolower((string) $row['domain']);

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $rows[] = $row;
        }

        return ['demo' => true, 'rows' => $rows];
    }

    private function nameForSlug(string $slug): ?string
    {
        foreach ($this->knownNames() as $name) {
            if (in_array($slug, DemoNicheData::slugsFor($name), true)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Publisher rows for one niche. Empty niches get their own sample publishers
     * instead of the shared agriculture catalogue. Agriculture keeps that catalogue
     * when it has no stored websites. Finance, Business, E-commerce and Fashion
     * use niche-specific dummy tables.
     *
     * @return array{demo: bool, rows: list<array<string, mixed>>}
     */
    private function publicRows(string $name): array
    {
        if (! config('marketplace.demo')) {
            $live = $this->liveRows($name);

            if ($live !== []) {
                return [
                    'demo' => false,
                    'rows' => $this->withComparisonRows($live, $name),
                ];
            }

            if (! in_array('agriculture-farming', DemoNicheData::slugsFor($name), true)) {
                return [
                    'demo' => true,
                    'rows' => $this->sampleRows($name),
                ];
            }
        }

        return [
            'demo' => true,
            'rows' => DemoNicheData::rowsFor($name),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sampleRows(string $niche): array
    {
        if (DemoNicheData::hasCatalogue($niche)) {
            return DemoNicheData::rowsFor($niche);
        }

        return DemoNicheData::extraRows($niche);
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    private function storedIntro(string $name): ?array
    {
        if (! Schema::hasTable('niches') || ! Schema::hasColumn('niches', 'description')) {
            return null;
        }

        try {
            $description = Niche::query()->where('niche_name', $name)->value('description');
        } catch (Throwable) {
            return null;
        }

        if (! is_string($description) || trim($description) === '') {
            return null;
        }

        return [
            trim($description),
            'Compare '.$name.' publishers by DR, DA, monthly traffic and price, then choose the sites that suit your campaign.',
        ];
    }

    /**
     * @return list<string>
     */
    private function knownNames(): array
    {
        $names = $this->databaseNames();

        if (config('marketplace.demo') || $names === []) {
            $names = array_values(array_unique(array_merge($names, DemoNicheData::names())));
        }

        return $names;
    }

    /**
     * @return list<string>
     */
    private function databaseNames(): array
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
     * @return list<array<string, mixed>>
     */
    private function liveRows(string $name): array
    {
        if (! class_exists(Website::class) || ! Schema::hasTable('websites')) {
            return [];
        }

        $hasNicheColumn = Schema::hasColumn('websites', 'niche');
        $hasRelation = method_exists(Website::class, 'niches');

        if (! $hasNicheColumn && ! $hasRelation) {
            return [];
        }

        try {
            $query = Website::query();

            if (Schema::hasColumn('websites', 'status')) {
                $query->where('status', 'active');
            }

            $query->where(function ($websites) use ($name, $hasNicheColumn, $hasRelation) {
                if ($hasNicheColumn) {
                    $websites->where('niche', $name);
                }

                if ($hasRelation) {
                    $hasNicheColumn
                        ? $websites->orWhereHas('niches', fn ($niches) => $niches->where('niche_name', $name))
                        : $websites->whereHas('niches', fn ($niches) => $niches->where('niche_name', $name));
                }
            });

            if (method_exists(Website::class, 'seoMetric')) {
                $query->with('seoMetric');
            }

            return $query->get()->map(fn ($website) => $this->mapWebsite($website, $name))->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function allLiveRows(): array
    {
        if (! class_exists(Website::class) || ! Schema::hasTable('websites')) {
            return [];
        }

        try {
            $query = Website::query();

            if (Schema::hasColumn('websites', 'status')) {
                $query->where('status', 'active');
            }

            if (method_exists(Website::class, 'seoMetric')) {
                $query->with('seoMetric');
            }

            if (method_exists(Website::class, 'niches')) {
                $query->with('niches');
            }

            $rows = [];
            $seen = [];

            foreach ($query->get() as $website) {
                $name = is_string($website->niche ?? null) && $website->niche !== '' ? $website->niche : 'Publisher';
                $row = $this->mapWebsite($website, $name);
                $key = mb_strtolower((string) $row['domain']);

                if ($key === '' || isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $rows[] = $row;
            }

            return $rows;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $live
     * @return list<array<string, mixed>>
     */
    private function withComparisonRows(array $live, string $niche): array
    {
        $rows = $live;
        $seen = [];

        foreach ($live as $row) {
            $seen[mb_strtolower((string) ($row['domain'] ?? ''))] = true;
        }

        foreach ($this->sampleRows($niche) as $row) {
            $key = mb_strtolower((string) $row['domain']);

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $live
     * @return list<array<string, mixed>>
     */
    private function withCatalogComparisonRows(array $live): array
    {
        $rows = $live;
        $seen = [];
        $niches = [];

        foreach ($live as $row) {
            $seen[mb_strtolower((string) ($row['domain'] ?? ''))] = true;

            foreach ($row['niches'] ?? [] as $niche) {
                if (is_string($niche) && $niche !== '') {
                    $niches[$niche] = true;
                }
            }
        }

        foreach (array_keys($niches) as $niche) {
            foreach ($this->sampleRows($niche) as $row) {
                $key = mb_strtolower((string) $row['domain']);

                if ($key === '' || isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * language, keywords and top_countries are not publisher columns yet.
     * TODO(Archaga): add language, country, top_countries (json), organic_keywords,
     * authority_score, semrush_traffic, sports_allowed, pharmacy_allowed, crypto_allowed,
     * backlinks, link_type, link_validity, google_news, sponsored, foreign_language columns to websites.
     *
     * @return array<string, mixed>
     */
    private function mapWebsite(object $website, string $name): array
    {
        $niches = [];

        if (isset($website->niche) && is_string($website->niche) && $website->niche !== '') {
            $niches[] = $website->niche;
        }

        if (method_exists($website, 'relationLoaded') && $website->relationLoaded('niches')) {
            foreach ($website->niches as $niche) {
                $label = (string) ($niche->niche_name ?? '');

                if ($label !== '') {
                    $niches[] = $label;
                }
            }
        }

        $niches = array_values(array_unique($niches));
        usort($niches, fn (string $left, string $right) => ($left === $name ? 0 : 1) <=> ($right === $name ? 0 : 1));

        if ($niches === []) {
            $niches = [$name];
        }

        $language = $this->stringColumn($website, 'language') ?? '';

        $keywords = null;

        if (Schema::hasColumn('websites', 'organic_keywords') && is_numeric($website->organic_keywords ?? null)) {
            $keywords = (int) $website->organic_keywords;
        }

        $countries = [];

        if (Schema::hasColumn('websites', 'top_countries') && filled($website->top_countries ?? null)) {
            $decoded = is_array($website->top_countries) ? $website->top_countries : json_decode((string) $website->top_countries, true);
            $countries = is_array($decoded) ? $decoded : [];
        }

        $row = [
            'id' => $website->id ?? null,
            'domain' => (string) ($website->domain ?? $website->website_name ?? ''),
            'niches' => $niches,
            'language' => $language,
            'dr' => is_numeric($website->domain_rating ?? null) ? (int) $website->domain_rating : null,
            'da' => is_numeric($website->domain_authority ?? null) ? (int) $website->domain_authority : null,
            'pa' => is_numeric($website->page_authority ?? null) ? (int) $website->page_authority : null,
            'tf' => is_numeric($website->trust_flow ?? null) ? (int) $website->trust_flow : null,
            'as' => $this->intColumn($website, 'authority_score'),
            'spam' => is_numeric($website->spam_score ?? null) ? (int) $website->spam_score : null,
            'traffic' => is_numeric($website->monthly_traffic ?? null) ? (int) $website->monthly_traffic : null,
            'semrush_traffic' => $this->intColumn($website, 'semrush_traffic'),
            'keywords' => $keywords,
            'top_countries' => $countries,
            'referring_domains' => is_numeric($website->referring_domains ?? null) ? (int) $website->referring_domains : null,
            'backlinks' => $this->intColumn($website, 'backlinks'),
            'backlinks_refreshed_at' => $website->backlinks_refreshed_at,
            'metrics_source' => filled($website->backlinks_refreshed_at ?? null) ? 'dataforseo' : null,
            'price' => is_numeric($website->price ?? null) ? (float) $website->price : null,
            'sports_allowed' => $this->boolColumn($website, 'sports_allowed'),
            'pharmacy_allowed' => $this->boolColumn($website, 'pharmacy_allowed'),
            'crypto_allowed' => $this->boolColumn($website, 'crypto_allowed'),
            'link_type' => $this->stringColumn($website, 'link_type'),
            'link_validity' => $this->stringColumn($website, 'link_validity'),
            'google_news' => $this->boolColumn($website, 'google_news'),
            'sponsored' => $this->boolColumn($website, 'sponsored'),
            'foreign_language' => $this->boolColumn($website, 'foreign_language'),
            'credits' => is_numeric($website->credit_cost ?? null) ? (int) $website->credit_cost : null,
            'added_at' => $website->created_at ?? now(),
            'demo' => false,
            'sample_metrics' => false,
        ];

        return $this->sampleMetrics($row);
    }

    /**
     * Public listing pages show publisher prices inside a display band.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public function withListingPrices(array $rows, float $floor = 5.0, float $ceiling = 15.0): array
    {
        $values = [];

        foreach ($rows as $row) {
            if (is_numeric($row['price'] ?? null)) {
                $values[] = (float) $row['price'];
            }
        }

        if ($values === []) {
            return $rows;
        }

        $min = min($values);
        $max = max($values);

        if ($min >= $floor && $max <= $ceiling) {
            return $rows;
        }

        foreach ($rows as $index => $row) {
            $rows[$index]['price'] = $this->listingPrice($row['price'] ?? null, $min, $max, $floor, $ceiling);
        }

        return $rows;
    }

    private function listingPrice(mixed $price, float $min, float $max, float $floor, float $ceiling): ?float
    {
        if (! is_numeric($price)) {
            return null;
        }

        if ($max <= $min) {
            return round(($floor + $ceiling) / 2, 2);
        }

        $scaled = $floor + ((((float) $price) - $min) / ($max - $min)) * ($ceiling - $floor);

        return round(min($ceiling, max($floor, $scaled)), 2);
    }

    /**
     * Live publisher columns do not store every filter yet.
     * Missing language, country, keyword, Semrush and link fields get stable sample values
     * so the filters and traffic charts stay visible.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function sampleMetrics(array $row): array
    {
        $domainKey = (string) ($row['domain'] !== '' ? $row['domain'] : $row['id']);
        $seed = abs(crc32($domainKey));
        $filled = false;
        $facts = PublisherFacts::complete(
            filled($row['language'] ?? null) ? (string) $row['language'] : null,
            is_bool($row['google_news'] ?? null) ? $row['google_news'] : null,
            is_bool($row['foreign_language'] ?? null) ? $row['foreign_language'] : null,
            $domainKey,
        );
        $types = ['Guest post', 'Niche edit', 'Contextual', 'Text link'];
        $validity = ['Permanent', '12 months', '6 months'];
        $countries = [
            [['US', 54.0], ['UK', 18.0], ['CA', 9.0]],
            [['DE', 71.0], ['AT', 12.0], ['CH', 6.0]],
            [['FR', 68.0], ['BE', 11.0], ['CA', 7.0]],
            [['IN', 62.0], ['US', 14.0], ['AE', 8.0]],
            [['AU', 58.0], ['NZ', 16.0], ['UK', 9.0]],
            [['BR', 74.0], ['PT', 8.0], ['US', 6.0]],
            [['ES', 69.0], ['MX', 12.0], ['AR', 7.0]],
            [['NL', 66.0], ['BE', 13.0], ['DE', 8.0]],
        ];

        if (! filled($row['language'] ?? null)) {
            $row['language'] = $facts['language'];
            $filled = true;
        }

        if (! is_numeric($row['as'] ?? null)) {
            $base = is_numeric($row['da'] ?? null) ? (int) $row['da'] : 36;
            $row['as'] = max(1, $base - ($seed % 8));
            $filled = true;
        }

        $live = filled($row['backlinks_refreshed_at'] ?? null);

        if (! $live && (! is_numeric($row['traffic'] ?? null) || (int) $row['traffic'] <= 0)) {
            $row['traffic'] = 2800 + ($seed % 160000);
            $filled = true;
        }

        if (! is_numeric($row['semrush_traffic'] ?? null) || (int) $row['semrush_traffic'] <= 0) {
            $row['semrush_traffic'] = max(900, (int) round((int) $row['traffic'] * (0.42 + ($seed % 5) * 0.08)));
            $filled = true;
        }

        if (! is_numeric($row['keywords'] ?? null) || (int) $row['keywords'] <= 0) {
            $row['keywords'] = 420 + ($seed % 28000);
            $filled = true;
        }

        if (! is_array($row['top_countries'] ?? null) || $row['top_countries'] === []) {
            $row['top_countries'] = $countries[$seed % count($countries)];
            $filled = true;
        }

        if (empty($row['backlinks_refreshed_at']) && (! is_numeric($row['backlinks'] ?? null) || (int) $row['backlinks'] <= 0)) {
            $row['backlinks'] = 24 + ($seed % 1400);
            $filled = true;
        }

        if (empty($row['backlinks_refreshed_at']) && (! is_numeric($row['referring_domains'] ?? null) || (int) $row['referring_domains'] <= 0)) {
            $row['referring_domains'] = 18 + ($seed % 1800);
            $filled = true;
        }

        if (! is_numeric($row['pa'] ?? null)) {
            $base = is_numeric($row['da'] ?? null) ? (int) $row['da'] : 32;
            $row['pa'] = max(1, $base - 4 - ($seed % 6));
            $filled = true;
        }

        if (! is_numeric($row['tf'] ?? null)) {
            $base = is_numeric($row['dr'] ?? null) ? (int) $row['dr'] : 30;
            $row['tf'] = max(1, $base - 6 - ($seed % 7));
            $filled = true;
        }

        if (! $live && ! is_numeric($row['spam'] ?? null)) {
            $row['spam'] = 1 + ($seed % 8);
            $filled = true;
        }

        if (! filled($row['link_type'] ?? null)) {
            $row['link_type'] = $types[$seed % count($types)];
            $filled = true;
        }

        if (! filled($row['link_validity'] ?? null)) {
            $row['link_validity'] = $validity[$seed % count($validity)];
            $filled = true;
        }

        foreach (['sports_allowed', 'pharmacy_allowed', 'crypto_allowed', 'google_news', 'sponsored'] as $offset => $field) {
            if (! is_bool($row[$field] ?? null)) {
                $row[$field] = $field === 'google_news' ? $facts['google_news'] : (($seed >> $offset) & 1) === 1;
                $filled = true;
            }
        }

        if (! is_bool($row['foreign_language'] ?? null)) {
            $row['foreign_language'] = $facts['foreign_language_accepted'];
            $filled = true;
        }

        $row['sample_metrics'] = $filled || ($row['sample_metrics'] ?? false);

        return $row;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function applyFilters(Collection $rows, array $filters): Collection
    {
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));
        $bulk = preg_split('/[\s,]+/', mb_strtolower((string) ($filters['bulk'] ?? ''))) ?: [];
        $bulk = array_values(array_filter($bulk, fn (string $term) => $term !== ''));
        $drMin = $this->number($filters['dr_min'] ?? null);
        $daMin = $this->number($filters['da_min'] ?? null);
        $asMin = $this->number($filters['as_min'] ?? null);
        $trafficMin = $this->number($filters['traffic_min'] ?? null);
        $semrushMin = $this->number($filters['semrush_min'] ?? null);
        $priceMin = $this->number($filters['price_min'] ?? null);
        $priceMax = $this->number($filters['price_max'] ?? null);
        $backlinksMin = $this->number($filters['backlinks_min'] ?? null);
        $paMin = $this->number($filters['pa_min'] ?? null);
        $tfMin = $this->number($filters['tf_min'] ?? null);
        $referringMin = $this->number($filters['referring_min'] ?? null);
        $spamMax = $this->number($filters['spam_max'] ?? null);
        $language = trim((string) ($filters['language'] ?? ''));
        $country = trim((string) ($filters['country'] ?? ''));
        $linkType = trim((string) ($filters['link_type'] ?? ''));
        $linkValidity = trim((string) ($filters['link_validity'] ?? ''));

        return $rows->filter(function (array $row) use ($search, $bulk, $drMin, $daMin, $asMin, $paMin, $tfMin, $trafficMin, $semrushMin, $priceMin, $priceMax, $backlinksMin, $referringMin, $spamMax, $language, $country, $linkType, $linkValidity, $filters) {
            $domain = mb_strtolower((string) $row['domain']);
            $nicheText = mb_strtolower(implode(' ', $row['niches'] ?? []));

            if ($search !== '' && ! str_contains($domain.' '.$nicheText, $search)) {
                return false;
            }

            if ($bulk !== []) {
                $matched = false;

                foreach ($bulk as $term) {
                    if (str_contains($domain, $term)) {
                        $matched = true;
                        break;
                    }
                }

                if (! $matched) {
                    return false;
                }
            }

            if ($drMin !== null && (int) ($row['dr'] ?? -1) < $drMin) {
                return false;
            }

            if ($daMin !== null && (int) ($row['da'] ?? -1) < $daMin) {
                return false;
            }

            if ($asMin !== null && (int) ($row['as'] ?? -1) < $asMin) {
                return false;
            }

            if ($trafficMin !== null && (int) ($row['traffic'] ?? -1) < $trafficMin) {
                return false;
            }

            if ($semrushMin !== null && (int) ($row['semrush_traffic'] ?? -1) < $semrushMin) {
                return false;
            }

            if ($priceMin !== null && (float) ($row['price'] ?? -INF) < $priceMin) {
                return false;
            }

            if ($priceMax !== null && (float) ($row['price'] ?? INF) > $priceMax) {
                return false;
            }

            if ($backlinksMin !== null && (int) ($row['backlinks'] ?? -1) < $backlinksMin) {
                return false;
            }

            if ($paMin !== null && (int) ($row['pa'] ?? -1) < $paMin) {
                return false;
            }

            if ($tfMin !== null && (int) ($row['tf'] ?? -1) < $tfMin) {
                return false;
            }

            if ($referringMin !== null && (int) ($row['referring_domains'] ?? -1) < $referringMin) {
                return false;
            }

            if ($spamMax !== null && (int) ($row['spam'] ?? 101) > $spamMax) {
                return false;
            }

            if ($language !== '' && strcasecmp((string) $row['language'], $language) !== 0) {
                return false;
            }

            if ($linkType !== '' && strcasecmp((string) ($row['link_type'] ?? ''), $linkType) !== 0) {
                return false;
            }

            if ($linkValidity !== '' && strcasecmp((string) ($row['link_validity'] ?? ''), $linkValidity) !== 0) {
                return false;
            }

            if ($country !== '') {
                $codes = collect($row['top_countries'])->map(fn ($pair) => (string) ($pair[0] ?? ''))->all();

                if (! in_array(strtoupper($country), array_map('strtoupper', $codes), true)) {
                    return false;
                }
            }

            foreach ([
                'sports' => 'sports_allowed',
                'pharmacy' => 'pharmacy_allowed',
                'crypto' => 'crypto_allowed',
                'google_news' => 'google_news',
                'sponsored' => 'sponsored',
                'foreign_language' => 'foreign_language',
            ] as $key => $field) {
                $choice = strtolower(trim((string) ($filters[$key] ?? '')));

                if ($choice === '') {
                    continue;
                }

                $value = $row[$field] ?? null;

                if (! is_bool($value) || $value !== ($choice === 'yes')) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function sortRows(Collection $rows, string $sort): Collection
    {
        $sorted = match ($sort) {
            'dr_desc' => $rows->sortByDesc(fn (array $row) => $row['dr'] ?? -1),
            'da_desc' => $rows->sortByDesc(fn (array $row) => $row['da'] ?? -1),
            'as_desc' => $rows->sortByDesc(fn (array $row) => $row['as'] ?? -1),
            'semrush_desc' => $rows->sortByDesc(fn (array $row) => $row['semrush_traffic'] ?? -1),
            'price_asc' => $rows->sortBy(fn (array $row) => $row['price'] ?? INF),
            'price_desc' => $rows->sortByDesc(fn (array $row) => $row['price'] ?? -1),
            'newest' => $rows->sortByDesc(fn (array $row) => $row['added_at'] instanceof \DateTimeInterface ? $row['added_at']->getTimestamp() : 0),
            default => $rows->sortByDesc(fn (array $row) => $row['traffic'] ?? -1),
        };

        return $sorted->values();
    }

    /**
     * @return list<array{name: string, slug: string}>
     */
    private function related(string $name, int $limit): array
    {
        $names = $this->knownNames();
        $others = array_values(array_filter($names, fn (string $item) => $item !== $name));
        $start = array_search($name, $names, true);
        $ordered = [];

        if ($start !== false) {
            $count = count($names);

            for ($step = 1; $step < $count && count($ordered) < $limit; $step++) {
                $candidate = $names[($start + $step) % $count];

                if ($candidate !== $name) {
                    $ordered[] = $candidate;
                }
            }
        } else {
            $ordered = array_slice($others, 0, $limit);
        }

        return array_map(fn (string $item) => ['name' => $item, 'slug' => Str::slug($item)], $ordered);
    }

    private function intColumn(object $website, string $column): ?int
    {
        if (! Schema::hasColumn('websites', $column) || ! is_numeric($website->{$column} ?? null)) {
            return null;
        }

        return (int) $website->{$column};
    }

    private function stringColumn(object $website, string $column): ?string
    {
        if (! Schema::hasColumn('websites', $column) || ! filled($website->{$column} ?? null)) {
            return null;
        }

        return (string) $website->{$column};
    }

    private function boolColumn(object $website, string $column): ?bool
    {
        if (! Schema::hasColumn('websites', $column) || ! isset($website->{$column}) || $website->{$column} === '' || $website->{$column} === null) {
            return null;
        }

        $value = $website->{$column};

        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower((string) $value);

        return match ($normalized) {
            '1', 'true', 'yes' => true,
            '0', 'false', 'no' => false,
            default => null,
        };
    }

    private function number(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? (float) $value : null;
    }
}
