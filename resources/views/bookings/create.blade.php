@extends('layouts.app')
@section('title', 'Buat Booking')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b line">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Pilih slot studio</h1>
            <p class="text-sm text-neutral-400 mt-1">Pilih 1 sampai 5 jam berurutan. Penjaga studio ditentukan otomatis dari jadwal shift.</p>
        </div>
        <form method="GET" action="{{ route('bookings.create') }}" class="flex items-center gap-2">
            <input type="date" name="date" value="{{ $date }}" class="px-3 py-2 text-sm font-mono tabular">
            <button type="submit" class="px-4 py-2 btn-ghost text-sm">Ganti tanggal</button>
        </form>
    </div>

    @if($board['closed'])
        <div class="mt-6 p-4 border border-brand/40 bg-brand/10 text-sm text-neutral-200">
            Studio tutup pada tanggal ini (Minggu / hari libur).
        </div>
    @elseif($board['past_deadline'])
        <div class="mt-6 p-4 border border-warn/40 bg-warn/10 text-sm text-warn">
            Batas waktu booking H-1 pukul 17:00 WIB untuk tanggal {{ $date }} sudah terlewati.
        </div>
    @endif

    <form method="POST" action="{{ route('bookings.store') }}" class="mt-6 space-y-8" id="bookingForm">
        @csrf
        <input type="hidden" name="booking_date" value="{{ $date }}">
        <input type="hidden" name="start_hour" id="start_hour" value="{{ old('start_hour') }}">
        <input type="hidden" name="end_hour" id="end_hour" value="{{ old('end_hour') }}">

        <div>
            <div class="flex items-center justify-between mb-3">
                <label class="text-sm font-medium">Slot 1 jam — {{ \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y') }}</label>
                <span class="font-mono text-xs text-neutral-400 tabular" id="selectedSummary">Belum ada slot dipilih</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2" id="slotGrid">
                @foreach($board['slots'] as $slot)
                    @php $avail = $slot['status'] === 'AVAILABLE'; @endphp
                    <button type="button"
                            data-hour="{{ $slot['hour'] }}"
                            data-available="{{ $avail ? '1' : '0' }}"
                            data-staff="{{ implode(', ', $slot['staff_names']) }}"
                            @if(!$avail) disabled @endif
                            class="slot-btn p-3 border text-left transition {{ $avail ? 'border-[#333] bg-surface hover:border-white cursor-pointer' : 'border-[#222] bg-[#101010] text-neutral-600 cursor-not-allowed' }}">
                        <div class="font-mono text-xs tabular">{{ $slot['label'] }}</div>
                        <div class="mt-1.5 text-[10px] uppercase tracking-wider">{{ str_replace('_', ' ', $slot['status']) }}</div>
                    </button>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-neutral-500">Klik jam mulai lalu klik jam selesai (maksimal 5 jam berurutan). Staff bertugas otomatis: <span id="staffPreview" class="text-neutral-300">-</span></p>
        </div>

        <div class="grid sm:grid-cols-2 gap-4 pt-4 border-t line">
            <div>
                <label class="block text-xs text-neutral-400 mb-1.5">Nomor WhatsApp aktif</label>
                <input type="text" name="whatsapp" value="{{ old('whatsapp', auth()->user()->whatsapp) }}" required class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1.5">Jumlah peserta</label>
                <input type="number" name="participants" min="1" max="50" value="{{ old('participants', 4) }}" required class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1.5">Keperluan booking</label>
                <select name="booking_purpose" id="purposeSelect" required class="w-full px-3 py-2 text-sm">
                    @foreach(['Latihan Band', 'Audisi', 'Recording', 'Persiapan Performance', 'Other'] as $opt)
                        <option value="{{ $opt }}" {{ old('booking_purpose') === $opt ? 'selected' : '' }}>{{ $opt === 'Other' ? 'Lainnya' : $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div id="customPurposeWrap" class="{{ old('booking_purpose') === 'Other' ? '' : 'hidden' }}">
                <label class="block text-xs text-neutral-400 mb-1.5">Jelaskan keperluan Anda</label>
                <textarea name="custom_purpose_description" rows="2" class="w-full px-3 py-2 text-sm">{{ old('custom_purpose_description') }}</textarea>
            </div>
        </div>

        <div>
            <label class="block text-xs text-neutral-400 mb-2">Pilih alat studio (hanya alat berstatus Available)</label>
            <div class="grid sm:grid-cols-2 gap-2">
                @foreach($inventories as $inv)
                    @php $ok = $inv->status === 'Available'; @endphp
                    <label class="flex items-center justify-between px-3 py-2.5 border line text-sm {{ $ok ? 'bg-surface cursor-pointer' : 'bg-[#101010] text-neutral-600 cursor-not-allowed' }}">
                        <span class="flex items-center gap-2.5">
                            <input type="checkbox" name="equipment_ids[]" value="{{ $inv->id }}" @if(!$ok) disabled @endif class="accent-brand">
                            <span>{{ $inv->equipment_name }}</span>
                        </span>
                        <span class="font-mono text-[11px] {{ $ok ? 'text-ok' : 'text-warn' }}">{{ $inv->status }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <label class="block text-xs text-neutral-400 mb-1.5">Catatan tambahan (opsional)</label>
            <textarea name="notes" rows="2" class="w-full px-3 py-2 text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center justify-between pt-4 border-t line">
            <a href="{{ route('waiting-list.index') }}" class="text-xs text-neutral-400 hover:text-white">Slot penuh? Daftar Waiting List</a>
            <button type="submit" class="px-6 py-2.5 btn-primary text-sm font-medium">Kirim permintaan booking</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const buttons = Array.from(document.querySelectorAll('.slot-btn'));
    const startInput = document.getElementById('start_hour');
    const endInput = document.getElementById('end_hour');
    const summary = document.getElementById('selectedSummary');
    const staffPreview = document.getElementById('staffPreview');
    const purposeSelect = document.getElementById('purposeSelect');
    const customWrap = document.getElementById('customPurposeWrap');

    purposeSelect.addEventListener('change', () => {
        customWrap.classList.toggle('hidden', purposeSelect.value !== 'Other');
    });

    let anchor = null;

    function clearSelection() {
        buttons.forEach(b => {
            if (b.dataset.available === '1') {
                b.classList.remove('bg-brand', 'border-brand', 'text-white');
                b.classList.add('bg-surface', 'border-[#333]');
            }
        });
    }

    function applyRange(s, e) {
        clearSelection();
        const staffSet = new Set();
        for (let h = s; h < e; h++) {
            const btn = buttons.find(b => Number(b.dataset.hour) === h);
            if (!btn || btn.dataset.available !== '1') return false;
        }
        for (let h = s; h < e; h++) {
            const btn = buttons.find(b => Number(b.dataset.hour) === h);
            btn.classList.remove('bg-surface', 'border-[#333]');
            btn.classList.add('bg-brand', 'border-brand', 'text-white');
            if (btn.dataset.staff) {
                btn.dataset.staff.split(',').map(x => x.trim()).filter(Boolean).forEach(x => staffSet.add(x));
            }
        }
        startInput.value = s;
        endInput.value = e;
        summary.textContent = `${String(s).padStart(2,'0')}:00–${String(e).padStart(2,'0')}:00 (${e - s} jam)`;
        staffPreview.textContent = Array.from(staffSet).join(', ') || '-';
        return true;
    }

    buttons.forEach(btn => {
        if (btn.dataset.available !== '1') return;
        btn.addEventListener('click', () => {
            const h = Number(btn.dataset.hour);
            if (anchor === null) {
                anchor = h;
                applyRange(h, h + 1);
            } else {
                const s = Math.min(anchor, h);
                const e = Math.max(anchor, h) + 1;
                if (e - s > 5) {
                    alert('Maksimal 5 jam berurutan per transaksi.');
                    return;
                }
                const ok = applyRange(s, e);
                if (!ok) {
                    alert('Rentang slot yang dipilih melewati jam yang tidak tersedia.');
                }
                anchor = null;
            }
        });
    });
})();
</script>
@endpush
