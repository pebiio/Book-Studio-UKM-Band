@extends('layouts.app')
@section('title', 'Masuk')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="border line bg-surface p-8">
        <p class="font-mono text-xs text-brand uppercase">Autentikasi anggota</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight">Masuk ke Book Studio</h1>
        <p class="mt-2 text-sm text-neutral-400">
            Akun dikelola oleh Admin UKM Band BINUS. Tidak ada pendaftaran publik.
        </p>

        <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs text-neutral-400 mb-1.5">Email terdaftar</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full px-3 py-2.5 text-sm" placeholder="nama@binus.ac.id">
            </div>
            <div>
                <label class="block text-xs text-neutral-400 mb-1.5">Password</label>
                <input type="password" name="password" required class="w-full px-3 py-2.5 text-sm" placeholder="Masukkan password">
            </div>
            <label class="flex items-center gap-2 text-xs text-neutral-400">
                <input type="checkbox" name="remember" class="accent-brand"> Ingat sesi ini
            </label>
            <button type="submit" class="w-full py-2.5 btn-primary text-sm font-medium">Masuk</button>
        </form>
    </div>
</div>
@endsection
