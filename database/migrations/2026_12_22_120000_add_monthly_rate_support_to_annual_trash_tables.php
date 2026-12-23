<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * รองรับอัตราค่าบริการ 2 โหมด
     * - equal  : ค่าบริการเท่ากันทุกเดือน (ใช้ payrate_permonth x 12) — ค่าเริ่มต้นเดิม
     * - custom : กำหนดค่าบริการแยกแต่ละเดือน (เก็บใน monthly_rates เป็น JSON key 1..12 = ม.ค..ธ.ค.)
     *
     * และ snapshot รายเดือนลง subscription (monthly_fees) เพื่อไม่ให้ยอดหนี้เดิมเปลี่ยนตามอัตราใหม่
     */
    public function up(): void
    {
        if (Schema::hasTable('annual_trash_payrate_permonth')) {
            Schema::table('annual_trash_payrate_permonth', function (Blueprint $table) {
                if (!Schema::hasColumn('annual_trash_payrate_permonth', 'rate_mode')) {
                    $table->string('rate_mode', 20)->default('equal')->after('payrate_permonth');
                }
                if (!Schema::hasColumn('annual_trash_payrate_permonth', 'monthly_rates')) {
                    $table->json('monthly_rates')->nullable()->after('rate_mode');
                }
            });
        }

        if (Schema::hasTable('annual_trash_subscriptions')
            && !Schema::hasColumn('annual_trash_subscriptions', 'monthly_fees')) {
            Schema::table('annual_trash_subscriptions', function (Blueprint $table) {
                $table->json('monthly_fees')->nullable()->after('month_fee');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('annual_trash_subscriptions')
            && Schema::hasColumn('annual_trash_subscriptions', 'monthly_fees')) {
            Schema::table('annual_trash_subscriptions', function (Blueprint $table) {
                $table->dropColumn('monthly_fees');
            });
        }

        if (Schema::hasTable('annual_trash_payrate_permonth')) {
            Schema::table('annual_trash_payrate_permonth', function (Blueprint $table) {
                if (Schema::hasColumn('annual_trash_payrate_permonth', 'monthly_rates')) {
                    $table->dropColumn('monthly_rates');
                }
                if (Schema::hasColumn('annual_trash_payrate_permonth', 'rate_mode')) {
                    $table->dropColumn('rate_mode');
                }
            });
        }
    }
};
