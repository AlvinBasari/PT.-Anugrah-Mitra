<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryAnalysisService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users dengan 4 Role Enterprise
        $admin = User::create([
            'name' => 'Administrator Sistem',
            'username' => 'admin',
            'email' => 'admin@anugrahmitrateknologi.com',
            'password' => Hash::make('admin123'),
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $manager = User::create([
            'name' => 'Budi Santoso (Manager)',
            'username' => 'manager',
            'email' => 'manager@anugrahmitrateknologi.com',
            'password' => Hash::make('manager123'),
            'role' => User::ROLE_MANAGER,
            'is_active' => true,
        ]);

        $gudang = User::create([
            'name' => 'Siti Rahma (Staff Gudang)',
            'username' => 'gudang',
            'email' => 'gudang@anugrahmitrateknologi.com',
            'password' => Hash::make('gudang123'),
            'role' => User::ROLE_STAFF_GUDANG,
            'is_active' => true,
        ]);

        $purchasing = User::create([
            'name' => 'Andi Pratama (Purchasing)',
            'username' => 'purchasing',
            'email' => 'purchasing@anugrahmitrateknologi.com',
            'password' => Hash::make('purchasing123'),
            'role' => User::ROLE_PURCHASING,
            'is_active' => true,
        ]);

        // 2. Kategori Barang (dari database.sql PT. Anugrah Mitra Teknologi)
        $categories = collect([
            ['code' => 'KAT-ELK', 'name' => 'Elektronik', 'description' => 'Barang elektronik dan komponen'],
            ['code' => 'KAT-KMP', 'name' => 'Komputer', 'description' => 'Peralatan komputer dan aksesoris'],
            ['code' => 'KAT-ATK', 'name' => 'Alat Tulis', 'description' => 'Alat tulis kantor'],
            ['code' => 'KAT-CCTV', 'name' => 'Kamera CCTV', 'description' => 'Kamera CCTV dan peralatan pengawasan'],
            ['code' => 'KAT-FRN', 'name' => 'Furniture', 'description' => 'Peralatan kantor dan furniture'],
            ['code' => 'KAT-NET', 'name' => 'Jaringan', 'description' => 'Router, switch, dan kabel jaringan'],
        ])->mapWithKeys(fn ($data) => [$data['code'] => Category::create($data)]);

        // 3. Supplier dengan Lead Time realistis
        $suppliers = collect([
            [
                'code' => 'SUP-001',
                'name' => 'PT. Teknologi Maju',
                'contact_person' => 'Hendra Wijaya',
                'phone' => '021-12345678',
                'email' => 'info@tekmaju.com',
                'address' => 'Jl. Sudirman No. 45, Jakarta Pusat',
                'lead_time_days' => 4,
            ],
            [
                'code' => 'SUP-002',
                'name' => 'CV. Komputer Sejahtera',
                'contact_person' => 'Dewi Lestari',
                'phone' => '031-87654321',
                'email' => 'sales@komputersejahtera.com',
                'address' => 'Jl. Basuki Rahmat No. 88, Surabaya',
                'lead_time_days' => 5,
            ],
            [
                'code' => 'SUP-003',
                'name' => 'UD. Elektronik Jaya',
                'contact_person' => 'Rudi Hartono',
                'phone' => '022-98765432',
                'email' => 'ud.elektronikjaya@gmail.com',
                'address' => 'Jl. Braga No. 12, Bandung',
                'lead_time_days' => 3,
            ],
            [
                'code' => 'SUP-004',
                'name' => 'PT. Hikvision Nusantara',
                'contact_person' => 'Agus Salim',
                'phone' => '021-55667788',
                'email' => 'order@hikvision-nusantara.co.id',
                'address' => 'Kawasan Industri Pulogadung, Jakarta Timur',
                'lead_time_days' => 6,
            ],
        ])->mapWithKeys(fn ($data) => [$data['code'] => Supplier::create($data)]);

        // 4. Master Data Barang (12 barang representatif untuk Kelas A, B, C)
        $itemsData = [
            // Kelas A (Nilai tinggi & perputaran besar)
            ['code' => 'BRG-0001', 'name' => 'Laptop Lenovo ThinkPad E14 Gen 5', 'cat' => 'KAT-KMP', 'sup' => 'SUP-002', 'unit' => 'unit', 'buy' => 11500000, 'sell' => 13200000, 'stock' => 6, 'min' => 5, 'ord' => 150000, 'hold' => 12, 'loc' => 'Rak A-01', 'monthly_out' => 8],
            ['code' => 'BRG-0002', 'name' => 'Kamera CCTV IP Hikvision 4MP Outdoor', 'cat' => 'KAT-CCTV', 'sup' => 'SUP-004', 'unit' => 'unit', 'buy' => 1450000, 'sell' => 1850000, 'stock' => 14, 'min' => 10, 'ord' => 100000, 'hold' => 10, 'loc' => 'Rak A-02', 'monthly_out' => 35],
            ['code' => 'BRG-0003', 'name' => 'NVR Hikvision 16 Channel 4K', 'cat' => 'KAT-CCTV', 'sup' => 'SUP-004', 'unit' => 'unit', 'buy' => 3800000, 'sell' => 4500000, 'stock' => 4, 'min' => 4, 'ord' => 120000, 'hold' => 10, 'loc' => 'Rak A-03', 'monthly_out' => 10],
            ['code' => 'BRG-0004', 'name' => 'Monitor Dell UltraSharp 24 Inch', 'cat' => 'KAT-KMP', 'sup' => 'SUP-002', 'unit' => 'unit', 'buy' => 3200000, 'sell' => 3750000, 'stock' => 18, 'min' => 6, 'ord' => 100000, 'hold' => 10, 'loc' => 'Rak A-04', 'monthly_out' => 12],

            // Kelas B (Nilai menengah)
            ['code' => 'BRG-0005', 'name' => 'Switch Cisco Managed 24-Port Gigabit', 'cat' => 'KAT-NET', 'sup' => 'SUP-001', 'unit' => 'unit', 'buy' => 2400000, 'sell' => 2950000, 'stock' => 11, 'min' => 4, 'ord' => 90000, 'hold' => 10, 'loc' => 'Rak B-01', 'monthly_out' => 6],
            ['code' => 'BRG-0006', 'name' => 'UPS APC Back-UPS 1100VA', 'cat' => 'KAT-ELK', 'sup' => 'SUP-003', 'unit' => 'unit', 'buy' => 1350000, 'sell' => 1650000, 'stock' => 5, 'min' => 5, 'ord' => 80000, 'hold' => 10, 'loc' => 'Rak B-02', 'monthly_out' => 9],
            ['code' => 'BRG-0007', 'name' => 'Harddisk Surveillance WD Purple 4TB', 'cat' => 'KAT-CCTV', 'sup' => 'SUP-004', 'unit' => 'pcs', 'buy' => 1550000, 'sell' => 1900000, 'stock' => 22, 'min' => 8, 'ord' => 75000, 'hold' => 10, 'loc' => 'Rak B-03', 'monthly_out' => 10],
            ['code' => 'BRG-0008', 'name' => 'Kabel LAN Belden Cat6 (305m/Box)', 'cat' => 'KAT-NET', 'sup' => 'SUP-001', 'unit' => 'box', 'buy' => 1850000, 'sell' => 2250000, 'stock' => 9, 'min' => 5, 'ord' => 70000, 'hold' => 8, 'loc' => 'Rak B-04', 'monthly_out' => 7],

            // Kelas C (Nilai rendah / aksesoris / ATK)
            ['code' => 'BRG-0009', 'name' => 'Router Mikrotik hAP ac2', 'cat' => 'KAT-NET', 'sup' => 'SUP-001', 'unit' => 'unit', 'buy' => 950000, 'sell' => 1200000, 'stock' => 16, 'min' => 5, 'ord' => 60000, 'hold' => 10, 'loc' => 'Rak C-01', 'monthly_out' => 4],
            ['code' => 'BRG-0010', 'name' => 'Keyboard & Mouse Wireless Logitech MK270', 'cat' => 'KAT-KMP', 'sup' => 'SUP-002', 'unit' => 'set', 'buy' => 320000, 'sell' => 420000, 'stock' => 30, 'min' => 10, 'ord' => 40000, 'hold' => 10, 'loc' => 'Rak C-02', 'monthly_out' => 14],
            ['code' => 'BRG-0011', 'name' => 'Konektor RJ45 Cat6 Belden (Isi 50)', 'cat' => 'KAT-NET', 'sup' => 'SUP-003', 'unit' => 'pack', 'buy' => 145000, 'sell' => 195000, 'stock' => 45, 'min' => 15, 'ord' => 30000, 'hold' => 8, 'loc' => 'Rak C-03', 'monthly_out' => 16],
            ['code' => 'BRG-0012', 'name' => 'Kertas HVS A4 80gr Sinar Dunia', 'cat' => 'KAT-ATK', 'sup' => 'SUP-003', 'unit' => 'rim', 'buy' => 52000, 'sell' => 65000, 'stock' => 60, 'min' => 20, 'ord' => 25000, 'hold' => 8, 'loc' => 'Rak C-04', 'monthly_out' => 25],
        ];

        $items = [];
        foreach ($itemsData as $row) {
            $items[] = [
                'model' => Item::create([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'category_id' => $categories[$row['cat']]->id,
                    'supplier_id' => $suppliers[$row['sup']]->id,
                    'unit' => $row['unit'],
                    'purchase_price' => $row['buy'],
                    'selling_price' => $row['sell'],
                    'initial_stock' => $row['stock'],
                    'current_stock' => $row['stock'],
                    'min_stock' => $row['min'],
                    'ordering_cost' => $row['ord'],
                    'holding_cost_percent' => $row['hold'],
                    'location' => $row['loc'],
                    'description' => 'Produk resmi PT. Anugrah Mitra Teknologi',
                ]),
                'monthly_out' => $row['monthly_out'],
            ];
        }

        // 5. Histori Transaksi 6 Bulan Terakhir (agar Analisis ABC, EOQ, ROP & Grafik Dashboard langsung hidup!)
        $inSeq = 1;
        $outSeq = 1;
        for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
            $baseDate = Carbon::now()->subMonths($monthOffset);

            // Transaksi Barang Masuk (Restock Bulanan)
            $inDate = $baseDate->copy()->day(min(5, $baseDate->daysInMonth));
            $inTrx = StockTransaction::create([
                'invoice_number' => sprintf('IN-%s-%04d', $inDate->format('Ymd'), $inSeq++),
                'type' => 'in',
                'transaction_date' => $inDate->toDateString(),
                'supplier_id' => $suppliers['SUP-001']->id,
                'notes' => 'Pengadaan rutin bulanan gudang',
                'user_id' => $gudang->id,
                'total_quantity' => 0,
                'total_amount' => 0,
            ]);

            $inTotalQty = 0;
            $inTotalAmt = 0;
            foreach ($items as $entry) {
                $item = $entry['model'];
                $qty = max(2, (int) round($entry['monthly_out'] * (0.9 + ($monthOffset % 3) * 0.1)));
                $sub = $qty * (float) $item->purchase_price;
                StockTransactionItem::create([
                    'stock_transaction_id' => $inTrx->id,
                    'item_id' => $item->id,
                    'quantity' => $qty,
                    'unit_price' => $item->purchase_price,
                    'subtotal' => $sub,
                    'stock_before' => $item->current_stock,
                    'stock_after' => $item->current_stock + $qty,
                ]);
                $inTotalQty += $qty;
                $inTotalAmt += $sub;
            }
            $inTrx->update(['total_quantity' => $inTotalQty, 'total_amount' => $inTotalAmt]);

            // Transaksi Barang Keluar (2x per bulan agar max daily demand realistis)
            foreach ([12, 22] as $idx => $day) {
                $outDate = $baseDate->copy()->day(min($day, $baseDate->daysInMonth));
                if ($outDate->isFuture()) {
                    $outDate = Carbon::now()->subDays(2 - $idx);
                }

                $outTrx = StockTransaction::create([
                    'invoice_number' => sprintf('OUT-%s-%04d', $outDate->format('Ymd'), $outSeq++),
                    'type' => 'out',
                    'transaction_date' => $outDate->toDateString(),
                    'recipient' => $idx === 0 ? 'Divisi Instalasi Proyek' : 'Penjualan Klien Korporat',
                    'notes' => 'Pengeluaran barang untuk kebutuhan proyek/klien',
                    'user_id' => $gudang->id,
                    'total_quantity' => 0,
                    'total_amount' => 0,
                ]);

                $outTotalQty = 0;
                $outTotalAmt = 0;
                foreach ($items as $entry) {
                    $item = $entry['model'];
                    $half = max(1, (int) round($entry['monthly_out'] / 2));
                    $qty = $idx === 0 ? $half : max(1, $half + (($item->id + $monthOffset) % 3) - 1);
                    $sub = $qty * (float) $item->selling_price;

                    StockTransactionItem::create([
                        'stock_transaction_id' => $outTrx->id,
                        'item_id' => $item->id,
                        'quantity' => $qty,
                        'unit_price' => $item->selling_price,
                        'subtotal' => $sub,
                        'stock_before' => $item->current_stock + $qty,
                        'stock_after' => $item->current_stock,
                    ]);
                    $outTotalQty += $qty;
                    $outTotalAmt += $sub;
                }
                $outTrx->update(['total_quantity' => $outTotalQty, 'total_amount' => $outTotalAmt]);
            }
        }

        // 6. Jalankan Analisis ABC + EOQ + ROP + Safety Stock dan simpan ke tabel items
        app(InventoryAnalysisService::class)->analyzeAll(180, true);

        // 7. Contoh Purchase Order (1 Pending menunggu approval Manager, 1 Approved siap diterima)
        $laptop = Item::where('code', 'BRG-0001')->first();
        $nvr = Item::where('code', 'BRG-0003')->first();
        $ups = Item::where('code', 'BRG-0006')->first();

        $poPending = PurchaseOrder::create([
            'po_number' => 'PO-' . now()->format('Ymd') . '-0001',
            'supplier_id' => $suppliers['SUP-002']->id,
            'order_date' => now()->toDateString(),
            'expected_date' => now()->addDays(5)->toDateString(),
            'status' => 'pending',
            'notes' => 'Restock otomatis berdasarkan rekomendasi EOQ/ROP (Kelas A)',
            'requested_by' => $purchasing->id,
            'total_amount' => ($laptop->eoq_qty ?: 5) * $laptop->purchase_price,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $poPending->id,
            'item_id' => $laptop->id,
            'quantity' => $laptop->eoq_qty ?: 5,
            'unit_price' => $laptop->purchase_price,
            'subtotal' => ($laptop->eoq_qty ?: 5) * $laptop->purchase_price,
            'eoq_recommended' => $laptop->eoq_qty,
        ]);

        $poApproved = PurchaseOrder::create([
            'po_number' => 'PO-' . now()->format('Ymd') . '-0002',
            'supplier_id' => $suppliers['SUP-004']->id,
            'order_date' => now()->subDays(2)->toDateString(),
            'expected_date' => now()->addDays(4)->toDateString(),
            'status' => 'approved',
            'notes' => 'Pengadaan NVR untuk proyek pemasangan CCTV Q4',
            'requested_by' => $purchasing->id,
            'approved_by' => $manager->id,
            'approved_at' => now()->subDay(),
            'total_amount' => ($nvr->eoq_qty ?: 8) * $nvr->purchase_price,
        ]);
        PurchaseOrderItem::create([
            'purchase_order_id' => $poApproved->id,
            'item_id' => $nvr->id,
            'quantity' => $nvr->eoq_qty ?: 8,
            'unit_price' => $nvr->purchase_price,
            'subtotal' => ($nvr->eoq_qty ?: 8) * $nvr->purchase_price,
            'eoq_recommended' => $nvr->eoq_qty,
        ]);

        // 8. Contoh Stock Opname selesai
        $opname = StockOpname::create([
            'opname_number' => 'OPN-' . now()->subDays(10)->format('Ymd') . '-0001',
            'opname_date' => now()->subDays(10)->toDateString(),
            'status' => 'completed',
            'notes' => 'Audit stok berkala bulanan Rak A & Rak B',
            'user_id' => $gudang->id,
            'approved_by' => $manager->id,
            'completed_at' => now()->subDays(10),
        ]);
        StockOpnameItem::create([
            'stock_opname_id' => $opname->id,
            'item_id' => $ups->id,
            'system_stock' => $ups->current_stock,
            'physical_stock' => $ups->current_stock,
            'difference' => 0,
            'notes' => 'Sesuai fisik gudang',
        ]);

        // 9. Catat Activity Log awal
        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'seed',
            'module' => 'System',
            'description' => 'Inisialisasi data master, histori transaksi 6 bulan, serta kalkulasi ABC & EOQ/ROP.',
            'ip_address' => '127.0.0.1',
        ]);
    }
}
