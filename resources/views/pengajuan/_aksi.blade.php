@php
    $u = auth()->user();
    $kode = $p->posisi;
    $el = \App\Support\Bpmn::element($kode);
    $giliran = $u->role === $el['lane'];
    $batch = in_array($kode, ['T9','T10','T11','T12','G2','T13','T14','T15','T16','T17','T18','T19','T20','T21','T22','T34','T35'], true);
    $f = fn ($rute, $lgk) => route($rute, [$p, $lgk]);
@endphp

{{-- Admin: sinkron presensi (T27) berjalan paralel dengan loop T25/T26 --}}
@if ($u->role === 'admin_akademik' && $p->laporanPresensiMenunggu())
    <section class="card border-rose-200">
        <div class="mb-2 flex items-center gap-2">@include('partials.langkah', ['kode' => 'T27'])<h2 class="text-base font-bold">{{ \App\Support\Langkah::judul('T27') }}</h2></div>
        <p class="mb-3 text-sm text-slate-600">Laporan mahasiswa: {{ $p->catatan_laporan ?: 'nama belum muncul di presensi sivitas.' }}</p>
        <form method="POST" action="{{ route('admin.presensi.t27', $p) }}">@csrf<button class="btn-primary">Sinkronkan ke presensi sivitas</button></form>
    </section>
@endif

