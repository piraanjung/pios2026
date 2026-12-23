<?php 

namespace App\Models\AnnualTrash; 

use App\Models\Admin\BudgetYear as AdminBudgetYear; 
use App\Models\KeptKaya\KpUserGroup; // เพิ่มการนำเข้า Model
use Illuminate\Database\Eloquent\Factories\HasFactory; 
use Illuminate\Database\Eloquent\Model; 

class AnnualTrashPayratePerMonth extends Model 
{ 
    use HasFactory; 

    protected $table = 'annual_trash_payrate_permonth'; 

    public const RATE_MODE_EQUAL = 'equal';
    public const RATE_MODE_CUSTOM = 'custom';

    public const MONTH_LABELS = [
        1 => 'มกราคม',
        2 => 'กุมภาพันธ์',
        3 => 'มีนาคม',
        4 => 'เมษายน',
        5 => 'พฤษภาคม',
        6 => 'มิถุนายน',
        7 => 'กรกฎาคม',
        8 => 'สิงหาคม',
        9 => 'กันยายน',
        10 => 'ตุลาคม',
        11 => 'พฤศจิกายน',
        12 => 'ธันวาคม',
    ];

    /** ลำดับเดือนตามปีงบประมาณ (ต.ค. -> ก.ย.) */
    public const FISCAL_MONTH_ORDER = [10, 11, 12, 1, 2, 3, 4, 5, 6, 7, 8, 9];

    /**
     * คืนค่าเดือนเรียงตามปีงบประมาณ พร้อมปี พ.ศ. 2 หลักท้าย
     * เช่น ปีงบประมาณ 2570 => [10 => 'ตุลาคม 69', 11 => 'พฤศจิกายน 69', 12 => 'ธันวาคม 69',
     *                            1 => 'มกราคม 70', ..., 9 => 'กันยายน 70']
     * key ของ array ยังเป็นเดือน calendar (1..12) เพื่อใช้ lookup รายเดือน
     */
    public static function fiscalMonths(?string $budgetYearName = null): array
    {
        $beYear = (int) preg_replace('/\D+/', '', (string) $budgetYearName);
        if ($beYear < 2400) {
            $now = now();
            $beYear = (int) $now->year + 543;
            if ((int) $now->month >= 10) {
                $beYear++;
            }
        }

        $months = [];
        foreach (self::FISCAL_MONTH_ORDER as $month) {
            $monthBeYear = $month >= 10 ? ($beYear - 1) : $beYear;
            $months[$month] = self::MONTH_LABELS[$month] . ' ' . substr((string) $monthBeYear, -2);
        }

        return $months;
    }

    protected $fillable = [ 
        'id', 
        'org_id_fk',
        'kp_usergroup_idfk', 
        'budgetyear_idfk', 
        'payrate_permonth',
        'rate_mode',
        'monthly_rates',
        'vat', 
        'status', 
        'deleted' 
    ]; 

    protected $casts = [
        'monthly_rates' => 'array',
    ];

    /** โหมดแยกอัตราตามเดือนหรือไม่ */
    public function isCustomMonthly(): bool
    {
        return ($this->rate_mode ?? self::RATE_MODE_EQUAL) === self::RATE_MODE_CUSTOM
            && !empty($this->monthly_rates);
    }

    /**
     * อัตราค่าบริการรายเดือนแบบครบ 12 เดือน (key 1..12 = ม.ค..ธ.ค.)
     * โหมด equal จะคืนค่า payrate_permonth ทุกเดือน
     */
    public function monthlyRates(): array
    {
        $rates = [];
        $raw = is_array($this->monthly_rates) ? $this->monthly_rates : [];
        $fallback = (float) $this->payrate_permonth;

        for ($month = 1; $month <= 12; $month++) {
            if ($this->isCustomMonthly()) {
                $value = $raw[$month] ?? $raw[(string) $month] ?? null;
                $rates[$month] = round((float) ($value ?? 0), 2);
            } else {
                $rates[$month] = round($fallback, 2);
            }
        }

        return $rates;
    }

    /** อัตราค่าบริการรายเดือน เรียงตามลำดับปีงบประมาณ (ต.ค. -> ก.ย.) โดย key ยังเป็นเดือน calendar */
    public function monthlyRatesFiscalOrder(): array
    {
        $rates = $this->monthlyRates();
        $ordered = [];
        foreach (self::FISCAL_MONTH_ORDER as $month) {
            $ordered[$month] = $rates[$month] ?? 0.0;
        }

        return $ordered;
    }

    /** อัตราค่าบริการของเดือนนั้น (calendar month 1..12) */
    public function monthlyRateFor(int $calendarMonth): float
    {
        $rates = $this->monthlyRates();
        return (float) ($rates[$calendarMonth] ?? 0);
    }

    /** ยอดรวมทั้งปี = ผลรวมอัตราของทั้ง 12 เดือน */
    public function annualTotal(): float
    {
        return round((float) array_sum($this->monthlyRates()), 2);
    }

    /** อัตราเฉลี่ยต่อเดือน (ใช้แสดงผล/เก็บใน month_fee เดิม) */
    public function averageMonthlyRate(): float
    {
        return round($this->annualTotal() / 12, 2);
    }

    /** snapshot รายเดือนสำหรับเก็บลง subscription (null = โหมดเท่ากันทุกเดือน) */
    public function toMonthlyFeesArray(): ?array
    {
        return $this->isCustomMonthly() ? $this->monthlyRates() : null;
    }

    public function budgetyear() 
    { 
        return $this->belongsTo(AdminBudgetYear::class, 'budgetyear_idfk', 'id'); 
    } 

    // เพิ่ม Relationship เชื่อมต่อไปยังกลุ่มผู้ใช้งาน/ผู้เสียค่าธรรมเนียม
    public function kp_usergroup() 
    { 
        return $this->belongsTo(KpUserGroup::class, 'kp_usergroup_idfk', 'id'); 
    } 

    // Alias สำหรับ camelCase
    public function kpUsergroup() 
    { 
        return $this->kp_usergroup(); 
    } 
}