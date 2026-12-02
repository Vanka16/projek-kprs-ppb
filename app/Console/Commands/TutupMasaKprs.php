<?php

namespace App\Console\Commands;

use App\Models\MasaKprs;
use App\Services\SiakadOtomatis;
use Illuminate\Console\Command;

class TutupMasaKprs extends Command
{
    protected $signature = 'kprs:tutup-masa';
    protected $description = 'Siakad menutup masa KPRS & mengunci input otomatis saat batas waktu terlewati (TO-BE)';

    public function handle(SiakadOtomatis $siakad): int
    {
        if (! SiakadOtomatis::aktif() || ! config('kprs.tutup_otomatis')) {
            $this->info('Penutupan otomatis nonaktif.');

            return self::SUCCESS;
        }

        $n = 0;
        MasaKprs::whereIn('status', ['buka', 'batas_tercapai'])->where('tanggal_selesai', '<=', now())->get()
            ->each(function (MasaKprs $m) use ($siakad, &$n) {
                if ($siakad->tutupOtomatis($m)) {
                    $n++;
                    $this->line("Ditutup: {$m->nama}");
                }
            });
        $this->info("{$n} masa KPRS ditutup.");

        return self::SUCCESS;
    }
}
