<?php

namespace App\Models\Tabwater;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TwOwePaperBatchItem extends Model
{
    use HasFactory;

    protected $table = 'tw_owepaper_batch_items';

    protected $fillable = [
        'batch_id',
        'meter_id_fk',
        'invoice_ids',
        'months_count',
        'total_amount',
        'period_breakdown',
    ];

    protected $casts = [
        'invoice_ids' => 'array',
        'period_breakdown' => 'array',
        'months_count' => 'integer',
        'total_amount' => 'float',
    ];

    public function batch()
    {
        return $this->belongsTo(TwOwePaperBatch::class, 'batch_id');
    }

    public function meter()
    {
        return $this->belongsTo(TwMeterInfos::class, 'meter_id_fk', 'meter_id');
    }
}
