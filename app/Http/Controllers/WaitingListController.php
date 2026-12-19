<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\WaitingList;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WaitingListController extends Controller
{
    public function index(Request $request)
    {
        $myEntries = WaitingList::where('user_id', $request->user()->id)
            ->orderByDesc('requested_date')
            ->orderBy('created_at')
            ->get();

        $openOffers = WaitingList::where('user_id', $request->user()->id)
            ->where('status', 'NOTIFIED')
            ->orderBy('requested_date')
            ->get();

        return view('waiting-list.index', compact('myEntries', 'openOffers'));
    }

    public function store(Request $request, BookingService $bookingService)
    {
        $data = $request->validate([
            'requested_date' => ['required', 'date'],
            'start_hour' => ['required', 'integer', 'min:7', 'max:20'],
            'end_hour' => ['required', 'integer', 'min:8', 'max:21', 'gt:start_hour'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $date = Carbon::parse($data['requested_date'], 'Asia/Jakarta')->format('Y-m-d');
        $duration = (int) $data['end_hour'] - (int) $data['start_hour'];

        if ($bookingService->isClosedDate($date)) {
            return back()->withErrors(['requested_date' => 'Studio tutup pada hari Minggu atau tanggal libur.'])->withInput();
        }
        if ($bookingService->isPastBookingDeadline($date)) {
            return back()->withErrors(['requested_date' => 'Batas booking H-1 pukul 17:00 WIB sudah terlewati.'])->withInput();
        }
        if ($duration < 1 || $duration > 5) {
            return back()->withErrors(['end_hour' => 'Durasi Waiting List maksimal 5 jam.'])->withInput();
        }

        $user = $request->user();
        WaitingList::create([
            'user_id' => $user->id,
            'user_name' => $user->full_name,
            'email' => $user->email,
            'whatsapp' => $data['whatsapp'],
            'requested_date' => $date,
            'start_time' => sprintf('%02d:00:00', $data['start_hour']),
            'end_time' => sprintf('%02d:00:00', $data['end_hour']),
            'notes' => $data['notes'] ?? null,
            'status' => 'WAITING',
        ]);

        ActivityLog::record($user, 'JOIN_WAITING_LIST', "Masuk Waiting List tanggal {$date} ({$data['start_hour']}:00-{$data['end_hour']}:00).");

        return back()->with('success', 'Berhasil masuk Waiting List. Jika slot terbuka, Anda akan menerima notifikasi (aturan siapa cepat dia dapat).');
    }

    public function claim(Request $request, WaitingList $waitingList, BookingService $bookingService)
    {
        $user = $request->user();
        abort_unless($waitingList->user_id === $user->id, 403);

        $date = $waitingList->requested_date->format('Y-m-d');
        if ($bookingService->isPastBookingDeadline($date)) {
            return back()->withErrors(['claim' => 'Sudah melewati batas waktu H-1 pukul 17:00 WIB.']);
        }

        $startHour = (int) substr($waitingList->start_time, 0, 2);
        $endHour = (int) substr($waitingList->end_time, 0, 2);

        try {
            $booking = DB::transaction(function () use ($waitingList, $user, $bookingService, $date, $startHour, $endHour) {
                $lockedEntry = WaitingList::whereKey($waitingList->id)->lockForUpdate()->first();
                if (!in_array($lockedEntry->status, ['WAITING', 'NOTIFIED'], true)) {
                    throw new RuntimeException('Entri Waiting List ini sudah tidak aktif.');
                }

                if ($bookingService->hasConflict($date, $lockedEntry->start_time, $lockedEntry->end_time)) {
                    throw new RuntimeException('Maaf, slot ini sudah diklaim terlebih dahulu oleh anggota lain.');
                }

                $coveringStaff = $bookingService->resolveCoveringStaff($date, $startHour, $endHour);

                $booking = Booking::create([
                    'booking_code' => $bookingService->generateBookingCode($date),
                    'user_id' => $user->id,
                    'user_name' => $user->full_name,
                    'nim' => $user->nim,
                    'whatsapp' => $lockedEntry->whatsapp,
                    'booking_date' => $date,
                    'start_time' => $lockedEntry->start_time,
                    'end_time' => $lockedEntry->end_time,
                    'duration_hours' => $endHour - $startHour,
                    'participants' => 1,
                    'booking_purpose' => 'Latihan Band',
                    'notes' => 'Klaim dari Waiting List (FCFS). ' . ($lockedEntry->notes ?? ''),
                    'booking_status' => 'PENDING',
                    'created_by_role' => $user->role,
                    'created_by' => $user->id,
                    'booking_source' => 'MEMBER',
                    'qr_token' => $bookingService->generateQrToken(),
                ]);

                $booking->assignedStaff()->sync($coveringStaff->pluck('id')->all());
                $lockedEntry->update(['status' => 'CLAIMED']);

                $bookingService->notifyOnDutyStaff($booking, $coveringStaff);
                ActivityLog::record($user, 'CLAIM_WAITING_LIST', "Berhasil mengklaim slot Waiting List menjadi booking {$booking->booking_code}.");

                return $booking;
            });
        } catch (RuntimeException $e) {
            return back()->withErrors(['claim' => $e->getMessage()]);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Slot berhasil diklaim! Notifikasi telah dikirim ke Staff bertugas untuk konfirmasi.');
    }

    public function cancel(Request $request, WaitingList $waitingList)
    {
        abort_unless($waitingList->user_id === $request->user()->id, 403);
        $waitingList->update(['status' => 'CANCELLED']);
        return back()->with('success', 'Entri Waiting List dibatalkan.');
    }
}
