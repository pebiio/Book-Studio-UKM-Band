@extends('layouts.app')
@section('title', 'Laporan & Activity Log')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-8">
    @include('admin.nav')

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <form method="GET" class="flex items-center gap-2">
            <input type="month" name="month" value="{{ $month }}" class="px-3 py-2 text-xs font-mono tabular">
            <button type="submit" class="px-4 py-2 btn-ghost text-xs">Filter bulan</button>
        </form>
        <div class="flex gap-2">
            <a href="{{ route('admin.reports.export-pdf', ['month' => $month]) }}" class="px-4 py-2 btn-primary text-xs font-medium">Export PDF</a>
            <a href="{{ route('admin.reports.export-csv', ['month' => $month]) }}" class="px-4 py-2 btn-ghost text-xs">Export CSV</a>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
        <div class="p-4 border line bg-surface"><div class="text-xs text-neutral-400">Total booking</div><div class="mt-1 text-xl font-mono tabular">{{ $summary['total_bookings'] }}</div></div>
        <div class="p-4 border line bg-surface"><div class="text-xs text-neutral-400">Aktif/Selesai</div><div class="mt-1 text-xl font-mono tabular text-ok">{{ $summary['confirmed_completed'] }}</div></div>
        <div class="p-4 border line bg-surface"><div class="text-xs text-neutral-400">Batal/Tolak</div><div class="mt-1 text-xl font-mono tabular text-brand">{{ $summary['cancelled_rejected'] }}</div></div>
        <div class="p-4 border line bg-surface"><div class="text-xs text-neutral-400">Total jam</div><div class="mt-1 text-xl font-mono tabular">{{ $summary['total_hours'] }}j</div></div>
        <div class="p-4 border line bg-surface"><div class="text-xs text-neutral-400">Member</div><div class="mt-1 text-xl font-mono tabular">{{ $summary['member_count'] }}</div></div>
        <div class="p-4 border line bg-surface"><div class="text-xs text-neutral-400">Admin manual</div><div class="mt-1 text-xl font-mono tabular text-warn">{{ $summary['manual_admin_count'] }}</div></div>
    </div>

    <div>
        <h2 class="text-sm font-medium mb-3">Activity Log terbaru</h2>
        <div class="border line overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-surface text-neutral-400 uppercase">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Waktu</th>
                        <th class="px-4 py-2.5 text-left">Aktor</th>
                        <th class="px-4 py-2.5 text-left">Aksi</th>
                        <th class="px-4 py-2.5 text-left">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y line">
                    @foreach($logs as $log)
                        <tr>
                            <td class="px-4 py-2.5 font-mono tabular whitespace-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-2.5">{{ $log->actor_name }}</td>
                            <td class="px-4 py-2.5 font-mono">{{ $log->action }}</td>
                            <td class="px-4 py-2.5 text-neutral-300">{{ $log->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
