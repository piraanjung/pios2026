<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ตัวจัดการเลขที่ใบเสร็จรับเงิน (เลขบนหัวใบเสร็จที่พิมพ์จริง)
 * - เลขรันต่อเนื่องต่อ org เก็บในตาราง tw_receipt_print_logs
 * - ค่าเริ่มต้น/เลขถัดไป = max(receipt_number) + 1
 * - ทุกครั้งที่พิมพ์จะบันทึก log 1 แถว (ใช้ตรวจสอบจำนวนพิมพ์กับจำนวนเล่มที่สั่งได้)
 */
class ReceiptNumberCounter
{
    public const PAD_LENGTH = 5;

    /**
     * org ที่ต้องหัก offset จาก tw_acc_transactions.id ก่อนแสดงเป็นเลขใบเสร็จ
     * org 4 (SWAT1 / เทศบาลตำบลสวาท): id 788 ต้องแสดงเป็น 584 → offset = 204
     * org อื่น ๆ ไม่ต้องหัก (ใช้ tw_acc_transactions.id ตรง ๆ)
     */
    public const RECEIPT_DISPLAY_OFFSETS_BY_ORG = [
        4 => 197,
    ];

    /**
     * แปลง tw_acc_transactions.id เป็นเลขที่แสดงบนใบเสร็จ (zero-pad 5 หลัก)
     */
    public static function displayReceiptNumber(int $accTransId, int $orgId): string
    {
        if ($accTransId <= 0) {
            return '';
        }

        $offset = self::RECEIPT_DISPLAY_OFFSETS_BY_ORG[$orgId] ?? 0;
        $number = max(1, $accTransId - $offset);

        return self::format($number);
    }

    public static function available(): bool
    {
        return Schema::hasTable('tw_receipt_print_logs');
    }

    /** เลขถัดไป (int) ของ org */
    public static function nextForOrg(int $orgId): int
    {
        if (!self::available()) {
            return 1;
        }
        $max = DB::table('tw_receipt_print_logs')
            ->where('org_id_fk', $orgId)
            ->max('receipt_number');

        return $max ? ((int) $max + 1) : 1;
    }

    /** จัดรูปแบบเป็นข้อความ (zero-pad 5 หลัก) */
    public static function format(int $number): string
    {
        return str_pad((string) $number, self::PAD_LENGTH, '0', STR_PAD_LEFT);
    }

    /** ดึงตัวเลขท้ายสุดออกจากข้อความ (เช่น "RC-00045" -> 45) */
    public static function parseNumber(?string $text): ?int
    {
        if ($text === null) {
            return null;
        }
        if (preg_match('/(\d+)\s*$/', trim($text), $m)) {
            return (int) $m[1];
        }
        return null;
    }

    /** บันทึกการพิมพ์ 1 ครั้ง (1 ใบเสร็จ) */
    public static function record(int $orgId, ?int $accTransId, string $receiptNo, ?int $userId = null): void
    {
        if (!self::available()) {
            return;
        }
        $now = now();
        DB::table('tw_receipt_print_logs')->insert([
            'org_id_fk'       => $orgId,
            'acc_trans_id_fk' => $accTransId,
            'receipt_no'      => $receiptNo,
            'receipt_number'  => self::parseNumber($receiptNo),
            'user_id'         => $userId,
            'printed_at'      => $now,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);
    }

    /** เลขที่ใบเสร็จล่าสุดที่ถูกบันทึกไว้ใน log ของ transaction นี้ */
    public static function latestForTransaction(int $accTransId): ?string
    {
        if ($accTransId <= 0 || !self::available()) {
            return null;
        }

        $receiptNo = DB::table('tw_receipt_print_logs')
            ->where('acc_trans_id_fk', $accTransId)
            ->orderByDesc('id')
            ->orderByDesc('printed_at')
            ->value('receipt_no');

        return ($receiptNo !== null && $receiptNo !== '') ? (string) $receiptNo : null;
    }

    /** จำนวนครั้งที่พิมพ์ทั้งหมดของ org */
    public static function printCount(int $orgId): int
    {
        if (!self::available()) {
            return 0;
        }
        return (int) DB::table('tw_receipt_print_logs')->where('org_id_fk', $orgId)->count();
    }
}
