<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * เพิ่มเลขที่ใบเสร็จรับเงิน (receipt_no) ระดับหัวใบเสร็จ
     * 1 ใบเสร็จ (tw_acc_transactions) สามารถผูกได้หลายใบแจ้งหนี้ (tw_invoices ผ่าน acc_trans_id_fk)
     *
     * รูปแบบ: RC-{org_code}-{yy}-{00001}  (yy = 2 หลักท้ายของปี พ.ศ. ของวันที่รับเงิน, รัน 5 หลัก)
     * ข้อมูลเดิม: ใช้ id ของ tw_acc_transactions (acc_trans_id_fk) เป็นเลขรัน
     */
    public function up(): void
    {
        if (Schema::hasTable('tw_acc_transactions') && !Schema::hasColumn('tw_acc_transactions', 'receipt_no')) {
            Schema::table('tw_acc_transactions', function (Blueprint $table) {
                $table->string('receipt_no', 50)->nullable()->after('id');
            });
        }

        $this->backfillReceiptNo();
    }

    public function down(): void
    {
        if (Schema::hasTable('tw_acc_transactions') && Schema::hasColumn('tw_acc_transactions', 'receipt_no')) {
            Schema::table('tw_acc_transactions', function (Blueprint $table) {
                $table->dropColumn('receipt_no');
            });
        }
    }

    private function backfillReceiptNo(): void
    {
        if (!Schema::hasTable('tw_acc_transactions') || !Schema::hasColumn('tw_acc_transactions', 'receipt_no')) {
            return;
        }

        $orgIds = DB::table('tw_acc_transactions')
            ->select('org_id_fk')
            ->whereNull('receipt_no')
            ->whereNotNull('org_id_fk')
            ->distinct()
            ->pluck('org_id_fk');

        foreach ($orgIds as $orgId) {
            $orgId = (int) $orgId;
            $orgCode = (string) (DB::table('organizations')->where('id', $orgId)->value('org_code') ?: 'ORG');

            $budgetYearName = (string) (DB::table('budget_year')
                ->where('org_id_fk', $orgId)
                ->where('status', 'active')
                ->value('budgetyear_name') ?? '');
            if ($budgetYearName === '') {
                $budgetYearName = (string) ((int) date('Y') + 543);
            }
            $yy = substr($budgetYearName, -2);
            $seqYear = ctype_digit($budgetYearName) ? (int) $budgetYearName : (int) date('Y');

            // ใช้ id (acc_trans_id_fk) เป็นเลขรันของข้อมูลเดิม
            // yy = 2 หลักท้ายของปี พ.ศ. ของวันที่รับเงิน (created_at), ถ้าไม่มีใช้ปีงบประมาณ active
            DB::statement(
                "UPDATE tw_acc_transactions
                    SET receipt_no = CONCAT('RC-', ?, '-', RIGHT(YEAR(created_at) + 543, 2), '-', LPAD(id, GREATEST(5, CHAR_LENGTH(id)), '0'))
                  WHERE org_id_fk = ? AND receipt_no IS NULL AND created_at IS NOT NULL",
                [$orgCode, $orgId]
            );
            DB::statement(
                "UPDATE tw_acc_transactions
                    SET receipt_no = CONCAT('RC-', ?, '-', ?, '-', LPAD(id, GREATEST(5, CHAR_LENGTH(id)), '0'))
                  WHERE org_id_fk = ? AND receipt_no IS NULL",
                [$orgCode, $yy, $orgId]
            );

            // seed sequence ให้ใบใหม่รันต่อจาก max id
            $maxId = (int) DB::table('tw_acc_transactions')->where('org_id_fk', $orgId)->max('id');
            if ($maxId > 0 && Schema::hasTable('org_invoice_sequences')) {
                $existing = DB::table('org_invoice_sequences')
                    ->where('org_id_fk', $orgId)
                    ->where('year', $seqYear)
                    ->value('last_running_no');

                $newLast = max((int) ($existing ?? 0), $maxId);

                if ($existing !== null) {
                    DB::table('org_invoice_sequences')
                        ->where('org_id_fk', $orgId)
                        ->where('year', $seqYear)
                        ->update(['last_running_no' => $newLast, 'updated_at' => now()]);
                } else {
                    DB::table('org_invoice_sequences')->insert([
                        'org_id_fk' => $orgId,
                        'year' => $seqYear,
                        'last_running_no' => $newLast,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }
};