<section class="card {{ $giliran && $p->status === 'berjalan' ? 'border-indigo-300 ring-2 ring-indigo-100' : '' }}">
    <div class="mb-3 flex flex-wrap items-center gap-2">
        <h2 class="text-base font-bold text-slate-900">Langkah saat ini</h2>
        @if ($p->status === 'berjalan') @include('partials.langkah', ['kode' => $kode, 'state' => 'aktif'])
        <span class="text-sm font-semibold text-slate-700">{{ \App\Support\Langkah::judul($kode) }}</span>@endif
    </div>

    @if ($p->status !== 'berjalan')
        <p class="text-sm text-slate-600">
            @if ($p->status === 'terhenti')
                Proses berhenti karena pengaduan ditolak, dan tidak ada tindak lanjut lebih jauh untuk mahasiswa.
            @else
                Proses selesai pada <strong>{{ \App\Support\Langkah::judul($p->akhir_kode) }}</strong>.
            @endif
        </p>
    @elseif (! $giliran)
        <p class="text-sm text-slate-600">
            Menunggu <strong>{{ \App\Support\Bpmn::roleLabel($el['lane']) }}</strong> mengerjakan: {{ \App\Support\Langkah::judul($kode) }}.
            @if ($p->laporanPresensiMenunggu()) <br>Laporan presensi menunggu Admin. @endif
            @if ($batch && $p->pengaduan?->rekap && $u->role !== 'dosen_wali')
                <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('rekap.show', $p->pengaduan->rekap) }}">Buka rekapitulasi</a>
            @endif
        </p>
    @elseif ($batch)
        <p class="text-sm text-slate-600">Langkah ini dikerjakan pada tingkat rekapitulasi/permohonan.
            @if ($p->pengaduan?->rekap) <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('rekap.show', $p->pengaduan->rekap) }}">Buka rekapitulasi</a>
            @elseif (in_array($kode, ['T34','T35'])) <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('susulan.index') }}">Buka KPRS susulan</a>
            @else <a class="font-semibold text-indigo-600 hover:underline" href="{{ route('himatif.pengaduan') }}">Buka pengaduan</a>@endif
        </p>
    @else
        @switch($kode)
            @case('T1')
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't1') }}" class="space-y-3">@csrf
                    <div><label class="label">Mode perwalian</label>
                        <select name="mode" class="input"><option value="offline">Offline (tatap muka)</option><option value="online" @selected(old('mode') === 'online')>Online</option></select></div>
                    <div><label class="label">Uraian kendala yang dikonsultasikan</label><textarea name="uraian" rows="3" class="input" required>{{ old('uraian') }}</textarea></div>
                    <button class="btn-primary">Kirim permohonan perwalian</button>
                </form> @break
            @case('T2')
                <form method="POST" action="{{ $f('dosenwali.langkah', 't2') }}" class="space-y-3">@csrf
                    <p class="text-sm text-slate-600">Permohonan: {{ $p->perwalian->uraian }} ({{ $p->perwalian->mode }})</p>
                    <div><label class="label">Hasil peninjauan kendala KPRS</label><textarea name="catatan_tinjauan" rows="3" class="input" required>{{ old('catatan_tinjauan') }}</textarea></div>
                    <button class="btn-primary">Selesai meninjau</button>
                </form> @break
            @case('T3')
                <form method="POST" action="{{ $f('dosenwali.langkah', 't3') }}" class="space-y-3">@csrf
                    <div><label class="label">Arahan / solusi perwalian</label><textarea name="arahan" rows="3" class="input" required>{{ old('arahan') }}</textarea></div>
                    <button class="btn-primary">Kirim arahan ke mahasiswa</button>
                </form> @break
            @case('T4')
                <p class="mb-3 rounded-lg bg-violet-50 px-3 py-2 text-sm text-violet-900"><strong>Arahan Dosen Wali:</strong> {{ $p->perwalian->arahan }}</p>
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't4') }}">@csrf<button class="btn-primary">Terima arahan</button></form> @break
            @case('G1')
                <form method="POST" action="{{ $f('mahasiswa.langkah', 'g1') }}" class="space-y-3">@csrf
                    <p class="text-sm text-slate-600">Kelas dituju: <strong>{{ $p->kelasTujuan?->labelMahasiswa() }}</strong></p>
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="kelas_penuh" value="ya" required> Ya, kelas penuh — ajukan pengaduan ke HIMATIF</label>
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="kelas_penuh" value="tidak"> Tidak — isi KPRS di Siakad</label>
                    <button class="btn-primary">Lanjutkan</button>
                </form> @break
            @case('T5')
            @case('T24')
                @php $kpx = $kode === 'T24' ? $p->pengaduan?->rekap?->keputusan : null; @endphp
                @if ($kpx && $kpx->notifikasi_dikirim_at)
                    <div class="rounded-lg px-3 py-2 text-sm {{ $kpx->keputusan === 'diterima' ? 'bg-emerald-50 text-emerald-900' : 'bg-rose-50 text-rose-900' }}">
                        <strong>Notifikasi hasil pengaduan (Siakad):</strong>
                        @if ($kpx->keputusan === 'diterima') Pengaduan disetujui dan kelas sudah tersedia — silakan ubah KPRS Anda.
                        @else Pengaduan ditolak. <br>Alasan: {{ $kpx->catatan_penolakan }}<br>Alternatif: {{ $kpx->alternatif_penolakan }}<br>Pilih kelas lain / semester berikutnya lalu isi KPRS.@endif
                    </div>
                @endif
                <form method="POST" action="{{ $f('mahasiswa.langkah', strtolower($kode)) }}" class="space-y-3">@csrf
                    <div><label class="label">Kelas yang diambil</label>
                        <select name="kelas_id" class="input">
                            @foreach ($kelas as $k)<option value="{{ $k->id }}" @selected(old('kelas_id', $p->kelas_tujuan_id) == $k->id)>{{ $k->labelMahasiswa() }}</option>@endforeach
                        </select></div>
                    <div><label class="label">Kelas di KRS yang diganti (opsional)</label>
                        <select name="kelas_lama_id" class="input"><option value="">— tidak mengganti, hanya menambah —</option>
                            @foreach ($rencana as $r)<option value="{{ $r->kelas_id }}" @selected(old('kelas_lama_id') == $r->kelas_id)>{{ $r->kelas->label() }}</option>@endforeach
                        </select></div>
                    <p class="text-xs text-slate-500">Siakad menolak kelas yang penuh dan jadwal yang bertabrakan.</p>
                    <button class="btn-primary">Simpan KPRS di Siakad</button>
                </form> @break
            @case('T6')
                @if (\App\Services\SiakadOtomatis::aktif())
                <form method="POST" action="{{ $f('mahasiswa.langkah', 's02') }}" class="space-y-3">@csrf
                    <p class="rounded-lg bg-teal-50 px-3 py-2 text-xs text-teal-900">Form baku terintegrasi Siakad: data berikut terisi otomatis dan langsung direkap per kelas untuk Koorprodi.</p>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div><label class="label">NIM</label><input class="input bg-slate-50" value="{{ $p->mahasiswa->nim_nip }}" readonly></div>
                        <div><label class="label">Mata kuliah & kelas</label><input class="input bg-slate-50" value="{{ $p->kelasTujuan?->label() }}" readonly></div>
                        <div><label class="label">Jenis kendala</label><input class="input bg-slate-50" value="{{ $p->jenis_kendala === 'bentrok' ? 'Jadwal bentrok' : 'Kelas penuh' }}" readonly></div>
                        <div><label class="label">MK yang bentrok</label><input name="mk_bentrok" class="input" value="{{ old('mk_bentrok', $p->mk_bentrok) }}"></div>
                    </div>
                    <div><label class="label">Alasan / keterangan</label><textarea name="alasan" rows="3" class="input" required>{{ old('alasan', $p->keterangan) }}</textarea></div>
                    <button class="btn-primary">Kirim pengaduan lewat Siakad</button>
                </form>
                @else
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't6') }}" class="space-y-3">@csrf
                    <div><label class="label">Saluran penyampaian (mis. WhatsApp, langsung)</label><input name="saluran" class="input" value="{{ old('saluran') }}" required></div>
                    <div><label class="label">Isi pengaduan awal</label><textarea name="isi_pengaduan_awal" rows="3" class="input" required>{{ old('isi_pengaduan_awal') }}</textarea></div>
                    <button class="btn-primary">Sampaikan ke HIMATIF</button>
                </form>
                @endif @break
            @case('T7')
                <p class="mb-3 text-sm text-slate-600">Pengaduan awal ({{ $p->pengaduan->saluran }}): {{ $p->pengaduan->isi_pengaduan_awal }}</p>
                <form method="POST" action="{{ $f('himatif.langkah', 't7') }}">@csrf<button class="btn-primary">Terima pengaduan & bagikan form</button></form> @break
            @case('T8')
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't8') }}" class="grid gap-3 md:grid-cols-2">@csrf
                    <div><label class="label">NIM</label><input name="nim" class="input" value="{{ old('nim', $p->mahasiswa->nim_nip) }}" required></div>
                    <div><label class="label">Kode mata kuliah</label><input name="kode_mk" class="input" value="{{ old('kode_mk', $p->kelasTujuan?->mataKuliah?->kode) }}" required></div>
                    <div><label class="label">Kelas</label><input name="nama_kelas" class="input" value="{{ old('nama_kelas', $p->kelasTujuan?->nama_kelas) }}" required></div>
                    <div><label class="label">Jenis kendala</label>
                        <select name="jenis_kendala" class="input"><option value="kelas_penuh" @selected(old('jenis_kendala', $p->jenis_kendala) === 'kelas_penuh')>Kelas penuh</option><option value="bentrok" @selected(old('jenis_kendala', $p->jenis_kendala) === 'bentrok')>Jadwal bentrok</option></select></div>
                    <div class="md:col-span-2"><label class="label">Mata kuliah yang bentrok (jika bentrok)</label><input name="mk_bentrok" class="input" value="{{ old('mk_bentrok', $p->mk_bentrok) }}"></div>
                    <div class="md:col-span-2"><label class="label">Alasan / keterangan</label><textarea name="alasan" rows="3" class="input" required>{{ old('alasan') }}</textarea></div>
                    <div class="md:col-span-2"><button class="btn-primary">Kirim form pengaduan</button></div>
                </form> @break
            @case('T23')
                @php $kp = $p->pengaduan?->rekap?->keputusan; @endphp
                @if ($kp?->pengumuman)<p class="mb-3 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-900"><strong>Pengumuman:</strong> {{ $kp->pengumuman }}</p>@endif
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't23') }}">@csrf<button class="btn-primary">Terima pengumuman</button></form> @break
            @case('T25')
                <p class="mb-3 text-sm text-slate-600">Cek apakah nama Anda sudah tercantum di daftar presensi sivitas untuk kelas
                    <strong>{{ $p->kelasDipilih?->label() }}</strong>.
                    @if ($p->laporanPresensiMenunggu()) <span class="font-semibold text-amber-700">Laporan Anda sedang menunggu Admin.</span>@endif</p>
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't25') }}">@csrf<button class="btn-primary">Cek nama di presensi sivitas</button></form> @break
            @case('T26')
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't26') }}" class="space-y-3">@csrf
                    <p class="text-sm text-red-700">Nama Anda belum terupdate di daftar presensi.</p>
                    <div><label class="label">Catatan laporan ke Admin</label><textarea name="catatan_laporan" rows="2" class="input">{{ old('catatan_laporan') }}</textarea></div>
                    <button class="btn-primary">Lapor ke Admin & menunggu pembaruan</button>
                </form> @break
            @case('T28')
                <p class="mb-3 text-sm text-emerald-700">Nama Anda sudah terupdate di presensi sivitas.</p>
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't28') }}">@csrf<button class="btn-primary">Ajukan KPRS ke Dosen Wali untuk validasi</button></form> @break
            @case('T29')
                <p class="mb-3 text-sm text-slate-600">KPRS: <strong>{{ $p->kelasDipilih?->label() }}</strong> — diajukan {{ $p->diajukan_validasi_at?->format('d M Y H:i') }}.</p>
                <form method="POST" action="{{ $f('dosenwali.langkah', 't29') }}">@csrf<button class="btn-green">Validasi KPRS mahasiswa</button></form> @break
            @case('T30')
                <p class="mb-3 text-sm text-emerald-700">Dosen Wali telah memvalidasi KPRS Anda.</p>
                <form method="POST" action="{{ $f('mahasiswa.langkah', 't30') }}">@csrf<button class="btn-green">Terima hasil validasi → E3</button></form> @break
        @endswitch
    @endif
</section>
