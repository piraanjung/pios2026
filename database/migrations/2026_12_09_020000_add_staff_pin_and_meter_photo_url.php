<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('envsogo_main')->hasTable('users')) {
            Schema::connection('envsogo_main')->table('users', function (Blueprint $table) {
                if (!Schema::connection('envsogo_main')->hasColumn('users', 'staff_pin')) {
                    $table->string('staff_pin', 255)->nullable()->after('password');
                }
                if (!Schema::connection('envsogo_main')->hasColumn('users', 'staff_pin_updated_at')) {
                    $table->timestamp('staff_pin_updated_at')->nullable()->after('staff_pin');
                }
            });
        }

        foreach (['tw_invoice', 'tw_invoice_history'] as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'meter_photo_url')) {
                $afterCol = Schema::hasColumn($tableName, 'meter_recorded_at')
                    ? 'meter_recorded_at'
                    : (Schema::hasColumn($tableName, 'recorder_id') ? 'recorder_id' : null);

                Schema::table($tableName, function (Blueprint $table) use ($afterCol) {
                    $col = $table->string('meter_photo_url', 255)->nullable();
                    if ($afterCol) {
                        $col->after($afterCol);
                    }
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['tw_invoice', 'tw_invoice_history'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'meter_photo_url')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('meter_photo_url');
                });
            }
        }

        if (Schema::connection('envsogo_main')->hasTable('users')) {
            Schema::connection('envsogo_main')->table('users', function (Blueprint $table) {
                $drops = array_values(array_filter(['staff_pin', 'staff_pin_updated_at'], fn ($c) => Schema::connection('envsogo_main')->hasColumn('users', $c)));
                if (!empty($drops)) {
                    $table->dropColumn($drops);
                }
            });
        }
    }
};
