@extends('layouts.app')
@section('title', 'Pesan (Message Flow)')
@section('subtitle', 'Informasi antar pihak yang terkait proses KPRS')

@section('content')
    <div class="card divide-y divide-slate-100 !p-0">
        @forelse ($pesan as $m)
            <a href="{{ route('pesan.baca', $m) }}" class="flex items-start gap-3 px-5 py-3.5 hover:bg-slate-50 {{ $m->dibaca_at ? '' : 'bg-indigo-50/40' }}">
                <div class="flex shrink-0 items-center gap-1 pt-0.5">
                    @include('partials.langkah', ['kode' => $m->dari_kode])
                    <span class="text-xs text-slate-400">⇢</span>
                    @include('partials.langkah', ['kode' => $m->ke_kode])
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="truncate text-sm {{ $m->dibaca_at ? 'font-medium text-slate-700' : 'font-bold text-slate-900' }}">{{ $m->judul }}</span>
                        @unless ($m->dibaca_at)<span class="h-2 w-2 shrink-0 rounded-full bg-indigo-500"></span>@endunless
                    </div>
                    @if ($m->isi)<div class="truncate text-xs text-slate-500">{{ $m->isi }}</div>@endif
                    <div class="mt-0.5 text-[11px] text-slate-400">Dari {{ \App\Support\Bpmn::roleLabel($m->dari_role) }} · {{ $m->created_at->diffForHumans() }}</div>
                </div>
            </a>
        @empty
            <p class="px-5 py-10 text-center text-sm text-slate-500">Belum ada pesan masuk untuk Anda.</p>
        @endforelse
    </div>
@endsection
