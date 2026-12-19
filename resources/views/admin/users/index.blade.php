@extends('layouts.app')
@section('title', 'Manajemen User & Import CSV')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    @include('admin.nav')
    <h1 class="text-xl font-semibold">User Management & Whitelist Anggota (Opsi A)</h1>

    <div class="grid lg:grid-cols-2 gap-6">
        <form method="POST" action="{{ route('admin.users.store') }}" class="border line bg-surface p-5 space-y-3">
            @csrf
            <div class="text-sm font-medium">Tambah akun manual</div>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="full_name" required placeholder="Nama lengkap" class="px-3 py-2 text-xs">
                <input type="email" name="email" required placeholder="Email" class="px-3 py-2 text-xs">
                <input type="text" name="nim" placeholder="NIM (unik)" class="px-3 py-2 text-xs font-mono">
                <input type="text" name="whatsapp" placeholder="WhatsApp" class="px-3 py-2 text-xs font-mono">
                <select name="role" class="px-3 py-2 text-xs">
                    <option value="USER">USER</option>
                    <option value="STAFF">STAFF</option>
                    <option value="ADMIN">ADMIN</option>
                </select>
                <input type="password" name="password" required placeholder="Password awal" class="px-3 py-2 text-xs">
            </div>
            <button type="submit" class="px-4 py-2 btn-primary text-xs font-medium">Tambah akun</button>
        </form>

        <form method="POST" action="{{ route('admin.users.import-csv') }}" enctype="multipart/form-data" class="border line bg-surface p-5 space-y-3">
            @csrf
            <div class="text-sm font-medium">Import CSV Whitelist Anggota</div>
            <p class="text-xs text-neutral-400">Header wajib: <code class="font-mono text-neutral-200">full_name,email,nim,whatsapp,role,account_status</code></p>
            <input type="file" name="csv_file" accept=".csv,.txt" required class="w-full px-3 py-2 text-xs">
            <input type="text" name="default_password" required value="ukmband2026" placeholder="Password default" class="w-full px-3 py-2 text-xs font-mono">
            <button type="submit" class="px-4 py-2 btn-ghost text-xs font-medium">Import CSV</button>
        </form>
    </div>

    <div class="border line overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-surface text-neutral-400 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Nama & Email</th>
                    <th class="px-4 py-3 text-left">NIM</th>
                    <th class="px-4 py-3 text-left">Role</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y line">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3">{{ $u->full_name }}<div class="text-xs text-neutral-400">{{ $u->email }}</div></td>
                        <td class="px-4 py-3 font-mono text-xs tabular">{{ $u->nim ?? '-' }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $u->role }}</td>
                        <td class="px-4 py-3 font-mono text-xs {{ $u->account_status === 'ACTIVE' ? 'text-ok' : 'text-brand' }}">{{ $u->account_status }}</td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="inline">
                                @csrf
                                <button type="submit" class="text-xs underline text-neutral-300">{{ $u->account_status === 'ACTIVE' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" onsubmit="return confirm('Hapus akun ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-brand">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $users->links() }}
</div>
@endsection
