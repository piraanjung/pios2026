<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kiosks')) {
            Schema::table('kiosks', function (Blueprint $table) {
                if (!Schema::hasColumn('kiosks', 'address')) {
                    $table->string('address')->nullable()->after('name');
                }
                if (!Schema::hasColumn('kiosks', 'max_bottle_capacity')) {
                    $table->integer('max_bottle_capacity')->default(500)->after('total_waste_count');
                }
                if (!Schema::hasColumn('kiosks', 'current_bottle_count')) {
                    $table->integer('current_bottle_count')->default(0)->after('max_bottle_capacity');
                }
                if (!Schema::hasColumn('kiosks', 'bin_distance_cm')) {
                    $table->decimal('bin_distance_cm', 8, 2)->nullable()->after('current_bottle_count');
                }
                if (!Schema::hasColumn('kiosks', 'bin_fill_percent')) {
                    $table->unsignedTinyInteger('bin_fill_percent')->default(0)->after('bin_distance_cm');
                }
                if (!Schema::hasColumn('kiosks', 'last_error_summary')) {
                    $table->string('last_error_summary', 255)->nullable()->after('last_online_at');
                }
            });
        }

        if (!Schema::hasTable('kiosk_sensors')) {
            $kioskIdCol = DB::selectOne("SHOW COLUMNS FROM `kiosks` LIKE 'id'");
            $isNumericId = $kioskIdCol && str_contains(strtolower($kioskIdCol->Type), 'int');

            Schema::create('kiosk_sensors', function (Blueprint $table) use ($isNumericId) {
                $table->id();
                if ($isNumericId) {
                    $table->unsignedBigInteger('kiosk_id');
                } else {
                    $table->string('kiosk_id', 100);
                }
                $table->string('sensor_code', 50);
                $table->string('sensor_name', 100);
                $table->enum('sensor_type', ['mcu_sensor', 'actuator', 'camera', 'system'])->default('mcu_sensor');
                $table->enum('status', ['ok', 'warning', 'error', 'offline'])->default('ok');
                $table->string('last_val', 255)->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('last_ping_at')->nullable();
                $table->timestamps();

                $table->unique(['kiosk_id', 'sensor_code']);
                $table->foreign('kiosk_id')->references('id')->on('kiosks')->onDelete('cascade');
            });
        } else {
            Schema::table('kiosk_sensors', function (Blueprint $table) {
                if (!Schema::hasColumn('kiosk_sensors', 'sensor_type')) {
                    $table->enum('sensor_type', ['mcu_sensor', 'actuator', 'camera', 'system'])->default('mcu_sensor')->after('sensor_name');
                }
                if (!Schema::hasColumn('kiosk_sensors', 'error_message')) {
                    $table->text('error_message')->nullable()->after('last_val');
                }
            });
        }
    }

    public function down(): void
    {
        // Keep data safe on rollback of repair migration unless explicitly dropped
    }
};
