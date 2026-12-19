@extends('layouts.app')
@section('title', 'Riwayat Booking')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex items-center justify-between pb-6 border-b line">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Riwayat booking saya</h1>
            <p class="text-sm text-neutral-400 mt-1">Pembatalan hanya dapat dilakukan sebelum H-1 pukul 17:00 WIB.</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="px-4 py-2 btn-primary text-sm font-medium">Booking baru</a>
    </div>

    <div class="mt-6 overflow-x-auto border line">
        <table class="w-full text-sm">
            <thead class="bg-surface text-neutral-400 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Kode</th>
                    <th class="px-4 py-3 text-left">Tanggal & Jam</th>
                    <th class="px-4 py-3 text-left">Keperluan</th>
                    <th class="px-4 py-3 text-left">Staff bertugas</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y line">
                @forelse($bookings as $b)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs tabular">{{ $b->booking_code }}</td>
                        <td class="px-4 py-3 font-mono text-xs tabular">
                            {{ $b->booking_date->format('d M Y') }}<br>
                            <span class="text-neutral-400">{{ $b->timeRangeLabel() }} ({{ $b->duration_hours }}j)</span>
                        </td>
                        <td class="px-4 py-3">{{ $b->booking_purpose === 'Other' ? $b->custom_purpose_description : $b->booking_purpose }}</td>
                        <td class="px-4 py-3 text-neutral-300">{{ $b->assignedStaff->pluck('full_name')->implode(', ') ?: '-' }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $b->booking_status }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('bookings.show', $b) }}" class="text-xs underline text-neutral-300 hover:text-white">Detail / QR</a>
                            @if($b->canBeCancelled())
                                <form method="POST" action="{{ route('bookings.cancel', $b) }}" class="inline" onsubmit="return confirm('Batalkan booking ini?');">
                                    @csrf
                                    <button type="submit" class="text-xs text-brand hover:underline">Batal</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-neutral-500">Belum ada riwayat booking.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>
</div>
@endsection
