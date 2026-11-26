@extends('layouts.app')

@section('title', 'Audit Trail')
@section('header', 'Audit Trail / Log Aktivitas Sistem')

@section('content')
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center gap-3">
        <form method="GET" action="{{ route('activity-logs.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
            <select name="module" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Semua Modul</option>
                @foreach($modules as $mod)
                    <option value="{{ $mod }}" @selected(request('module') === $mod)>{{ $mod }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 text-white font-medium">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Waktu</th>
                        <th class="px-4 py-3 text-left">Pengguna</th>
                        <th class="px-4 py-3 text-center">Modul</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                        <th class="px-4 py-3 text-left">Deskripsi</th>
                        <th class="px-4 py-3 text-right">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                            <td class="px-4 py-2.5 text-xs font-semibold text-slate-700">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-2.5 text-center text-xs"><span class="px-2 py-0.5 rounded bg-slate-100">{{ $log->module }}</span></td>
                            <td class="px-4 py-2.5 text-center text-xs"><span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold">{{ $log->action }}</span></td>
                            <td class="px-4 py-2.5 text-xs text-slate-700">{{ $log->description }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-xs text-slate-400">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Belum ada log aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-100">{{ $logs->links() }}</div>
    </div>
@endsection
