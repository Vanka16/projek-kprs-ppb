@extends('layouts.app')
@section('title', 'KPRS Susulan / Dispensasi')
@section('subtitle', 'Permohonan KPRS di luar masa yang ditentukan')

@section('content')
    @php $u = auth()->user(); @endphp
    <div class="space-y-4">
        @forelse ($susulan as $s)
            <section class="card space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="text-sm font-bold text-slate-900">{{ $s->pengajuan->mahasiswa->name }} · {{ $s->pengajuan->kode }}</div>
                        <div class="text-xs text-slate-500">{{ $s->masa->nama }} · diajukan {{ $s->pengaju->name }} ({{ $s->diajukan_at->format('d M Y H:i') }})</div>
                    </div>
                    <div class="flex items-center gap-2">@include('partials.status', ['status' => $s->status])<a class="text-sm font-semibold text-indigo-600 hover:underline" href="{{ route('pengajuan.show', $s->pengajuan) }}">Detail kasus →</a></div>
                </div>
                <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm"><strong>Alasan:</strong> {{ $s->alasan }}</p>
                @if ($s->dinilai_at)<p class="rounded-lg bg-amber-50 px-3 py-2 text-sm"><strong>Keputusan Koorprodi — {{ $s->keputusan === 'disetujui' ? 'Disetujui' : 'Ditolak' }}:</strong> {{ $s->catatan_penilaian ?: '—' }}</p>@endif

                @if ($u->role === 'koorprodi' && $s->status === 'diajukan')
                    <form method="POST" action="{{ route('koorprodi.susulan.t34', $s) }}" class="space-y-3 border-t border-slate-100 pt-3">@csrf
                        <div class="flex items-center gap-2">@include('partials.langkah', ['kode' => 'T34'])<span class="text-sm font-semibold">{{ \App\Support\Langkah::judul('T34') }}</span></div>
                        <div><label class="label">Catatan penilaian</label><textarea name="catatan_penilaian" rows="2" class="input"></textarea></div>
                        <div class="flex flex-wrap items-center gap-4 text-sm">
                            @include('partials.langkah', ['kode' => 'G6'])
                            <label class="flex items-center gap-2"><input type="radio" name="keputusan" value="disetujui" required> Setujui</label>
                            <label class="flex items-center gap-2"><input type="radio" name="keputusan" value="ditolak"> Tolak</label>
                            <button class="btn-primary ml-auto">Putuskan</button>
                        </div>
                    </form>
                @elseif ($u->role === 'admin_akademik' && $s->status === 'disetujui')
                    <form method="POST" action="{{ route('admin.susulan.t35', $s) }}" class="border-t border-slate-100 pt-3">@csrf
                        <div class="mb-2 flex items-center gap-2">@include('partials.langkah', ['kode' => 'T35'])<span class="text-sm font-semibold">{{ \App\Support\Langkah::judul('T35') }}</span></div>
                        <button class="btn-green">Buka akses susulan & validasi KPRS</button>
                    </form>
                @endif
            </section>
        @empty
            <div class="card text-center text-sm text-slate-500">Belum ada permohonan KPRS susulan / dispensasi.</div>
        @endforelse
    </div>
@endsection
