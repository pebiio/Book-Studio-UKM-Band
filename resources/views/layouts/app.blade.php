<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Book Studio') — UKM Band BINUS</title>
    @php
        $logoPath = \App\Models\Setting::getValue('logo_path', 'images/LOGO-UKM-Band-PNG.png');
    @endphp
    <link rel="icon" type="image/png" href="{{ asset($logoPath) }}?v=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        ink: '#0A0A0A',
                        surface: '#171717',
                        panel: '#222222',
                        brand: '#E31B23',
                        brandDark: '#B5121B',
                        ok: '#4CC38A',
                        warn: '#E5A93D',
                    }
                }
            }
        }
    </script>
    <style>
        body { background: #0A0A0A; color: #FFFFFF; font-family: 'Inter', sans-serif; }
        .tabular { font-variant-numeric: tabular-nums; }
        .btn-primary { background: #E31B23; color: #FFFFFF; transition: background 150ms ease; }
        .btn-primary:hover { background: #B5121B; }
        .btn-ghost { border: 1px solid #333333; color: #F5F5F5; transition: border-color 150ms ease, background 150ms ease; }
        .btn-ghost:hover { border-color: #666666; background: #171717; }
        .line { border-color: #262626; }
        input, select, textarea { background: #141414; border: 1px solid #2E2E2E; color: #FFFFFF; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #E31B23; }
    </style>
    @stack('head')
</head>
<body class="min-h-screen flex flex-col antialiased">
@php
    $logoPath = \App\Models\Setting::getValue('logo_path', 'images/LOGO-UKM-Band-PNG.webp');
    $unreadCount = auth()->check() ? auth()->user()->appNotifications()->where('is_read', false)->count() : 0;
@endphp

<header class="border-b line bg-ink sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
            @if(file_exists(public_path($logoPath)))
                <img src="{{ asset($logoPath) }}" alt="UKM Band BINUS" class="h-8 w-8 object-contain">
            @else
                <span class="h-8 w-8 bg-brand text-white font-mono text-xs font-semibold flex items-center justify-center">UB</span>
            @endif
            <div class="leading-tight">
                <div class="text-sm font-semibold tracking-tight text-white">BOOK STUDIO</div>
                <div class="text-[11px] text-neutral-400">UKM Band BINUS</div>
            </div>
        </a>

        <nav class="hidden md:flex items-center gap-6 text-sm text-neutral-300">
            <a href="{{ route('home') }}" class="hover:text-white {{ request()->routeIs('home') ? 'text-white font-medium' : '' }}">Jadwal</a>
            @auth
                <a href="{{ route('bookings.create') }}" class="hover:text-white {{ request()->routeIs('bookings.create') ? 'text-white font-medium' : '' }}">Booking</a>
                <a href="{{ route('bookings.index') }}" class="hover:text-white {{ request()->routeIs('bookings.index', 'bookings.show') ? 'text-white font-medium' : '' }}">Riwayat</a>
                <a href="{{ route('waiting-list.index') }}" class="hover:text-white {{ request()->routeIs('waiting-list.*') ? 'text-white font-medium' : '' }}">Waiting List</a>
                @if(in_array(auth()->user()->role, ['STAFF', 'ADMIN']))
                    <a href="{{ route('staff.dashboard') }}" class="hover:text-white {{ request()->routeIs('staff.*') ? 'text-white font-medium' : '' }}">Staff</a>
                @endif
                @if(auth()->user()->role === 'ADMIN')
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-white {{ request()->routeIs('admin.*') ? 'text-white font-medium' : '' }}">Admin</a>
                @endif
            @endauth
        </nav>

        <div class="flex items-center gap-3 text-sm">
            @auth
                <a href="{{ route('notifications.index') }}" class="relative px-2.5 py-1.5 border line text-neutral-300 hover:text-white hover:border-neutral-500">
                    Notifikasi
                    @if($unreadCount > 0)
                        <span class="ml-1.5 font-mono text-[11px] bg-brand text-white px-1.5 py-0.5 tabular">{{ $unreadCount }}</span>
                    @endif
                </a>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 btn-ghost text-xs">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="px-4 py-2 btn-primary text-xs font-medium">Masuk</a>
            @endauth
        </div>
    </div>
</header>

<main class="flex-1">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-5">
        @if(session('success'))
            <div class="mb-4 px-4 py-3 border border-[#4CC38A]/40 bg-[#4CC38A]/10 text-[#4CC38A] text-sm">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="mb-4 px-4 py-3 border border-brand/50 bg-brand/10 text-neutral-100 text-sm">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @yield('content')
</main>

<footer class="border-t line mt-16 py-8 text-xs text-neutral-400">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row justify-between gap-4">
        <div>
            <div class="text-white font-medium">Book Studio UKM Band BINUS</div>
            <div class="mt-1">Jl. Kyai H. Syahdan No. 9, Kemanggisan, Palmerah, Jakarta Barat 11480</div>
        </div>
        <div class="font-mono tabular sm:text-right">
            <div>Senin–Sabtu 07:00–21:00 WIB</div>
            <div class="mt-1 text-neutral-500">Deadline booking & batal: H-1 pukul 17:00</div>
        </div>
    </div>
</footer>

@stack('scripts')
</body>
</html>
