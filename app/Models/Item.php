<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'category_id',
        'supplier_id',
        'unit',
        'purchase_price',
        'selling_price',
        'initial_stock',
        'current_stock',
        'min_stock',
        'ordering_cost',
        'holding_cost_percent',
        'lead_time_days',
        'safety_stock',
        'reorder_point',
        'eoq_qty',
        'abc_class',
        'location',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'ordering_cost' => 'decimal:2',
            'holding_cost_percent' => 'decimal:2',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function transactionItems()
    {
        return $this->hasMany(StockTransactionItem::class);
    }

    public function purchaseOrderItems()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function opnameItems()
    {
        return $this->hasMany(StockOpnameItem::class);
    }

    public function effectiveLeadTime(): int
    {
        return (int) ($this->lead_time_days ?? $this->supplier?->lead_time_days ?? 3);
    }

    public function effectiveThreshold(): int
    {
        return max((int) $this->reorder_point, (int) $this->min_stock);
    }

    public function stockStatus(): string
    {
        if ($this->current_stock <= 0) {
            return 'habis';
        }
        if ($this->current_stock <= $this->effectiveThreshold()) {
            return 'kritis';
        }

        return 'aman';
    }

    public function inventoryValue(): float
    {
        return (float) $this->current_stock * (float) $this->purchase_price;
    }
}
