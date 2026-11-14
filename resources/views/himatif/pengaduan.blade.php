@extends('layouts.app')
@section('title', 'Pengaduan Mahasiswa')
@section('subtitle', 'Terima pengaduan, susun dan kirim rekapitulasi')

@section('content')
    <section class="card">
        <div class="mb-3 flex items-center gap-2">@include('partials.langkah', ['kode' => 'T7'])<h2 class="text-base font-bold text-slate-900">{{ \App\Support\Langkah::judul('T7') }}</h2></div>
        <div class="divide-y divide-slate-100">
            @forelse ($menungguForm as $p)
                <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div class="min-w-0 text-sm"><strong>{{ $p->mahasiswa->name }}</strong> · {{ $p->kode }}<br>
                        <span class="text-xs text-slate-500">{{ $p->pengaduan?->saluran }}: {{ $p->pengaduan?->isi_pengaduan_awal }}</span></div>
                    <form method="POST" action="{{ route('himatif.langkah', [$p, 't7']) }}">@csrf<button class="btn-primary">Terima & bagikan form</button></form>
                </div>
            @empty <p class="py-4 text-sm text-slate-500">Tidak ada pengaduan awal yang menunggu.</p> @endforelse
        </div>
    </section>

    <section class="card">
        <div class="mb-3 flex items-center gap-2">@include('partials.langkah', ['kode' => 'T9'])<h2 class="text-base font-bold text-slate-900">{{ \App\Support\Langkah::judul('T9') }}</h2></div>
        @if ($siapRekap->isEmpty())
            <p class="text-sm text-slate-500">Belum ada form pengaduan terisi yang siap direkap.</p>
        @else
            <form method="POST" action="{{ route('himatif.rekap.store') }}" class="space-y-3">@csrf
                <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach ($siapRekap as $p)
                        <label class="flex items-start gap-3 px-3 py-2.5 text-sm">
                            <input type="checkbox" name="pengaduan_ids[]" value="{{ $p->pengaduan->id }}" checked class="mt-1">
                            <span><strong>{{ $p->mahasiswa->name }}</strong> · {{ $p->kelasTujuan?->label() }}<br>
                                <span class="text-xs text-slate-500">{{ $p->pengaduan->jenis_kendala }} — {{ $p->pengaduan->alasan }}</span></span>
                        </label>
                    @endforeach
                </div>
                <div><label class="label">Catatan rekapitulasi (opsional)</label><input name="catatan" class="input"></div>
                <button class="btn-primary">Rekap & buat File Rekapitulasi Pengaduan</button>
            </form>
        @endif
    </section>

    <section class="card overflow-x-auto">
        <h2 class="mb-3 text-base font-bold text-slate-900">Seluruh pengaduan</h2>
        <table class="w-full min-w-[720px]">
            <thead><tr><th class="th">Kasus</th><th class="th">Mahasiswa</th><th class="th">Kelas</th><th class="th">Form</th><th class="th">Rekap</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($semua as $g)
                <tr>
                    <td class="td"><a class="font-semibold text-indigo-600 hover:underline" href="{{ route('pengajuan.show', $g->pengajuan) }}">{{ $g->pengajuan->kode }}</a></td>
                    <td class="td">{{ $g->mahasiswa->name }}</td>
                    <td class="td text-xs">{{ $g->kelas?->label() }}</td>
                    <td class="td text-xs">{{ $g->form_diisi_at ? 'Terisi' : ($g->form_dibagikan_at ? 'Dibagikan' : 'Belum dibagikan') }}</td>
                    <td class="td text-xs">@if ($g->rekap)<a class="text-indigo-600 hover:underline" href="{{ route('rekap.show', $g->rekap) }}">{{ $g->rekap->kode }}</a>@else — @endif</td>
                </tr>
            @empty <tr><td colspan="5" class="px-3 py-8 text-center text-sm text-slate-500">Belum ada pengaduan.</td></tr> @endforelse
            </tbody>
        </table>
    </section>
@endsection
