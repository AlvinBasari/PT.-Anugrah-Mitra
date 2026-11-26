<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\LowStockRopNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class StockTransactionController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->string('type')->toString();
        $query = StockTransaction::with(['supplier', 'user', 'purchaseOrder'])
            ->withCount('items')
            ->latest('transaction_date')
            ->latest('id');

        if (in_array($type, ['in', 'out'], true)) {
            $query->where('type', $type);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->string('start_date')->toString());
        }

        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->string('end_date')->toString());
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('recipient', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $transactions = $query->paginate(15)->withQueryString();

        return view('transactions.index', compact('transactions', 'type'));
    }

    public function create(Request $request)
    {
        $type = in_array($request->string('type')->toString(), ['in', 'out'], true)
            ? $request->string('type')->toString()
            : 'in';

        $items = Item::with(['category', 'supplier'])->orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('transactions.create', compact('type', 'items', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:in,out'],
            'transaction_date' => ['required', 'date'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'recipient' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $lowStockItems = [];

        $transaction = DB::transaction(function () use ($validated, &$lowStockItems) {
            $trx = StockTransaction::create([
                'invoice_number' => StockTransaction::generateInvoiceNumber($validated['type']),
                'type' => $validated['type'],
                'transaction_date' => $validated['transaction_date'],
                'supplier_id' => $validated['type'] === 'in' ? ($validated['supplier_id'] ?? null) : null,
                'recipient' => $validated['type'] === 'out' ? ($validated['recipient'] ?? null) : null,
                'notes' => $validated['notes'] ?? null,
                'user_id' => Auth::id(),
                'total_quantity' => 0,
                'total_amount' => 0,
            ]);

            $totalQty = 0;
            $totalAmount = 0;

            foreach ($validated['items'] as $idx => $row) {
                $item = Item::lockForUpdate()->findOrFail($row['item_id']);
                $qty = (int) $row['quantity'];
                $price = (float) $row['unit_price'];
                $stockBefore = $item->current_stock;

                if ($validated['type'] === 'out' && $stockBefore < $qty) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.quantity" => "Stok {$item->name} tidak mencukupi (tersedia: {$stockBefore} {$item->unit}).",
                    ]);
                }

                $stockAfter = $validated['type'] === 'in'
                    ? $stockBefore + $qty
                    : $stockBefore - $qty;

                $item->update(['current_stock' => $stockAfter]);

                $subtotal = $qty * $price;
                StockTransactionItem::create([
                    'stock_transaction_id' => $trx->id,
                    'item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'subtotal' => $subtotal,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                ]);

                $totalQty += $qty;
                $totalAmount += $subtotal;

                if ($validated['type'] === 'out' && $stockAfter <= $item->effectiveThreshold()) {
                    $lowStockItems[] = $item->fresh();
                }
            }

            $trx->update([
                'total_quantity' => $totalQty,
                'total_amount' => $totalAmount,
            ]);

            ActivityLog::record(
                'created',
                'StockTransaction',
                sprintf(
                    'Mencatat transaksi barang %s %s (%d item, total %d unit)',
                    $validated['type'] === 'in' ? 'masuk' : 'keluar',
                    $trx->invoice_number,
                    count($validated['items']),
                    $totalQty
                ),
                $trx->id
            );

            return $trx;
        });

        // Kirim notifikasi in-app otomatis jika stok menyentuh batas ROP
        if (! empty($lowStockItems)) {
            $recipients = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_PURCHASING])
                ->where('is_active', true)
                ->get();

            foreach ($lowStockItems as $alertItem) {
                Notification::send($recipients, new LowStockRopNotification($alertItem));
            }
        }

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', "Transaksi {$transaction->invoice_number} berhasil disimpan dan stok diperbarui.");
    }

    public function show(StockTransaction $transaction)
    {
        $transaction->load(['supplier', 'user', 'purchaseOrder', 'items.item.category']);

        return view('transactions.show', compact('transaction'));
    }
}
