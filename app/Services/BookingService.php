<?php

namespace App\Services;

use App\Mail\NewBookingAssignedMail;
use App\Mail\WaitingListSlotOpenMail;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

class BookingService
{
    public const OPEN_HOUR = 7;
    public const CLOSE_HOUR = 21;
    public const DEADLINE_HOUR = 17;
    public const TIMEZONE = 'Asia/Jakarta';

    public function isHoliday(string $date): bool
    {
        $holidaysRaw = Setting::getValue('closed_dates', '');
        $holidays = array_filter(array_map('trim', explode(',', $holidaysRaw ?? '')));
        return in_array($date, $holidays, true);
    }

    public function isClosedDate(string $date): bool
    {
        $carbon = Carbon::parse($date, self::TIMEZONE);
        return $carbon->isSunday() || $this->isHoliday($date);
    }

    public function isPastBookingDeadline(string $date): bool
    {
        $deadline = Carbon::parse($date, self::TIMEZONE)->subDay()->setTime(self::DEADLINE_HOUR, 0, 0);
        return Carbon::now(self::TIMEZONE)->gt($deadline);
    }

    /**
     * Memastikan seluruh rentang jam [startHour, endHour) tertutup jadwal shift penjaga.
     * Mengembalikan daftar unik User staff yang bersinggungan.
     */
    public function resolveCoveringStaff(string $date, int $startHour, int $endHour): Collection
    {
        $shifts = Shift::with('staff')
            ->whereDate('shift_date', $date)
            ->get();

        $staffIds = collect();

        for ($h = $startHour; $h < $endHour; $h++) {
            $slotStart = sprintf('%02d:00:00', $h);
            $slotEnd = sprintf('%02d:00:00', $h + 1);

            $covering = $shifts->filter(function (Shift $shift) use ($slotStart, $slotEnd) {
                return $shift->staff
                    && $shift->staff->account_status === 'ACTIVE'
                    && $shift->start_time <= $slotStart
                    && $shift->end_time >= $slotEnd;
            });

            if ($covering->isEmpty()) {
                throw new RuntimeException(
                    sprintf('Tidak ada staff penjaga yang bertugas pada jam %02d:00-%02d:00 tanggal %s.', $h, $h + 1, $date)
                );
            }

            foreach ($covering as $shift) {
                $staffIds->push($shift->staff_id);
            }
        }

        return User::whereIn('id', $staffIds->unique()->values())->get();
    }

    public function hasConflict(string $date, string $startTime, string $endTime, ?int $excludeBookingId = null): bool
    {
        $query = Booking::whereDate('booking_date', $date)
            ->whereIn('booking_status', ['PENDING', 'CONFIRMED', 'COMPLETED'])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return $query->lockForUpdate()->exists();
    }

    public function getDailySlotBoard(string $date): array
    {
        $closed = $this->isClosedDate($date);
        $pastDeadline = $this->isPastBookingDeadline($date);

        $bookings = Booking::whereDate('booking_date', $date)
            ->whereIn('booking_status', ['PENDING', 'CONFIRMED', 'COMPLETED'])
            ->get();

        $shifts = Shift::with('staff')
            ->whereDate('shift_date', $date)
            ->get();

        $slots = [];
        for ($h = self::OPEN_HOUR; $h < self::CLOSE_HOUR; $h++) {
            $start = sprintf('%02d:00:00', $h);
            $end = sprintf('%02d:00:00', $h + 1);

            $matchingBooking = $bookings->first(fn (Booking $b) => $b->start_time < $end && $b->end_time > $start);
            $matchingStaff = $shifts
                ->filter(fn (Shift $s) => $s->staff && $s->staff->account_status === 'ACTIVE' && $s->start_time <= $start && $s->end_time >= $end)
                ->map(fn (Shift $s) => $s->staff->full_name)
                ->unique()
                ->values()
                ->all();

            if ($closed) {
                $status = 'CLOSED';
            } elseif ($matchingBooking) {
                $status = $matchingBooking->booking_status === 'PENDING' ? 'PENDING' : 'BOOKED';
            } elseif ($pastDeadline) {
                $status = 'CLOSED';
            } elseif (empty($matchingStaff)) {
                $status = 'NO_STAFF';
            } else {
                $status = 'AVAILABLE';
            }

            $slots[] = [
                'hour' => $h,
                'label' => sprintf('%02d:00-%02d:00', $h, $h + 1),
                'start' => sprintf('%02d:00', $h),
                'end' => sprintf('%02d:00', $h + 1),
                'status' => $status,
                'staff_names' => $matchingStaff,
                'booking_code' => $matchingBooking?->booking_code,
            ];
        }

        return [
            'date' => $date,
            'closed' => $closed,
            'past_deadline' => $pastDeadline,
            'slots' => $slots,
            'staff_on_duty' => $shifts->pluck('staff.full_name')->filter()->unique()->values()->all(),
        ];
    }

    public function generateBookingCode(string $date): string
    {
        $compact = str_replace('-', '', $date);
        return 'BKS-' . $compact . '-' . strtoupper(Str::random(4));
    }

    public function generateQrToken(): string
    {
        return hash('sha256', Str::uuid()->toString() . microtime(true) . Str::random(16));
    }

    public function notifyOnDutyStaff(Booking $booking, Collection $staffList): void
    {
        $range = $booking->timeRangeLabel();
        $dateLabel = $booking->booking_date->format('d M Y');

        foreach ($staffList as $staff) {
            AppNotification::create([
                'user_id' => $staff->id,
                'title' => "Booking Baru: {$booking->booking_code}",
                'message' => "{$booking->user_name} meminta konfirmasi jadwal {$dateLabel} ({$range}). Tinjau dan konfirmasi melalui Staff Dashboard.",
                'type' => 'BOOKING_APPROVAL',
                'link_url' => route('staff.dashboard'),
            ]);

            try {
                Mail::to($staff->email)->send(new NewBookingAssignedMail($booking, $staff));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Waiting List FCFS: semua anggota WAITING pada rentang slot yang baru terbuka
     * mendapat notifikasi — siapa cepat dia dapat.
     */
    public function notifyWaitingList(Booking $cancelledBooking): void
    {
        $date = $cancelledBooking->booking_date->format('Y-m-d');
        $freedRange = $cancelledBooking->timeRangeLabel();

        $entries = WaitingList::whereDate('requested_date', $date)
            ->where('status', 'WAITING')
            ->where('start_time', '<', $cancelledBooking->end_time)
            ->where('end_time', '>', $cancelledBooking->start_time)
            ->get();

        foreach ($entries as $entry) {
            $entry->update([
                'status' => 'NOTIFIED',
                'notified_at' => now(),
            ]);

            AppNotification::create([
                'user_id' => $entry->user_id,
                'title' => 'Slot Waiting List Terbuka',
                'message' => "Slot tanggal {$entry->requested_date->format('d M Y')} ({$freedRange}) baru saja terbuka. Sistem siapa cepat dia dapat — segera klaim sekarang.",
                'type' => 'WAITING_LIST',
                'link_url' => route('waiting-list.index'),
            ]);

            try {
                Mail::to($entry->email)->send(new WaitingListSlotOpenMail($entry, $freedRange));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
