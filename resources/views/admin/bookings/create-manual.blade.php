@extends('layouts.app')
@section('title', 'Booking Manual Khusus')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    @include('admin.nav')

    <div>
        <h1 class="text-xl font-semibold">Booking Manual Khusus (ADMIN_MANUAL)</h1>
        <p class="text-sm text-neutral-400 mt-1">Untuk tamu khusus, dosen, kolaborasi, atau acara kampus. Durasi fleksibel boleh &gt; 5 jam, namun <strong>tetap mengikuti jadwal shift penjaga</strong> dan anti double booking.</p>
    </div>

    <form method="POST" action="{{ route('admin.bookings.manual.store') }}" class="border line bg-surface p-6 space-y-4">
        @csrf
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs text-neutral-400 mb-1">Nama PIC / Instansi</label>
                <input type="text" name="user_name" required class="w-full px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1">NIM (opsional)</label>
                <input type="text" name="nim" class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1">No. WhatsApp</label>
                <input type="text" name="whatsapp" required class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1">Jumlah peserta</label>
                <input type="number" name="participants" min="1" max="100" value="5" required class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1">Tanggal</label>
                <input type="date" name="booking_date" required class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs text-neutral-400 mb-1">Mulai</label>
                    <select name="start_hour" class="w-full px-2 py-2 text-sm font-mono tabular">
                        @for($h = 7; $h <= 20; $h++)
                            <option value="{{ $h }}">{{ sprintf('%02d:00', $h) }}</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-neutral-400 mb-1">Selesai</label>
                    <select name="end_hour" class="w-full px-2 py-2 text-sm font-mono tabular">
                        @for($h = 8; $h <= 21; $h++)
                            <option value="{{ $h }}">{{ sprintf('%02d:00', $h) }}</option>
                        @endfor
                    </select>
                </div>
            </div>
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Keperluan / keterangan khusus</label>
            <input type="text" name="booking_purpose" required placeholder="Misal: Gladi bersih acara kampus" class="w-full px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Catatan</label>
            <textarea name="notes" rows="2" class="w-full px-3 py-2 text-sm"></textarea>
        </div>
        <button type="submit" class="px-5 py-2.5 btn-primary text-sm font-medium">Simpan & Konfirmasi Otomatis</button>
    </form>
</div>
@endsection
