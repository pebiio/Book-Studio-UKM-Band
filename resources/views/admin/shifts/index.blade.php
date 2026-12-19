@extends('layouts.app')
@section('title', 'Shift Harian')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    @include('admin.nav')

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Daily Shift Management</h1>
        <form method="GET" class="flex gap-2">
            <input type="date" name="date" value="{{ $date }}" class="px-3 py-2 text-xs font-mono tabular">
            <button type="submit" class="px-3 py-2 btn-ghost text-xs">Tampilkan</button>
        </form>
    </div>

    @if(!empty($uncoveredHours))
        <div class="p-3 border border-warn/40 bg-warn/10 text-xs text-warn">
            Jam kosong tanpa penjaga: {{ implode(', ', $uncoveredHours) }}
        </div>
    @endif
    @if(!empty($overlaps))
        <div class="p-3 border border-brand/40 bg-brand/10 text-xs text-neutral-200">
            Peringatan overlap shift: {{ implode(', ', $overlaps) }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.shifts.store') }}" class="border line bg-surface p-5 grid sm:grid-cols-5 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Tanggal</label>
            <input type="date" name="shift_date" value="{{ $date }}" required class="w-full px-3 py-2 text-xs font-mono tabular">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Staff</label>
            <select name="staff_id" required class="w-full px-3 py-2 text-xs">
                @foreach($staffList as $st)
                    <option value="{{ $st->id }}">{{ $st->full_name }} ({{ $st->role }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Mulai</label>
            <input type="time" name="start_time" value="07:00" required class="w-full px-3 py-2 text-xs font-mono tabular">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Selesai</label>
            <input type="time" name="end_time" value="12:00" required class="w-full px-3 py-2 text-xs font-mono tabular">
        </div>
        <button type="submit" class="py-2 btn-primary text-xs font-medium">Tambah shift</button>
    </form>

    <div class="border line overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-surface text-neutral-400 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Kode</th>
                    <th class="px-4 py-3 text-left">Staff</th>
                    <th class="px-4 py-3 text-left">Jam tugas</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y line">
                @forelse($shifts as $sh)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs tabular">{{ $sh->shift_code }}</td>
                        <td class="px-4 py-3">{{ $sh->staff->full_name }}</td>
                        <td class="px-4 py-3 font-mono text-xs tabular">{{ substr($sh->start_time, 0, 5) }} - {{ substr($sh->end_time, 0, 5) }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.shifts.destroy', $sh) }}" onsubmit="return confirm('Hapus shift ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-brand">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-neutral-500">Belum ada shift pada tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
