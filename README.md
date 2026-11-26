# Sistem Manajemen Persediaan Barang — PT. Anugrah Mitra Teknologi

Aplikasi manajemen persediaan barang berbasis **Laravel 12** yang mengimplementasikan metode **Analisis ABC (Pareto)**, **Economic Order Quantity (EOQ)**, **Reorder Point (ROP)**, dan **Safety Stock**, dilengkapi alur operasional gudang modern untuk kebutuhan skripsi / tugas akhir.

---

## Fitur Utama

### 1. Metode Ilmiah (Pendukung Keputusan)
- **Analisis ABC (Pareto):** Mengelompokkan barang otomatis ke kelas **A (≤ 80%)**, **B (80–95%)**, dan **C (> 95%)** berdasarkan Nilai Konsumsi Tahunan ($D \times \text{Harga Beli}$), lengkap dengan grafik kurva Pareto.
- **Economic Order Quantity (EOQ):** Menghitung jumlah pemesanan optimal per order:
  $$EOQ = \sqrt{\frac{2 \cdot D \cdot S}{H}}$$
- **Safety Stock (SS):** Menghitung stok pengaman terhadap fluktuasi permintaan selama *lead time*:
  $$SS = (d_{\max} - \bar{d}) \times L$$
- **Reorder Point (ROP):** Menghitung titik pemesanan ulang otomatis:
  $$ROP = (\bar{d} \times L) + SS$$

### 2. Alur Bisnis Enterprise
- **Transaksi Multi-Item (Header–Detail):** 1 nomor faktur barang masuk/keluar dapat memuat banyak item sekaligus, lengkap dengan riwayat `stock_before` & `stock_after` dan notifikasi otomatis saat stok $\le$ ROP.
- **Purchase Order (PO) & Approval Workflow:** Pengajuan PO otomatis dari barang kritis ROP (dengan kuantitas rekomendasi EOQ) → Persetujuan/Penolakan oleh Manager → Penerimaan Barang (*Goods Receipt*) yang otomatis mencatat faktur barang masuk & menambah stok.
- **Stock Opname:** Audit berkala stok fisik vs stok sistem, pencatatan selisih, dan pengesahan penyesuaian stok.
- **RBAC (4 Role) & Audit Trail:** Pemisahan hak akses (*Administrator, Manager, Staff Gudang, Purchasing*) serta log aktivitas sistem.

### 3. Fitur Teknis Modern
- **QR Code Label & Scanner:** Generate label QR Code SVG per barang + scan via kamera HP/laptop pada form transaksi.
- **Dashboard Analitik:** KPI valuasi aset, grafik tren keluar-masuk 6 bulan (Chart.js), distribusi kelas ABC, dan peringatan stok kritis ROP.
- **Export Laporan PDF & Excel (CSV):** Laporan Stok, Laporan Transaksi Periode, dan Laporan Analisis ABC & EOQ/ROP dengan kop surat resmi (DomPDF).
- **Automated Testing (Whitebox & Blackbox):** Unit Test rumus EOQ/ROP/Safety Stock dan Feature Test alur RBAC, transaksi, PO approval, stock opname, serta export laporan.

---

## Teknologi
- **Backend:** PHP 8.2+, Laravel 12, DomPDF (`barryvdh/laravel-dompdf`), QR Code (`chillerlan/php-qrcode`)
- **Frontend:** Blade, Tailwind CSS v4, Alpine.js, Chart.js, `html5-qrcode`, Vite
- **Database:** SQLite (default, siap pakai) atau MySQL/MariaDB

---

## Instalasi Lokal

```bash
git clone https://github.com/AlvinBasari/PT.-Anugrah-Mitra.git
cd PT.-Anugrah-Mitra

composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate

# Jalankan migrasi dan data contoh (6 bulan histori + hasil ABC/EOQ/ROP)
php artisan migrate:fresh --seed

# Jalankan server lokal
php artisan serve
```

Buka `http://127.0.0.1:8000` di browser.

---

## Akun Demo

| Role | Username | Password | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` | Akses penuh + Manajemen User |
| **Manager / Pimpinan** | `manager` | `manager123` | Approve/Reject PO, Sahkan Stock Opname, Analisis & Audit Log |
| **Staff Gudang** | `gudang` | `gudang123` | Master Barang, Transaksi Masuk/Keluar, Goods Receipt PO, Opname |
| **Staff Purchasing** | `purchasing` | `purchasing123` | Pengajuan PO berbasis EOQ/ROP, Supplier, Analisis ABC/EOQ |

---

## Menjalankan Pengujian Otomatis

```bash
php artisan test
```
