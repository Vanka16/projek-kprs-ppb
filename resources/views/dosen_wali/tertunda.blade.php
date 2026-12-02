@extends('layouts.app')
@section('title', 'Validasi Tertunda')
@section('subtitle', 'KPRS bimbingan yang menunggu validasi Anda (daftar dari Siakad)')

@section('content')
    @if ($masa)
        <div class="card text-sm text-slate-600">Masa KPRS: <strong>{{ $masa->nama }}</strong> — batas {{ $masa->tanggal_selesai->format('d M Y H:i') }}
            @if ($masa->pengingat_dikirim_at) · pengingat otomatis terkirim {{ $masa->pengingat_dikirim_at->diffForHumans() }}@endif</div>
    @endif
    <section class="card">
        <div class="mb-3 flex items-center gap-2">@include('partials.langkah', ['kode' => 'S22'])</div>
        <div class="divide-y divide-slate-100">
            @forelse ($tertunda as $p)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0 text-sm"><strong>{{ $p->mahasiswa->name }}</strong> · <a class="text-indigo-600 hover:underline" href="{{ route('pengajuan.show', $p) }}">{{ $p->kode }}</a>
                        @if ($p->pengingat_dikirim_at)<span class="ml-1 rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700">DIINGATKAN</span>@endif<br>
                        <span class="text-xs text-slate-500">{{ $p->kelasDipilih?->label() }} — diajukan {{ $p->diajukan_validasi_at?->format('d M Y H:i') }}</span></div>
                    <form method="POST" action="{{ route('dosenwali.langkah', [$p, 't29']) }}">@csrf<button class="btn-green">Validasi</button></form>
                </div>
            @empty <p class="py-4 text-sm text-slate-500">Tidak ada KPRS bimbingan yang menunggu validasi.</p> @endforelse
        </div>
    </section>
@endsection
