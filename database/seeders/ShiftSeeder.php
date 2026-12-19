<?php

namespace Database\Seeders;

use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'ADMIN')->first();
        $budi = User::where('email', 'budi@ukmbandbinus.org')->first();
        $dika = User::where('email', 'dika@ukmbandbinus.org')->first();
        $andi = User::where('email', 'andi@ukmbandbinus.org')->first();

        if (!$budi || !$dika || !$andi) {
            return;
        }

        // Buat jadwal shift 14 hari ke depan (skip Minggu) untuk uji coba
        $start = Carbon::today('Asia/Jakarta');
        for ($i = 0; $i < 14; $i++) {
            $day = $start->copy()->addDays($i);
            if ($day->isSunday()) {
                continue;
            }
            $dateStr = $day->format('Y-m-d');

            Shift::updateOrCreate(
                ['shift_code' => 'SHF-' . $day->format('Ymd') . '-1'],
                [
                    'shift_date' => $dateStr,
                    'staff_id' => $budi->id,
                    'start_time' => '07:00:00',
                    'end_time' => '12:00:00',
                    'created_by' => $admin?->id,
                ]
            );
            Shift::updateOrCreate(
                ['shift_code' => 'SHF-' . $day->format('Ymd') . '-2'],
                [
                    'shift_date' => $dateStr,
                    'staff_id' => $dika->id,
                    'start_time' => '12:00:00',
                    'end_time' => '17:00:00',
                    'created_by' => $admin?->id,
                ]
            );
            Shift::updateOrCreate(
                ['shift_code' => 'SHF-' . $day->format('Ymd') . '-3'],
                [
                    'shift_date' => $dateStr,
                    'staff_id' => $andi->id,
                    'start_time' => '17:00:00',
                    'end_time' => '21:00:00',
                    'created_by' => $admin?->id,
                ]
            );
        }
    }
}
