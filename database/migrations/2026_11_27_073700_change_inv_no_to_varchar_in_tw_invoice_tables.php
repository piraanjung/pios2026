<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('tw_invoice', 'inv_no')) {
            DB::statement("ALTER TABLE `tw_invoice` MODIFY `inv_no` VARCHAR(30) NOT NULL DEFAULT ''");
        }
        if (Schema::hasColumn('tw_invoice_history', 'inv_no')) {
            DB::statement("ALTER TABLE `tw_invoice_history` MODIFY `inv_no` VARCHAR(30) NOT NULL DEFAULT ''");
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tw_invoice', 'inv_no')) {
            DB::statement("ALTER TABLE `tw_invoice` MODIFY `inv_no` INT(22) NOT NULL");
        }
        if (Schema::hasColumn('tw_invoice_history', 'inv_no')) {
            DB::statement("ALTER TABLE `tw_invoice_history` MODIFY `inv_no` INT(22) NOT NULL");
        }
    }
};
