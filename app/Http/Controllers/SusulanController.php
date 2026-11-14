<?php

namespace App\Http\Controllers;

use App\Models\SusulanKprs;
use App\Support\Bpmn;
use Illuminate\Http\Request;

class SusulanController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $q = SusulanKprs::with(['pengajuan.mahasiswa', 'pengajuan.kelasDipilih.mataKuliah', 'masa', 'pengaju'])->latest('id');
        if ($u->role === Bpmn::DOSEN_WALI) {
            $q->where('diajukan_oleh', $u->id);
        } elseif ($u->role === Bpmn::MAHASISWA) {
            abort(403);
        }

        return view('susulan.index', ['susulan' => $q->get()]);
    }
}
