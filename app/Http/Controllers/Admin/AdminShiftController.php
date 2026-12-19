<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminShiftController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->query('date', Carbon::today('Asia/Jakarta')->format('Y-m-d'));
        $shifts = Shift::with('staff')
            ->whereDate('shift_date', $date)
            ->orderBy('start_time')
            ->get();

        $staffList = User::whereIn('role', ['STAFF', 'ADMIN'])
            ->where('account_status', 'ACTIVE')
            ->orderBy('full_name')
            ->get();

        // Hitung jam kosong (07:00-21:00) dan overlap
        $uncoveredHours = [];
        $overlaps = [];
        for ($h = 7; $h < 21; $h++) {
            $s = sprintf('%02d:00:00', $h);
            $e = sprintf('%02d:00:00', $h + 1);
            $count = $shifts->filter(fn (Shift $sh) => $sh->start_time <= $s && $sh->end_time >= $e)->count();
            if ($count === 0) {
                $uncoveredHours[] = sprintf('%02d:00-%02d:00', $h, $h + 1);
            } elseif ($count > 1) {
                $overlaps[] = sprintf('%02d:00-%02d:00 (%d staff)', $h, $h + 1, $count);
            }
        }

        return view('admin.shifts.index', compact('shifts', 'staffList', 'date', 'uncoveredHours', 'overlaps'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'shift_date' => ['required', 'date'],
            'staff_id' => ['required', 'exists:users,id'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $code = 'SHF-' . str_replace('-', '', $data['shift_date']) . '-' . rand(100, 999);
        $shift = Shift::create([
            'shift_code' => $code,
            'shift_date' => $data['shift_date'],
            'staff_id' => $data['staff_id'],
            'start_time' => $data['start_time'] . ':00',
            'end_time' => $data['end_time'] . ':00',
            'created_by' => $request->user()->id,
        ]);

        ActivityLog::record($request->user(), 'CREATE_SHIFT', "Menambah shift {$shift->shift_code} tanggal {$data['shift_date']} ({$data['start_time']}-{$data['end_time']}).");

        return back()->with('success', 'Shift harian berhasil ditambahkan.');
    }

    public function update(Request $request, Shift $shift)
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:users,id'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        $shift->update([
            'staff_id' => $data['staff_id'],
            'start_time' => $data['start_time'] . ':00',
            'end_time' => $data['end_time'] . ':00',
        ]);

        ActivityLog::record($request->user(), 'UPDATE_SHIFT', "Memperbarui shift {$shift->shift_code}.");

        return back()->with('success', 'Shift berhasil diperbarui.');
    }

    public function destroy(Request $request, Shift $shift)
    {
        $code = $shift->shift_code;
        $shift->delete();
        ActivityLog::record($request->user(), 'DELETE_SHIFT', "Menghapus shift {$code}.");

        return back()->with('success', 'Shift berhasil dihapus.');
    }
}
