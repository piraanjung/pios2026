<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kp_kiosk_unknown_items')) {
            Schema::table('kp_kiosk_unknown_items', function (Blueprint $table) {
                if (!Schema::hasColumn('kp_kiosk_unknown_items', 'admin_note')) {
                    $table->text('admin_note')->nullable()->after('status')->comment('ข้อความตักเตือนหรือหมายเหตุจาก Admin');
                }
                if (!Schema::hasColumn('kp_kiosk_unknown_items', 'reviewed_by')) {
                    $table->unsignedBigInteger('reviewed_by')->nullable()->after('admin_note')->comment('รหัส Admin ผู้ตรวจสอบ');
                }
                if (!Schema::hasColumn('kp_kiosk_unknown_items', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable()->after('reviewed_by')->comment('วันเวลาที่ Admin ตรวจสอบ');
                }
                if (!Schema::hasColumn('kp_kiosk_unknown_items', 'user_warned_at')) {
                    $table->timestamp('user_warned_at')->nullable()->after('reviewed_at')->comment('วันเวลาที่แจ้งเตือน User หน้าตู้แล้ว');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kp_kiosk_unknown_items')) {
            Schema::table('kp_kiosk_unknown_items', function (Blueprint $table) {
                $cols = [];
                foreach (['admin_note', 'reviewed_by', 'reviewed_at', 'user_warned_at'] as $col) {
                    if (Schema::hasColumn('kp_kiosk_unknown_items', $col)) {
                        $cols[] = $col;
                    }
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
