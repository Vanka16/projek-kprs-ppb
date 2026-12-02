<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · SIKPRS Teknik Informatika</title>
    @include('partials.head')
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
@php
    $u = auth()->user();
    $warna = \App\Support\Tampilan::lane($u->role);
    $unread = \App\Models\PesanProses::where('ke_role', $u->role)
        ->where(fn ($q) => $q->whereNull('ke_user_id')->orWhere('ke_user_id', $u->id))
        ->whereNull('dibaca_at')->count();

    $menu = [['Beranda', 'dashboard', 'dashboard', 'home']];
    if ($u->role === 'mahasiswa') {
        $menu[] = ['Pengajuan KPRS', 'mahasiswa.pengajuan.index', 'mahasiswa.pengajuan.*', 'clipboard'];
        $menu[] = ['KRS Saya', 'mahasiswa.krs', 'mahasiswa.krs', 'document'];
        $menu[] = ['Kuota & Jadwal Kelas', 'siakad.kelas', 'siakad.kelas', 'building'];
    } elseif ($u->role === 'dosen_wali') {
        $menu[] = ['Mahasiswa Bimbingan', 'dosenwali.bimbingan', 'dosenwali.bimbingan', 'users'];
        $menu[] = ['Validasi Tertunda', 'dosenwali.tertunda', 'dosenwali.tertunda', 'clock'];
        $menu[] = ['Penutupan Masa KPRS', 'dosenwali.penutupan', 'dosenwali.penutupan', 'flag'];
        $menu[] = ['KPRS Susulan', 'susulan.index', 'susulan.index', 'clock'];
        $menu[] = ['Data Kelas', 'siakad.kelas', 'siakad.kelas', 'building'];
    } elseif ($u->role === 'himatif') {
        $menu[] = ['Pengaduan Mahasiswa', 'himatif.pengaduan', 'himatif.pengaduan', 'chat'];
        $menu[] = ['Rekapitulasi', 'rekap.index', 'rekap.*', 'folder'];
        $menu[] = ['Pengumuman Hasil', 'himatif.pengumuman', 'himatif.pengumuman', 'mail'];
        $menu[] = ['Data Kelas', 'siakad.kelas', 'siakad.kelas', 'building'];
    } elseif ($u->role === 'koorprodi') {
        $menu[] = ['Rekapitulasi & Keputusan', 'rekap.index', 'rekap.*', 'folder'];
        $menu[] = ['KPRS Susulan', 'susulan.index', 'susulan.index', 'clock'];
        $menu[] = ['Data Kelas', 'siakad.kelas', 'siakad.kelas', 'building'];
    } elseif ($u->role === 'admin_akademik') {
        $menu[] = ['Pengaturan Kelas', 'rekap.index', 'rekap.*', 'folder'];
        $menu[] = ['Masa KPRS', 'admin.masa.index', 'admin.masa.*', 'calendar'];
        $menu[] = ['Sinkron Presensi', 'admin.presensi.index', 'admin.presensi.*', 'refresh'];
        $menu[] = ['KPRS Susulan', 'susulan.index', 'susulan.index', 'clock'];
        $menu[] = ['Data Kelas', 'siakad.kelas', 'siakad.kelas', 'building'];
    }
    $menu[] = ['Pesan Masuk', 'pesan.index', 'pesan.*', 'mail'];
@endphp

<div class="min-h-screen md:flex">
    <aside class="relative overflow-hidden bg-gradient-to-b from-brand-950 via-brand-900 to-slate-900 text-slate-200 md:fixed md:inset-y-0 md:flex md:w-72 md:flex-col">
        <div class="pointer-events-none absolute -right-16 -top-16 h-48 w-48 rounded-full bg-violet-500/20 blur-3xl"></div>
        <div class="relative flex items-center gap-3 px-6 py-5">
            <div class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-violet-500 text-white shadow-lg shadow-brand-500/30">@include('partials.icon', ['n' => 'cap', 'c' => 'h-6 w-6'])</div>
            <div>
                <div class="text-base font-extrabold leading-tight text-white">SIKPRS</div>
                <div class="text-[11px] font-medium text-indigo-200/80">Teknik Informatika · UTM</div>
            </div>
        </div>

        <nav class="relative flex gap-1 overflow-x-auto px-4 pb-4 md:flex-1 md:flex-col md:overflow-y-auto md:pb-0">
            @foreach ($menu as [$label, $rute, $cocok, $ikon])
                @php $aktif = request()->routeIs($cocok); @endphp
                <a href="{{ route($rute) }}"
                   class="group flex items-center gap-3 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-semibold transition {{ $aktif ? 'bg-white/15 text-white shadow-inner' : 'text-indigo-100/70 hover:bg-white/10 hover:text-white' }}">
                    @include('partials.icon', ['n' => $ikon, 'c' => 'h-5 w-5 shrink-0 ' . ($aktif ? 'text-white' : 'text-indigo-200/60 group-hover:text-white')])
                    <span class="flex-1">{{ $label }}</span>
                    @if ($rute === 'pesan.index' && $unread > 0)
                        <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-bold text-white">{{ $unread }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="relative m-4 hidden rounded-2xl bg-white/10 p-4 backdrop-blur md:block">
            <div class="flex items-center gap-3">
                <div class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-violet-500 text-sm font-bold text-white">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</div>
                <div class="min-w-0">
                    <div class="truncate text-sm font-bold text-white">{{ $u->name }}</div>
                    <div class="truncate text-[11px] text-indigo-200/80">{{ $u->roleLabel() }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf
                <button class="flex w-full items-center justify-center gap-2 rounded-xl bg-white/10 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white/20">
                    @include('partials.icon', ['n' => 'logout', 'c' => 'h-4 w-4']) Keluar
                </button>
            </form>
        </div>
    </aside>

    <main class="min-w-0 flex-1 md:ml-72">
        <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200/70 bg-white/80 px-5 py-4 backdrop-blur md:px-10">
            <div class="min-w-0">
                <h1 class="truncate text-xl font-extrabold tracking-tight text-slate-900">@yield('title', 'Beranda')</h1>
                @hasSection('subtitle')<p class="truncate text-sm text-slate-500">@yield('subtitle')</p>@endif
            </div>
            <div class="flex items-center gap-2 md:hidden">
                <span class="pill {{ $warna['soft'] }}">{{ $u->roleLabel() }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="grid h-9 w-9 place-items-center rounded-xl bg-slate-900 text-white" title="Keluar">@include('partials.icon', ['n' => 'logout', 'c' => 'h-4 w-4'])</button></form>
            </div>
        </header>

        <div class="mx-auto max-w-6xl space-y-6 px-5 py-7 md:px-10">
            @if (session('success'))
                <div class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3.5 text-sm text-emerald-900">
                    @include('partials.icon', ['n' => 'check', 'c' => 'mt-0.5 h-5 w-5 shrink-0 text-emerald-600'])<span>{{ session('success') }}</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3.5 text-sm text-rose-900">
                    <div class="font-bold">Mohon periksa kembali:</div>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>
</body>
</html>
