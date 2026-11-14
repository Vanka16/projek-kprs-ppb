@extends('layouts.app')
@section('title', 'Beranda')
@section('subtitle', $u->roleLabel())

@section('content')
    {{-- Sambutan --}}
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-brand-600 via-brand-700 to-violet-700 p-7 text-white shadow-soft">
        <div class="absolute -right-10 -top-10 h-44 w-44 rounded-full bg-white/10"></div>
        <div class="absolute -bottom-16 right-24 h-40 w-40 rounded-full bg-white/5"></div>
        <div class="relative flex flex-wrap items-end justify-between gap-4">
            <div>
                <div class="text-sm font-medium text-indigo-100">Halo,</div>
                <div class="text-2xl font-extrabold tracking-tight md:text-3xl">{{ $u->name }}</div>
                <div class="mt-2 inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">{{ $u->roleLabel() }}</div>
            </div>
            @if ($masa)
                <div class="rounded-2xl bg-white/15 px-4 py-3 text-sm backdrop-blur">
                    <div class="text-[11px] font-semibold uppercase tracking-wider text-indigo-100">Masa KPRS</div>
                    <div class="font-bold">{{ $masa->nama }}</div>
                    <div class="text-xs text-indigo-100">Batas waktu {{ $masa->tanggal_selesai->translatedFormat('d M Y, H:i') }}</div>
                    <div class="mt-1.5">@include('partials.status', ['status' => $masa->status, 'label' => $masa->statusLabel()])</div>
                </div>
            @endif
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Tugas menunggu', $stat['tugas'], 'clipboard', 'bg-amber-50 text-amber-600'],
            ['Pesan belum dibaca', $stat['pesan'], 'mail', 'bg-sky-50 text-sky-600'],
            ['Pengajuan berjalan', $stat['berjalan'], 'clock', 'bg-indigo-50 text-indigo-600'],
            ['Pengajuan selesai', $stat['selesai'], 'check', 'bg-emerald-50 text-emerald-600'],
        ] as [$lbl, $nilai, $ikon, $kls])
            <div class="card flex items-center gap-4">
                <div class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl {{ $kls }}">@include('partials.icon', ['n' => $ikon, 'c' => 'h-6 w-6'])</div>
                <div><div class="text-2xl font-extrabold leading-none text-slate-900">{{ $nilai }}</div><div class="mt-1 text-xs font-medium text-slate-500">{{ $lbl }}</div></div>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        {{-- Tugas --}}
        <section class="card lg:col-span-3">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="card-title">Perlu Anda kerjakan</h2>
                <span class="pill border-slate-200 bg-slate-50 text-slate-600">{{ $tugas->count() }} tugas</span>
            </div>
            <div class="space-y-2.5">
                @forelse ($tugas as $t)
                    @php $w = \App\Support\Tampilan::lane(\App\Support\Bpmn::element($t['kode'])['lane']); @endphp
                    <a href="{{ $t['url'] }}" class="group flex items-center gap-4 rounded-2xl border border-slate-100 p-3.5 transition hover:border-brand-100 hover:bg-brand-50/40 hover:shadow-sm">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl {{ $w['soft'] }} border">@include('partials.icon', ['n' => 'clipboard', 'c' => 'h-5 w-5'])</span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-bold text-slate-900">{{ $t['judul'] }}</div>
                            <div class="truncate text-xs text-slate-500">{{ $t['subjek'] }}@if ($t['waktu']) · {{ \Illuminate\Support\Carbon::parse($t['waktu'])->diffForHumans() }}@endif</div>
                        </div>
                        <span class="hidden items-center gap-1 text-xs font-bold text-brand-600 sm:flex">Kerjakan @include('partials.icon', ['n' => 'arrow', 'c' => 'h-4 w-4 transition group-hover:translate-x-0.5'])</span>
                    </a>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-200 py-10 text-center">
                        <div class="mx-auto mb-2 grid h-12 w-12 place-items-center rounded-full bg-emerald-50 text-emerald-600">@include('partials.icon', ['n' => 'check', 'c' => 'h-6 w-6'])</div>
                        <p class="text-sm font-semibold text-slate-700">Tidak ada tugas yang menunggu.</p>
                        @if ($u->role === 'mahasiswa')
                            <a class="btn-primary mt-4" href="{{ route('mahasiswa.pengajuan.create') }}">@include('partials.icon', ['n' => 'plus', 'c' => 'h-4 w-4']) Ajukan kendala KRS</a>
                        @endif
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Aktivitas --}}
        <section class="card lg:col-span-2">
            <h2 class="card-title mb-4">Aktivitas terbaru</h2>
            @include('partials.timeline', ['logs' => $logs])
        </section>
    </div>
@endsection
