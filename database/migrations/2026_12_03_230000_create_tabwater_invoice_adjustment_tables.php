<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('organizations') && !Schema::hasColumn('organizations', 'tabwater_adjust_workflow_id')) {
            Schema::table('organizations', function (Blueprint $table) {
                $table->unsignedBigInteger('tabwater_adjust_workflow_id')->nullable()->after('payment_qr_label');
            });
        }

        if (!Schema::hasTable('tw_invoice_adjustment_requests')) {
            Schema::create('tw_invoice_adjustment_requests', function (Blueprint $table) {
                $table->id();
                $table->string('request_no', 50)->unique();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->unsignedBigInteger('meter_id_fk')->index();
                $table->unsignedBigInteger('target_invoice_id')->index();
                $table->unsignedBigInteger('acc_trans_id_fk')->nullable()->index();
                $table->enum('adjustment_mode', ['unpaid_direct', 'baseline_reset', 'credit_carry', 'void_reissue']);
                $table->unsignedBigInteger('workflow_id_fk')->nullable()->index();
                $table->integer('current_step_order')->default(1);
                $table->enum('status', ['pending', 'in_review', 'approved', 'rejected', 'cancelled'])->default('pending')->index();
                $table->json('before_snapshot');
                $table->json('after_snapshot');
                $table->text('reason');
                $table->string('evidence_photo')->nullable();
                $table->unsignedBigInteger('requested_by')->index();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedBigInteger('rejected_by')->nullable();
                $table->timestamp('rejected_at')->nullable();
                $table->text('reject_reason')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tw_adjustment_audit_logs')) {
            Schema::create('tw_adjustment_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->unsignedBigInteger('adjustment_request_id')->index();
                $table->string('request_no', 50)->index();
                $table->unsignedBigInteger('meter_id_fk')->index();
                $table->unsignedBigInteger('invoice_id_fk')->index();
                $table->unsignedBigInteger('acc_trans_id_fk')->nullable();
                $table->string('action', 40); // submitted, step_approved, final_approved, rejected, cancelled
                $table->integer('step_order')->nullable();
                $table->unsignedBigInteger('actor_id')->index();
                $table->string('ip_address', 45)->nullable();
                $table->json('before_data')->nullable();
                $table->json('after_data')->nullable();
                $table->text('remark')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tw_adjustment_audit_logs');
        Schema::dropIfExists('tw_invoice_adjustment_requests');
        if (Schema::hasTable('organizations') && Schema::hasColumn('organizations', 'tabwater_adjust_workflow_id')) {
            Schema::table('organizations', function (Blueprint $table) {
                $table->dropColumn('tabwater_adjust_workflow_id');
            });
        }
    }
};
