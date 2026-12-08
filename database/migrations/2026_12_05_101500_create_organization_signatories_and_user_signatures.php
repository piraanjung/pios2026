<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'signature_img')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('signature_img', 255)->nullable()->after('image');
            });
        }

        if (!Schema::hasTable('organization_signatories')) {
            Schema::create('organization_signatories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('org_id_fk')->index();
                $table->string('position_key', 60)->nullable()->index();
                $table->string('position_title', 191);
                $table->unsignedBigInteger('role_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('display_name', 255)->nullable();
                $table->string('signature_img', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_signatories');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'signature_img')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('signature_img');
            });
        }
    }
};
