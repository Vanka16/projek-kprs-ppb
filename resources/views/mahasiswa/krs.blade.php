@extends('layouts.app')
@section('title', 'KRS & Presensi Sivitas')
@section('subtitle', $masa?->nama)

@section('content')
    <div class="grid gap-5 md:grid-cols-2">
        <section class="card">
            <h2 class="mb-3 text-base font-bold text-slate-900">KRS / KPRS di Siakad</h2>
            <ul class="space-y-1.5 text-sm">
                @forelse ($rencana as $r)
                    <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2"><span>{{ $r->kelas->label() }}<br><span class="text-xs text-slate-500">{{ $r->kelas->hari }} {{ $r->kelas->jam() }}</span></span><span class="text-[10px] font-bold text-slate-400">{{ $r->sumber }}</span></li>
                @empty <li class="text-slate-500">Belum ada.</li> @endforelse
            </ul>
        </section>
        <section class="card">
            <h2 class="mb-3 text-base font-bold text-slate-900">Daftar presensi sivitas</h2>
            <ul class="space-y-1.5 text-sm">
                @forelse ($presensi as $r)
                    <li class="rounded-lg bg-slate-50 px-3 py-2">{{ $r->kelas->label() }}</li>
                @empty <li class="text-slate-500">Belum ada.</li> @endforelse
            </ul>
            @php $hilang = $rencana->pluck('kelas_id')->diff($presensi->pluck('kelas_id')); @endphp
            @if ($hilang->isNotEmpty())
                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ $hilang->count() }} kelas di Siakad belum ada di presensi sivitas. Laporkan selisih ini pada pengajuan KPRS Anda agar Admin dapat menyinkronkannya.</p>
            @endif
        </section>
    </div>
@endsection
