<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Item;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockOpnameController extends Controller
{
    public function index()
    {
        $opnames = StockOpname::with(['user', 'approver'])
            ->withCount('items')
            ->latest('opname_date')
            ->latest('id')
            ->paginate(15);

        return view('stock-opnames.index', compact('opnames'));
    }

    public function create()
    {
        $items = Item::with(['category'])->orderBy('code')->get();

        return view('stock-opnames.create', compact('items'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'exists:items,id'],
            'items.*.physical_stock' => ['required', 'integer', 'min:0'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        $opname = DB::transaction(function () use ($validated) {
            $opname = StockOpname::create([
                'opname_number' => StockOpname::generateOpnameNumber(),
                'opname_date' => $validated['opname_date'],
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
                'user_id' => Auth::id(),
            ]);

            foreach ($validated['items'] as $row) {
                $item = Item::findOrFail($row['item_id']);
                $physical = (int) $row['physical_stock'];
                $diff = $physical - $item->current_stock;

                StockOpnameItem::create([
                    'stock_opname_id' => $opname->id,
                    'item_id' => $item->id,
                    'system_stock' => $item->current_stock,
                    'physical_stock' => $physical,
                    'difference' => $diff,
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            ActivityLog::record('created', 'StockOpname', "Membuat draft Stock Opname {$opname->opname_number}", $opname->id);

            return $opname;
        });

        return redirect()
            ->route('stock-opnames.show', $opname)
            ->with('success', "Draft Stock Opname {$opname->opname_number} berhasil dibuat. Klik Selesaikan untuk menyesuaikan stok sistem.");
    }

    public function show(StockOpname $stockOpname)
    {
        $stockOpname->load(['user', 'approver', 'items.item.category']);

        return view('stock-opnames.show', compact('stockOpname'));
    }

    public function complete(StockOpname $stockOpname)
    {
        if ($stockOpname->status === 'completed') {
            return back()->with('error', 'Stock Opname ini sudah diselesaikan.');
        }

        DB::transaction(function () use ($stockOpname) {
            $stockOpname->load('items.item');

            foreach ($stockOpname->items as $row) {
                $item = Item::lockForUpdate()->findOrFail($row->item_id);
                $row->update([
                    'system_stock' => $item->current_stock,
                    'difference' => $row->physical_stock - $item->current_stock,
                ]);
                $item->update(['current_stock' => $row->physical_stock]);
            }

            $stockOpname->update([
                'status' => 'completed',
                'approved_by' => Auth::id(),
                'completed_at' => now(),
            ]);

            ActivityLog::record('opname_completed', 'StockOpname', "Menyelesaikan Stock Opname {$stockOpname->opname_number} dan menyesuaikan stok sistem", $stockOpname->id);
        });

        return back()->with('success', "Stock Opname {$stockOpname->opname_number} selesai. Stok sistem telah disesuaikan dengan hasil fisik.");
    }
}
