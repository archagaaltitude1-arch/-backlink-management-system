<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NICHE_NAME = 'Education Technology (EdTech)';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('niches')) {
            return;
        }

        $nicheId = DB::table('niches')->where('niche_name', self::NICHE_NAME)->value('id');

        if ($nicheId !== null && Schema::hasTable('website_niches')) {
            DB::table('website_niches')->where('niche_id', $nicheId)->delete();
        }

        if ($nicheId !== null) {
            DB::table('niches')->where('id', $nicheId)->delete();
        }

        if (Schema::hasTable('websites') && Schema::hasColumn('websites', 'niche')) {
            DB::table('websites')->where('niche', self::NICHE_NAME)->update(['niche' => 'Unassigned']);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('niches')) {
            return;
        }

        if (DB::table('niches')->where('niche_name', self::NICHE_NAME)->exists()) {
            return;
        }

        $now = now();

        DB::table('niches')->insert([
            'niche_name' => self::NICHE_NAME,
            'description' => 'Learning platforms, classrooms, and training tools.',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
