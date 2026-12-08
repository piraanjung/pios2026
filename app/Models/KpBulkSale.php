<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpBulkSale extends Model
{
    protected $table = 'kp_bulk_sales';

    protected $fillable = [
        'org_id_fk',
        'sale_date',
        'buyer_name',
        'total_cost',
        'total_revenue',
        'profit_amount',
        'receipt_image',
        'recorder_id',
        'note',
    ];

    public function details()
    {
        return $this->hasMany(KpBulkSaleDetail::class, 'bulk_sale_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorder_id');
    }
}
