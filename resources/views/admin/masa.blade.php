@extends('layouts.app')
@section('title', 'Masa KPRS')
@section('subtitle', 'Atur batas waktu dan tutup masa KPRS')

@section('content')
    <section class="card">
        <h2 class="mb-3 text-base font-bold text-slate-900">Buka masa KPRS baru</h2>
        <form method="POST" action="{{ route('admin.masa.store') }}" class="grid gap-3 md:grid-cols-3">@csrf
            <div class="md:col-span-3"><label class="label">Nama</label><input name="nama" class="input" value="{{ old('nama') }}" placeholder="KPRS Genap 2026/2027" required></div>
            <div><label class="label">Tahun ajaran</label><input name="tahun_ajaran" class="input" value="{{ old('tahun_ajaran') }}" placeholder="2026/2027" required></div>
            <div><label class="label">Semester</label><select name="semester" class="input"><option value="ganjil">Ganjil</option><option value="genap">Genap</option></select></div>
            <div></div>
            <div><label class="label">Mulai</label><input type="datetime-local" name="tanggal_mulai" class="input" value="{{ old('tanggal_mulai') }}" required></div>
            <div><label class="label">Batas waktu</label><input type="datetime-local" name="tanggal_selesai" class="input" value="{{ old('tanggal_selesai') }}" required></div>
            <div class="flex items-end"><button class="btn-primary w-full">Buka masa KPRS</button></div>
        </form>
    </section>

    @foreach ($masaList as $m)
        <section class="card space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">{{ $m->nama }}</h2>
                    <p class="text-xs text-slate-500">{{ $m->tanggal_mulai->format('d M Y H:i') }} → batas waktu {{ $m->tanggal_selesai->format('d M Y H:i') }} · {{ $m->pengajuan_count }} pengajuan</p>
                </div>
                @include('partials.status', ['status' => $m->status, 'label' => $m->statusLabel()])
            </div>
            @if ($m->status === 'buka')
                <div class="flex flex-wrap items-center gap-3">
                    @include('partials.langkah', ['kode' => 'E4'])
                    <form method="POST" action="{{ route('admin.masa.langkah', [$m, 'e4']) }}">@csrf
                        <button class="btn-ghost" @disabled($m->tanggal_selesai->isFuture() && ! $demo)>Batas waktu tercapai</button></form>
                    @if ($m->tanggal_selesai->isFuture())<span class="text-xs text-amber-700">{{ $demo ? 'Mode demo: penutupan dapat disimulasikan sebelum batas waktu.' : 'Menunggu batas waktu.' }}</span>@endif
                </div>
            @elseif ($m->status === 'batas_tercapai')
                <div class="flex flex-wrap items-center gap-3">
                    @include('partials.langkah', ['kode' => 'T31'])
                    <form method="POST" action="{{ route('admin.masa.langkah', [$m, 't31']) }}">@csrf<button class="btn-red">Tutup masa KPRS di Siakad & kunci input KPRS</button></form>
                </div>
            @else
                <p class="flex items-center gap-2 text-sm text-slate-600">@include('partials.langkah', ['kode' => 'E5']) Ditutup {{ $m->ditutup_at?->format('d M Y H:i') }}. Informasi penutupan sudah dikirim ke Dosen Wali (T32).</p>
            @endif
        </section>
    @endforeach
@endsection
