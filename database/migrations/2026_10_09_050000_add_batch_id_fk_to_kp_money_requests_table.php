<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('kp_money_requests', function (Blueprint $table) {
            $table->foreign('batch_id_fk', 'kp_money_requests_batch_fk')
                ->references('id')->on('kp_withdraw_batches')->onDelete('set null');
        });
    }

    public function down(): void {
        Schema::table('kp_money_requests', function (Blueprint $table) {
            $table->dropForeign('kp_money_requests_batch_fk');
        });
    }
};
