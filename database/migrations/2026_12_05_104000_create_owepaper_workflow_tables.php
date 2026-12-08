<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::connection('envsogo_main')->hasTable('organizations')) {
            Schema::connection('envsogo_main')->table('organizations', function (Blueprint $table) {
                if (!Schema::connection('envsogo_main')->hasColumn('organizations', 'owepaper_require_workflow')) {
                    $table->boolean('owepaper_require_workflow')->default(false)->after('cutmeter_workflow_id');
                }
                if (!Schema::connection('envsogo_main')->hasColumn('organizations', 'owepaper_workflow_id')) {
                    $table->unsignedBigInteger('owepaper_workflow_id')->nullable()->after('owepaper_require_workflow');
                }
                if (!Schema::connection('envsogo_main')->hasColumn('organizations', 'owepaper_doc_prefix')) {
                    $table->string('owepaper_doc_prefix', 100)->nullable()->after('owepaper_workflow_id');
                }
            });
        }

        if (!Schema::hasTable('tw_owepaper_batches')) {
            Schema::create('tw_owepaper_batches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->string('batch_no', 60)->unique();
                $table->string('doc_prefix', 100)->nullable();
                $table->date('notice_date')->nullable();
                $table->string('due_date_text', 120)->nullable();
                $table->unsignedBigInteger('signatory_id')->nullable()->index();
                $table->string('signer_name', 191)->nullable();
                $table->string('signer_position', 191)->nullable();
                $table->string('signer_signature_img', 255)->nullable();
                $table->boolean('requires_workflow')->default(false);
                $table->unsignedBigInteger('approval_workflow_id')->nullable()->index();
                $table->integer('current_step_order')->nullable();
                $table->string('status', 40)->default('pending_approval')->index(); // pending_approval, approved, rejected, printed
                $table->integer('total_meters')->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->unsignedBigInteger('requested_by')->nullable()->index();
                $table->timestamp('printed_at')->nullable();
                $table->text('comment')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tw_owepaper_batch_items')) {
            Schema::create('tw_owepaper_batch_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id')->index();
                $table->unsignedBigInteger('meter_id_fk')->index();
                $table->text('invoice_ids')->nullable();
                $table->integer('months_count')->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->longText('period_breakdown')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tw_owepaper_approvals')) {
            Schema::create('tw_owepaper_approvals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('batch_id')->index();
                $table->unsignedBigInteger('approval_workflow_id')->index();
                $table->integer('step_order')->default(1);
                $table->string('step_name', 150)->nullable();
                $table->unsignedBigInteger('approver_id')->nullable()->index();
                $table->string('status', 20)->default('PENDING')->index(); // PENDING, APPROVED, REJECTED, CANCELLED
                $table->text('comment')->nullable();
                $table->timestamp('action_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tw_owepaper_approvals');
        Schema::dropIfExists('tw_owepaper_batch_items');
        Schema::dropIfExists('tw_owepaper_batches');

        if (Schema::connection('envsogo_main')->hasTable('organizations')) {
            Schema::connection('envsogo_main')->table('organizations', function (Blueprint $table) {
                foreach (['owepaper_require_workflow', 'owepaper_workflow_id', 'owepaper_doc_prefix'] as $col) {
                    if (Schema::connection('envsogo_main')->hasColumn('organizations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
