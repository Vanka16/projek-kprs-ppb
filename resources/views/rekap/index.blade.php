@extends('layouts.app')
@section('title', 'File Rekapitulasi Pengaduan')
@section('subtitle', 'Rekap pengaduan, keputusan, dan pengaturan kelas')

@section('content')
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px]">
            <thead><tr><th class="th">Kode</th><th class="th">Pengaduan</th><th class="th">Disusun</th><th class="th">Keputusan</th><th class="th">Tahap saat ini</th><th class="th"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($rekap as $r)
                <tr>
                    <td class="td font-semibold">{{ $r->kode }}</td>
                    <td class="td">{{ $r->pengaduan_count }}</td>
                    <td class="td text-xs">{{ $r->disusun_at->format('d M Y H:i') }}<br>oleh {{ $r->pembuat->name }}</td>
                    <td class="td">@if ($r->keputusan?->keputusan)@include('partials.status', ['status' => $r->keputusan->keputusan])@else<span class="text-xs text-slate-400">—</span>@endif</td>
                    <td class="td">@include('partials.langkah', ['kode' => $r->posisi(), 'state' => 'aktif'])</td>
                    <td class="td text-right"><a class="text-sm font-semibold text-indigo-600 hover:underline" href="{{ route('rekap.show', $r) }}">Buka →</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-3 py-10 text-center text-sm text-slate-500">Belum ada rekapitulasi untuk Anda.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
