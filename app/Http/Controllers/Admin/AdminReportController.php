<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->query('month', Carbon::today('Asia/Jakarta')->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $bookings = Booking::with(['assignedStaff'])
            ->whereBetween('booking_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->orderByDesc('booking_date')
            ->get();

        $summary = [
            'total_bookings' => $bookings->count(),
            'confirmed_completed' => $bookings->whereIn('booking_status', ['CONFIRMED', 'COMPLETED'])->count(),
            'cancelled_rejected' => $bookings->whereIn('booking_status', ['CANCELLED', 'REJECTED'])->count(),
            'total_hours' => $bookings->whereIn('booking_status', ['CONFIRMED', 'COMPLETED'])->sum('duration_hours'),
            'manual_admin_count' => $bookings->where('booking_source', 'ADMIN_MANUAL')->count(),
            'member_count' => $bookings->where('booking_source', 'MEMBER')->count(),
        ];

        $logs = ActivityLog::latest()->limit(30)->get();

        return view('admin.reports.index', compact('month', 'summary', 'bookings', 'logs'));
    }

    public function exportPdf(Request $request)
    {
        $month = $request->query('month', Carbon::today('Asia/Jakarta')->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $bookings = Booking::whereBetween('booking_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])->get();

        $summary = [
            'month_label' => $start->translatedFormat('F Y'),
            'total_bookings' => $bookings->count(),
            'confirmed' => $bookings->where('booking_status', 'CONFIRMED')->count(),
            'completed' => $bookings->where('booking_status', 'COMPLETED')->count(),
            'pending' => $bookings->where('booking_status', 'PENDING')->count(),
            'cancelled' => $bookings->where('booking_status', 'CANCELLED')->count(),
            'rejected' => $bookings->where('booking_status', 'REJECTED')->count(),
            'total_hours' => $bookings->whereIn('booking_status', ['CONFIRMED', 'COMPLETED'])->sum('duration_hours'),
            'member_bookings' => $bookings->where('booking_source', 'MEMBER')->count(),
            'admin_manual_bookings' => $bookings->where('booking_source', 'ADMIN_MANUAL')->count(),
        ];

        ActivityLog::record($request->user(), 'EXPORT_PDF', "Mengunduh laporan PDF ringkasan eksekutif periode {$month}.");

        $pdf = Pdf::loadView('admin.reports.pdf', compact('summary'))->setPaper('a4', 'portrait');
        return $pdf->download("laporan-studio-ukm-band-{$month}.pdf");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $month = $request->query('month', Carbon::today('Asia/Jakarta')->format('Y-m'));
        $start = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $bookings = Booking::with(['assignedStaff', 'equipment'])
            ->whereBetween('booking_date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get();

        ActivityLog::record($request->user(), 'EXPORT_CSV', "Mengunduh laporan CSV periode {$month}.");

        return response()->streamDownload(function () use ($bookings, $month) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['LAPORAN BOOK STUDIO UKM BAND BINUS', 'PERIODE', $month]);
            fputcsv($out, ['Total Booking', $bookings->count(), 'Total Jam Aktif', $bookings->whereIn('booking_status', ['CONFIRMED', 'COMPLETED'])->sum('duration_hours')]);
            fputcsv($out, []);
            fputcsv($out, [
                'Booking_Code', 'Date', 'Start_Time', 'End_Time', 'Duration_Hours',
                'User_Name', 'NIM', 'WhatsApp', 'Source', 'Purpose', 'Status',
                'Assigned_Staff', 'Check_In_Status', 'Check_Out_Status',
            ]);

            foreach ($bookings as $b) {
                fputcsv($out, [
                    $b->booking_code,
                    $b->booking_date->format('Y-m-d'),
                    substr($b->start_time, 0, 5),
                    substr($b->end_time, 0, 5),
                    $b->duration_hours,
                    $b->user_name,
                    $b->nim,
                    $b->whatsapp,
                    $b->booking_source,
                    $b->booking_purpose === 'Other' ? $b->custom_purpose_description : $b->booking_purpose,
                    $b->booking_status,
                    $b->assignedStaff->pluck('full_name')->implode('; '),
                    $b->check_in_status,
                    $b->check_out_status,
                ]);
            }
            fclose($out);
        }, "laporan-studio-ukm-band-{$month}.csv");
    }
}
