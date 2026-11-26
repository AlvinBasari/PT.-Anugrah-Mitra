<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'type',
        'transaction_date',
        'supplier_id',
        'purchase_order_id',
        'recipient',
        'notes',
        'user_id',
        'total_quantity',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(StockTransactionItem::class);
    }

    public static function generateInvoiceNumber(string $type): string
    {
        $prefix = $type === 'in' ? 'IN' : 'OUT';
        $date = now()->format('Ymd');
        $last = static::where('invoice_number', 'like', "{$prefix}-{$date}-%")
            ->orderByDesc('id')
            ->first();

        $seq = 1;
        if ($last) {
            $parts = explode('-', $last->invoice_number);
            $seq = ((int) end($parts)) + 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $date, $seq);
    }
}
