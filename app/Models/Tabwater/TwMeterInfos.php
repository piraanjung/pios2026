<?php

namespace App\Models\Tabwater;

use App\Models\Admin\Organization;
use App\Models\Admin\Subzone;
use App\Models\Admin\Zone;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Traits\BelongsToOrganization;

class TwMeterInfos extends Model
{
    use HasFactory;
    use BelongsToOrganization;

    public $primaryKey = 'meter_id';
    protected $fillable = [
        "meter_id",
        "org_id_fk",
        "meter_address",
        'submeter_name',
        "user_id",
        "metertype_id",
        "undertake_zone_id",
        "undertake_subzone_id",
        "acceptance_date",
        "status",
        "payment_id",
        "recorder_id",
        'cutmeter',
        'factory_no',
        'inv_no_index',
        'last_meter_recording'
    ];
    protected $table = "tw_meter_infos";
    protected $appends = ['meternumber'];

    /**
     * สร้างรหัสมิเตอร์อัตโนมัติในรูปแบบ TW-001-0001 (TW-org_id_fk-meter_id)
     */
    public function getMeternumberAttribute($value = null): string
    {
        $org = Organization::find($this->attributes['org_id_fk'] ?? (function_exists('getAuthOrgId') ? getAuthOrgId() : 1));
        $orgId = $this->attributes['org_id_fk'] ?? (function_exists('getAuthOrgId') ? getAuthOrgId() : 1);
        $meterId = $this->attributes['meter_id'] ?? $this->attributes['id'] ?? 0;
        return sprintf('TW-%04d-%04d', (int) $org->org_tambon_id_fk, (int) $meterId);
    }

    /**
     * รองรับการเรียก $meter->id ให้คืนค่า meter_id เสมอ
     */
    public function getIdAttribute($value = null)
    {
        return $value ?? ($this->attributes['meter_id'] ?? null);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function meter_type()
    {
        return $this->belongsTo(TwMeterType::class, 'metertype_id', 'id');
    }

    public function undertake_zone()
    {
        return $this->belongsTo(Zone::class, 'undertake_zone_id');
    }

    public function undertake_subzone()
    {
        return $this->belongsTo(Subzone::class, 'undertake_subzone_id', 'id');
    }

    public function cutmeter()
    {
        return $this->hasMany(TwCutmeter::class, 'meter_id_fk', 'meter_id');
    }

    public function tw_invoices()
    {
        return $this->hasMany(TwInvoice::class, 'meter_id_fk', 'meter_id');
    }

    public function invoice()
    {
        return $this->hasMany(TwInvoice::class, 'meter_id_fk', 'meter_id');
    }

    public function invoice_temp()
    {
        return $this->hasMany(TwInvoice::class, 'meter_id_fk', 'meter_id');
    }

    public function invoice_currrent_inv_period()
    {
        return $this->hasOne(TwInvoice::class, 'meter_id_fk', 'meter_id')
                ->where('status', 'init')
                ->latestOfMany();
    }

    public function tw_invoice_history()
    {
        return $this->hasMany(TwInvoiceHistory::class, 'meter_id_fk', 'meter_id');
    }

    public function invoice_not_paid()
    {
        return $this->hasMany(TwInvoice::class, 'meter_id_fk', 'meter_id');
    }

    public function invoice_last_inctive_inv_period()
    {
        return $this->hasMany(TwInvoice::class, 'meter_id_fk', 'meter_id');
    }

    public function invoice_by_user_id()
    {
        return $this->hasMany(TwInvoice::class, 'meter_id_fk', 'meter_id');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'org_id_fk');
    }

    /**
     * ยกเลิกมิเตอร์และบิลค้างชำระแบบ Soft Delete (อัปเดต status = 'deleted' แทนการลบแถว)
     */
    public static function softDeleteMeter(int $meterId, ?int $orgId = null, bool $markUserDeletedIfEmpty = false, ?string $comment = null): self
    {
        return DB::transaction(function () use ($meterId, $orgId, $markUserDeletedIfEmpty, $comment) {
            $query = self::where('meter_id', $meterId);
            if ($orgId !== null && $orgId > 0) {
                $query->where('org_id_fk', $orgId);
            }
            $meter = $query->firstOrFail();

            $meter->status = 'deleted';
            if ($comment !== null) {
                $meter->comment = $comment;
            }
            $meter->save();

            TwInvoice::where('meter_id_fk', $meter->meter_id)
                ->when($orgId !== null && $orgId > 0, fn ($q) => $q->where('org_id_fk', $orgId))
                ->whereIn('status', ['init', 'invoice', 'owe'])
                ->update([
                    'status'     => 'deleted',
                    'updated_at' => now(),
                ]);

            TwInvoiceHistory::where('meter_id_fk', $meter->meter_id)
                ->when($orgId !== null && $orgId > 0, fn ($q) => $q->where('org_id_fk', $orgId))
                ->whereIn('status', ['init', 'invoice', 'owe'])
                ->update([
                    'status'     => 'deleted',
                    'updated_at' => now(),
                ]);

            $remainingMetersCount = self::where('user_id', $meter->user_id)
                ->when($orgId !== null && $orgId > 0, fn ($q) => $q->where('org_id_fk', $orgId))
                ->where('status', '!=', 'deleted')
                ->count();

            if ($remainingMetersCount === 0) {
                $user = User::find($meter->user_id);
                if ($user) {
                    if ($markUserDeletedIfEmpty && !$user->hasAnyRole(['admin', 'Admin', 'Super Admin'])) {
                        $user->update([
                            'status'     => 'deleted',
                            'updated_at' => now(),
                        ]);
                    }
                    if ($user->hasRole('Tabwater User')) {
                        $user->removeRole('Tabwater User');
                    }
                }
            }

            return $meter;
        });
    }
}
