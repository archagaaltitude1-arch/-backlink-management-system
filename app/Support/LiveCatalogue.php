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
}
