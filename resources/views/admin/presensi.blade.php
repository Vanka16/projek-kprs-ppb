@extends('layouts.app')
@section('title', 'Sinkron Presensi Sivitas')
@section('subtitle', 'Samakan data KPRS dengan daftar presensi sivitas')

@section('content')
    <section class="card">
        <h2 class="mb-3 text-base font-bold text-slate-900">Laporan mahasiswa yang menunggu</h2>
        <div class="divide-y divide-slate-100">
            @forelse ($menunggu as $p)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="text-sm"><strong>{{ $p->mahasiswa->name }}</strong> · {{ $p->kode }}<br>
                        <span class="text-xs text-slate-500">{{ $p->kelasDipilih?->label() }} — {{ $p->catatan_laporan ?: 'nama belum muncul di presensi' }}</span></div>
                    <form method="POST" action="{{ route('admin.presensi.t27', $p) }}">@csrf<button class="btn-primary">Sinkronkan sekarang</button></form>
                </div>
            @empty <p class="py-4 text-sm text-slate-500">Tidak ada laporan yang menunggu.</p> @endforelse
        </div>
    </section>
    <section class="card">
        <h2 class="mb-3 text-base font-bold text-slate-900">Sudah disinkron</h2>
        <ul class="space-y-1.5 text-sm">
            @forelse ($selesai as $p)<li class="rounded-lg bg-slate-50 px-3 py-2">{{ $p->mahasiswa->name }} · {{ $p->kode }} · {{ $p->presensi_disinkron_at->format('d M Y H:i') }}</li>@empty<li class="text-slate-500">Belum ada.</li>@endforelse
        </ul>
    </section>
@endsection
