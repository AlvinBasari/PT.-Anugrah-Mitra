<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $query = Item::with(['category', 'supplier']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        if ($request->filled('abc_class')) {
            $query->where('abc_class', $request->string('abc_class')->toString());
        }

        if ($request->string('status')->toString() === 'kritis') {
            $query->where(function ($q) {
                $q->whereColumn('current_stock', '<=', 'reorder_point')
                    ->orWhereColumn('current_stock', '<=', 'min_stock');
            });
        }

        $items = $query->orderBy('code')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('items.index', compact('items', 'categories', 'suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:items,code'],
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'unit' => ['required', 'string', 'max:50'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'initial_stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'ordering_cost' => ['required', 'numeric', 'min:0'],
            'holding_cost_percent' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'lead_time_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'location' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['current_stock'] = $validated['initial_stock'];

        $item = Item::create($validated);

        ActivityLog::record('created', 'Item', "Menambah barang {$item->name} ({$item->code}) stok awal {$item->initial_stock}", $item->id);

        return back()->with('success', 'Data barang berhasil ditambahkan.');
    }

    public function show(Item $item)
    {
        $item->load(['category', 'supplier']);
        $movements = $item->transactionItems()
            ->with(['transaction.user', 'transaction.supplier'])
            ->latest()
            ->take(20)
            ->get();

        $qrSvg = $this->generateQrSvg($item->code);

        return view('items.show', compact('item', 'movements', 'qrSvg'));
    }

    public function update(Request $request, Item $item)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:items,code,' . $item->id],
            'name' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:categories,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'unit' => ['required', 'string', 'max:50'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'ordering_cost' => ['required', 'numeric', 'min:0'],
            'holding_cost_percent' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'lead_time_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'location' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string'],
        ]);

        $item->update($validated);

        ActivityLog::record('updated', 'Item', "Memperbarui data barang {$item->name} ({$item->code})", $item->id);

        return back()->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Item $item)
    {
        if ($item->transactionItems()->exists() || $item->purchaseOrderItems()->exists()) {
            return back()->with('error', 'Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi atau PO.');
        }

        $label = "{$item->name} ({$item->code})";
        $item->delete();

        ActivityLog::record('deleted', 'Item', "Menghapus data barang {$label}");

        return back()->with('success', 'Data barang berhasil dihapus.');
    }

    public function qrLabel(Item $item)
    {
        $item->load(['category', 'supplier']);
        $qrSvg = $this->generateQrSvg($item->code);

        return view('items.qr-label', compact('item', 'qrSvg'));
    }

    public function lookupByCode(Request $request)
    {
        $code = $request->string('code')->trim()->toString();
        $item = Item::with(['category', 'supplier'])
            ->where('code', $code)
            ->first();

        if (! $item) {
            return response()->json(['found' => false, 'message' => "Barang dengan kode {$code} tidak ditemukan."], 404);
        }

        return response()->json([
            'found' => true,
            'item' => [
                'id' => $item->id,
                'code' => $item->code,
                'name' => $item->name,
                'unit' => $item->unit,
                'current_stock' => $item->current_stock,
                'purchase_price' => (float) $item->purchase_price,
                'selling_price' => (float) $item->selling_price,
                'reorder_point' => $item->reorder_point,
                'eoq_qty' => $item->eoq_qty,
                'abc_class' => $item->abc_class,
                'location' => $item->location,
            ],
        ]);
    }

    private function generateQrSvg(string $data): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'eccLevel' => EccLevel::M,
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
        ]);

        return (new QRCode($options))->render($data);
    }
}
