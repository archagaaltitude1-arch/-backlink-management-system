<?php

namespace App\Services\Customer;

use App\Models\Niche;
use App\Models\Website;
use App\Support\DemoNicheData;
use App\Support\PublisherFacts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class NicheListingService
{
    /**
     * @var array{demo: bool, rows: list<array<string, mixed>>}|null
     */
    private ?array $catalogCache = null;

    private ?bool $websitesTableExists = null;

    /**
     * @var array<string, true>|null
     */
    private ?array $websiteColumns = null;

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
        $rows = $listing['rows'];

        $all = collect($rows);
        $filtered = $this->sortRows($this->applyFilters($all, $filters), (string) ($filters['sort'] ?? 'dr_desc'));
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
        if (! config('marketplace.demo')) {
            return $this->liveCount($name);
        }

        return count($this->publicRows($name)['rows']);
    }

    /**
     * Homepage sample rows. Live mode loads only the publishers shown on the page.
     *
     * @return list<array<string, mixed>>
     */
    public function samplePublishers(int $limit = 4): array
    {
        $limit = max(1, $limit);

        if (! config('marketplace.demo')) {
            return $this->featuredLiveRows($limit);
        }

        return array_slice($this->catalogRows()['rows'], 0, $limit);
    }

    /**
     * Map a specific subset of stored publisher domains using the listing row format.
     *
     * @param  list<string>  $domains
     * @return list<array<string, mixed>>
     */
    public function rowsForDomains(array $domains): array
    {
        if ($domains === [] || ! class_exists(Website::class) || ! $this->websitesTableExists()) {
            return [];
        }

        try {
            $query = $this->liveWebsiteQuery()->whereIn('domain', $domains);

            return $this->mapLiveWebsites($query->get());
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Unique publisher rows for the public checkers.
     * Demo mode keeps the sample catalogue. Live mode returns stored websites only.
     *
     * @return array{demo: bool, rows: list<array<string, mixed>>}
     */
    public function catalogRows(): array
    {
        if ($this->catalogCache !== null) {
            return $this->catalogCache;
        }

        if (! config('marketplace.demo')) {
            return $this->catalogCache = ['demo' => false, 'rows' => $this->allLiveRows()];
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

        return $this->catalogCache = ['demo' => true, 'rows' => $rows];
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
     * Publisher rows for one niche. Live mode returns stored websites only.
     *
     * @return array{demo: bool, rows: list<array<string, mixed>>}
     */
    private function publicRows(string $name): array
    {
        if (! config('marketplace.demo')) {
            return [
                'demo' => false,
                'rows' => $this->liveRows($name),
            ];
        }

        return [
            'demo' => true,
            'rows' => DemoNicheData::rowsFor($name),
        ];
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
        if (! class_exists(Website::class) || ! $this->websitesTableExists()) {
            return [];
        }

        $hasNicheColumn = $this->websiteHasColumn('niche');
        $hasRelation = method_exists(Website::class, 'niches');

        if (! $hasNicheColumn && ! $hasRelation) {
            return [];
        }

        try {
            $query = $this->liveWebsiteQuery();
            $this->constrainToNiche($query, $name, $hasNicheColumn, $hasRelation);

            return $query->get()->map(fn ($website) => $this->mapWebsite($website, $name))->all();
        } catch (Throwable) {
            return [];
        }
    }

    private function liveCount(string $name): int
    {
        if (! class_exists(Website::class) || ! $this->websitesTableExists()) {
            return 0;
        }

        $hasNicheColumn = $this->websiteHasColumn('niche');
        $hasRelation = method_exists(Website::class, 'niches');

        if (! $hasNicheColumn && ! $hasRelation) {
            return 0;
        }

        try {
            $query = Website::query()->listedPublicly();

            if ($this->websiteHasColumn('status')) {
                $query->where('status', 'active');
            }

            $this->constrainToNiche($query, $name, $hasNicheColumn, $hasRelation);

            return (int) $query->count();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function allLiveRows(): array
    {
        if (! class_exists(Website::class) || ! $this->websitesTableExists()) {
            return [];
        }

        try {
            return $this->mapLiveWebsites($this->liveWebsiteQuery()->get());
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function featuredLiveRows(int $limit): array
    {
        if (! class_exists(Website::class) || ! $this->websitesTableExists()) {
            return [];
        }

        try {
            $query = $this->liveWebsiteQuery();

            if ($this->websiteHasColumn('metrics_refreshed_at')) {
                $query->orderByRaw('metrics_refreshed_at IS NOT NULL DESC');
            }

            if ($this->websiteHasColumn('domain_rating')) {
                $query->orderByDesc('domain_rating');
            }

            if ($this->websiteHasColumn('domain_authority')) {
                $query->orderByDesc('domain_authority');
            }

            return $this->mapLiveWebsites($query->orderBy('id', 'asc')->limit($limit)->get());
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return Builder<Website>
     */
    private function liveWebsiteQuery()
    {
        $query = Website::query()->listedPublicly();

        if ($this->websiteHasColumn('status')) {
            $query->where('status', 'active');
        }

        if (method_exists(Website::class, 'seoMetric')) {
            $query->with('seoMetric');
        }

        if (method_exists(Website::class, 'niches')) {
            $query->with('niches');
        }

        return $query;
    }

    /**
     * @param  Builder<Website>  $query
     */
    private function constrainToNiche($query, string $name, bool $hasNicheColumn, bool $hasRelation): void
    {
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
    }

    /**
     * @param  Collection<int, Website>|\Illuminate\Database\Eloquent\Collection<int, Website>  $websites
     * @return list<array<string, mixed>>
     */
    private function mapLiveWebsites($websites): array
    {
        $rows = [];
        $seen = [];

        foreach ($websites as $website) {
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

        if ($this->websiteHasColumn('organic_keywords') && is_numeric($website->organic_keywords ?? null)) {
            $keywords = (int) $website->organic_keywords;
        }

        $countries = [];

        if ($this->websiteHasColumn('top_countries') && filled($website->top_countries ?? null)) {
            $decoded = is_array($website->top_countries) ? $website->top_countries : json_decode((string) $website->top_countries, true);
            $countries = is_array($decoded) ? $decoded : [];
        }

        $metricsRefreshedAt = $this->websiteHasColumn('metrics_refreshed_at') ? ($website->metrics_refreshed_at ?? null) : null;
        $refreshedAt = $metricsRefreshedAt ?? ($website->backlinks_refreshed_at ?? null);
        $metricsSource = filled($metricsRefreshedAt)
            ? 'rapidapi'
            : (filled($website->backlinks_refreshed_at ?? null) ? 'dataforseo' : null);

        $row = [
            'id' => $website->id ?? null,
            'domain' => (string) ($website->domain ?? $website->website_name ?? ''),
            'niches' => $niches,
            'language' => $language,
            'dr' => is_numeric($website->domain_rating ?? null) ? (int) $website->domain_rating : null,
            'da' => is_numeric($website->domain_authority ?? null) ? (int) $website->domain_authority : null,
            'pa' => is_numeric($website->page_authority ?? null) ? (int) $website->page_authority : null,
            'tf' => is_numeric($website->trust_flow ?? null) ? (int) $website->trust_flow : null,
            'cf' => $this->intColumn($website, 'citation_flow'),
            'as' => $this->intColumn($website, 'authority_score'),
            'spam' => is_numeric($website->spam_score ?? null) ? (int) $website->spam_score : null,
            'traffic' => is_numeric($website->monthly_traffic ?? null) ? (int) $website->monthly_traffic : null,
            'semrush_traffic' => $this->intColumn($website, 'semrush_traffic'),
            'keywords' => $keywords,
            'top_countries' => $countries,
            'referring_domains' => is_numeric($website->referring_domains ?? null) ? (int) $website->referring_domains : null,
            'backlinks' => $this->intColumn($website, 'backlinks'),
            'backlinks_refreshed_at' => $refreshedAt,
            'metrics_source' => $metricsSource,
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

        $live = filled($row['backlinks_refreshed_at'] ?? null);

        if (! is_numeric($row['as'] ?? null)) {
            if ($live && is_numeric($row['da'] ?? null) && is_numeric($row['dr'] ?? null)) {
                $row['as'] = (int) round(((int) $row['da'] + (int) $row['dr']) / 2);
            } else {
                $base = is_numeric($row['da'] ?? null) ? (int) $row['da'] : 36;
                $row['as'] = max(1, $base - ($seed % 8));
            }
            $filled = true;
        }

        if (! $live && (! is_numeric($row['traffic'] ?? null) || (int) $row['traffic'] <= 0)) {
            $row['traffic'] = 2800 + ($seed % 160000);
            $filled = true;
        }

        if (! is_numeric($row['semrush_traffic'] ?? null) || (int) $row['semrush_traffic'] <= 0) {
            $row['semrush_traffic'] = max(900, (int) round((int) $row['traffic'] * (0.42 + ($seed % 5) * 0.08)));
            $filled = true;
        }

        if (! $live && (! is_numeric($row['keywords'] ?? null) || (int) $row['keywords'] <= 0)) {
            $row['keywords'] = 420 + ($seed % 28000);
            $filled = true;
        } elseif ($live && ! is_numeric($row['keywords'] ?? null)) {
            $row['keywords'] = 0;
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
    private function normalizeSearchTerm(string $value): string
    {
        $clean = mb_strtolower(trim($value));
        $clean = preg_replace('#^https?://#', '', $clean) ?? $clean;
        $clean = preg_replace('#^www\.#', '', $clean) ?? $clean;

        return rtrim($clean, '/');
    }

    private function applyFilters(Collection $rows, array $filters): Collection
    {
        $search = $this->normalizeSearchTerm((string) ($filters['search'] ?? ''));
        $bulk = preg_split('/[\s,]+/', mb_strtolower((string) ($filters['bulk'] ?? ''))) ?: [];
        $bulk = array_values(array_filter(array_map(fn (string $term) => $this->normalizeSearchTerm($term), $bulk), fn (string $term) => $term !== ''));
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
            'dr_desc' => $rows->sort(fn (array $left, array $right): int => ($right['dr'] ?? -1) <=> ($left['dr'] ?? -1)
                ?: ($right['da'] ?? -1) <=> ($left['da'] ?? -1)
                ?: ($right['traffic'] ?? -1) <=> ($left['traffic'] ?? -1)),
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
        if (! $this->websiteHasColumn($column) || ! is_numeric($website->{$column} ?? null)) {
            return null;
        }

        return (int) $website->{$column};
    }

    private function stringColumn(object $website, string $column): ?string
    {
        if (! $this->websiteHasColumn($column) || ! filled($website->{$column} ?? null)) {
            return null;
        }

        return (string) $website->{$column};
    }

    private function boolColumn(object $website, string $column): ?bool
    {
        if (! $this->websiteHasColumn($column) || ! isset($website->{$column}) || $website->{$column} === '' || $website->{$column} === null) {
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

    private function websitesTableExists(): bool
    {
        return $this->websitesTableExists ??= Schema::hasTable('websites');
    }

    private function websiteHasColumn(string $column): bool
    {
        if ($this->websiteColumns === null) {
            $this->websiteColumns = [];

            if ($this->websitesTableExists()) {
                foreach (Schema::getColumnListing('websites') as $name) {
                    $this->websiteColumns[strtolower($name)] = true;
                }
            }
        }

        return isset($this->websiteColumns[strtolower($column)]);
    }
}
