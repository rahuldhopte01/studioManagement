<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'plan_id',
        'top_up_product_id',
        'item_type',
        'description',
        'quantity',
        'unit_amount',
        'line_total',
        'meta',
    ];

    protected $casts = [
        'unit_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
        'meta' => 'array',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function topUpProduct()
    {
        return $this->belongsTo(TopUpProduct::class);
    }
}
