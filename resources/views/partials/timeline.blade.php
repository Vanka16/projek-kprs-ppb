{{-- Riwayat proses. Param: $logs (koleksi ProsesLog) --}}
@php
    $logs = collect($logs)->reject(fn ($l) => in_array($l->kode, ['G3'], true));
@endphp
<ol class="relative space-y-5 border-l-2 border-slate-100 pl-6">
    @forelse ($logs as $l)
        <li class="relative">
            <span class="absolute -left-[31px] top-0.5 grid h-5 w-5 place-items-center rounded-full border-4 border-white {{ \App\Support\Tampilan::lane($l->lane)['dot'] }}"></span>
            <div class="text-sm font-semibold text-slate-900">{{ $l->nama }}
                @if ($l->cabang)<span class="ml-1 rounded-md bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-600">{{ $l->cabang }}</span>@endif
            </div>
            <div class="mt-0.5 text-xs text-slate-500">
                {{ \App\Support\Bpmn::roleLabel($l->lane) }}@if ($l->user) · {{ $l->user->name }}@endif · {{ $l->created_at->translatedFormat('d M Y, H:i') }}
            </div>
            @if ($l->catatan)<div class="mt-1.5 rounded-xl bg-slate-50 px-3 py-2 text-xs leading-relaxed text-slate-600">{{ $l->catatan }}</div>@endif
        </li>
    @empty
        <li class="text-sm text-slate-500">Belum ada riwayat.</li>
    @endforelse
</ol>
