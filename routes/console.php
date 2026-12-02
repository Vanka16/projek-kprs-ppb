<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// TO-BE: lane Siakad bekerja otomatis. Jalankan scheduler: php artisan schedule:work (atau cron schedule:run tiap menit)
Schedule::command('kprs:ingatkan')->hourly();            // S17–S19 pengingat mendekati batas masa KPRS
Schedule::command('kprs:tutup-masa')->everyFiveMinutes(); // E4, T31, E5 tutup masa KPRS otomatis
