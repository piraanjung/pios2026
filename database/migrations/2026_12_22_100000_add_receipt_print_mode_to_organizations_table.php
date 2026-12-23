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
                if (!Schema::connection('envsogo_main')->hasColumn('organizations', 'receipt_print_mode')) {
                    $table->string('receipt_print_mode', 20)->nullable()->default('preprinted')->after('vat');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('envsogo_main')->hasTable('organizations')) {
            Schema::connection('envsogo_main')->table('organizations', function (Blueprint $table) {
                if (Schema::connection('envsogo_main')->hasColumn('organizations', 'receipt_print_mode')) {
                    $table->dropColumn('receipt_print_mode');
                }
            });
        }
    }
};
