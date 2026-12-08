<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kiosks') && !Schema::hasColumn('kiosks', 'config')) {
            Schema::table('kiosks', function (Blueprint $table) {
                $table->json('config')->nullable()->after('last_error_summary');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kiosks') && Schema::hasColumn('kiosks', 'config')) {
            Schema::table('kiosks', function (Blueprint $table) {
                $table->dropColumn('config');
            });
        }
    }
};
