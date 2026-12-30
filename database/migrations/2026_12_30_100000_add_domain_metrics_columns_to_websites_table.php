<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            if (! Schema::hasColumn('websites', 'citation_flow')) {
                $table->unsignedSmallInteger('citation_flow')->nullable()->default(0)->after('trust_flow');
            }

            if (! Schema::hasColumn('websites', 'organic_keywords')) {
                $table->unsignedInteger('organic_keywords')->nullable()->after('monthly_traffic');
            }

            if (! Schema::hasColumn('websites', 'metrics_refreshed_at')) {
                $table->timestamp('metrics_refreshed_at')->nullable()->after('backlinks_refreshed_at');
                $table->index('metrics_refreshed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            if (Schema::hasColumn('websites', 'metrics_refreshed_at')) {
                $table->dropIndex(['metrics_refreshed_at']);
                $table->dropColumn('metrics_refreshed_at');
            }

            if (Schema::hasColumn('websites', 'organic_keywords')) {
                $table->dropColumn('organic_keywords');
            }

            if (Schema::hasColumn('websites', 'citation_flow')) {
                $table->dropColumn('citation_flow');
            }
        });
    }
};
