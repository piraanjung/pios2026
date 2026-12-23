<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ล้าง acc_trans_id_fk ที่ค้างผิดปกติบน tw_invoice (ข้อมูล import ไม่ sync กับ tw_acc_transactions)
     *  1) dangling: ชี้ไป transaction ที่ไม่มีอยู่จริง -> NULL
     *  2) wrong-meter: invoice ยังไม่ชำระ แต่ชี้ไป transaction ของ meter อื่น -> NULL
     * ไม่แตะ placeholder ที่ถูกต้อง (meter เดียวกัน, paidsum=0) และไม่แก้ updated_at
     */
    public function up(): void
    {
        if (!Schema::hasTable('tw_invoice') || !Schema::hasColumn('tw_invoice', 'acc_trans_id_fk')) {
            return;
        }

        // 1) dangling references
        $danglingIds = DB::table('tw_invoice as i')
            ->leftJoin('tw_acc_transactions as a', 'i.acc_trans_id_fk', '=', 'a.id')
            ->where('i.acc_trans_id_fk', '>', 0)
            ->whereNull('a.id')
            ->pluck('i.id');

        if ($danglingIds->isNotEmpty()) {
            DB::table('tw_invoice')->whereIn('id', $danglingIds)->update(['acc_trans_id_fk' => null]);
        }

        // 2) wrong-meter (invoice unpaid แต่ link ไป transaction ของ meter อื่น)
        $wrongMeterIds = DB::table('tw_invoice as i')
            ->join('tw_acc_transactions as a', 'i.acc_trans_id_fk', '=', 'a.id')
            ->where('i.status', '!=', 'paid')
            ->whereColumn('i.meter_id_fk', '<>', 'a.meter_id_fk')
            ->pluck('i.id');

        if ($wrongMeterIds->isNotEmpty()) {
            DB::table('tw_invoice')->whereIn('id', $wrongMeterIds)->update(['acc_trans_id_fk' => null]);
        }
    }

    public function down(): void
    {
        // one-way data cleanup; no-op
    }
};
