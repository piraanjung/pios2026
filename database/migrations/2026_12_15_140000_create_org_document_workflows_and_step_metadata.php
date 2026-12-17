<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('approval_workflow_steps')) {
            Schema::table('approval_workflow_steps', function (Blueprint $table) {
                if (!Schema::hasColumn('approval_workflow_steps', 'action_label')) {
                    $table->string('action_label', 120)->nullable()->after('step_order');
                }
                if (!Schema::hasColumn('approval_workflow_steps', 'position_title')) {
                    $table->string('position_title', 191)->nullable()->after('specific_user_id');
                }
                if (!Schema::hasColumn('approval_workflow_steps', 'signature_mode')) {
                    $table->string('signature_mode', 30)->default('after_approve')->after('position_title');
                }
            });
        }

        if (!Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
            Schema::connection('envsogo_main')->create('org_document_workflows', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->string('doc_type', 60)->index();
                $table->unsignedBigInteger('workflow_id')->nullable()->index();
                $table->boolean('require_online_approval')->default(false);
                $table->boolean('include_requester')->default(true);
                $table->string('requester_label', 120)->nullable();
                $table->string('sign_layout', 30)->default('horizontal');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['org_id_fk', 'doc_type'], 'org_doc_wf_org_doc_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
            Schema::connection('envsogo_main')->dropIfExists('org_document_workflows');
        }

        if (Schema::hasTable('approval_workflow_steps')) {
            Schema::table('approval_workflow_steps', function (Blueprint $table) {
                foreach (['action_label', 'position_title', 'signature_mode'] as $col) {
                    if (Schema::hasColumn('approval_workflow_steps', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
