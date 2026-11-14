@extends('layouts.app')
@section('title', 'Data Kelas Siakad')
@section('subtitle', 'Daftar kelas beserta kuota dan keterisian')

@section('content')
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[760px]">
            <thead><tr><th class="th">Mata kuliah</th><th class="th">Kelas</th><th class="th">Jadwal</th><th class="th">Ruang</th><th class="th">Kuota</th><th class="th">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($kelas as $k)
                <tr>
                    <td class="td"><span class="font-semibold">{{ $k->mataKuliah->kode }}</span> {{ $k->mataKuliah->nama }}</td>
                    <td class="td">{{ $k->nama_kelas }} @if ($k->jenis === 'baru')<span class="ml-1 rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700">BARU</span>@endif</td>
                    <td class="td">{{ $k->hari }}, {{ $k->jam() }}</td>
                    <td class="td">{{ $k->ruang }}</td>
                    <td class="td">
                        <div class="text-xs font-semibold">{{ $k->terisi }} / {{ $k->kuota }}</div>
                        <div class="mt-1 h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $k->isFull() ? 'bg-red-500' : 'bg-emerald-500' }}" style="width: {{ min(100, $k->kuota ? round($k->terisi / $k->kuota * 100) : 0) }}%"></div>
                        </div>
                    </td>
                    <td class="td">
                        @if ($k->isFull())
                            <span class="rounded-full border border-red-200 bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">Penuh</span>
                        @else
                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700">Sisa {{ $k->sisa() }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
