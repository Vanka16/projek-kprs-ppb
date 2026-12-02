@extends('layouts.app')
@section('title', 'Pengumuman Hasil')
@section('subtitle', 'Opsional: bantu menyebarluaskan hasil pengaduan yang sudah diumumkan Siakad')

@section('content')
    <section class="card">
        <div class="mb-3 flex items-center gap-2">@include('partials.langkah', ['kode' => 'S12'])</div>
        <div class="divide-y divide-slate-100">
            @forelse ($daftar as $k)
                <div class="space-y-2 py-4">
                    <div class="text-sm"><a class="font-semibold text-indigo-600 hover:underline" href="{{ route('rekap.show', $k->rekap) }}">{{ $k->rekap->kode }}</a>
                        · @include('partials.status', ['status' => $k->keputusan ?? 'berjalan', 'label' => $k->keputusan === 'diterima' ? 'Disetujui' : 'Ditolak'])
                        · {{ $k->rekap->pengaduan->count() }} mahasiswa</div>
                    @if ($k->pengumuman)
                        <p class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-900">Pengumuman tersebar: {{ $k->pengumuman }}</p>
                    @else
                        <form method="POST" action="{{ route('himatif.pengumuman.store', $k) }}" class="flex flex-wrap items-end gap-3">@csrf
                            <div class="min-w-[260px] flex-1"><label class="label">Pengumuman untuk mahasiswa</label>
                                <input name="pengumuman" class="input" required value="{{ $k->keputusan === 'diterima' ? 'Kuota / kelas baru sudah dibuka di Siakad. Silakan ubah KPRS Anda.' : 'Pengaduan tidak dapat ditindaklanjuti. Silakan pilih kelas alternatif di Siakad.' }}"></div>
                            <button class="btn-primary">Sebarluaskan</button>
                        </form>
                    @endif
                </div>
            @empty <p class="py-4 text-sm text-slate-500">Belum ada hasil keputusan yang diumumkan Siakad.</p> @endforelse
        </div>
    </section>
@endsection
