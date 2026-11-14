<?php

namespace App\Http\Controllers;

use App\Models\Kelas;

class SiakadController extends Controller
{
    public function kelas()
    {
        return view('siakad.kelas', [
            'kelas' => Kelas::with('mataKuliah')->orderBy('mata_kuliah_id')->orderBy('nama_kelas')->get(),
        ]);
    }
}
