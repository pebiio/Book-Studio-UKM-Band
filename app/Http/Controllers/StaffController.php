<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Inventory;
use App\Models\Shift;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');

        $todayShifts = Shift::with('staff')
            ->whereDate('shift_date', $today)
            ->orderBy('start_time')
            ->get();

        $myTodayShifts = $todayShifts->where('staff_id', $user->id)->values();
        $onDutyToday = $myTodayShifts->isNotEmpty();

        $upcomingShifts = Shift::where('staff_id', $user->id)
            ->whereDate('shift_date', '>', $today)
            ->orderBy('shift_date')
            ->orderBy('start_time')
            ->limit(10)
            ->get();

        $pendingBookings = Booking::with(['equipment', 'assignedStaff'])
            ->where('booking_status', 'PENDING')
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->get();

        $activeSessions = Booking::with(['assignedStaff'])
            ->where('booking_status', 'CONFIRMED')
            ->whereDate('booking_date', $today)
            ->orderBy('start_time')
            ->get();

        $inventories = Inventory::orderBy('equipment_name')->get();

        return view('staff.dashboard', compact(
            'todayShifts',
            'myTodayShifts',
            'onDutyToday',
            'upcomingShifts',
            'pendingBookings',
            'activeSessions',
            'inventories'
        ));
    }

    public function confirmBooking(Request $request, Booking $booking)
    {
        $user = $request->user();

        if ($booking->booking_status !== 'PENDING') {
            return back()->withErrors(['booking' => 'Booking ini sudah tidak berstatus PENDING.']);
        }

        if ($booking->user_id === $user->id && !$user->isAdmin()) {
            return back()->withErrors(['booking' => 'Anda tidak dapat mengonfirmasi booking milik sendiri.']);
        }

        DB::transaction(function () use ($booking, $user) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            $locked->update([
                'booking_status' => 'CONFIRMED',
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);

            if ($locked->user_id) {
                AppNotification::create([
                    'user_id' => $locked->user_id,
                    'title' => "Booking Dikonfirmasi: {$locked->booking_code}",
                    'message' => "Jadwal Anda tanggal {$locked->booking_date->format('d M Y')} ({$locked->timeRangeLabel()}) telah dikonfirmasi. QR Code check-in sudah aktif.",
                    'type' => 'BOOKING_CONFIRMED',
                    'link_url' => route('bookings.show', $locked),
                ]);
            }

            ActivityLog::record($user, 'CONFIRM_BOOKING', "Mengonfirmasi booking {$locked->booking_code}.");
        });

        return back()->with('success', "Booking {$booking->booking_code} berhasil dikonfirmasi.");
    }

    public function rejectBooking(Request $request, Booking $booking, BookingService $bookingService)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ], [
            'rejection_reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        if ($booking->booking_status !== 'PENDING') {
            return back()->withErrors(['booking' => 'Booking ini sudah tidak berstatus PENDING.']);
        }

        $user = $request->user();

        DB::transaction(function () use ($booking, $user, $data, $bookingService) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            $locked->update([
                'booking_status' => 'REJECTED',
                'rejected_by' => $user->id,
                'rejected_at' => now(),
                'rejection_reason' => $data['rejection_reason'],
            ]);

            if ($locked->user_id) {
                AppNotification::create([
                    'user_id' => $locked->user_id,
                    'title' => "Booking Ditolak: {$locked->booking_code}",
                    'message' => "Alasan penolakan: {$data['rejection_reason']}",
                    'type' => 'BOOKING_REJECTED',
                    'link_url' => route('bookings.show', $locked),
                ]);
            }

            ActivityLog::record($user, 'REJECT_BOOKING', "Menolak booking {$locked->booking_code}. Alasan: {$data['rejection_reason']}");
            $bookingService->notifyWaitingList($locked);
        });

        return back()->with('success', "Booking {$booking->booking_code} telah ditolak.");
    }

    public function scanner()
    {
        return view('staff.scanner');
    }

    public function verifyQr(Request $request): JsonResponse
    {
        $request->validate(['qr_token' => 'required|string']);
        $token = trim($request->input('qr_token'));

        $booking = Booking::with('equipment')->where('qr_token', $token)->first();
        if (!$booking) {
            return response()->json(['status' => 'INVALID QR CODE', 'message' => 'Token QR tidak ditemukan di sistem.'], 404);
        }

        if ($booking->booking_status === 'CANCELLED') {
            return response()->json(['status' => 'BOOKING CANCELLED', 'message' => 'Booking ini sudah dibatalkan.'], 400);
        }

        if ($booking->booking_status !== 'CONFIRMED') {
            return response()->json(['status' => 'NOT CONFIRMED', 'message' => "Booking berstatus {$booking->booking_status}. Hanya booking CONFIRMED yang bisa check-in."], 400);
        }

        if ($booking->check_in_status === 'CHECKED_IN') {
            return response()->json(['status' => 'ALREADY CHECKED IN', 'message' => 'QR Code ini sudah digunakan untuk check-in pada ' . $booking->check_in_time?->format('H:i') . '.'], 400);
        }

        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');
        if ($booking->booking_date->format('Y-m-d') !== $today) {
            return response()->json(['status' => 'DATE MISMATCH', 'message' => 'Tanggal booking tidak sesuai dengan hari ini (' . $booking->booking_date->format('d M Y') . ').'], 400);
        }

        return response()->json([
            'status' => 'BOOKING VERIFIED',
            'booking' => [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'user_name' => $booking->user_name,
                'nim' => $booking->nim ?? 'Tamu Khusus / Non-NIM',
                'whatsapp' => $booking->whatsapp,
                'booking_source' => $booking->booking_source,
                'booking_date' => $booking->booking_date->format('d M Y'),
                'time_range' => $booking->timeRangeLabel(),
                'purpose' => $booking->booking_purpose === 'Other' ? $booking->custom_purpose_description : $booking->booking_purpose,
                'check_in_url' => route('staff.bookings.check-in', $booking),
            ],
        ]);
    }

    public function checkIn(Request $request, Booking $booking)
    {
        $user = $request->user();

        if ($booking->booking_status !== 'CONFIRMED') {
            return back()->withErrors(['qr' => 'Check-in hanya diizinkan untuk booking berstatus CONFIRMED.']);
        }
        if ($booking->check_in_status === 'CHECKED_IN') {
            return back()->withErrors(['qr' => 'Booking ini sudah check-in sebelumnya (double check-in dicegah).']);
        }

        DB::transaction(function () use ($booking, $user) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            $locked->update([
                'check_in_status' => 'CHECKED_IN',
                'check_in_time' => now(),
                'checked_in_by' => $user->id,
            ]);
            ActivityLog::record($user, 'CHECK_IN', "Check-in booking {$locked->booking_code} (verifikasi QR & KTM/Flazz).");
        });

        return back()->with('success', "Check-in berhasil untuk {$booking->booking_code}. Pastikan sudah mencocokkan KTM/Flazz BINUS.");
    }

    public function checkOut(Request $request, Booking $booking)
    {
        $data = $request->validate(['checkout_notes' => 'nullable|string|max:500']);
        $user = $request->user();

        if ($booking->check_in_status !== 'CHECKED_IN') {
            return back()->withErrors(['checkout' => 'Belum check-in, tidak dapat melakukan check-out.']);
        }

        $booking->update([
            'check_out_status' => 'CHECKED_OUT',
            'check_out_time' => now(),
            'checked_out_by' => $user->id,
            'checkout_notes' => $data['checkout_notes'] ?? null,
            'booking_status' => 'COMPLETED',
        ]);

        ActivityLog::record($user, 'CHECK_OUT', "Check-out booking {$booking->booking_code}. Sesi selesai.");

        return back()->with('success', "Check-out selesai. Booking {$booking->booking_code} kini COMPLETED.");
    }

    public function reportEquipment(Request $request, Inventory $inventory)
    {
        $data = $request->validate([
            'notes' => 'required|string|max:500',
        ]);

        $inventory->update([
            'status' => 'Maintenance',
            'notes' => $data['notes'],
        ]);

        ActivityLog::record($request->user(), 'REPORT_EQUIPMENT', "Melaporkan {$inventory->equipment_name} sebagai Maintenance: {$data['notes']}");

        return back()->with('success', "Status {$inventory->equipment_name} diperbarui menjadi Maintenance.");
    }
}
