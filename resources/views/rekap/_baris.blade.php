{{-- Baris per kelas target untuk rekomendasi (rek) dan pengaturan (atur). Param: $prefix, $kelasTarget, $nilai --}}
@foreach ($kelasTarget as $kl)
    @php
        $v = $nilai[$kl->id] ?? ['aksi' => 'tidak_ada'];
        $pf = $prefix . '.' . $kl->id;
        $aksi = old($pf . '.aksi', $v['aksi'] ?? 'tidak_ada');
    @endphp
    <div class="rounded-xl border border-slate-200 p-4">
        <div class="text-sm font-semibold text-slate-900">{{ $kl->labelLengkap() }}</div>
        <div class="mt-2 flex flex-wrap gap-4 text-sm">
            @foreach (['tidak_ada' => 'Tidak ada tindakan', 'tambah_kuota' => 'Tambah kuota', 'buka_kelas' => 'Buka kelas baru'] as $val => $lbl)
                <label class="flex items-center gap-2"><input type="radio" name="{{ $prefix }}[{{ $kl->id }}][aksi]" value="{{ $val }}" @checked($aksi === $val)> {{ $lbl }}</label>
            @endforeach
        </div>
        <div class="mt-3 grid gap-3 md:grid-cols-4">
            <div><label class="label">Tambah kuota (+)</label><input type="number" min="1" name="{{ $prefix }}[{{ $kl->id }}][jumlah]" value="{{ old($pf . '.jumlah', $v['jumlah'] ?? '') }}" class="input"></div>
            <div class="md:col-span-3 grid gap-3 md:grid-cols-4">
                <div><label class="label">Kelas baru</label><input name="{{ $prefix }}[{{ $kl->id }}][nama_kelas]" maxlength="10" value="{{ old($pf . '.nama_kelas', $v['nama_kelas'] ?? '') }}" class="input" placeholder="C"></div>
                <div><label class="label">Hari</label>
                    <select name="{{ $prefix }}[{{ $kl->id }}][hari]" class="input">
                        @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $h)<option @selected(old($pf . '.hari', $v['hari'] ?? 'Senin') === $h)>{{ $h }}</option>@endforeach
                    </select></div>
                <div><label class="label">Mulai</label><input type="time" name="{{ $prefix }}[{{ $kl->id }}][jam_mulai]" value="{{ old($pf . '.jam_mulai', $v['jam_mulai'] ?? '08:00') }}" class="input"></div>
                <div><label class="label">Selesai</label><input type="time" name="{{ $prefix }}[{{ $kl->id }}][jam_selesai]" value="{{ old($pf . '.jam_selesai', $v['jam_selesai'] ?? '10:30') }}" class="input"></div>
                <div class="md:col-span-2"><label class="label">Ruang</label><input name="{{ $prefix }}[{{ $kl->id }}][ruang]" value="{{ old($pf . '.ruang', $v['ruang'] ?? '') }}" class="input"></div>
                <div class="md:col-span-2"><label class="label">Kuota kelas baru</label><input type="number" min="1" name="{{ $prefix }}[{{ $kl->id }}][kuota]" value="{{ old($pf . '.kuota', $v['kuota'] ?? 40) }}" class="input"></div>
            </div>
        </div>
    </div>
@endforeach
