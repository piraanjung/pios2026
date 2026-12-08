<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('envsogo_main');
        if (!$schema->hasTable('organizations')) {
            return;
        }

        $schema->table('organizations', function (Blueprint $table) use ($schema) {
            if (!$schema->hasColumn('organizations', 'payment_qr_type')) {
                $table->string('payment_qr_type', 30)->default('none')->after('vat');
            }
            if (!$schema->hasColumn('organizations', 'payment_qr_id')) {
                $table->string('payment_qr_id', 50)->nullable()->after('payment_qr_type');
            }
            if (!$schema->hasColumn('organizations', 'payment_qr_img')) {
                $table->string('payment_qr_img', 191)->nullable()->after('payment_qr_id');
            }
            if (!$schema->hasColumn('organizations', 'payment_qr_label')) {
                $table->string('payment_qr_label', 191)->nullable()->after('payment_qr_img');
            }
        });
    }

    public function down(): void
    {
        $schema = Schema::connection('envsogo_main');
        if (!$schema->hasTable('organizations')) {
            return;
        }

        $schema->table('organizations', function (Blueprint $table) use ($schema) {
            foreach (['payment_qr_label', 'payment_qr_img', 'payment_qr_id', 'payment_qr_type'] as $column) {
                if ($schema->hasColumn('organizations', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
