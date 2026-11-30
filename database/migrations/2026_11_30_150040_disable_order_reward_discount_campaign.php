<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('discount_campaigns')->where('type', 'order_reward')->update([
            'is_enabled' => false,
            'updated_at' => $now,
        ]);

        DB::table('coupons')
            ->where('type', 'order_reward')
            ->where('is_active', true)
            ->whereNotIn('id', DB::table('coupon_usages')->select('coupon_id'))
            ->update([
                'is_active' => false,
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        DB::table('discount_campaigns')->where('type', 'order_reward')->update([
            'is_enabled' => true,
            'updated_at' => now(),
        ]);
    }
};
