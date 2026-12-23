<?php

namespace App\Models\Tabwater;

use App\Models\User;
use App\Models\Tabwater\InvoicePeriod;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwAccTransactions;
use App\Traits\BelongsToOrganization; // <--- เรียกใช้แค่ตัวนี้พอ
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class TwInvoice extends Model
{
    // ใช้แค่ BelongsToOrganization ตัวเดียว (มันสลับ DB ให้แล้ว)
    use HasFactory, BelongsToOrganization;

    protected $table = 'tw_invoice';
    public $timestamps = false;

    protected $fillable = [
        'id',
        'org_id_fk', // ต้องมี column นี้ใน DB ตามที่คุยกัน
        'inv_no',
        'inv_period_id_fk',
        'meter_id_fk',
        'lastmeter',
        'water_used',
        'reserve_meter',
        'inv_type',
        'paid',
        'vat',
        'totalpaid',
        'acc_trans_id_fk',
        'currentmeter',
        'recorder_id',
        'meter_recorded_at',
        'meter_photo_url',
        'previous_balance',
        'status',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'meter_recorded_at' => 'datetime',
    ];

    protected $appends = [
        'full_inv_no',
    ];

    protected static array $orgBudgetPrefixCache = [];

    public function tw_meter_infos()
    {
        return $this->belongsTo(TwMeterInfos::class, 'meter_id_fk', 'meter_id');
    }
    public function invoice_period()
    {
        return $this->belongsTo(InvoicePeriod::class, 'inv_period_id_fk', 'id');
    }

    public function tw_acc_transactions()
    {
        return $this->belongsTo(TwAccTransactions::class, 'acc_trans_id_fk', 'id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorder_id', 'id');
    }

    /**
     * สร้าง Prefix เลขที่ใบแจ้งหนี้จาก organizations.org_code + ปีงบประมาณ 2 หลักท้าย
     * รูปแบบ: INV-{org_code}-{yy}-  (เช่น INV-SWAT1-70-)
     */
    public static function getOrgBudgetPrefix(int $budgetYearId, int $orgId): string
    {
        $cacheKey = "{$orgId}_{$budgetYearId}";
        if (isset(self::$orgBudgetPrefixCache[$cacheKey])) {
            return self::$orgBudgetPrefixCache[$cacheKey];
        }

        $orgCode = DB::table('organizations')->where('id', $orgId)->value('org_code');
        $orgPrefix = !empty($orgCode)
            ? trim((string) $orgCode)
            : str_pad((string) $orgId, 4, '0', STR_PAD_LEFT);

        $budgetYearName = '';
        if ($budgetYearId > 0) {
            $budgetYearName = (string) (DB::table('budget_year')->where('id', $budgetYearId)->value('budgetyear_name') ?? '');
        }
        if ($budgetYearName === '') {
            $budgetYearName = (string) (DB::table('budget_year')
                ->where('org_id_fk', $orgId)
                ->where('status', 'active')
                ->value('budgetyear_name') ?? ((int) date('Y') + 543));
        }

        $yy = substr($budgetYearName, -2);
        return self::$orgBudgetPrefixCache[$cacheKey] = "INV-{$orgPrefix}-{$yy}-";
    }

    /**
     * หาเลข Running สูงสุด (5 หลักท้าย) ภายในปีงบประมาณเดียวกันขององค์กรจากคอลัมน์ inv_no โดยตรง
     * - เช็คจาก prefix {org_code}{yy}% ในคอลัมน์ inv_no คอลัมน์เดียว
     * - เมื่อตั้งปีงบประมาณใหม่ (yy เปลี่ยน) จะไม่พบ prefix ใหม่ และคืนค่า 0 เพื่อเริ่มนับ 1 (00001) ใหม่อัตโนมัติ
     */
    public static function getMaxInvNoInBudgetYear(int $budgetYearId, int $orgId): int
    {
        if ($orgId <= 0) {
            return 0;
        }

        // prefix ใหม่: INV-{org_code}-{yy}-
        $newPrefix = self::getOrgBudgetPrefix($budgetYearId, $orgId);

        // prefix เก่า: {org_code}{yy}  (derive กลับจาก prefix ใหม่) — รองรับ server ที่ยังไม่ reformat
        $oldPrefix = str_replace('-', '', preg_replace('/^INV-/', '', $newPrefix));

        // 1) max running ของ format ใหม่
        $maxNew = self::withoutGlobalScopes()
            ->where('inv_no', 'like', $newPrefix . '%')
            ->max('inv_no');
        $runNew = $maxNew ? (int) substr((string) $maxNew, strlen($newPrefix)) : 0;

        // 2) max running ของ format เก่า (เช่น SWAT170xxxxx)
        $maxOld = self::withoutGlobalScopes()
            ->where('inv_no', 'like', $oldPrefix . '%')
            ->where('inv_no', 'not like', 'INV-%')
            ->max('inv_no');
        $runOld = 0;
        if ($maxOld) {
            $rest = substr((string) $maxOld, strlen($oldPrefix));
            if ($rest !== '' && ctype_digit($rest)) {
                $runOld = (int) $rest;
            }
        }

        return max($runNew, $runOld);
    }

    /**
     * สร้างรหัสเลขใบแจ้งหนี้อ้างอิงรูปแบบใหม่ INV-{org_code}-{yy}-{00001} (เช่น INV-SWAT1-70-00588)
     * - ถ้า inv_no เป็น format ใหม่อยู่แล้ว (INV-...) คืนค่าเดิม
     * - ถ้า inv_no เป็น format เก่า {org_code}{yy}{00001} -> แปลงให้ตรงกัน
     * - ถ้าไม่มี inv_no -> ใช้ id (pad 5) เป็นเลขรัน + ปีงบประมาณจาก invoice_period
     */
    public static function formatInvoiceRef(?object $invoice, ?string $fallbackBudgetYear = null): string
    {
        $rawId = $invoice ? ($invoice->id ?? $invoice->inv_id ?? null) : null;
        $invNo = trim((string) ($invoice->inv_no ?? ''));

        if (empty($rawId) && $invNo === '') {
            return '-';
        }

        // format ใหม่แล้ว (INV-...) -> คืนค่าเดิม
        if ($invNo !== '' && stripos($invNo, 'INV-') === 0) {
            return $invNo;
        }

        // org_code
        $orgId = (int) ($invoice->org_id_fk ?? (function_exists('getAuthOrgId') ? getAuthOrgId() : 0));
        $orgCode = $orgId > 0 ? (string) (DB::table('organizations')->where('id', $orgId)->value('org_code') ?? '') : '';
        if ($orgCode === '') {
            $orgCode = str_pad((string) $orgId, 4, '0', STR_PAD_LEFT);
        }

        // แยก yy / running จาก inv_no format เก่า {org_code}{yy}{00001} (ถ้าทำได้)
        $yy = null;
        $running = null;
        if ($invNo !== '' && $orgCode !== '' && str_starts_with($invNo, $orgCode)) {
            $rest = substr($invNo, strlen($orgCode));
            $maybeYy = substr($rest, 0, 2);
            $maybeRun = substr($rest, 2);
            if ($maybeYy !== '' && $maybeRun !== '' && ctype_digit($maybeYy) && ctype_digit($maybeRun)) {
                $yy = $maybeYy;
                $running = (int) $maybeRun;
            }
        }

        // fallback: หาปีงบประมาณจาก invoice_period / budget_year
        if ($yy === null) {
            $budgetYearName = '';
            if (isset($invoice->invoice_period) && isset($invoice->invoice_period->budgetyear)) {
                $budgetYearName = (string) ($invoice->invoice_period->budgetyear->budgetyear_name ?? '');
            }
            if ($budgetYearName === '' && !empty($fallbackBudgetYear)) {
                $fallbackDigits = preg_replace('/\D+/', '', (string) $fallbackBudgetYear);
                if (strlen($fallbackDigits) >= 2) {
                    $budgetYearName = $fallbackDigits;
                }
            }
            if ($budgetYearName === '') {
                $periodId = (int) ($invoice->inv_period_id_fk ?? 0);
                if ($periodId > 0) {
                    $budgetYearName = (string) (DB::table('invoice_period as ip')
                        ->join('budget_year as by', 'ip.budgetyear_id', '=', 'by.id')
                        ->where('ip.id', $periodId)
                        ->value('by.budgetyear_name') ?? '');
                }
            }
            if ($budgetYearName === '') {
                $budgetYearName = (string) (DB::table('budget_year')
                    ->when($orgId > 0, fn ($q) => $q->where('org_id_fk', $orgId))
                    ->where('status', 'active')
                    ->value('budgetyear_name') ?? ((int) date('Y') + 543));
            }
            $digits = preg_replace('/\D+/', '', $budgetYearName) ?: (string) ((int) date('Y') + 543);
            $yy = substr($digits, -2);
        }

        if ($running === null) {
            $running = (int) ($rawId ?: 0);
        }

        return 'INV-' . $orgCode . '-' . $yy . '-' . str_pad((string) $running, 5, '0', STR_PAD_LEFT);
    }

    /**
     * สร้างรหัส inv_no รูปแบบ {org_code}{yy}{00001} เช่น SWAT17000001
     */
    public static function formatBudgetInvNo(int $budgetYearId, int $orgId, int $runningNo): string
    {
        $prefix = self::getOrgBudgetPrefix($budgetYearId, $orgId);
        return $prefix . str_pad((string) $runningNo, 5, '0', STR_PAD_LEFT);
    }

    public function getFullInvNoAttribute(): string
    {
        $invNo = (string) ($this->attributes['inv_no'] ?? '');
        if ($invNo !== '' && !ctype_digit($invNo)) {
            return $invNo;
        }
        if (strlen($invNo) >= 7) {
            return $invNo;
        }

        $orgId = (int) ($this->attributes['org_id_fk']
            ?? ($this->relationLoaded('tw_meter_infos') ? ($this->tw_meter_infos->org_id_fk ?? 0) : 0)
            ?? (function_exists('getAuthOrgId') ? getAuthOrgId() : 0));
        $periodId = (int) ($this->attributes['inv_period_id_fk'] ?? 0);
        $budgetYearId = $periodId > 0
            ? (int) (DB::table('invoice_period')->where('id', $periodId)->value('budgetyear_id') ?? 0)
            : 0;

        return self::formatBudgetInvNo($budgetYearId, $orgId, (int) ($invNo ?: ($this->attributes['id'] ?? 0)));
    }

    /**
     * แปลงค่าค้นหาเลขใบเสร็จ (รองรับทั้งพิมพ์รหัสเต็ม เช่น "SWAT17000339"
     * หรือพิมพ์เฉพาะเลขรันท้าย เช่น "339" / "00339")
     */
    public static function applyInvNoFilter($query, string $input)
    {
        $clean = trim($input);
        if ($clean === '') {
            return $query;
        }

        // ถ้าพิมพ์แต่ตัวเลขสั้นๆ (เช่น 339 หรือ 00339) ให้ค้นหาลงท้ายด้วย 00339 หรือเท่ากับค่าที่พิมพ์
        if (ctype_digit($clean) && strlen($clean) <= 5) {
            $padded = str_pad($clean, 5, '0', STR_PAD_LEFT);
            return $query->where(function ($q) use ($clean, $padded) {
                $q->where('inv_no', $clean)
                  ->orWhere('inv_no', 'like', '%' . $padded);
            });
        }

        return $query->where('inv_no', 'like', '%' . $clean . '%');
    }
    // ----------------------------------------------------------------------
    // ฟังก์ชัน Generate Invoice No (ปรับปรุงใหม่)
    // ----------------------------------------------------------------------
    public function generateInvNo($meter_id)
    {
        // $this->getConnectionName() เรียกใช้ได้เลย เพราะมาจาก Trait BelongsToOrganization
        $budgetyear = DB::connection($this->getConnectionName())
            ->table('budget_year')
            ->where('status', 'active')
            ->first();

        $budget_id = $budgetyear ? $budgetyear->id : 0;
        $budgetyear_id_str = str_pad($budget_id, 2, '0', STR_PAD_LEFT);

        // ใช้ self:: เพื่อให้ Trait ทำงาน (สลับ DB + กรอง Org)
        $last_inv = self::where('meter_id_fk', $meter_id)
            ->whereIn('status', ['owe', 'paid'])
            ->latest('id')
            ->first();

        $inv_running_no = '01';

        if ($last_inv) {
            $current_period_no = intval(substr($last_inv->inv_no, 2, 2));

            if ($last_inv->status == 'owe') {
                $inv_running_no = str_pad($current_period_no, 2, '0', STR_PAD_LEFT);
            } else {
                $inv_running_no = str_pad($current_period_no + 1, 2, '0', STR_PAD_LEFT);
            }
        }

        $meter_suffix = $this->createNumberString($meter_id);

        return $budgetyear_id_str . $inv_running_no . $meter_suffix;
    }

    private function createNumberString($number)
    {
        return str_pad($number, 4, '0', STR_PAD_LEFT);
    }
}
