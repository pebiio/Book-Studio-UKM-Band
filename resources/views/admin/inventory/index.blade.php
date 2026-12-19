@extends('layouts.app')
@section('title', 'Inventaris Studio')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    @include('admin.nav')
    <h1 class="text-xl font-semibold">Inventory Management</h1>

    <form method="POST" action="{{ route('admin.inventory.store') }}" class="border line bg-surface p-5 grid sm:grid-cols-5 gap-3 items-end">
        @csrf
        <input type="text" name="equipment_code" required placeholder="Kode (EQ-006)" class="px-3 py-2 text-xs font-mono">
        <input type="text" name="equipment_name" required placeholder="Nama alat" class="px-3 py-2 text-xs">
        <input type="number" name="quantity" min="1" value="1" required class="px-3 py-2 text-xs font-mono">
        <select name="status" class="px-3 py-2 text-xs">
            <option value="Available">Available</option>
            <option value="Maintenance">Maintenance</option>
            <option value="Unavailable">Unavailable</option>
        </select>
        <button type="submit" class="py-2 btn-primary text-xs font-medium">Tambah alat</button>
    </form>

    <div class="border line overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-surface text-neutral-400 text-xs uppercase">
                <tr>
                    <th class="px-4 py-3 text-left">Kode</th>
                    <th class="px-4 py-3 text-left">Nama & Catatan</th>
                    <th class="px-4 py-3 text-left">Jumlah</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y line">
                @foreach($inventories as $inv)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $inv->equipment_code }}</td>
                        <td class="px-4 py-3">
                            {{ $inv->equipment_name }}
                            <div class="text-xs text-neutral-500">{{ $inv->notes }}</div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs tabular">{{ $inv->quantity }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.inventory.update', $inv) }}" class="flex gap-2">
                                @csrf @method('PUT')
                                <input type="hidden" name="equipment_name" value="{{ $inv->equipment_name }}">
                                <input type="hidden" name="quantity" value="{{ $inv->quantity }}">
                                <select name="status" class="px-2 py-1 text-xs">
                                    @foreach(['Available', 'Maintenance', 'Unavailable'] as $st)
                                        <option value="{{ $st }}" {{ $inv->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="px-2.5 py-1 btn-ghost text-xs">Simpan</button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.inventory.destroy', $inv) }}" onsubmit="return confirm('Hapus alat ini?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs text-brand">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
