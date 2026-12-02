@extends('layouts.app')
@section('title', $rekap->kode)
@section('subtitle', 'File Rekapitulasi Pengaduan · ' . ($rekap->otomatis ? 'direkap otomatis oleh Siakad' : 'disusun HIMATIF') . ' ' . $rekap->disusun_at->format('d M Y H:i'))

@section('content')
@php
    $u = auth()->user();
    $pos = $rekap->posisi();
    $el = \App\Support\Bpmn::element($pos);
    $giliran = $u->role === $el['lane'] && ($k ? $k->status === 'berjalan' : true);
    $fk = fn ($rute, $lgk) => route($rute, [$k, $lgk]);
@endphp
    <div class="card flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap saat ini</div>
            <div class="mt-1 flex items-center gap-2">@include('partials.langkah', ['kode' => $pos, 'state' => 'aktif'])<span class="text-sm font-bold">{{ \App\Support\Langkah::judul($pos) }}</span></div>
        </div>
        <div class="flex items-center gap-2">
            @if ($k) @include('partials.status', ['status' => $k->status]) @else @include('partials.status', ['status' => $rekap->status]) @endif
            @if ($rekap->file_path)<a href="{{ route('rekap.unduh', $rekap) }}" class="btn-ghost">Unduh file rekap (CSV)</a>@endif
        </div>
    </div>

    {{-- Langkah saat ini --}}
    <section class="card {{ $giliran ? 'border-indigo-300 ring-2 ring-indigo-100' : '' }}">
        <h2 class="mb-3 text-base font-bold text-slate-900">Langkah saat ini</h2>
        @if ($k && $k->status !== 'berjalan')
            <p class="text-sm text-slate-600">
                @if ($k->status === 'terhenti') Pengaduan ditolak; proses berhenti di HIMATIF.
                @elseif ($k->notifikasi_dikirim_at) Siakad telah mengirim notifikasi hasil ({{ $k->keputusan === 'diterima' ? 'disetujui' : 'ditolak + alternatif' }}) ke mahasiswa. Proses per mahasiswa dilanjutkan.
                @else Pengumuman telah diteruskan ke mahasiswa. Proses per mahasiswa dilanjutkan.@endif
            </p>
        @elseif (! $giliran)
            <p class="text-sm text-slate-600">Menunggu <strong>{{ \App\Support\Bpmn::roleLabel($el['lane']) }}</strong> mengerjakan {{ $pos }} — {{ \App\Support\Langkah::judul($pos) }}.</p>
        @else
            @switch($pos)
                @case('T10')
                    <form method="POST" action="{{ route('himatif.rekap.t10', $rekap) }}">@csrf<button class="btn-primary">Serahkan file rekapitulasi ke Koorprodi</button></form> @break
                @case('T11')
                    <form method="POST" action="{{ route('koorprodi.rekap.t11', $rekap) }}">@csrf<button class="btn-primary">Terima data rekapitulasi</button></form> @break
                @case('T12')
                    <form method="POST" action="{{ $fk('koorprodi.keputusan', 't12') }}" class="space-y-3">@csrf
                        @if (\App\Services\SiakadOtomatis::aktif())
                            <div class="rounded-lg bg-teal-50 px-3 py-2 text-sm text-teal-900">
                                <strong>Ringkasan Siakad:</strong> {{ $rekap->pengaduan->count() }} pengaduan pada kelas ini.
                                @if ($rekap->batas_keputusan_at) Batas keputusan: <strong>{{ $rekap->batas_keputusan_at->format('d M Y H:i') }}</strong>@if ($rekap->batas_keputusan_at->isPast()) <span class="font-bold text-rose-700">(terlewat)</span>@endif @endif
                            </div>
                            <div>
                                <div class="label">Kriteria tertulis kelayakan</div>
                                <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                                    @foreach (\App\Models\KriteriaPengaduan::aktifUrut() as $kr)
                                        <div class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-sm">
                                            <span><strong>{{ $kr->nama }}</strong><br><span class="text-xs text-slate-500">{{ $kr->keterangan }}</span></span>
                                            <span class="flex gap-4">
                                                <label class="flex items-center gap-1"><input type="radio" name="kriteria[{{ $kr->id }}]" value="ya" required> Terpenuhi</label>
                                                <label class="flex items-center gap-1"><input type="radio" name="kriteria[{{ $kr->id }}]" value="tidak"> Tidak</label>
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div><label class="label">Hasil filtering & analisis kebutuhan kelas</label><textarea name="analisis" rows="4" class="input" required>{{ old('analisis') }}</textarea></div>
                        <button class="btn-primary">Simpan analisis</button>
                    </form> @break
                @case('G2')
                    <form method="POST" action="{{ $fk('koorprodi.keputusan', 'g2') }}" class="space-y-3">@csrf
                        <label class="flex items-center gap-2 text-sm"><input type="radio" name="keputusan" value="diterima" required> Diterima — lanjut ke rekomendasi buka kelas / tambah kuota</label>
                        <label class="flex items-center gap-2 text-sm"><input type="radio" name="keputusan" value="ditolak"> Ditolak — beri catatan penolakan</label>
                        <button class="btn-primary">Putuskan</button>
                    </form> @break
                @case('T13')
                    @if (\App\Services\SiakadOtomatis::aktif())
                    <form method="POST" action="{{ $fk('koorprodi.keputusan', 't13') }}" class="space-y-3">@csrf
                        <div><label class="label">Templat penolakan (alasan & alternatif akan terisi dari templat)</label>
                            <select name="template_id" class="input"><option value="">— tulis sendiri —</option>
                                @foreach (\App\Models\TemplatePenolakan::where('aktif', true)->get() as $tp)<option value="{{ $tp->id }}" @selected(old('template_id') == $tp->id)>{{ $tp->judul }}</option>@endforeach
                            </select></div>
                        <div><label class="label">Alasan penolakan (kosongkan untuk memakai templat)</label><textarea name="catatan_penolakan" rows="2" class="input">{{ old('catatan_penolakan') }}</textarea></div>
                        <div><label class="label">Alternatif untuk mahasiswa (kosongkan untuk memakai templat)</label><textarea name="alternatif_penolakan" rows="2" class="input">{{ old('alternatif_penolakan') }}</textarea></div>
                        <button class="btn-red">Tolak & kirim notifikasi otomatis ke mahasiswa</button>
                    </form>
                    @else
                    <form method="POST" action="{{ $fk('koorprodi.keputusan', 't13') }}" class="space-y-3">@csrf
                        <div><label class="label">Catatan penolakan pengaduan</label><textarea name="catatan_penolakan" rows="3" class="input" required>{{ old('catatan_penolakan') }}</textarea></div>
                        <button class="btn-red">Kirim catatan penolakan ke HIMATIF</button>
                    </form>
                    @endif @break
                @case('T14')
                    <form method="POST" action="{{ $fk('koorprodi.keputusan', 't14') }}" class="space-y-3">@csrf
                        @include('rekap._baris', ['prefix' => 'rek', 'kelasTarget' => $kelasTarget, 'nilai' => []])
                        <button class="btn-primary">Simpan rekomendasi</button>
                    </form> @break
                @case('T15')
                    <form method="POST" action="{{ $fk('koorprodi.keputusan', 't15') }}">@csrf<button class="btn-primary">Teruskan instruksi pengaturan kelas ke Admin</button></form> @break
                @case('T16')
                    <form method="POST" action="{{ $fk('admin.keputusan', 't16') }}">@csrf<button class="btn-primary">Terima instruksi pengaturan kelas</button></form> @break
                @case('T17')
                    <form method="POST" action="{{ $fk('admin.keputusan', 't17') }}" class="space-y-3">@csrf
                        @include('rekap._baris', ['prefix' => 'atur', 'kelasTarget' => $kelasTarget->whereIn('id', array_map('intval', array_keys($k->rekomendasi ?? []))), 'nilai' => $k->rekomendasi ?? []])
                        <button class="btn-primary">Simpan pengaturan</button>
                    </form> @break
                @case('T18')
                    <p class="mb-3 text-sm text-slate-600">Penerapan pengaturan ke database Siakad akan mengubah kuota / membuat kelas baru.</p>
                    <form method="POST" action="{{ $fk('admin.keputusan', 't18') }}">@csrf<button class="btn-primary">Update database Siakad</button></form> @break
                @case('T19')
                    <form method="POST" action="{{ $fk('admin.keputusan', 't19') }}">@csrf<button class="btn-primary">Kirim konfirmasi pengaturan selesai ke HIMATIF</button></form> @break
                @case('T20')
                    <p class="mb-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800"><strong>Catatan penolakan Koorprodi:</strong> {{ $k->catatan_penolakan }}</p>
                    <form method="POST" action="{{ $fk('himatif.keputusan', 't20') }}">@csrf<button class="btn-primary">Terima informasi hasil keputusan</button></form> @break
                @case('T21')
                    <form method="POST" action="{{ $fk('himatif.keputusan', 't21') }}">@csrf<button class="btn-primary">Terima informasi hasil keputusan</button></form> @break
                @case('T22')
                    <form method="POST" action="{{ $fk('himatif.keputusan', 't22') }}" class="space-y-3">@csrf
                        <div><label class="label">Pengumuman hasil untuk mahasiswa</label><textarea name="pengumuman" rows="3" class="input" required>{{ old('pengumuman', 'Pengaturan kuota / kelas baru telah diperbarui di Siakad. Silakan ubah KPRS Anda.') }}</textarea></div>
                        <button class="btn-primary">Teruskan pengumuman ke mahasiswa</button>
                    </form> @break
            @endswitch
        @endif
    </section>

    {{-- Isi rekapitulasi --}}
    <section class="card overflow-x-auto">
        <h2 class="mb-3 text-base font-bold text-slate-900">Isi file rekapitulasi ({{ $rekap->pengaduan->count() }} pengaduan)</h2>
        <table class="w-full min-w-[820px]">
            <thead><tr><th class="th">Kasus</th><th class="th">Mahasiswa</th><th class="th">NIM</th><th class="th">Kelas</th><th class="th">Kendala</th><th class="th">MK bentrok</th><th class="th">Alasan</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($rekap->pengaduan as $g)
                <tr>
                    <td class="td text-xs font-semibold">{{ $g->pengajuan->kode }}</td>
                    <td class="td">{{ $g->mahasiswa->name }}</td>
                    <td class="td text-xs">{{ $g->nim }}</td>
                    <td class="td text-xs">{{ $g->kode_mk }} {{ $g->nama_kelas }}</td>
                    <td class="td text-xs">{{ $g->jenis_kendala }}</td>
                    <td class="td text-xs">{{ $g->mk_bentrok ?: '—' }}</td>
                    <td class="td text-xs">{{ $g->alasan }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    {{-- Keputusan --}}
    @if ($k && ($k->analisis || $k->keputusan))
        <section class="card space-y-3">
            <h2 class="text-base font-bold text-slate-900">Keputusan Koorprodi</h2>
            @if ($k->analisis)<div><div class="label">Analisis</div><p class="text-sm">{{ $k->analisis }}</p></div>@endif
            @if ($k->keputusan)<div><div class="label">Keputusan</div>@include('partials.status', ['status' => $k->keputusan, 'label' => $k->keputusan === 'diterima' ? 'Di terima' : 'Di tolak'])</div>@endif
            @if ($k->kriteria_hasil)<div><div class="label">Penilaian kriteria tertulis</div>
                <ul class="space-y-1 text-sm">@foreach ($k->kriteria_hasil as $kh)<li class="rounded-lg bg-slate-50 px-3 py-1.5">{{ $kh['terpenuhi'] ? '✔' : '✘' }} {{ $kh['nama'] }}</li>@endforeach</ul></div>@endif
            @if ($k->catatan_penolakan)<div><div class="label">Catatan penolakan</div><p class="text-sm">{{ $k->catatan_penolakan }}</p></div>@endif
            @if ($k->alternatif_penolakan)<div><div class="label">Alternatif untuk mahasiswa</div><p class="text-sm">{{ $k->alternatif_penolakan }}</p></div>@endif
            @foreach (['rekomendasi' => 'Rekomendasi Koorprodi', 'pengaturan' => 'Pengaturan Admin Akademik'] as $fld => $judul)
                @if ($k->$fld)
                    <div><div class="label">{{ $judul }}</div>
                        <ul class="space-y-1 text-sm">
                            @foreach ($k->$fld as $kid => $row)
                                @if (($row['aksi'] ?? '') !== 'tidak_ada')
                                    @php $kl = $kelasTarget->firstWhere('id', (int) $kid); @endphp
                                    <li class="rounded-lg bg-slate-50 px-3 py-1.5">{{ $kl?->label() }} →
                                        @if ($row['aksi'] === 'tambah_kuota') tambah kuota +{{ $row['jumlah'] }}
                                        @else buka kelas {{ $row['nama_kelas'] }} ({{ $row['hari'] }} {{ $row['jam_mulai'] }}–{{ $row['jam_selesai'] }}, kuota {{ $row['kuota'] }}) @endif</li>
                                @endif
                            @endforeach
                        </ul></div>
                @endif
            @endforeach
            @if ($k->pengumuman)<div><div class="label">Pengumuman</div><p class="text-sm">{{ $k->pengumuman }}</p></div>@endif
        </section>
    @endif

    <section class="card">
        <h2 class="mb-3 text-base font-bold text-slate-900">Jejak proses rekapitulasi</h2>
        @include('partials.timeline', ['logs' => $logs])
    </section>
@endsection
