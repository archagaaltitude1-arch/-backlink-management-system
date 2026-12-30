<?php

namespace App\Support;

use App\Models\Website;
use Database\Seeders\NichePublisherSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class LiveCatalogue
{
    private const EDUCATION_TECHNOLOGY = 'Education Technology (EdTech)';

    private const CATALOGUE_DOMAIN = 'dataloomsai.com';

    /**
     * @var list<string>
     */
    private const EXCLUDED_DOMAINS = [
        'primeone.global',
        'www.primeone.global',
    ];

    public function __construct(private NichePublisherSeeder $publishers) {}

    /**
     * Keep the public catalogue usable when deploy only uploads code.
     */
    public function ensure(): void
    {
        if (! Schema::hasTable('websites') || ! Schema::hasTable('niches')) {
            return;
        }

        try {
            Cache::lock('live-catalogue-ensure', 120)->block(60, function (): void {
                $this->removeEducationTechnology();
                $this->storePublishersIfMissing();
                $this->removeExcludedDomains();
            });
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function storePublishersIfMissing(): void
    {
        if (! Schema::hasColumn('websites', 'domain') || ! Schema::hasTable('website_niches')) {
            return;
        }

        if (Website::query()->where('domain', self::CATALOGUE_DOMAIN)->exists()) {
            return;
        }

        $this->publishers->run();
    }

    private function removeEducationTechnology(): void
    {
        $nicheId = DB::table('niches')->where('niche_name', self::EDUCATION_TECHNOLOGY)->value('id');

        if ($nicheId !== null && Schema::hasTable('website_niches')) {
            DB::table('website_niches')->where('niche_id', $nicheId)->delete();
        }

        if ($nicheId !== null) {
            DB::table('niches')->where('id', $nicheId)->delete();
        }

        if (Schema::hasColumn('websites', 'niche')) {
            DB::table('websites')->where('niche', self::EDUCATION_TECHNOLOGY)->update(['niche' => 'Unassigned']);
        }
    }

    private function removeExcludedDomains(): void
    {
        if (! Schema::hasColumn('websites', 'domain')) {
            return;
        }

        $websiteIds = DB::table('websites')
            ->whereIn('domain', self::EXCLUDED_DOMAINS)
            ->pluck('id');

        if ($websiteIds->isEmpty()) {
            return;
        }

        if (Schema::hasTable('saved_websites') && Schema::hasColumn('saved_websites', 'domain')) {
            DB::table('saved_websites')->whereIn('domain', self::EXCLUDED_DOMAINS)->delete();
        }

        if (Schema::hasTable('website_niches')) {
            DB::table('website_niches')->whereIn('website_id', $websiteIds)->delete();
        }

        if (Schema::hasTable('seo_metrics')) {
            DB::table('seo_metrics')->whereIn('website_id', $websiteIds)->delete();
        }

        $referencedIds = Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'website_id')
            ? DB::table('order_items')->whereIn('website_id', $websiteIds)->pluck('website_id')->all()
            : [];

        $deletableIds = $websiteIds->diff($referencedIds)->values()->all();

        if ($deletableIds !== []) {
            DB::table('websites')->whereIn('id', $deletableIds)->delete();
        }

        if ($referencedIds !== [] && Schema::hasColumn('websites', 'status')) {
            DB::table('websites')->whereIn('id', $referencedIds)->update(['status' => 'inactive']);
        }
    }
}
