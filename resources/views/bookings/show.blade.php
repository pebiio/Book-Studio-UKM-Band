@extends('layouts.app')
@section('title', 'Detail Booking ' . $booking->booking_code)

@push('head')
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
@endpush

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b line">
        <div>
            <p class="font-mono text-xs text-neutral-400">Kode booking</p>
            <h1 class="text-2xl font-mono font-semibold tabular">{{ $booking->booking_code }}</h1>
        </div>
        <span class="px-3 py-1.5 border line font-mono text-xs uppercase self-start">{{ $booking->booking_status }}</span>
    </div>

    <div class="mt-8 grid md:grid-cols-3 gap-8">
        <div class="md:col-span-2 space-y-4 text-sm">
            <div class="grid grid-cols-2 gap-4 pb-4 border-b line">
                <div><div class="text-xs text-neutral-500">Nama</div><div class="mt-1">{{ $booking->user_name }}</div></div>
                <div><div class="text-xs text-neutral-500">NIM</div><div class="mt-1 font-mono tabular">{{ $booking->nim ?? 'Tamu Khusus' }}</div></div>
                <div><div class="text-xs text-neutral-500">Tanggal</div><div class="mt-1 font-mono tabular">{{ $booking->booking_date->format('d M Y') }}</div></div>
                <div><div class="text-xs text-neutral-500">Jam</div><div class="mt-1 font-mono tabular">{{ $booking->timeRangeLabel() }} ({{ $booking->duration_hours }} jam)</div></div>
                <div><div class="text-xs text-neutral-500">Sumber</div><div class="mt-1 font-mono text-xs">{{ $booking->booking_source }}</div></div>
                <div><div class="text-xs text-neutral-500">Staff bertugas</div><div class="mt-1">{{ $booking->assignedStaff->pluck('full_name')->implode(', ') ?: '-' }}</div></div>
            </div>
            <div>
                <div class="text-xs text-neutral-500">Keperluan</div>
                <div class="mt-1">{{ $booking->booking_purpose === 'Other' ? $booking->custom_purpose_description : $booking->booking_purpose }}</div>
            </div>
            <div>
                <div class="text-xs text-neutral-500">Alat yang dipilih</div>
                <div class="mt-1">{{ $booking->equipment->pluck('equipment_name')->implode(', ') ?: 'Tidak ada alat khusus' }}</div>
            </div>
            @if($booking->rejection_reason)
                <div class="p-3 border border-brand/40 bg-brand/10 text-sm">
                    <div class="text-xs text-brand font-medium">Alasan penolakan</div>
                    <div class="mt-1">{{ $booking->rejection_reason }}</div>
                </div>
            @endif
        </div>

        <div class="border line bg-surface p-5 text-center">
            <div class="text-xs font-mono uppercase text-neutral-400">QR Check-in</div>
            @if($booking->booking_status === 'CONFIRMED' || $booking->booking_status === 'COMPLETED')
                <div id="qrCanvasWrap" class="mt-4 inline-block bg-white p-3"></div>
                <p class="mt-3 text-[11px] text-neutral-400">Tunjukkan QR ini beserta KTM/Flazz BINUS ke Staff saat check-in.</p>
                <button type="button" id="downloadQrBtn" class="mt-4 w-full py-2 btn-ghost text-xs">Unduh QR (PNG)</button>
            @else
                <p class="mt-6 text-xs text-neutral-500">QR Code aktif setelah booking berstatus <strong>CONFIRMED</strong> oleh Staff bertugas.</p>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($booking->booking_status === 'CONFIRMED' || $booking->booking_status === 'COMPLETED')
<script>
(() => {
    const token = @json($booking->qr_token);
    const code = @json($booking->booking_code);
    const qr = qrcode(0, 'M');
    qr.addData(token);
    qr.make();
    const wrap = document.getElementById('qrCanvasWrap');
    const size = 180;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    const cells = qr.getModuleCount();
    const tile = size / cells;
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, size, size);
    ctx.fillStyle = '#0A0A0A';
    for (let r = 0; r < cells; r++) {
        for (let c = 0; c < cells; c++) {
            if (qr.isDark(r, c)) {
                ctx.fillRect(Math.round(c * tile), Math.round(r * tile), Math.ceil(tile), Math.ceil(tile));
            }
        }
    }
    wrap.appendChild(canvas);

    document.getElementById('downloadQrBtn').addEventListener('click', () => {
        const a = document.createElement('a');
        a.download = `QR-${code}.png`;
        a.href = canvas.toDataURL('image/png');
        a.click();
    });
})();
</script>
@endif
@endpush
