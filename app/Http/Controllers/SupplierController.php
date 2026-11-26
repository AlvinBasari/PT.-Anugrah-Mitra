<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::withCount('items')->orderBy('name')->paginate(15);

        return view('suppliers.index', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:suppliers,code'],
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string'],
            'lead_time_days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        $supplier = Supplier::create($validated);

        ActivityLog::record('created', 'Supplier', "Menambah supplier {$supplier->name} (Lead time {$supplier->lead_time_days} hari)", $supplier->id);

        return back()->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:suppliers,code,' . $supplier->id],
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string'],
            'lead_time_days' => ['required', 'integer', 'min:1', 'max:90'],
        ]);

        $supplier->update($validated);

        ActivityLog::record('updated', 'Supplier', "Memperbarui supplier {$supplier->name}", $supplier->id);

        return back()->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier)
    {
        if ($supplier->items()->exists() || $supplier->purchaseOrders()->exists()) {
            return back()->with('error', 'Supplier tidak dapat dihapus karena masih memiliki data barang atau Purchase Order.');
        }

        $name = $supplier->name;
        $supplier->delete();

        ActivityLog::record('deleted', 'Supplier', "Menghapus supplier {$name}");

        return back()->with('success', 'Supplier berhasil dihapus.');
    }
}
