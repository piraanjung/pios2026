<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inv_items', function (Blueprint $table) {
            if (!Schema::hasColumn('inv_items', 'inv_unit_id_fk')) {
                $table->unsignedBigInteger('inv_unit_id_fk')->nullable()->after('inv_category_id_fk');
                $table->foreign('inv_unit_id_fk')
                    ->references('id')
                    ->on('inv_units')
                    ->onDelete('set null');
            }
            if (!Schema::hasColumn('inv_items', 'unit_price')) {
                $table->decimal('unit_price', 12, 2)->default(0)->after('unit');
            }
        });

        Schema::table('inv_item_details', function (Blueprint $table) {
            if (!Schema::hasColumn('inv_item_details', 'unit_price')) {
                $table->decimal('unit_price', 12, 2)->default(0)->after('current_qty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inv_item_details', function (Blueprint $table) {
            if (Schema::hasColumn('inv_item_details', 'unit_price')) {
                $table->dropColumn('unit_price');
            }
        });

        Schema::table('inv_items', function (Blueprint $table) {
            if (Schema::hasColumn('inv_items', 'inv_unit_id_fk')) {
                $table->dropForeign(['inv_unit_id_fk']);
                $table->dropColumn('inv_unit_id_fk');
            }
            if (Schema::hasColumn('inv_items', 'unit_price')) {
                $table->dropColumn('unit_price');
            }
        });
    }
};
