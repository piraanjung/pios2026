<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('tw_notifies', function (Blueprint $table) {
            // Add columns (can't use change() without DBAL)
            if (!Schema::hasColumn('tw_notifies', 'org_id_fk')) {
                $table->string('org_id_fk')->nullable();
            }
            if (!Schema::hasColumn('tw_notifies', 'reporter_name')) {
                $table->string('reporter_name')->nullable();
            }
            if (!Schema::hasColumn('tw_notifies', 'reporter_phone')) {
                $table->string('reporter_phone')->nullable();
            }

            // Drop staff_id if it exists
            if (Schema::hasColumn('tw_notifies', 'staff_id')) {
                $table->dropColumn('staff_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('tw_notifies', function (Blueprint $table) {
            $table->dropColumn(['org_id_fk', 'reporter_name', 'reporter_phone']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            
            // ใส่คืนกรณี Rollback
            $table->unsignedBigInteger('staff_id')->nullable();
        });
    }
};
