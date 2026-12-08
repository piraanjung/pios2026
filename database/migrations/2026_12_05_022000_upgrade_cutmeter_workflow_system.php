<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. ตั้งค่าองค์กร: ตัดมิเตอร์ได้เลย vs ต้องผ่าน Workflow + ผูกสายงานตัดมิเตอร์
        if (Schema::connection('envsogo_main')->hasTable('organizations')) {
            Schema::connection('envsogo_main')->table('organizations', function (Blueprint $table) {
                if (!Schema::connection('envsogo_main')->hasColumn('organizations', 'cutmeter_require_workflow')) {
                    $table->boolean('cutmeter_require_workflow')->default(false)->after('cutmeter_count');
                }
                if (!Schema::connection('envsogo_main')->hasColumn('organizations', 'cutmeter_workflow_id')) {
                    $table->unsignedBigInteger('cutmeter_workflow_id')->nullable()->after('cutmeter_require_workflow');
                }
            });
        }

        // 2. อัปเกรดตาราง tw_cutmeter เพื่อบันทึกสถานะตั้งแต่ขอตัด -> อนุมัติ -> ตัดหน้างาน -> ขอต่อ -> ต่อกลับสมบูรณ์
        if (Schema::hasTable('tw_cutmeter')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `tw_cutmeter` MODIFY COLUMN `status` VARCHAR(40) NOT NULL DEFAULT 'pending'");
                DB::statement("ALTER TABLE `tw_cutmeter` MODIFY COLUMN `operate_by` VARCHAR(255) NULL");
            }

            Schema::table('tw_cutmeter', function (Blueprint $table) {
                if (!Schema::hasColumn('tw_cutmeter', 'org_id_fk')) {
                    $table->unsignedBigInteger('org_id_fk')->nullable()->index()->after('id');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'doc_no')) {
                    $table->string('doc_no', 60)->nullable()->unique()->after('org_id_fk');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'request_type')) {
                    $table->string('request_type', 30)->default('overdue')->after('meter_id_fk');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'reason')) {
                    $table->text('reason')->nullable()->after('request_type');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'progress')) {
                    $table->longText('progress')->nullable()->after('status');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'requires_workflow')) {
                    $table->boolean('requires_workflow')->default(false)->after('progress');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'approval_workflow_id')) {
                    $table->unsignedBigInteger('approval_workflow_id')->nullable()->after('requires_workflow');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'current_step_order')) {
                    $table->integer('current_step_order')->nullable()->after('approval_workflow_id');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'requested_by')) {
                    $table->unsignedBigInteger('requested_by')->nullable()->after('current_step_order');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'cut_meter_reading')) {
                    $table->decimal('cut_meter_reading', 12, 2)->nullable()->after('requested_by');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'cut_at')) {
                    $table->timestamp('cut_at')->nullable()->after('cut_meter_reading');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'cut_by')) {
                    $table->unsignedBigInteger('cut_by')->nullable()->after('cut_at');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'reconnect_requested_at')) {
                    $table->timestamp('reconnect_requested_at')->nullable()->after('cut_by');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'installed_meter_reading')) {
                    $table->decimal('installed_meter_reading', 12, 2)->nullable()->after('reconnect_requested_at');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'new_factory_no')) {
                    $table->string('new_factory_no', 100)->nullable()->after('installed_meter_reading');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'reconnect_fee')) {
                    $table->decimal('reconnect_fee', 10, 2)->default(0)->after('new_factory_no');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'reconnected_at')) {
                    $table->timestamp('reconnected_at')->nullable()->after('reconnect_fee');
                }
                if (!Schema::hasColumn('tw_cutmeter', 'installed_by')) {
                    $table->unsignedBigInteger('installed_by')->nullable()->after('reconnected_at');
                }
            });
        }

        // 3. ตารางเก็บลำดับขั้นการอนุมัติตัด/ต่อมิเตอร์
        if (!Schema::hasTable('tw_cutmeter_approvals')) {
            Schema::create('tw_cutmeter_approvals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('cutmeter_id')->index();
                $table->string('phase', 20)->default('cut')->index(); // 'cut' | 'reconnect'
                $table->unsignedBigInteger('approval_workflow_id');
                $table->integer('step_order')->default(1);
                $table->string('step_name', 150)->nullable();
                $table->unsignedBigInteger('approver_id')->nullable();
                $table->string('status', 20)->default('PENDING')->index(); // PENDING, APPROVED, REJECTED, CANCELLED
                $table->text('comment')->nullable();
                $table->timestamp('action_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tw_cutmeter_approvals');

        if (Schema::hasTable('tw_cutmeter')) {
            Schema::table('tw_cutmeter', function (Blueprint $table) {
                $cols = [
                    'org_id_fk', 'doc_no', 'request_type', 'reason', 'requires_workflow',
                    'approval_workflow_id', 'current_step_order', 'requested_by',
                    'cut_meter_reading', 'cut_at', 'cut_by',
                    'reconnect_requested_at', 'installed_meter_reading', 'new_factory_no',
                    'reconnect_fee', 'reconnected_at', 'installed_by',
                ];
                foreach ($cols as $c) {
                    if (Schema::hasColumn('tw_cutmeter', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
    }
};
