<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->string('language')->nullable()->after('niche');
            $table->boolean('google_news')->nullable()->after('language');
            $table->boolean('foreign_language')->nullable()->after('google_news');
            $table->json('top_countries')->nullable()->after('foreign_language');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn(['language', 'google_news', 'foreign_language', 'top_countries']);
        });
    }
};
