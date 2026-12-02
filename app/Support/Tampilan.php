<?php

namespace App\Support;

/** Helper kelas CSS (Tailwind) per peran agar warna konsisten di seluruh halaman. */
class Tampilan
{
    public const LANE = [
        'mahasiswa' => ['soft' => 'bg-sky-50 text-sky-800 border-sky-200', 'solid' => 'bg-sky-600 text-white border-sky-600', 'head' => 'bg-sky-50 text-sky-900', 'dot' => 'bg-sky-500'],
        'dosen_wali' => ['soft' => 'bg-violet-50 text-violet-800 border-violet-200', 'solid' => 'bg-violet-600 text-white border-violet-600', 'head' => 'bg-violet-50 text-violet-900', 'dot' => 'bg-violet-500'],
        'himatif' => ['soft' => 'bg-emerald-50 text-emerald-800 border-emerald-200', 'solid' => 'bg-emerald-600 text-white border-emerald-600', 'head' => 'bg-emerald-50 text-emerald-900', 'dot' => 'bg-emerald-500'],
        'koorprodi' => ['soft' => 'bg-amber-50 text-amber-800 border-amber-200', 'solid' => 'bg-amber-600 text-white border-amber-600', 'head' => 'bg-amber-50 text-amber-900', 'dot' => 'bg-amber-500'],
        'siakad' => ['soft' => 'bg-teal-50 text-teal-800 border-teal-200', 'solid' => 'bg-teal-600 text-white border-teal-600', 'head' => 'bg-teal-50 text-teal-900', 'dot' => 'bg-teal-500'],
        'admin_akademik' => ['soft' => 'bg-rose-50 text-rose-800 border-rose-200', 'solid' => 'bg-rose-600 text-white border-rose-600', 'head' => 'bg-rose-50 text-rose-900', 'dot' => 'bg-rose-500'],
    ];

    public static function lane(?string $role): array
    {
        return self::LANE[$role] ?? ['soft' => 'bg-slate-50 text-slate-700 border-slate-200', 'solid' => 'bg-slate-700 text-white border-slate-700', 'head' => 'bg-slate-50 text-slate-800', 'dot' => 'bg-slate-400'];
    }

    /** state: normal | dilalui | aktif | mute */
    public static function chip(string $kode, string $state = 'normal'): string
    {
        $el = Bpmn::element($kode);
        $w = self::lane($el['lane']);
        $bentuk = match ($el['tipe']) {
            'start' => 'rounded-full',
            'end' => 'rounded-full border-2',
            'gateway' => 'rounded-sm',
            default => 'rounded-md',
        };

        return $bentuk . ' ' . match ($state) {
            'aktif' => $w['solid'] . ' ring-2 ring-offset-1 ring-slate-900',
            'dilalui' => $w['solid'],
            'mute' => 'bg-white text-slate-400 border-slate-200',
            default => $w['soft'],
        };
    }

    public static function simbol(string $kode): string
    {
        return match (Bpmn::element($kode)['tipe']) {
            'start' => '○ ',
            'end' => '◉ ',
            'gateway' => '◇ ',
            default => '',
        };
    }

    public static function status(string $status): string
    {
        return match ($status) {
            'berjalan', 'buka', 'diajukan', 'disusun' => 'bg-blue-50 text-blue-700 border-blue-200',
            'selesai', 'ditutup', 'diterima', 'disetujui', 'tervalidasi', 'tervalidasi_susulan' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'terhenti', 'ditolak', 'tidak_tervalidasi' => 'bg-red-50 text-red-700 border-red-200',
            'batas_tercapai', 'diserahkan' => 'bg-amber-50 text-amber-700 border-amber-200',
            default => 'bg-slate-50 text-slate-600 border-slate-200',
        };
    }
}
