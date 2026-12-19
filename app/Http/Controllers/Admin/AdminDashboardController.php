<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Inventory;
use App\Models\User;
use Carbon\Carbon;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today('Asia/Jakarta');

        $kpis = [
            'pending_bookings' => Booking::where('booking_status', 'PENDING')->count(),
            'confirmed_today' => Booking::whereDate('booking_date', $today)->where('booking_status', 'CONFIRMED')->count(),
            'hours_this_month' => Booking::whereMonth('booking_date', $today->month)
                ->whereYear('booking_date', $today->year)
                ->whereIn('booking_status', ['CONFIRMED', 'COMPLETED'])
                ->sum('duration_hours'),
            'active_members' => User::where('role', 'USER')->where('account_status', 'ACTIVE')->count(),
            'maintenance_items' => Inventory::where('status', 'Maintenance')->count(),
        ];

        $chartLabels = [];
        $chartHours = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $chartLabels[] = $d->format('d M');
            $chartHours[] = (int) Booking::whereDate('booking_date', $d)
                ->whereIn('booking_status', ['CONFIRMED', 'COMPLETED'])
                ->sum('duration_hours');
        }

        $recentLogs = ActivityLog::latest()->limit(8)->get();

        return view('admin.dashboard', compact('kpis', 'chartLabels', 'chartHours', 'recentLogs'));
    }
}
