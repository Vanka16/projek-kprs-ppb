<?php

namespace App\Console\Commands;

use App\Models\MasaKprs;
use App\Services\SiakadOtomatis;
use Illuminate\Console\Command;

class IngatkanKprs extends Command
{
    protected $signature = 'kprs:ingatkan';
    protected $description = 'Kirim pengingat otomatis validasi KPRS & batas penutupan ke mahasiswa dan Dosen Wali (TO-BE)';

    public function handle(SiakadOtomatis $siakad): int
    {
        if (! SiakadOtomatis::aktif()) {
            return self::SUCCESS;
        }

        MasaKprs::where('status', 'buka')->whereNull('pengingat_dikirim_at')
            ->where('tanggal_selesai', '>', now())->get()
            ->each(function (MasaKprs $m) use ($siakad) {
                $hari = $m->pengingat_hari ?: (int) config('kprs.pengingat_hari', 2);
                if ($m->tanggal_selesai->lte(now()->addDays($hari))) {
                    $this->info("{$m->nama}: " . $siakad->kirimPengingat($m) . ' pengingat dikirim.');
                }
            });

        return self::SUCCESS;
    }
}
