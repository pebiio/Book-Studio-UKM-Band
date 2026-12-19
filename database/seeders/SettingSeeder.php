<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'site_name' => 'Book Studio UKM Band BINUS',
            'site_short_name' => 'BOOK STUDIO',
            'tagline' => 'Book Your Time. Make Your Music.',
            'campus' => 'BINUS @Kemanggisan - Syahdan Campus',
            'address' => 'Jl. Kyai H. Syahdan No. 9, RT.6/RW.12, Kemanggisan, Kec. Palmerah, Kota Jakarta Barat, DKI Jakarta 11480.',
            'maps_url' => 'https://www.google.com/search?kgmid=%2Fg%2F1pxwjybs9',
            'open_time' => '07:00',
            'close_time' => '21:00',
            'deadline_time' => '17:00',
            'closed_dates' => '',
            'logo_path' => 'images/LOGO-UKM-Band-PNG.webp',
            'hero_image_path' => 'images/LDKA-20272028.jpg',
        ];

        foreach ($defaults as $key => $value) {
            Setting::setValue($key, $value);
        }
    }
}
