<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const EXCLUDED_DOMAINS = [
        'primeone.global',
        'www.primeone.global',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('websites') || ! Schema::hasColumn('websites', 'domain')) {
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Removed permanently from the website list.
    }
};
