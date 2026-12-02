<?php

namespace App\Services;

use App\Models\KeputusanPengaduan;
use App\Models\KprsPengajuan;
use App\Models\MasaKprs;
use App\Models\PenutupanPerwalian;
use App\Models\RekapPengaduan;
use App\Models\SusulanKprs;
use App\Models\User;
use App\Support\Bpmn;
use App\Support\Langkah;
use Illuminate\Support\Collection;

/** Antrean tugas per peran: pekerjaan apa yang sedang menunggu dikerjakan. */
class TugasSaya
{
    private function item(string $kode, string $subjek, string $url, $waktu = null, ?string $judul = null): array
    {
        return [
            'kode' => $kode,
            'judul' => $judul ?? Langkah::judul($kode),
            'subjek' => $subjek,
            'url' => $url,
            'waktu' => $waktu,
        ];
    }

    public function untuk(User $u): Collection
    {
        $items = collect();

        switch ($u->role) {
            case Bpmn::MAHASISWA:
                KprsPengajuan::where('mahasiswa_id', $u->id)->where('status', 'berjalan')
                    ->whereIn('posisi', ['T1', 'T4', 'G1', 'T5', 'T6', 'T8', 'T23', 'T24', 'T25', 'T26', 'T28', 'T30'])
                    ->get()->each(fn ($p) => $items->push($this->item($p->posisi, $p->kode, route('pengajuan.show', $p), $p->updated_at)));
                break;

            case Bpmn::DOSEN_WALI:
                KprsPengajuan::with('mahasiswa')->where('dosen_wali_id', $u->id)->where('status', 'berjalan')
                    ->whereIn('posisi', ['T2', 'T3', 'T29'])
                    ->get()->each(fn ($p) => $items->push($this->item($p->posisi, $p->mahasiswa->name . ' · ' . $p->kode, route('pengajuan.show', $p), $p->updated_at)));

                $sudah = PenutupanPerwalian::where('dosen_wali_id', $u->id)->get()->keyBy('masa_kprs_id');
                MasaKprs::where('status', 'ditutup')->get()->each(function ($m) use ($u, $sudah, $items) {
                    $rec = $sudah->get($m->id);
                    if (! $rec) {
                        $items->push($this->item('T32', $m->nama, route('dosenwali.penutupan'), $m->ditutup_at));
                    } elseif (! $rec->semua_tervalidasi && ! $rec->susulan_diajukan_at) {
                        $items->push($this->item('T33', $m->nama, route('dosenwali.penutupan'), $rec->informasi_diterima_at));
                    }
                });
                break;

            case Bpmn::HIMATIF:
                KprsPengajuan::with('mahasiswa')->where('status', 'berjalan')->where('posisi', 'T7')
                    ->get()->each(fn ($p) => $items->push($this->item('T7', $p->mahasiswa->name . ' · ' . $p->kode, route('himatif.pengaduan'), $p->updated_at)));

                $siapRekap = KprsPengajuan::where('status', 'berjalan')->where('posisi', 'T9')->count();
                if ($siapRekap > 0) {
                    $items->push($this->item('T9', $siapRekap . ' form pengaduan siap direkap', route('himatif.pengaduan')));
                }
                RekapPengaduan::where('status', 'disusun')->get()
                    ->each(fn ($r) => $items->push($this->item('T10', $r->kode, route('rekap.show', $r), $r->disusun_at)));
                if (\App\Services\SiakadOtomatis::aktif()) {
                    KeputusanPengaduan::with('rekap')->whereNotNull('notifikasi_dikirim_at')->where('keputusan', 'diterima')->whereNull('pengumuman')->get()
                        ->each(fn ($k) => $items->push($this->item('S12', $k->rekap->kode . ' (opsional)', route('himatif.pengumuman'), $k->notifikasi_dikirim_at)));
                }
                KeputusanPengaduan::with('rekap')->where('status', 'berjalan')->whereIn('posisi', ['T20', 'T21', 'T22'])
                    ->get()->each(fn ($k) => $items->push($this->item($k->posisi, $k->rekap->kode, route('rekap.show', $k->rekap), $k->updated_at)));
                break;

            case Bpmn::KOORPRODI:
                RekapPengaduan::where('status', 'diserahkan')->get()
                    ->each(fn ($r) => $items->push($this->item('T11', $r->kode, route('rekap.show', $r), $r->diserahkan_at)));
                KeputusanPengaduan::with('rekap')->where('status', 'berjalan')->whereIn('posisi', ['T12', 'G2', 'T13', 'T14', 'T15'])
                    ->get()->each(fn ($k) => $items->push($this->item($k->posisi, $k->rekap->kode, route('rekap.show', $k->rekap), $k->updated_at)));
                SusulanKprs::with('pengajuan.mahasiswa')->where('status', 'diajukan')->get()
                    ->each(fn ($s) => $items->push($this->item('T34', $s->pengajuan->mahasiswa->name . ' · ' . $s->pengajuan->kode, route('susulan.index'), $s->diajukan_at)));
                break;

            case Bpmn::ADMIN:
                KeputusanPengaduan::with('rekap')->where('status', 'berjalan')->whereIn('posisi', ['T16', 'T17', 'T18', 'T19'])
                    ->get()->each(fn ($k) => $items->push($this->item($k->posisi, $k->rekap->kode, route('rekap.show', $k->rekap), $k->updated_at)));
                KprsPengajuan::with('mahasiswa')->whereNotNull('laporan_presensi_at')->whereNull('presensi_disinkron_at')->where('status', 'berjalan')
                    ->get()->each(fn ($p) => $items->push($this->item('T27', $p->mahasiswa->name . ' · ' . $p->kode, route('admin.presensi.index'), $p->laporan_presensi_at)));
                MasaKprs::where('status', 'buka')->where('tanggal_selesai', '<=', now())->get()
                    ->each(fn ($m) => $items->push($this->item('E4', $m->nama, route('admin.masa.index'), $m->tanggal_selesai)));
                MasaKprs::where('status', 'batas_tercapai')->get()
                    ->each(fn ($m) => $items->push($this->item('T31', $m->nama, route('admin.masa.index'), $m->batas_waktu_tercapai_at)));
                SusulanKprs::with('pengajuan.mahasiswa')->where('status', 'disetujui')->get()
                    ->each(fn ($s) => $items->push($this->item('T35', $s->pengajuan->mahasiswa->name . ' · ' . $s->pengajuan->kode, route('susulan.index'), $s->dinilai_at)));
                break;
        }

        return $items;
    }
}
