@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex items-center justify-between pb-6 border-b line">
        <h1 class="text-2xl font-semibold tracking-tight">Notifikasi sistem</h1>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="px-3 py-1.5 btn-ghost text-xs">Tandai semua dibaca</button>
        </form>
    </div>

    <div class="mt-6 divide-y line border line">
        @forelse($notifications as $n)
            <div class="p-4 flex items-start justify-between gap-4 {{ $n->is_read ? 'bg-ink' : 'bg-surface' }}">
                <div>
                    <div class="flex items-center gap-2">
                        @if(!$n->is_read)
                            <span class="h-2 w-2 bg-brand"></span>
                        @endif
                        <span class="text-sm font-medium">{{ $n->title }}</span>
                    </div>
                    <p class="mt-1 text-sm text-neutral-400">{{ $n->message }}</p>
                    <div class="mt-1 font-mono text-[11px] text-neutral-500 tabular">{{ $n->created_at->format('d M Y H:i') }}</div>
                </div>
                <form method="POST" action="{{ route('notifications.read', $n) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 btn-ghost text-xs shrink-0">Buka</button>
                </form>
            </div>
        @empty
            <div class="p-8 text-center text-sm text-neutral-500">Belum ada notifikasi.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
@endsection
