<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('kp_money_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->unsignedBigInteger('batch_id_fk')->nullable();
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['pending', 'approved', 'rejected', 'paid', 'completed'])->default('pending');
            $table->enum('hold_status', ['held', 'released', 'settled'])->default('held');
            $table->string('proxy_name')->nullable();
            $table->string('proxy_id_card', 20)->nullable();
            $table->string('proxy_relationship', 100)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('signature_path', 255)->nullable();
            $table->enum('payout_method', ['cash', 'transfer'])->default('cash');
            $table->text('payout_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('kp_money_requests');
    }
};