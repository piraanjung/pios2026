<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * log การพิมพ์ใบเสร็จรับเงิน (นับจำนวนครั้งที่พิมพ์ + เก็บเลขที่ที่พิมพ์จริง)
     * 1 ใบเสร็จ = 1 แถว (ต้นขั้ว + สำเนา ใช้เลขเดียวกัน นับครั้งเดียว)
     */
    public function up(): void
    {
        if (Schema::hasTable('tw_receipt_print_logs')) {
            return;
        }

        Schema::create('tw_receipt_print_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('org_id_fk')->nullable()->index();
            $table->unsignedBigInteger('acc_trans_id_fk')->nullable()->index();
            $table->string('receipt_no', 50);
            $table->unsignedInteger('receipt_number')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tw_receipt_print_logs');
    }
};
