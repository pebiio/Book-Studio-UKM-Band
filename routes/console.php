<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('Book Your Time. Make Your Music.');
})->purpose('Display studio tagline');
