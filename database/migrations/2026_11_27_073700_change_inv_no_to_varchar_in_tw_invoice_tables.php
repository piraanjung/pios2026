<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `tw_invoice` MODIFY `inv_no` VARCHAR(30) NOT NULL DEFAULT ''");
        DB::statement("ALTER TABLE `tw_invoice_history` MODIFY `inv_no` VARCHAR(30) NOT NULL DEFAULT ''");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `tw_invoice` MODIFY `inv_no` INT(22) NOT NULL");
        DB::statement("ALTER TABLE `tw_invoice_history` MODIFY `inv_no` INT(22) NOT NULL");
    }
};
