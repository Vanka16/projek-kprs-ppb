<?php

namespace App\Http\Controllers;

use App\Models\PesanProses;
use Illuminate\Http\Request;

class PesanController extends Controller
{
    private function milik(Request $request)
    {
        $u = $request->user();

        return PesanProses::where('ke_role', $u->role)
            ->where(fn ($q) => $q->whereNull('ke_user_id')->orWhere('ke_user_id', $u->id));
    }

    public function index(Request $request)
    {
        return view('pesan.index', [
            'pesan' => $this->milik($request)->with('pengajuan')->latest('id')->limit(100)->get(),
        ]);
    }

    public function baca(Request $request, PesanProses $pesan)
    {
        $milik = $this->milik($request)->whereKey($pesan->id)->exists();
        abort_unless($milik, 403);
        $pesan->update(['dibaca_at' => $pesan->dibaca_at ?? now()]);

        if ($pesan->kprs_pengajuan_id && $pesan->pengajuan) {
            return redirect()->route('pengajuan.show', $pesan->pengajuan);
        }
        if ($pesan->rekap_pengaduan_id) {
            return redirect()->route('rekap.show', $pesan->rekap_pengaduan_id);
        }

        return back();
    }
}
