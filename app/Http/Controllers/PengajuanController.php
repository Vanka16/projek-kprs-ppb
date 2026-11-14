<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KprsPengajuan;
use App\Models\PresensiSivitas;
use App\Models\RencanaStudi;
use App\Support\Bpmn;
use Illuminate\Http\Request;

/** Halaman detail satu kasus KPRS — dapat dilihat semua peran, aksi sesuai peran. */
class PengajuanController extends Controller
{
    public function show(Request $request, KprsPengajuan $pengajuan)
    {
        $u = $request->user();
        if ($u->role === Bpmn::MAHASISWA) {
            abort_unless($pengajuan->mahasiswa_id === $u->id, 403);
        } elseif ($u->role === Bpmn::DOSEN_WALI) {
            abort_unless($pengajuan->dosen_wali_id === $u->id, 403);
        }

        $pengajuan->load([
            'mahasiswa', 'dosenWali', 'masa', 'kelasTujuan.mataKuliah', 'kelasDipilih.mataKuliah',
            'perwalian', 'pengaduan.rekap', 'susulan', 'logs.user',
        ]);

        $rencana = RencanaStudi::with('kelas.mataKuliah')
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)->where('masa_kprs_id', $pengajuan->masa_kprs_id)->get();
        $presensi = PresensiSivitas::with('kelas.mataKuliah')
            ->where('mahasiswa_id', $pengajuan->mahasiswa_id)->where('masa_kprs_id', $pengajuan->masa_kprs_id)->get();

        return view('pengajuan.show', [
            'p' => $pengajuan,
            'kelas' => Kelas::with('mataKuliah')->orderBy('mata_kuliah_id')->orderBy('nama_kelas')->get(),
            'rencana' => $rencana,
            'presensi' => $presensi,
            'dilalui' => $pengajuan->logs->pluck('kode')->unique()->values()->all(),
        ]);
    }
}
