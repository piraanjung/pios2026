<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('page_tours')) {
            Schema::table('page_tours', function (Blueprint $table) {
                if (!Schema::hasColumn('page_tours', 'parent_id')) {
                    $table->unsignedBigInteger('parent_id')->nullable()->index()->after('tour_key');
                }
                if (!Schema::hasColumn('page_tours', 'menu_group')) {
                    $table->string('menu_group', 60)->default('tabwater')->index()->after('parent_id');
                }
                if (!Schema::hasColumn('page_tours', 'menu_label')) {
                    $table->string('menu_label', 255)->nullable()->after('title');
                }
                if (!Schema::hasColumn('page_tours', 'sort_order')) {
                    $table->integer('sort_order')->default(0)->index()->after('is_active');
                }
                if (!Schema::hasColumn('page_tours', 'show_in_manual')) {
                    $table->boolean('show_in_manual')->default(true)->index()->after('sort_order');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('page_tours')) {
            Schema::table('page_tours', function (Blueprint $table) {
                $cols = ['parent_id', 'menu_group', 'menu_label', 'sort_order', 'show_in_manual'];
                foreach ($cols as $col) {
                    if (Schema::hasColumn('page_tours', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
