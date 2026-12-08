<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $conn = Schema::connection('envsogo_main');
        if ($conn->hasTable('organizations')) {
            $conn->table('organizations', function (Blueprint $table) use ($conn) {
                if (!$conn->hasColumn('organizations', 'payment_qr_format')) {
                    $table->text('payment_qr_format')->nullable()->after('payment_qr_label');
                }
                if (!$conn->hasColumn('organizations', 'payment_qr_ref1_source')) {
                    $table->string('payment_qr_ref1_source', 32)->default('meter_id')->after('payment_qr_format');
                }
                if (!$conn->hasColumn('organizations', 'payment_qr_ref2_source')) {
                    $table->string('payment_qr_ref2_source', 32)->default('invoice_id')->after('payment_qr_ref1_source');
                }
                if (!$conn->hasColumn('organizations', 'payment_qr_ref_pad')) {
                    $table->unsignedSmallInteger('payment_qr_ref_pad')->default(18)->after('payment_qr_ref2_source');
                }
            });
        }
    }

    public function down(): void
    {
        $conn = Schema::connection('envsogo_main');
        if ($conn->hasTable('organizations')) {
            $conn->table('organizations', function (Blueprint $table) use ($conn) {
                foreach (['payment_qr_ref_pad', 'payment_qr_ref2_source', 'payment_qr_ref1_source', 'payment_qr_format'] as $col) {
                    if ($conn->hasColumn('organizations', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
