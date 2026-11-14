@extends('layouts.app')
@section('title', 'Penutupan Masa KPRS')
@section('subtitle', 'Penutupan perwalian dan tindak lanjut mahasiswa')

@section('content')
    @forelse ($masaList as $m)
        @php
            $rec = $rekam->get($m->id);
            $daftar = $kasus->get($m->id, collect());
        @endphp
        <section class="card space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">{{ $m->nama }}</h2>
                @include('partials.status', ['status' => $m->status, 'label' => $m->statusLabel()])
            </div>

            @if (! $m->isDitutup())
                <p class="text-sm text-slate-500">Menunggu Admin Akademik menutup masa KPRS. Informasi penutupan akan masuk lewat pesan.</p>
            @elseif (! $rec)
                <div class="flex items-center gap-2">@include('partials.langkah', ['kode' => 'T32'])<span class="text-sm font-semibold">{{ \App\Support\Langkah::judul('T32') }}</span></div>
                <form method="POST" action="{{ route('dosenwali.penutupan.langkah', [$m, 't32']) }}">@csrf<button class="btn-primary">Terima informasi & cek status validasi</button></form>
            @else
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    @include('partials.langkah', ['kode' => 'G5'])
                    <span class="font-semibold">{{ \App\Support\Langkah::judul('G5') }}</span>
                    <span class="rounded bg-slate-900 px-2 py-0.5 text-xs font-bold text-white">{{ $rec->semua_tervalidasi ? 'Ya' : 'Tidak' }}</span>
                </div>
                @if ($rec->semua_tervalidasi)
                    <p class="flex items-center gap-2 text-sm text-emerald-700">@include('partials.langkah', ['kode' => 'E6']) Perwalian KPRS selesai.</p>
                @else
                    @php $belum = $daftar->filter(fn ($p) => ! in_array($p->validasi_status, $tervalidasi, true)); @endphp
                    @if ($rec->susulan_diajukan_at && $belum->every(fn ($p) => $p->susulan))
                        <p class="text-sm text-slate-600">Permohonan susulan sudah diajukan. Pantau di <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('susulan.index') }}">KPRS susulan</a>.</p>
                    @else
                        <div class="flex items-center gap-2">@include('partials.langkah', ['kode' => 'T33'])<span class="text-sm font-semibold">{{ \App\Support\Langkah::judul('T33') }}</span></div>
                        <form method="POST" action="{{ route('dosenwali.penutupan.langkah', [$m, 't33']) }}" class="space-y-3">@csrf
                            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                                @foreach ($belum->filter(fn ($p) => ! $p->susulan) as $p)
                                    <label class="flex items-start gap-3 px-3 py-2 text-sm">
                                        <input type="checkbox" name="kasus_ids[]" value="{{ $p->id }}" checked class="mt-1">
                                        <span><strong>{{ $p->mahasiswa->name }}</strong> · {{ $p->kode }}<br><span class="text-xs text-slate-500">{{ $p->posisiNama() }}</span></span>
                                    </label>
                                @endforeach
                            </div>
                            <div><label class="label">Alasan permohonan susulan / dispensasi</label><textarea name="alasan" rows="2" class="input" required></textarea></div>
                            <button class="btn-primary">Ajukan ke Koorprodi</button>
                        </form>
                    @endif
                @endif
            @endif
        </section>
    @empty
        <div class="card text-sm text-slate-500">Belum ada masa KPRS.</div>
    @endforelse
@endsection
