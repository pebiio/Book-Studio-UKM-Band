@extends('layouts.app')
@section('title', 'Staff Dashboard')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b line">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Staff Dashboard</h1>
            <p class="text-sm text-neutral-400 mt-1">Konfirmasi booking melalui sistem tanpa komunikasi langsung dengan klien.</p>
        </div>
        <a href="{{ route('staff.scanner') }}" class="px-5 py-2.5 btn-primary text-sm font-medium">Buka QR Scanner</a>
    </div>

    <div class="p-5 border {{ $onDutyToday ? 'border-ok/40 bg-ok/10' : 'line bg-surface' }}">
        <div class="font-mono text-xs uppercase tracking-wider {{ $onDutyToday ? 'text-ok' : 'text-neutral-400' }}">
            {{ $onDutyToday ? 'YOU ARE ON DUTY TODAY' : 'YOU HAVE NO DUTY SCHEDULE TODAY' }}
        </div>
        @if($onDutyToday)
            <div class="mt-2 text-sm text-white font-mono tabular">
                Jam tugas Anda: {{ $myTodayShifts->map(fn($s) => substr($s->start_time,0,5).'-'.substr($s->end_time,0,5))->implode(', ') }}
            </div>
        @endif
        <div class="mt-1 text-xs text-neutral-400">
            Staff bertugas hari ini: {{ $todayShifts->map(fn($s) => $s->staff->full_name.' ('.substr($s->start_time,0,5).'-'.substr($s->end_time,0,5).')')->implode(', ') ?: 'Belum ada jadwal' }}
        </div>
    </div>

    <div>
        <h2 class="text-lg font-semibold mb-3">Antrean persetujuan booking (PENDING)</h2>
        <div class="overflow-x-auto border line">
            <table class="w-full text-sm">
                <thead class="bg-surface text-neutral-400 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Pemesan & NIM</th>
                        <th class="px-4 py-3 text-left">Tanggal & Jam</th>
                        <th class="px-4 py-3 text-left">Keperluan</th>
                        <th class="px-4 py-3 text-right">Keputusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y line">
                    @forelse($pendingBookings as $b)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs tabular">{{ $b->booking_code }}</td>
                            <td class="px-4 py-3">
                                {{ $b->user_name }}
                                <div class="font-mono text-xs text-neutral-400 tabular">{{ $b->nim ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs tabular">{{ $b->booking_date->format('d M Y') }}<br>{{ $b->timeRangeLabel() }}</td>
                            <td class="px-4 py-3">{{ $b->booking_purpose === 'Other' ? $b->custom_purpose_description : $b->booking_purpose }}</td>
                            <td class="px-4 py-3 text-right space-y-2 min-w-[240px]">
                                <form method="POST" action="{{ route('staff.bookings.confirm', $b) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 bg-ok text-black text-xs font-medium">Confirm</button>
                                </form>
                                <form method="POST" action="{{ route('staff.bookings.reject', $b) }}" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="rejection_reason" required placeholder="Alasan tolak" class="px-2 py-1 text-xs w-36">
                                    <button type="submit" class="px-3 py-1.5 btn-primary text-xs">Reject</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-neutral-500">Tidak ada booking yang menunggu konfirmasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid md:grid-cols-2 gap-8">
        <div>
            <h2 class="text-lg font-semibold mb-3">Sesi hari ini (Check-out)</h2>
            <div class="border line divide-y line">
                @forelse($activeSessions as $s)
                    <div class="p-4 text-sm space-y-2">
                        <div class="flex justify-between font-mono text-xs tabular">
                            <span>{{ $s->booking_code }} — {{ $s->timeRangeLabel() }}</span>
                            <span>{{ $s->check_in_status }}</span>
                        </div>
                        <div class="text-neutral-300">{{ $s->user_name }} ({{ $s->nim ?? 'Tamu Khusus' }})</div>
                        @if($s->check_in_status === 'CHECKED_IN' && $s->check_out_status !== 'CHECKED_OUT')
                            <form method="POST" action="{{ route('staff.bookings.check-out', $s) }}" class="flex gap-2 pt-1">
                                @csrf
                                <input type="text" name="checkout_notes" placeholder="Catatan kondisi studio/alat" class="flex-1 px-2.5 py-1.5 text-xs">
                                <button type="submit" class="px-3 py-1.5 btn-ghost text-xs">Check-out</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-6 text-sm text-neutral-500">Tidak ada sesi terkonfirmasi hari ini.</div>
                @endforelse
            </div>
        </div>

        <div>
            <h2 class="text-lg font-semibold mb-3">Lapor kerusakan alat</h2>
            <div class="border line divide-y line">
                @foreach($inventories as $inv)
                    <div class="p-3.5 text-sm">
                        <div class="flex justify-between">
                            <span>{{ $inv->equipment_name }}</span>
                            <span class="font-mono text-xs {{ $inv->status === 'Available' ? 'text-ok' : 'text-warn' }}">{{ $inv->status }}</span>
                        </div>
                        <form method="POST" action="{{ route('staff.inventory.report', $inv) }}" class="flex gap-2 mt-2">
                            @csrf
                            <input type="text" name="notes" required placeholder="Catatan kerusakan" class="flex-1 px-2.5 py-1 text-xs">
                            <button type="submit" class="px-3 py-1 btn-ghost text-xs">Set Maintenance</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
