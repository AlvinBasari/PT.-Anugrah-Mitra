@extends('layouts.app')

@section('title', 'Manajemen User')
@section('header', 'Manajemen User & Role-Based Access Control (RBAC)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
        <h3 class="font-bold text-slate-800 mb-3">Tambah Pengguna Baru</h3>
        <form method="POST" action="{{ route('users.store') }}" class="space-y-3 text-sm">
            @csrf
            <div>
                <label class="block font-medium mb-1">Nama Lengkap *</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Username *</label>
                <input type="text" name="username" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Email *</label>
                <input type="email" name="email" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Password *</label>
                <input type="password" name="password" required minlength="6" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-medium mb-1">Role *</label>
                <select name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="staff_gudang">Staff Gudang</option>
                    <option value="purchasing">Staff Purchasing</option>
                    <option value="manager">Manager / Pimpinan</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">Tambah User</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Nama & Email</th>
                    <th class="px-4 py-3 text-left">Username</th>
                    <th class="px-4 py-3 text-center">Role</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-800">{{ $u->name }}</div>
                            <div class="text-xs text-slate-400">{{ $u->email }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $u->username }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">
                                {{ $u->roleLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus user ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 font-semibold hover:underline">Hapus</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Akun aktif</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-4 py-3 border-t border-slate-100">{{ $users->links() }}</div>
    </div>
</div>
@endsection
