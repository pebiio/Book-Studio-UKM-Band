@extends('layouts.app')
@section('title', 'Jadwal Studio')

@section('content')
@php
    $heroPath = $settings['hero_image_path'] ?? 'images/LDKA-20272028.jpg';
@endphp

<section class="relative border-b line overflow-hidden">
    @if(file_exists(public_path($heroPath)))
        <img src="{{ asset($heroPath) }}" alt="Studio UKM Band BINUS"
             class="absolute inset-0 w-full h-full object-cover"
             style="filter: brightness(0.45) contrast(1.08) saturate(0.8);">
    @endif
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 py-16 sm:py-24">
        <p class="font-mono text-xs uppercase tracking-widest text-brand">BINUS @Kemanggisan — Syahdan Campus</p>
        <h1 class="mt-3 text-4xl sm:text-6xl font-bold tracking-tight leading-[1.06] max-w-3xl">
            {{ $settings['site_name'] ?? 'Book Studio UKM Band BINUS' }}
        </h1>
        <p class="mt-4 text-neutral-300 text-base sm:text-lg max-w-xl">
            {{ $settings['tagline'] ?? 'Book Your Time. Make Your Music.' }}
            Reservasi khusus anggota aktif UKM Band dengan pemilihan slot 1 jam berurutan dan verifikasi QR Code.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            @auth
                <a href="{{ route('bookings.create') }}" class="px-5 py-3 btn-primary text-sm font-medium">Pilih slot studio</a>
                <a href="{{ route('waiting-list.index') }}" class="px-5 py-3 btn-ghost text-sm">Waiting list</a>
            @else
                <a href="{{ route('login') }}" class="px-5 py-3 btn-primary text-sm font-medium">Masuk anggota UKM Band</a>
                <a href="{{ $settings['maps_url'] ?? '#' }}" target="_blank" rel="noopener" class="px-5 py-3 btn-ghost text-sm">Lokasi kampus</a>
            @endauth
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b line">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Ketersediaan slot harian</h2>
            <p class="text-sm text-neutral-400 mt-1">
                Staff piket:
                <span class="text-white">{{ !empty($board['staff_on_duty']) ? implode(', ', $board['staff_on_duty']) : 'Belum ada jadwal shift' }}</span>
            </p>
        </div>
        <form method="GET" action="{{ route('home') }}" class="flex items-center gap-2">
            <input type="date" name="date" value="{{ $date }}" class="px-3 py-2 text-sm font-mono tabular">
            <button type="submit" class="px-4 py-2 btn-ghost text-sm">Lihat</button>
        </form>
    </div>

    <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2.5">
        @foreach($board['slots'] as $slot)
            @php
                $badge = match($slot['status']) {
                    'AVAILABLE' => 'border-[#4CC38A]/40 bg-[#4CC38A]/10 text-[#4CC38A]',
                    'PENDING' => 'border-[#E5A93D]/40 bg-[#E5A93D]/10 text-[#E5A93D]',
                    'BOOKED' => 'border-brand/50 bg-brandDark/20 text-brand',
                    default => 'border-[#262626] bg-surface text-neutral-500',
                };
            @endphp
            <div class="p-3 border {{ $badge }}">
                <div class="font-mono text-xs font-medium tabular">{{ $slot['label'] }}</div>
                <div class="mt-2 text-[11px] uppercase tracking-wider">{{ str_replace('_', ' ', $slot['status']) }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-10 grid md:grid-cols-3 gap-8 pt-8 border-t line text-sm">
        <div>
            <div class="font-mono text-xs text-neutral-500 uppercase">Jam operasional</div>
            <p class="mt-2 text-neutral-200">Senin–Sabtu pukul 07:00–21:00 WIB (14 slot per hari). Minggu tutup untuk semua role.</p>
        </div>
        <div>
            <div class="font-mono text-xs text-neutral-500 uppercase">Aturan booking & batal</div>
            <p class="mt-2 text-neutral-200">Durasi anggota 1–5 jam per transaksi. Booking dan pembatalan ditutup H-1 pukul 17:00 WIB.</p>
        </div>
        <div>
            <div class="font-mono text-xs text-neutral-500 uppercase">Validasi anggota</div>
            <p class="mt-2 text-neutral-200">Khusus anggota terdaftar UKM Band BINUS. Bawa KTM/Flazz BINUS saat check-in QR Code di studio.</p>
        </div>
    </div>
</section>
@endsection
