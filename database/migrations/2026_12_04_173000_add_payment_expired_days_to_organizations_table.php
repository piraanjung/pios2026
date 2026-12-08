<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $conn = Schema::connection('envsogo_main');
        if ($conn->hasTable('organizations') && !$conn->hasColumn('organizations', 'payment_expired_days')) {
            $conn->table('organizations', function (Blueprint $table) {
                $table->unsignedInteger('payment_expired_days')->default(15)->after('cutmeter_count');
            });
        }

        // Backfill from legacy settings table if any numeric value exists
        if (Schema::hasTable('settings')) {
            $val = DB::table('settings')->whereIn('name', ['payment_expired_date', 'invoice_expired'])->value('values');
            if (is_numeric($val) && (int) $val > 0) {
                DB::connection('envsogo_main')->table('organizations')->update([
                    'payment_expired_days' => (int) $val,
                ]);
            }
        }
    }

    public function down(): void
    {
        $conn = Schema::connection('envsogo_main');
        if ($conn->hasTable('organizations') && $conn->hasColumn('organizations', 'payment_expired_days')) {
            $conn->table('organizations', function (Blueprint $table) {
                $table->dropColumn('payment_expired_days');
            });
        }
    }
};
