@extends('layouts.app')
@section('title', $p->kode)
@section('subtitle', 'Pengajuan KPRS · ' . $p->mahasiswa->name)

@section('content')
    @php
        $tahap = \App\Support\Langkah::tahap($p->posisi, $p->status);
        $daftarTahap = \App\Support\Langkah::tahapan();
    @endphp
    <div class="card">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Status saat ini</div>
                <div class="mt-1.5 flex flex-wrap items-center gap-2">
                    @if ($p->status === 'berjalan') @include('partials.langkah', ['kode' => $p->posisi, 'state' => 'aktif'])@endif
                    <span class="text-sm font-bold text-slate-900">{{ $p->posisiNama() }}</span>
                </div>
            </div>
            <div class="flex gap-2">
                @include('partials.status', ['status' => $p->status])
                @include('partials.status', ['status' => $p->validasi_status, 'label' => 'Validasi: ' . str_replace('_', ' ', $p->validasi_status)])
            </div>
        </div>
        <ol class="mt-6 grid grid-cols-5 gap-2">
            @foreach ($daftarTahap as $no => $nama)
                @php $selesai = $tahap > $no; $aktif = $tahap === $no; @endphp
                <li class="text-center">
                    <div class="mx-auto grid h-9 w-9 place-items-center rounded-full text-sm font-bold {{ $selesai ? 'bg-emerald-500 text-white' : ($aktif ? 'bg-gradient-to-br from-brand-600 to-violet-600 text-white ring-4 ring-brand-100' : 'bg-slate-100 text-slate-400') }}">
                        @if ($selesai) @include('partials.icon', ['n' => 'check', 'c' => 'h-5 w-5']) @else {{ $no }} @endif
                    </div>
                    <div class="mt-2 text-[11px] font-semibold leading-tight {{ $aktif ? 'text-brand-700' : ($selesai ? 'text-slate-700' : 'text-slate-400') }}">{{ $nama }}</div>
                </li>
            @endforeach
        </ol>
    </div>

    @include('pengajuan._aksi')

    <div class="grid gap-5 lg:grid-cols-2">
        <section class="card">
            <h2 class="mb-3 text-base font-bold text-slate-900">Data kendala</h2>
            <dl class="grid grid-cols-3 gap-y-2 text-sm">
                <dt class="text-slate-500">Mahasiswa</dt><dd class="col-span-2">{{ $p->mahasiswa->name }} ({{ $p->mahasiswa->nim_nip }})</dd>
                <dt class="text-slate-500">Dosen Wali</dt><dd class="col-span-2">{{ $p->dosenWali?->name ?? '—' }}</dd>
                <dt class="text-slate-500">Masa KPRS</dt><dd class="col-span-2">{{ $p->masa->nama }}</dd>
                <dt class="text-slate-500">Jenis kendala</dt><dd class="col-span-2">{{ $p->jenis_kendala === 'bentrok' ? 'Jadwal bentrok' : 'Kelas penuh' }}</dd>
                <dt class="text-slate-500">Kelas dituju</dt><dd class="col-span-2">{{ $u->role === 'mahasiswa' ? $p->kelasTujuan?->labelMahasiswa() : $p->kelasTujuan?->labelLengkap() }}</dd>
                @if ($p->mk_bentrok)<dt class="text-slate-500">MK yang bentrok</dt><dd class="col-span-2">{{ $p->mk_bentrok }}</dd>@endif
                @if ($p->keterangan)<dt class="text-slate-500">Keterangan</dt><dd class="col-span-2">{{ $p->keterangan }}</dd>@endif
                @if ($p->kelasDipilih)<dt class="text-slate-500">Kelas hasil KPRS</dt><dd class="col-span-2">{{ $p->kelasDipilih->label() }}</dd>@endif
            </dl>
        </section>

        @if ($p->perwalian)
            <section class="card">
                <h2 class="mb-3 text-base font-bold text-slate-900">Perwalian</h2>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-xs font-semibold uppercase text-slate-500">Konsultasi · {{ ucfirst($p->perwalian->mode) }}</dt><dd>{{ $p->perwalian->uraian }}</dd></div>
                    @if ($p->perwalian->catatan_tinjauan)<div><dt class="text-xs font-semibold uppercase text-slate-500">Tinjauan Dosen Wali</dt><dd>{{ $p->perwalian->catatan_tinjauan }}</dd></div>@endif
                    @if ($p->perwalian->arahan)<div><dt class="text-xs font-semibold uppercase text-slate-500">Arahan / solusi</dt><dd>{{ $p->perwalian->arahan }}</dd></div>@endif
                </dl>
            </section>
        @endif

        @if ($p->pengaduan)
            <section class="card">
                <h2 class="mb-3 text-base font-bold text-slate-900">Pengaduan kelas</h2>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-xs font-semibold uppercase text-slate-500">Pengaduan awal via {{ $p->pengaduan->saluran }}</dt><dd>{{ $p->pengaduan->isi_pengaduan_awal }}</dd></div>
                    @if ($p->pengaduan->form_diisi_at)
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">Form pengaduan</dt>
                            <dd>{{ $p->pengaduan->nim }} · {{ $p->pengaduan->kode_mk }} kelas {{ $p->pengaduan->nama_kelas }} · {{ $p->pengaduan->jenis_kendala }}<br>{{ $p->pengaduan->alasan }}</dd></div>
                    @endif
                    @if ($p->pengaduan->rekap)
                        <div><dt class="text-xs font-semibold uppercase text-slate-500">Masuk rekapitulasi</dt><dd>{{ $p->pengaduan->rekap->kode }}</dd></div>
                    @endif
                </dl>
            </section>
        @endif

        @if ($p->susulan)
            <section class="card">
                <h2 class="mb-3 text-base font-bold text-slate-900">KPRS susulan / dispensasi</h2>
                <p class="text-sm">{{ $p->susulan->alasan }}</p>
                <div class="mt-2">@include('partials.status', ['status' => $p->susulan->status])</div>
                @if ($p->susulan->catatan_penilaian)<p class="mt-2 text-sm text-slate-600">Catatan Koorprodi: {{ $p->susulan->catatan_penilaian }}</p>@endif
            </section>
        @endif
    </div>

    <section class="card">
        <h2 class="mb-1 text-base font-bold text-slate-900">KRS di Siakad vs Daftar Presensi Sivitas</h2>
        <p class="mb-3 text-xs text-slate-500">Presensi sivitas tidak otomatis mengikuti Siakad — selisih dilaporkan mahasiswa lalu disinkronkan Admin.</p>
        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <div class="label">KRS / KPRS di Siakad</div>
                <ul class="space-y-1 text-sm">
                    @foreach ($rencana as $r)<li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-1.5"><span>{{ $r->kelas->label() }}</span><span class="text-[10px] font-bold text-slate-400">{{ $r->sumber }}</span></li>@endforeach
                </ul>
            </div>
            <div>
                <div class="label">Daftar presensi sivitas</div>
                <ul class="space-y-1 text-sm">
                    @forelse ($presensi as $r)<li class="rounded-lg bg-slate-50 px-3 py-1.5">{{ $r->kelas->label() }}</li>@empty<li class="text-slate-400">Kosong</li>@endforelse
                </ul>
            </div>
        </div>
    </section>


    <section class="card">
        <h2 class="mb-3 text-base font-bold text-slate-900">Jejak proses</h2>
        @include('partials.timeline', ['logs' => $p->logs->sortBy('id')])
    </section>
@endsection
