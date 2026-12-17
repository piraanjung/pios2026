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
        Schema::table('inv_transactions', function (Blueprint $table) {
            $table->foreign('approve_workflow_id_fk', 'inv_trans_approve_workflow_fk')
                ->references('id')->on('approval_workflows')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inv_transactions', function (Blueprint $table) {
            $table->dropForeign('inv_trans_approve_workflow_fk');
        });
    }
};
