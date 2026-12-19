@extends('layouts.app')
@section('title', 'Pengaturan Studio')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    @include('admin.nav')
    <h1 class="text-xl font-semibold">Pengaturan Studio</h1>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="border line bg-surface p-6 space-y-4">
        @csrf
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Nama website</label>
            <input type="text" name="site_name" value="{{ $settings['site_name'] ?? '' }}" required class="w-full px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Tagline</label>
            <input type="text" name="tagline" value="{{ $settings['tagline'] ?? '' }}" required class="w-full px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Kampus</label>
            <input type="text" name="campus" value="{{ $settings['campus'] ?? '' }}" required class="w-full px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Alamat</label>
            <textarea name="address" rows="2" required class="w-full px-3 py-2 text-sm">{{ $settings['address'] ?? '' }}</textarea>
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Google Maps URL</label>
            <input type="url" name="maps_url" value="{{ $settings['maps_url'] ?? '' }}" required class="w-full px-3 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Tanggal libur tambahan (pisahkan koma, format YYYY-MM-DD)</label>
            <input type="text" name="closed_dates" value="{{ $settings['closed_dates'] ?? '' }}" placeholder="2026-12-25, 2027-01-01" class="w-full px-3 py-2 text-sm font-mono">
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Unggah logo resmi (LOGO-UKM-Band-PNG.webp / PNG)</label>
            <input type="file" name="logo" accept="image/*" class="w-full px-3 py-2 text-xs">
        </div>
        <button type="submit" class="px-5 py-2.5 btn-primary text-sm font-medium">Simpan pengaturan</button>
    </form>
</div>
@endsection
