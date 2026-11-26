<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = PurchaseOrder::with(['supplier', 'requester', 'approver'])
            ->withCount('items')
            ->latest('order_date')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $purchaseOrders = $query->paginate(15)->withQueryString();

        $ropAlertCount = Item::where(function ($q) {
            $q->whereColumn('current_stock', '<=', 'reorder_point')
                ->orWhereColumn('current_stock', '<=', 'min_stock');
        })->count();

        return view('purchase-orders.index', compact('purchaseOrders', 'ropAlertCount'));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get();
        $items = Item::with('supplier')->orderBy('name')->get();

        $prefillSupplierId = null;
        $prefillItems = [];

        if ($request->boolean('from_rop')) {
            $criticalItems = Item::where(function ($q) {
                $q->whereColumn('current_stock', '<=', 'reorder_point')
                    ->orWhereColumn('current_stock', '<=', 'min_stock');
            })->orderBy('abc_class')->get();

            if ($request->filled('supplier_id')) {
                $criticalItems = $criticalItems->where('supplier_id', $request->integer('supplier_id'));
                $prefillSupplierId = $request->integer('supplier_id');
            } elseif ($criticalItems->isNotEmpty()) {
                $prefillSupplierId = $criticalItems->first()->supplier_id;
                $criticalItems = $criticalItems->where('supplier_id', $prefillSupplierId);
            }

            foreach ($criticalItems as $ci) {
                $prefillItems[] = [
                    'item_id' => $ci->id,
                    'quantity' => max(1, $ci->eoq_qty ?: ($ci->effectiveThreshold() * 2)),
                    'unit_price' => (float) $ci->purchase_price,
                    'eoq_recommended' => $ci->eoq_qty,
                ];
            }
        } elseif ($request->filled('item_id')) {
            $single = Item::find($request->integer('item_id'));
            if ($single) {
                $prefillSupplierId = $single->supplier_id;
                $prefillItems[] = [
                    'item_id' => $single->id,
                    'quantity' => max(1, $single->eoq_qty ?: 10),
                    'unit_price' => (float) $single->purchase_price,
                    'eoq_recommended' => $single->eoq_qty,
                ];
            }
        }

        return view('purchase-orders.create', compact('suppliers', 'items', 'prefillSupplierId', 'prefillItems'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $po = DB::transaction(function () use ($validated) {
            $supplier = Supplier::findOrFail($validated['supplier_id']);

            $po = PurchaseOrder::create([
                'po_number' => PurchaseOrder::generatePoNumber(),
                'supplier_id' => $supplier->id,
                'order_date' => $validated['order_date'],
                'expected_date' => $validated['expected_date'] ?? now()->addDays($supplier->lead_time_days)->toDateString(),
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'requested_by' => Auth::id(),
                'total_amount' => 0,
            ]);

            $total = 0;
            foreach ($validated['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $subtotal = (int) $row['quantity'] * (float) $row['unit_price'];

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'item_id' => $item->id,
                    'quantity' => (int) $row['quantity'],
                    'unit_price' => (float) $row['unit_price'],
                    'subtotal' => $subtotal,
                    'eoq_recommended' => $item->eoq_qty ?: null,
                ]);

                $total += $subtotal;
            }

            $po->update(['total_amount' => $total]);

            ActivityLog::record('created', 'PurchaseOrder', "Mengajukan Purchase Order {$po->po_number} ke {$supplier->name}", $po->id);

            return $po;
        });

        return redirect()
            ->route('purchase-orders.show', $po)
            ->with('success', "Purchase Order {$po->po_number} berhasil diajukan dan menunggu persetujuan Manager.");
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'requester', 'approver', 'receiver', 'items.item', 'stockTransactions']);

        return view('purchase-orders.show', compact('purchaseOrder'));
    }

    public function approve(PurchaseOrder $purchaseOrder)
    {
        if (! Auth::user()->canApprovePo()) {
            abort(403, 'Hanya Manager atau Admin yang dapat menyetujui Purchase Order.');
        }

        if ($purchaseOrder->status !== 'pending') {
            return back()->with('error', 'Hanya PO berstatus Pending yang dapat disetujui.');
        }

        $purchaseOrder->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);

        ActivityLog::record('approved', 'PurchaseOrder', "Menyetujui Purchase Order {$purchaseOrder->po_number}", $purchaseOrder->id);

        return back()->with('success', "Purchase Order {$purchaseOrder->po_number} berhasil disetujui.");
    }

    public function reject(Request $request, PurchaseOrder $purchaseOrder)
    {
        if (! Auth::user()->canApprovePo()) {
            abort(403, 'Hanya Manager atau Admin yang dapat menolak Purchase Order.');
        }

        if ($purchaseOrder->status !== 'pending') {
            return back()->with('error', 'Hanya PO berstatus Pending yang dapat ditolak.');
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        $purchaseOrder->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        ActivityLog::record('rejected', 'PurchaseOrder', "Menolak Purchase Order {$purchaseOrder->po_number}: {$validated['rejection_reason']}", $purchaseOrder->id);

        return back()->with('success', "Purchase Order {$purchaseOrder->po_number} telah ditolak.");
    }

    public function receive(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'approved') {
            return back()->with('error', 'Hanya Purchase Order yang sudah disetujui (Approved) yang dapat diterima.');
        }

        $transaction = DB::transaction(function () use ($purchaseOrder) {
            $purchaseOrder->load('items.item');

            $trx = StockTransaction::create([
                'invoice_number' => StockTransaction::generateInvoiceNumber('in'),
                'type' => 'in',
                'transaction_date' => now()->toDateString(),
                'supplier_id' => $purchaseOrder->supplier_id,
                'purchase_order_id' => $purchaseOrder->id,
                'notes' => "Penerimaan barang otomatis dari {$purchaseOrder->po_number}",
                'user_id' => Auth::id(),
                'total_quantity' => 0,
                'total_amount' => 0,
            ]);

            $totalQty = 0;
            $totalAmount = 0;

            foreach ($purchaseOrder->items as $poItem) {
                $item = Item::lockForUpdate()->findOrFail($poItem->item_id);
                $stockBefore = $item->current_stock;
                $stockAfter = $stockBefore + $poItem->quantity;

                $item->update(['current_stock' => $stockAfter]);

                StockTransactionItem::create([
                    'stock_transaction_id' => $trx->id,
                    'item_id' => $item->id,
                    'quantity' => $poItem->quantity,
                    'unit_price' => $poItem->unit_price,
                    'subtotal' => $poItem->subtotal,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]);

                $totalQty += $poItem->quantity;
                $totalAmount += (float) $poItem->subtotal;
            }

            $trx->update([
                'total_quantity' => $totalQty,
                'total_amount' => $totalAmount,
            ]);

            $purchaseOrder->update([
                'status' => 'received',
                'received_by' => Auth::id(),
                'received_at' => now(),
            ]);

            ActivityLog::record('received', 'PurchaseOrder', "Menerima barang dari {$purchaseOrder->po_number} (Faktur {$trx->invoice_number})", $purchaseOrder->id);

            return $trx;
        });

        return redirect()
            ->route('purchase-orders.show', $purchaseOrder)
            ->with('success', "Barang dari {$purchaseOrder->po_number} berhasil diterima. Faktur masuk {$transaction->invoice_number} otomatis tercatat dan stok bertambah.");
    }
}
