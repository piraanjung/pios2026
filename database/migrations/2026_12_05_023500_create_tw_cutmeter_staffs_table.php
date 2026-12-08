<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tw_cutmeter') && !Schema::hasColumn('tw_cutmeter', 'install_operate_by')) {
            Schema::table('tw_cutmeter', function (Blueprint $table) {
                $table->string('install_operate_by', 255)->nullable()->after('operate_by')
                    ->comment('รหัส staffs ผู้ติดตั้งกลับ ถ้า >1 ใช้ | แยก');
            });
        }

        if (!Schema::hasTable('tw_cutmeter_staffs')) {
            Schema::create('tw_cutmeter_staffs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('cutmeter_id')->index();
                $table->unsignedBigInteger('org_id_fk')->nullable()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('task_type', 20)->default('cut')->index(); // 'cut' | 'reconnect'
                $table->timestamp('performed_at')->nullable();
                $table->timestamps();

                $table->unique(['cutmeter_id', 'user_id', 'task_type'], 'uniq_cutmeter_staff_task');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tw_cutmeter_staffs');
        if (Schema::hasTable('tw_cutmeter') && Schema::hasColumn('tw_cutmeter', 'install_operate_by')) {
            Schema::table('tw_cutmeter', function (Blueprint $table) {
                $table->dropColumn('install_operate_by');
            });
        }
    }
};
