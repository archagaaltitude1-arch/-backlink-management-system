<?php

use App\Support\NichePublisherPrice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('websites') || ! Schema::hasColumn('websites', 'price')) {
            return;
        }

        DB::table('websites')
            ->where('domain', 'not like', '%.example')
            ->orderBy('id')
            ->each(function (object $website): void {
                DB::table('websites')->where('id', $website->id)->update([
                    'price' => NichePublisherPrice::forDomain((string) $website->domain),
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('websites') || ! Schema::hasColumn('websites', 'price')) {
            return;
        }

        DB::table('websites')
            ->where('domain', 'not like', '%.example')
            ->update(['price' => 120]);
    }
};
