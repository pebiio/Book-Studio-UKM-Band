<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Inventory;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminBookingController extends Controller
{
    public function index(Request $request)
    {
        $query = Booking::with(['equipment', 'assignedStaff', 'user'])->latest('booking_date')->latest('start_time');

        if ($status = $request->query('status')) {
            $query->where('booking_status', $status);
        }
        if ($source = $request->query('source')) {
            $query->where('booking_source', $source);
        }
        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                  ->orWhere('user_name', 'like', "%{$search}%")
                  ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('admin.bookings.index', compact('bookings'));
    }

    public function createManual()
    {
        $inventories = Inventory::where('status', 'Available')->orderBy('equipment_name')->get();
        return view('admin.bookings.create-manual', compact('inventories'));
    }

    public function storeManual(Request $request, BookingService $bookingService)
    {
        $data = $request->validate([
            'user_name' => ['required', 'string', 'max:120'],
            'nim' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'booking_date' => ['required', 'date'],
            'start_hour' => ['required', 'integer', 'min:7', 'max:20'],
            'end_hour' => ['required', 'integer', 'min:8', 'max:21', 'gt:start_hour'],
            'participants' => ['required', 'integer', 'min:1', 'max:100'],
            'booking_purpose' => ['required', 'string', 'max:60'],
            'custom_purpose_description' => ['nullable', 'string', 'max:500'],
            'equipment_ids' => ['nullable', 'array'],
            'equipment_ids.*' => ['integer', 'exists:inventories,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $date = Carbon::parse($data['booking_date'], 'Asia/Jakarta')->format('Y-m-d');
        $startHour = (int) $data['start_hour'];
        $endHour = (int) $data['end_hour'];
        $duration = $endHour - $startHour;

        if ($bookingService->isClosedDate($date)) {
            return back()->withErrors(['booking_date' => 'Studio tutup pada hari Minggu atau tanggal libur.'])->withInput();
        }

        $startTime = sprintf('%02d:00:00', $startHour);
        $endTime = sprintf('%02d:00:00', $endHour);
        $admin = $request->user();

        try {
            $booking = DB::transaction(function () use ($bookingService, $admin, $data, $date, $startHour, $endHour, $startTime, $endTime, $duration) {
                if ($bookingService->hasConflict($date, $startTime, $endTime)) {
                    throw new RuntimeException('Slot yang dipilih bentrok dengan booking lain.');
                }

                // Booking manual Admin tetap wajib mengikuti shift penjaga yang ada
                $coveringStaff = $bookingService->resolveCoveringStaff($date, $startHour, $endHour);

                $booking = Booking::create([
                    'booking_code' => $bookingService->generateBookingCode($date),
                    'user_id' => null,
                    'user_name' => $data['user_name'],
                    'nim' => $data['nim'] ?: null,
                    'whatsapp' => $data['whatsapp'],
                    'booking_date' => $date,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'duration_hours' => $duration,
                    'participants' => $data['participants'],
                    'booking_purpose' => $data['booking_purpose'],
                    'custom_purpose_description' => $data['custom_purpose_description'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'booking_status' => 'CONFIRMED',
                    'approved_by' => $admin->id,
                    'approved_at' => now(),
                    'created_by_role' => 'ADMIN',
                    'created_by' => $admin->id,
                    'booking_source' => 'ADMIN_MANUAL',
                    'qr_token' => $bookingService->generateQrToken(),
                ]);

                if (!empty($data['equipment_ids'])) {
                    $booking->equipment()->sync($data['equipment_ids']);
                }

                $booking->assignedStaff()->sync($coveringStaff->pluck('id')->all());
                ActivityLog::record($admin, 'ADMIN_MANUAL_BOOKING', "Membuat booking manual khusus {$booking->booking_code} ({$duration} jam) untuk {$booking->user_name}.");

                return $booking;
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['booking_date' => $e->getMessage()])->withInput();
        }

        return redirect()->route('admin.bookings.index')
            ->with('success', "Booking manual khusus {$booking->booking_code} berhasil dibuat dan langsung CONFIRMED.");
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookingService)
    {
        DB::transaction(function () use ($request, $booking, $bookingService) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            $locked->update(['booking_status' => 'CANCELLED']);
            ActivityLog::record($request->user(), 'ADMIN_CANCEL_BOOKING', "Admin membatalkan booking {$locked->booking_code}.");
            $bookingService->notifyWaitingList($locked);
        });

        return back()->with('success', "Booking {$booking->booking_code} dibatalkan.");
    }
}
