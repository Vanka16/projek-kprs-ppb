@extends('layouts.app')
@section('title', 'Ajukan Kendala KRS')
@section('subtitle', 'Mengalami Kendala KRS & Perlu Perubahan KPRS (Bentrok / Kelas Penuh)')

@section('content')
    @if (! $masa)
        <div class="card text-sm text-slate-600">Belum ada masa KPRS yang dibuka.</div>
    @else
        <form method="POST" action="{{ route('mahasiswa.pengajuan.store') }}" class="card max-w-2xl space-y-4" x-data>
            @csrf
            <p class="text-sm text-slate-600">Masa KPRS: <strong>{{ $masa->nama }}</strong>. Setelah ini Anda akan melakukan perwalian dengan Dosen Wali.</p>
            <div>
                <label class="label">Jenis kendala</label>
                <div class="flex gap-4 text-sm">
                    <label class="flex items-center gap-2"><input type="radio" name="jenis_kendala" value="kelas_penuh" @checked(old('jenis_kendala', 'kelas_penuh') === 'kelas_penuh')> Kelas penuh</label>
                    <label class="flex items-center gap-2"><input type="radio" name="jenis_kendala" value="bentrok" @checked(old('jenis_kendala') === 'bentrok')> Jadwal bentrok</label>
                </div>
            </div>
            <div>
                <label class="label">Kelas yang ingin diambil</label>
                <select name="kelas_tujuan_id" class="input" required>
                    @foreach ($kelas as $k)<option value="{{ $k->id }}" @selected(old('kelas_tujuan_id') == $k->id)>{{ $k->labelMahasiswa() }}</option>@endforeach
                </select>
            </div>
            <div><label class="label">Mata kuliah yang bentrok (isi jika jadwal bentrok)</label><input name="mk_bentrok" class="input" value="{{ old('mk_bentrok') }}"></div>
            <div><label class="label">Keterangan</label><textarea name="keterangan" rows="3" class="input">{{ old('keterangan') }}</textarea></div>
            <button class="btn-primary">Ajukan sekarang</button>
        </form>
    @endif
@endsection
