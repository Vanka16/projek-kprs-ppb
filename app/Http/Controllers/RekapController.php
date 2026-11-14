<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\ProsesLog;
use App\Models\RekapPengaduan;
use App\Support\Bpmn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** File Rekapitulasi Pengaduan (data object T9) beserta keputusan T11–T22. Dipakai HIMATIF, Koorprodi, Admin. */
class RekapController extends Controller
{
    private function boleh(Request $request, RekapPengaduan $r): bool
    {
        return match ($request->user()->role) {
            Bpmn::HIMATIF => true,
            Bpmn::KOORPRODI => $r->status !== 'disusun',
            Bpmn::ADMIN => $r->keputusan && $r->keputusan->keputusan === 'diterima',
            default => false,
        };
    }

    public function index(Request $request)
    {
        $semua = RekapPengaduan::with(['keputusan', 'pembuat'])->withCount('pengaduan')->latest('id')->get()
            ->filter(fn ($r) => $this->boleh($request, $r))->values();

        return view('rekap.index', ['rekap' => $semua]);
    }

    public function show(Request $request, RekapPengaduan $rekap)
    {
        abort_unless($this->boleh($request, $rekap), 403, 'Rekapitulasi ini belum dapat Anda akses.');

        $rekap->load(['keputusan.koorprodi', 'pembuat', 'pengaduan.mahasiswa', 'pengaduan.kelas.mataKuliah', 'pengaduan.pengajuan']);

        $kelasIds = $rekap->pengaduan->pluck('kelas_id')->filter()->unique()->values();
        $kasusIds = $rekap->pengaduan->pluck('kprs_pengajuan_id');
        $logs = ProsesLog::with('user')->whereIn('kprs_pengajuan_id', $kasusIds)
            ->whereIn('kode', ['T9', 'T10', 'T11', 'T12', 'G2', 'T13', 'T14', 'T15', 'T16', 'T17', 'T18', 'T19', 'T20', 'T21', 'T22'])
            ->orderBy('id')->get()->unique('kode')->values();

        return view('rekap.show', [
            'rekap' => $rekap,
            'k' => $rekap->keputusan,
            'kelasTarget' => Kelas::with('mataKuliah')->whereIn('id', $kelasIds)->get(),
            'logs' => $logs,
            'dilalui' => $logs->pluck('kode')->all(),
        ]);
    }

    public function unduh(Request $request, RekapPengaduan $rekap)
    {
        abort_unless($this->boleh($request, $rekap), 403);
        abort_unless($rekap->file_path && Storage::disk('local')->exists($rekap->file_path), 404);

        return Storage::disk('local')->download($rekap->file_path, $rekap->kode . '.csv');
    }
}
