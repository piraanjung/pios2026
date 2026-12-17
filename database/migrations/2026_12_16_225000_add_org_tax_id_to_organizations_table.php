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
                if (!Schema::connection('envsogo_main')->hasColumn('organizations', 'org_tax_id')) {
                    $table->string('org_tax_id', 30)->nullable()->after('org_phone');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection('envsogo_main')->hasTable('organizations')) {
            Schema::connection('envsogo_main')->table('organizations', function (Blueprint $table) {
                if (Schema::connection('envsogo_main')->hasColumn('organizations', 'org_tax_id')) {
                    $table->dropColumn('org_tax_id');
                }
            });
        }
    }
};
