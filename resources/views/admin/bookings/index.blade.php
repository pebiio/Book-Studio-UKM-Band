@extends('layouts.app')
@section('title', 'Kelola Booking')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    @include('admin.nav')

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <h1 class="text-xl font-semibold">Manajemen Booking</h1>
        <a href="{{ route('admin.bookings.manual.create') }}" class="px-4 py-2 btn-primary text-xs font-medium">+ Booking Manual Khusus (&gt; 5 jam)</a>
    </div>

    <form method="GET" class="flex flex-wrap gap-2 text-sm">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode / nama / NIM" class="px-3 py-2 text-xs w-60">
        <select name="status" class="px-3 py-2 text-xs">
            <option value="">Semua status</option>
            @foreach(['PENDING', 'CONFIRMED', 'REJECTED', 'CANCELLED', 'COMPLETED'] as $st)
                <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <select name="source" class="px-3 py-2 text-xs">
            <option value="">Semua sumber</option>
            <option value="MEMBER" {{ request('source') === 'MEMBER' ? 'selected' : '' }}>MEMBER</option>
            <option value="ADMIN_MANUAL" {{ request('source') === 'ADMIN_MANUAL' ? 'selected' : '' }}>ADMIN_MANUAL</option>
        </select>
        <button type="submit" class="px-4 py-2 btn-ghost text-xs">Filter</button>
    </form>

    <div class="overflow-x-auto border line">
        <table class="w-full text-sm">
            <thead class="bg-surface text-neutral-400 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Kode</th>
                    <th class="px-4 py-3 text-left">Pemesan</th>
                    <th class="px-4 py-3 text-left">Tanggal & Jam</th>
                    <th class="px-4 py-3 text-left">Sumber</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y line">
                @forelse($bookings as $b)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs tabular">{{ $b->booking_code }}</td>
                        <td class="px-4 py-3">{{ $b->user_name }} <div class="font-mono text-[11px] text-neutral-400">{{ $b->nim ?? 'Tamu Khusus' }}</div></td>
                        <td class="px-4 py-3 font-mono text-xs tabular">{{ $b->booking_date->format('d M Y') }}<br>{{ $b->timeRangeLabel() }} ({{ $b->duration_hours }}j)</td>
                        <td class="px-4 py-3 font-mono text-[11px] {{ $b->booking_source === 'ADMIN_MANUAL' ? 'text-warn' : 'text-neutral-400' }}">{{ $b->booking_source }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $b->booking_status }}</td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('bookings.show', $b) }}" class="text-xs underline text-neutral-300">Detail</a>
                            @if(in_array($b->booking_status, ['PENDING', 'CONFIRMED']))
                                <form method="POST" action="{{ route('admin.bookings.cancel', $b) }}" class="inline" onsubmit="return confirm('Batalkan booking ini?');">
                                    @csrf
                                    <button type="submit" class="text-xs text-brand">Batal</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-neutral-500">Tidak ada data booking.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $bookings->links() }}
</div>
@endsection
