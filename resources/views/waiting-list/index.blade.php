@extends('layouts.app')
@section('title', 'Waiting List')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-10">
    <div class="pb-6 border-b line">
        <h1 class="text-2xl font-semibold tracking-tight">Waiting list (khusus anggota)</h1>
        <p class="text-sm text-neutral-400 mt-1">Jika slot kembali terbuka karena pembatalan atau penolakan, semua anggota di antrean mendapat notifikasi. Berlaku aturan <strong>siapa cepat dia dapat</strong>.</p>
    </div>

    <form method="POST" action="{{ route('waiting-list.store') }}" class="border line bg-surface p-6 space-y-4">
        @csrf
        <h2 class="text-sm font-medium">Daftar antrean slot penuh</h2>
        <div class="grid sm:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs text-neutral-400 mb-1">Tanggal</label>
                <input type="date" name="requested_date" required class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1">Jam mulai</label>
                <select name="start_hour" required class="w-full px-3 py-2 text-sm font-mono tabular">
                    @for($h = 7; $h <= 20; $h++)
                        <option value="{{ $h }}">{{ sprintf('%02d:00', $h) }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1">Jam selesai</label>
                <select name="end_hour" required class="w-full px-3 py-2 text-sm font-mono tabular">
                    @for($h = 8; $h <= 21; $h++)
                        <option value="{{ $h }}">{{ sprintf('%02d:00', $h) }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1">WhatsApp</label>
                <input type="text" name="whatsapp" value="{{ auth()->user()->whatsapp }}" required class="w-full px-3 py-2 text-sm font-mono tabular">
            </div>
        </div>
        <div>
            <label class="block text-xs text-neutral-400 mb-1">Catatan (opsional)</label>
            <input type="text" name="notes" class="w-full px-3 py-2 text-sm">
        </div>
        <button type="submit" class="px-5 py-2 btn-primary text-sm font-medium">Masuk waiting list</button>
    </form>

    <div>
        <h2 class="text-sm font-medium mb-3">Antrean saya</h2>
        <div class="overflow-x-auto border line">
            <table class="w-full text-sm">
                <thead class="bg-surface text-neutral-400 text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Jam</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y line">
                    @forelse($myEntries as $e)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs tabular">{{ $e->requested_date->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-mono text-xs tabular">{{ substr($e->start_time, 0, 5) }} - {{ substr($e->end_time, 0, 5) }}</td>
                            <td class="px-4 py-3 font-mono text-xs {{ $e->status === 'NOTIFIED' ? 'text-ok' : '' }}">{{ $e->status }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                @if(in_array($e->status, ['WAITING', 'NOTIFIED']))
                                    <form method="POST" action="{{ route('waiting-list.claim', $e) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="px-3 py-1 btn-primary text-xs">Klaim slot</button>
                                    </form>
                                    <form method="POST" action="{{ route('waiting-list.cancel', $e) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="text-xs text-neutral-400 hover:text-white">Batal</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-neutral-500">Belum ada antrean waiting list.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
