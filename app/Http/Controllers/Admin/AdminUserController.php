<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->orderBy('role')->orderBy('full_name');
        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nim', 'like', "%{$search}%");
            });
        }
        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'nim' => ['nullable', 'string', 'max:30', 'unique:users,nim'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:ADMIN,STAFF,USER'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user = User::create([
            'user_code' => ($data['role'] === 'STAFF' ? 'STF-' : ($data['role'] === 'ADMIN' ? 'ADM-' : 'MBR-')) . strtoupper(Str::random(5)),
            'full_name' => $data['full_name'],
            'email' => strtolower($data['email']),
            'nim' => $data['nim'] ?: null,
            'whatsapp' => $data['whatsapp'] ?: null,
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'account_status' => 'ACTIVE',
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::record($request->user(), 'CREATE_USER', "Menambah akun {$user->email} ({$user->role}).");

        return back()->with('success', "Akun {$user->full_name} berhasil ditambahkan.");
    }

    /**
     * Import Whitelist Anggota UKM Band dari CSV (Opsi A).
     * Header: full_name,email,nim,whatsapp,role,account_status
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'default_password' => ['required', 'string', 'min:6'],
        ]);

        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            return back()->withErrors(['csv_file' => 'File CSV kosong.']);
        }

        $header = array_map(fn ($h) => strtolower(trim($h)), $header);
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $mapped = array_combine($header, array_pad($row, count($header), null));
            $email = strtolower(trim($mapped['email'] ?? ''));
            $nim = trim($mapped['nim'] ?? '') ?: null;
            $fullName = trim($mapped['full_name'] ?? '');

            if (!$email || !$fullName) {
                $skipped++;
                continue;
            }

            if (User::where('email', $email)->exists() || ($nim && User::where('nim', $nim)->exists())) {
                $skipped++;
                continue;
            }

            $role = strtoupper(trim($mapped['role'] ?? 'USER'));
            if (!in_array($role, ['ADMIN', 'STAFF', 'USER'], true)) {
                $role = 'USER';
            }
            $status = strtoupper(trim($mapped['account_status'] ?? 'ACTIVE'));
            if (!in_array($status, ['ACTIVE', 'INACTIVE'], true)) {
                $status = 'ACTIVE';
            }

            User::create([
                'user_code' => ($role === 'STAFF' ? 'STF-' : 'MBR-') . strtoupper(Str::random(5)),
                'full_name' => $fullName,
                'email' => $email,
                'nim' => $nim,
                'whatsapp' => trim($mapped['whatsapp'] ?? '') ?: null,
                'password' => Hash::make($request->input('default_password')),
                'role' => $role,
                'account_status' => $status,
                'created_by' => $request->user()->id,
            ]);
            $imported++;
        }
        fclose($handle);

        ActivityLog::record($request->user(), 'IMPORT_CSV_USERS', "Import CSV selesai: {$imported} akun ditambahkan, {$skipped} dilewati (duplikat/tidak valid).");

        return back()->with('success', "Import CSV selesai: {$imported} akun berhasil ditambahkan, {$skipped} baris dilewati.");
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'nim' => ['nullable', 'string', 'max:30', 'unique:users,nim,' . $user->id],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:ADMIN,STAFF,USER'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== $user->role) {
            return back()->withErrors(['role' => 'Admin tidak dapat mengubah role miliknya sendiri.']);
        }

        $payload = [
            'full_name' => $data['full_name'],
            'nim' => $data['nim'] ?: null,
            'whatsapp' => $data['whatsapp'] ?: null,
            'role' => $data['role'],
        ];
        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);
        ActivityLog::record($request->user(), 'UPDATE_USER', "Memperbarui data akun {$user->email}.");

        return back()->with('success', 'Data akun diperbarui.');
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Admin tidak dapat menonaktifkan akunnya sendiri.']);
        }

        $newStatus = $user->account_status === 'ACTIVE' ? 'INACTIVE' : 'ACTIVE';
        $user->update(['account_status' => $newStatus]);
        ActivityLog::record($request->user(), 'TOGGLE_USER_STATUS', "Mengubah status {$user->email} menjadi {$newStatus}.");

        return back()->with('success', "Status akun {$user->full_name} diubah menjadi {$newStatus}.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Admin tidak dapat menghapus akunnya sendiri.']);
        }

        if ($user->hasAnyTransactions()) {
            return back()->withErrors(['user' => 'Akun sudah memiliki riwayat transaksi/shift. Gunakan status INACTIVE agar histori tetap utuh.']);
        }

        $email = $user->email;
        $user->delete();
        ActivityLog::record($request->user(), 'DELETE_USER', "Menghapus akun tanpa histori: {$email}.");

        return back()->with('success', 'Akun berhasil dihapus.');
    }
}
