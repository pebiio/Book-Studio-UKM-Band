<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Inventory;
use Illuminate\Http\Request;

class AdminInventoryController extends Controller
{
    public function index()
    {
        $inventories = Inventory::orderBy('equipment_code')->get();
        return view('admin.inventory.index', compact('inventories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'equipment_code' => ['required', 'string', 'max:30', 'unique:inventories,equipment_code'],
            'equipment_name' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:Available,Maintenance,Unavailable'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $inv = Inventory::create($data);
        ActivityLog::record($request->user(), 'CREATE_INVENTORY', "Menambah alat {$inv->equipment_name}.");

        return back()->with('success', 'Alat studio berhasil ditambahkan.');
    }

    public function update(Request $request, Inventory $inventory)
    {
        $data = $request->validate([
            'equipment_name' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:Available,Maintenance,Unavailable'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $inventory->update($data);
        ActivityLog::record($request->user(), 'UPDATE_INVENTORY', "Memperbarui alat {$inventory->equipment_name} ({$inventory->status}).");

        return back()->with('success', 'Data alat berhasil diperbarui.');
    }

    public function destroy(Request $request, Inventory $inventory)
    {
        $name = $inventory->equipment_name;
        $inventory->delete();
        ActivityLog::record($request->user(), 'DELETE_INVENTORY', "Menghapus alat {$name}.");

        return back()->with('success', 'Alat berhasil dihapus.');
    }
}
