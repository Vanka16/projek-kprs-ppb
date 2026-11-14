<?php

namespace App\Http\Controllers;

use App\Models\MasaKprs;
use App\Models\ProsesLog;
use App\Services\TugasSaya;
use App\Support\Bpmn;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, TugasSaya $tugas)
    {
        $user = $request->user();

        $logs = ProsesLog::with('user')->latest('id');
        if ($user->role === Bpmn::MAHASISWA) {
            $logs->whereIn('kprs_pengajuan_id', $user->pengajuan()->pluck('id'));
        } elseif ($user->role === Bpmn::DOSEN_WALI) {
            $logs->whereIn('kprs_pengajuan_id', \App\Models\KprsPengajuan::where('dosen_wali_id', $user->id)->pluck('id'));
        }

        $kasus = \App\Models\KprsPengajuan::query();
        if ($user->role === Bpmn::MAHASISWA) {
            $kasus->where('mahasiswa_id', $user->id);
        } elseif ($user->role === Bpmn::DOSEN_WALI) {
            $kasus->where('dosen_wali_id', $user->id);
        }
        $daftarTugas = $tugas->untuk($user);
        $pesanBaru = \App\Models\PesanProses::where('ke_role', $user->role)
            ->where(fn ($q) => $q->whereNull('ke_user_id')->orWhere('ke_user_id', $user->id))
            ->whereNull('dibaca_at')->count();

        return view('dashboard', [
            'u' => $user,
            'stat' => [
                'tugas' => $daftarTugas->count(),
                'pesan' => $pesanBaru,
                'berjalan' => (clone $kasus)->where('status', 'berjalan')->count(),
                'selesai' => (clone $kasus)->where('status', 'selesai')->count(),
            ],
            'tugas' => $daftarTugas,
            'masa' => MasaKprs::aktif() ?? MasaKprs::latest('tanggal_mulai')->first(),
            'logs' => $logs->limit(10)->get(),
        ]);
    }
}
