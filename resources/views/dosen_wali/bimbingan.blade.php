@extends('layouts.app')
@section('title', 'Mahasiswa Bimbingan')

@section('content')
    <div class="card">
        <h2 class="mb-3 text-base font-bold text-slate-900">Daftar mahasiswa bimbingan</h2>
        <div class="flex flex-wrap gap-2">
            @foreach ($mahasiswa as $m)<span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium">{{ $m->name }} · {{ $m->nim_nip }}</span>@endforeach
        </div>
    </div>
    <div class="card overflow-x-auto">
        <h2 class="mb-3 text-base font-bold text-slate-900">Kasus KPRS bimbingan</h2>
        <table class="w-full min-w-[720px]">
            <thead><tr><th class="th">Kode</th><th class="th">Mahasiswa</th><th class="th">Kendala</th><th class="th">Tahap saat ini</th><th class="th">Validasi</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($kasus as $p)
                <tr>
                    <td class="td font-semibold">{{ $p->kode }}</td>
                    <td class="td">{{ $p->mahasiswa->name }}</td>
                    <td class="td text-xs">{{ $p->jenis_kendala === 'bentrok' ? 'Jadwal bentrok' : 'Kelas penuh' }} · {{ $p->kelasTujuan?->label() }}</td>
                    <td class="td text-xs">{{ $p->posisiNama() }}</td>
                    <td class="td">@include('partials.status', ['status' => $p->validasi_status, 'label' => str_replace('_', ' ', $p->validasi_status)])</td>
                    <td class="td text-right"><a class="text-sm font-semibold text-indigo-600 hover:underline" href="{{ route('pengajuan.show', $p) }}">Buka →</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-3 py-10 text-center text-sm text-slate-500">Belum ada kasus.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
