<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inv_item_details', function (Blueprint $table) {
            $table->foreign('supplier_id_fk', 'inv_item_details_supplier_fk')
                ->references('id')->on('suppliers')->onDelete('set null');
            $table->foreign('received_by', 'inv_item_details_received_by_fk')
                ->references('id')->on('users')->onDelete('set null');
            $table->foreign('location_id_fk', 'inv_item_details_location_fk')
                ->references('id')->on('inv_locations')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inv_item_details', function (Blueprint $table) {
            $table->dropForeign('inv_item_details_supplier_fk');
            $table->dropForeign('inv_item_details_received_by_fk');
            $table->dropForeign('inv_item_details_location_fk');
        });
    }
};
