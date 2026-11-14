@extends('layouts.app')
@section('title', 'Pengajuan KPRS Saya')
@section('subtitle', 'Riwayat dan status pengajuan perubahan KRS Anda')

@section('content')
    <div class="flex justify-end">
        <a href="{{ route('mahasiswa.pengajuan.create') }}" class="btn-primary">Ajukan kendala KRS baru</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px]">
            <thead><tr><th class="th">Kode</th><th class="th">Kendala</th><th class="th">Kelas dituju</th><th class="th">Tahap saat ini</th><th class="th">Status</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($daftar as $p)
                <tr>
                    <td class="td font-semibold">{{ $p->kode }}</td>
                    <td class="td">{{ $p->jenis_kendala === 'bentrok' ? 'Jadwal bentrok' : 'Kelas penuh' }}</td>
                    <td class="td text-xs">{{ $p->kelasTujuan?->label() }}</td>
                    <td class="td text-xs">{{ $p->posisiNama() }}</td>
                    <td class="td">@include('partials.status', ['status' => $p->status])</td>
                    <td class="td text-right"><a class="text-sm font-semibold text-indigo-600 hover:underline" href="{{ route('pengajuan.show', $p) }}">Buka →</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-3 py-10 text-center text-sm text-slate-500">Belum ada pengajuan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
