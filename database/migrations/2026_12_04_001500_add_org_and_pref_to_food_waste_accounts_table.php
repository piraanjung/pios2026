<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('food_waste_accounts')) {
            Schema::create('food_waste_accounts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('org_id_fk')->nullable()->index();
                $table->unsignedBigInteger('fw_pref_id_fk')->nullable()->index();
                $table->decimal('points_balance', 12, 2)->default(0);
                $table->decimal('money_balance', 12, 2)->default(0);
                $table->float('total_weight_kg')->default(0);
                $table->dateTime('last_contributed_at')->nullable();
                $table->timestamps();
            });
            return;
        }

        Schema::table('food_waste_accounts', function (Blueprint $table) {
            if (!Schema::hasColumn('food_waste_accounts', 'org_id_fk')) {
                $table->unsignedBigInteger('org_id_fk')->nullable()->after('user_id')->index();
            }
            if (!Schema::hasColumn('food_waste_accounts', 'fw_pref_id_fk')) {
                $table->unsignedBigInteger('fw_pref_id_fk')->nullable()->after('org_id_fk')->index();
            }
        });

        if (Schema::hasColumn('food_waste_accounts', 'last_contributed_at')) {
            DB::statement('ALTER TABLE `food_waste_accounts` MODIFY `last_contributed_at` DATETIME NULL');
        }

        // Backfill org_id_fk from users and fw_pref_id_fk from foodwaste_user_preferences if existing rows exist
        if (Schema::hasTable('users')) {
            DB::statement('
                UPDATE food_waste_accounts fwa
                INNER JOIN users u ON u.id = fwa.user_id
                SET fwa.org_id_fk = COALESCE(fwa.org_id_fk, u.org_id_fk)
                WHERE fwa.org_id_fk IS NULL
            ');
        }
        if (Schema::hasTable('foodwaste_user_preferences')) {
            DB::statement('
                UPDATE food_waste_accounts fwa
                INNER JOIN foodwaste_user_preferences fwp ON fwp.user_id = fwa.user_id
                SET fwa.fw_pref_id_fk = COALESCE(fwa.fw_pref_id_fk, fwp.id)
                WHERE fwa.fw_pref_id_fk IS NULL
            ');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('food_waste_accounts')) {
            return;
        }

        Schema::table('food_waste_accounts', function (Blueprint $table) {
            if (Schema::hasColumn('food_waste_accounts', 'fw_pref_id_fk')) {
                $table->dropColumn('fw_pref_id_fk');
            }
            if (Schema::hasColumn('food_waste_accounts', 'org_id_fk')) {
                $table->dropColumn('org_id_fk');
            }
        });
    }
};
