<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Inventory;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $bookings = Booking::with(['equipment', 'assignedStaff'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->paginate(10);

        return view('bookings.index', compact('bookings'));
    }

    public function create(Request $request, BookingService $bookingService)
    {
        $defaultDate = Carbon::tomorrow('Asia/Jakarta');
        if ($defaultDate->isSunday()) {
            $defaultDate->addDay();
        }
        $date = $request->query('date', $defaultDate->format('Y-m-d'));
        $board = $bookingService->getDailySlotBoard($date);
        $inventories = Inventory::orderBy('equipment_name')->get();

        return view('bookings.create', compact('board', 'date', 'inventories'));
    }

    public function store(Request $request, BookingService $bookingService)
    {
        $data = $request->validate([
            'booking_date' => ['required', 'date'],
            'start_hour' => ['required', 'integer', 'min:7', 'max:20'],
            'end_hour' => ['required', 'integer', 'min:8', 'max:21', 'gt:start_hour'],
            'participants' => ['required', 'integer', 'min:1', 'max:50'],
            'booking_purpose' => ['required', 'in:Latihan Band,Audisi,Recording,Persiapan Performance,Other'],
            'custom_purpose_description' => ['nullable', 'string', 'max:500', 'required_if:booking_purpose,Other'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'equipment_ids' => ['nullable', 'array'],
            'equipment_ids.*' => ['integer', 'exists:inventories,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'custom_purpose_description.required_if' => 'Jelaskan keperluan Anda jika memilih Lainnya.',
        ]);

        $user = $request->user();
        $date = Carbon::parse($data['booking_date'], 'Asia/Jakarta')->format('Y-m-d');
        $startHour = (int) $data['start_hour'];
        $endHour = (int) $data['end_hour'];
        $duration = $endHour - $startHour;

        if ($bookingService->isClosedDate($date)) {
            return back()->withErrors(['booking_date' => 'Studio tutup pada hari Minggu atau tanggal libur.'])->withInput();
        }

        if ($bookingService->isPastBookingDeadline($date)) {
            return back()->withErrors(['booking_date' => 'Batas booking H-1 pukul 17:00 WIB sudah terlewati.'])->withInput();
        }

        if ($duration < 1 || $duration > 5) {
            return back()->withErrors(['end_hour' => 'Durasi booking anggota wajib 1 sampai 5 jam per transaksi.'])->withInput();
        }

        $equipmentIds = $data['equipment_ids'] ?? [];
        if (!empty($equipmentIds)) {
            $unavailable = Inventory::whereIn('id', $equipmentIds)->where('status', '!=', 'Available')->exists();
            if ($unavailable) {
                return back()->withErrors(['equipment_ids' => 'Alat yang berstatus Maintenance/Unavailable tidak dapat dipilih.'])->withInput();
            }
        }

        $startTime = sprintf('%02d:00:00', $startHour);
        $endTime = sprintf('%02d:00:00', $endHour);

        try {
            $booking = DB::transaction(function () use ($bookingService, $user, $data, $date, $startHour, $endHour, $startTime, $endTime, $duration, $equipmentIds) {
                if ($bookingService->hasConflict($date, $startTime, $endTime)) {
                    throw new RuntimeException('Slot yang dipilih sudah dibooking oleh pengguna lain. Silakan pilih slot lain atau daftar Waiting List.');
                }

                $coveringStaff = $bookingService->resolveCoveringStaff($date, $startHour, $endHour);

                $booking = Booking::create([
                    'booking_code' => $bookingService->generateBookingCode($date),
                    'user_id' => $user->id,
                    'user_name' => $user->full_name,
                    'nim' => $user->nim,
                    'whatsapp' => $data['whatsapp'],
                    'booking_date' => $date,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'duration_hours' => $duration,
                    'participants' => $data['participants'],
                    'booking_purpose' => $data['booking_purpose'],
                    'custom_purpose_description' => $data['booking_purpose'] === 'Other' ? $data['custom_purpose_description'] : null,
                    'notes' => $data['notes'] ?? null,
                    'booking_status' => 'PENDING',
                    'created_by_role' => $user->role,
                    'created_by' => $user->id,
                    'booking_source' => 'MEMBER',
                    'qr_token' => $bookingService->generateQrToken(),
                ]);

                if (!empty($equipmentIds)) {
                    $booking->equipment()->sync($equipmentIds);
                }

                $booking->assignedStaff()->sync($coveringStaff->pluck('id')->all());

                // Kirim notifikasi konfirmasi ke staff yang bertugas pada tanggal tersebut (tanpa kontak langsung)
                $bookingService->notifyOnDutyStaff($booking, $coveringStaff);

                ActivityLog::record($user, 'CREATE_BOOKING', "Membuat booking {$booking->booking_code} tanggal {$date} ({$startTime}-{$endTime}).");

                return $booking;
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['booking_date' => $e->getMessage()])->withInput();
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Booking berhasil dibuat dengan status PENDING. Notifikasi telah dikirim ke Staff yang bertugas untuk konfirmasi melalui sistem.');
    }

    public function show(Request $request, Booking $booking)
    {
        $user = $request->user();
        if ($user->role === 'USER' && $booking->user_id !== $user->id) {
            abort(403, 'Anda tidak dapat melihat riwayat booking pengguna lain.');
        }

        $booking->load(['equipment', 'assignedStaff', 'approver', 'rejecter', 'checkerIn', 'checkerOut']);

        return view('bookings.show', compact('booking'));
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookingService)
    {
        $user = $request->user();
        abort_unless($booking->user_id === $user->id || $user->isAdmin(), 403);

        if (!$booking->canBeCancelled()) {
            return back()->withErrors(['booking' => 'Booking tidak dapat dibatalkan (status tidak valid atau sudah melewati batas H-1 pukul 17:00 WIB).']);
        }

        DB::transaction(function () use ($booking, $user, $bookingService) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            $locked->update(['booking_status' => 'CANCELLED']);
            ActivityLog::record($user, 'CANCEL_BOOKING', "Membatalkan booking {$locked->booking_code}.");

            // Notifikasi FCFS ke semua anggota waiting list yang cocok
            $bookingService->notifyWaitingList($locked);
        });

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }
}
