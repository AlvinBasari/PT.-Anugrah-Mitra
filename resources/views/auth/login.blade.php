<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Sistem Persediaan PT. Anugrah Mitra Teknologi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-4" x-data="{ login: '{{ old('login', 'admin') }}', password: '' }">
    <div class="w-full max-w-4xl grid md:grid-cols-2 bg-white rounded-2xl shadow-2xl overflow-hidden">
        <div class="bg-gradient-to-br from-indigo-700 via-indigo-800 to-slate-900 text-white p-8 flex flex-col justify-between">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-xs font-medium mb-6">
                    Laravel 12 · Sistem Informasi Persediaan
                </div>
                <h1 class="text-2xl font-bold leading-snug mb-3">
                    PT. Anugrah Mitra Teknologi
                </h1>
                <p class="text-indigo-200 text-sm leading-relaxed">
                    Implementasi Metode <strong>Analisis ABC</strong>, <strong>EOQ</strong>, <strong>ROP</strong>, dan <strong>Safety Stock</strong> pada Sistem Manajemen Persediaan Barang dengan Alur Pengadaan (PO) & Stock Opname.
                </p>
            </div>

            <div class="mt-8 pt-6 border-t border-white/15">
                <div class="text-xs uppercase tracking-wider text-indigo-300 font-semibold mb-2">
                    Akun Demo (Klik untuk isi otomatis)
                </div>
                <div class="grid grid-cols-2 gap-2 text-xs">
                    <button type="button" @click="login='admin'; password='admin123'"
                            class="text-left p-2 rounded-lg bg-white/10 hover:bg-white/20 transition">
                        <div class="font-semibold">Admin</div>
                        <div class="text-indigo-200 text-[11px]">admin / admin123</div>
                    </button>
                    <button type="button" @click="login='manager'; password='manager123'"
                            class="text-left p-2 rounded-lg bg-white/10 hover:bg-white/20 transition">
                        <div class="font-semibold">Manager</div>
                        <div class="text-indigo-200 text-[11px]">manager / manager123</div>
                    </button>
                    <button type="button" @click="login='gudang'; password='gudang123'"
                            class="text-left p-2 rounded-lg bg-white/10 hover:bg-white/20 transition">
                        <div class="font-semibold">Staff Gudang</div>
                        <div class="text-indigo-200 text-[11px]">gudang / gudang123</div>
                    </button>
                    <button type="button" @click="login='purchasing'; password='purchasing123'"
                            class="text-left p-2 rounded-lg bg-white/10 hover:bg-white/20 transition">
                        <div class="font-semibold">Purchasing</div>
                        <div class="text-indigo-200 text-[11px]">purchasing / purchasing123</div>
                    </button>
                </div>
            </div>
        </div>

        <div class="p-8 md:p-10 flex flex-col justify-center">
            <h2 class="text-2xl font-bold text-slate-800 mb-1">Masuk ke Sistem</h2>
            <p class="text-sm text-slate-500 mb-6">Gunakan username atau email yang terdaftar.</p>

            @if($errors->any())
                <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Username atau Email</label>
                    <input type="text" name="login" x-model="login" required autofocus
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input type="password" name="password" x-model="password" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
                    Ingat sesi saya
                </label>

                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow transition">
                    Masuk
                </button>
            </form>
        </div>
    </div>
</body>
</html>
