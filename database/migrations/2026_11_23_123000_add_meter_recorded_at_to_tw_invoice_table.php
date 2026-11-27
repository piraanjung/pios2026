<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('tw_invoice') && !Schema::hasColumn('tw_invoice', 'meter_recorded_at')) {
            Schema::table('tw_invoice', function (Blueprint $table) {
                $table->timestamp('meter_recorded_at')->nullable()->after('recorder_id')->comment('วันเวลาที่บันทึกเลขมิเตอร์จริง');
            });

            // Backfill ข้อมูลเดิมที่มีการจดมิเตอร์แล้ว (status != 'init') โดยดึงจาก updated_at หรือ created_at
            DB::table('tw_invoice')
                ->where('status', '!=', 'init')
                ->whereNull('meter_recorded_at')
                ->update([
                    'meter_recorded_at' => DB::raw('COALESCE(updated_at, created_at)')
                ]);
        }

        if (Schema::hasTable('tw_invoice_history') && !Schema::hasColumn('tw_invoice_history', 'meter_recorded_at')) {
            Schema::table('tw_invoice_history', function (Blueprint $table) {
                $table->timestamp('meter_recorded_at')->nullable()->after('recorder_id')->comment('วันเวลาที่บันทึกเลขมิเตอร์จริง');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('tw_invoice') && Schema::hasColumn('tw_invoice', 'meter_recorded_at')) {
            Schema::table('tw_invoice', function (Blueprint $table) {
                $table->dropColumn('meter_recorded_at');
            });
        }

        if (Schema::hasTable('tw_invoice_history') && Schema::hasColumn('tw_invoice_history', 'meter_recorded_at')) {
            Schema::table('tw_invoice_history', function (Blueprint $table) {
                $table->dropColumn('meter_recorded_at');
            });
        }
    }
};
