<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class LowStockRopNotification extends Notification
{
    use Queueable;

    public function __construct(public Item $item)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'item_id' => $this->item->id,
            'item_code' => $this->item->code,
            'item_name' => $this->item->name,
            'current_stock' => $this->item->current_stock,
            'reorder_point' => $this->item->effectiveThreshold(),
            'eoq_qty' => $this->item->eoq_qty,
            'abc_class' => $this->item->abc_class ?? '-',
            'message' => "Stok {$this->item->name} ({$this->item->code}) mencapai {$this->item->current_stock} {$this->item->unit} (<= ROP {$this->item->effectiveThreshold()}). Rekomendasi pesan: {$this->item->eoq_qty} {$this->item->unit}.",
        ];
    }
}
