<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SIKPRS Teknik Informatika</title>
    @include('partials.head')
</head>
<body class="font-sans text-slate-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Sisi kiri --}}
    <div class="relative hidden overflow-hidden bg-gradient-to-br from-brand-950 via-brand-900 to-violet-900 p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="absolute -left-24 top-1/3 h-72 w-72 rounded-full bg-brand-500/30 blur-3xl"></div>
        <div class="absolute -right-20 bottom-10 h-80 w-80 rounded-full bg-violet-500/30 blur-3xl"></div>
        <div class="relative flex items-center gap-3">
            <div class="grid h-12 w-12 place-items-center rounded-2xl bg-white/15 backdrop-blur">@include('partials.icon', ['n' => 'cap', 'c' => 'h-7 w-7'])</div>
            <div><div class="text-lg font-extrabold leading-tight">SIKPRS</div><div class="text-xs text-indigo-200">Teknik Informatika · Universitas Trunojoyo Madura</div></div>
        </div>
        <div class="relative">
            <h1 class="text-4xl font-extrabold leading-tight">Perubahan rencana studi,<br>lebih tertata dan transparan.</h1>
            <p class="mt-4 max-w-md text-base leading-relaxed text-indigo-100/90">Ajukan KPRS, pantau perwalian, pengaduan kelas, hingga validasi Dosen Wali dalam satu tempat.</p>
            <ul class="mt-8 space-y-3 text-sm text-indigo-50">
                @foreach (['Konsultasi perwalian langsung dengan Dosen Wali', 'Pengaduan kelas penuh & jadwal bentrok terkelola rapi', 'Pantau status KPRS sampai tervalidasi'] as $t)
                    <li class="flex items-center gap-3"><span class="grid h-6 w-6 place-items-center rounded-full bg-white/15">@include('partials.icon', ['n' => 'check', 'c' => 'h-4 w-4'])</span>{{ $t }}</li>
                @endforeach
            </ul>
        </div>
        <div class="relative text-xs text-indigo-200/80">Konsep dan Perancangan Sistem · Kelompok 5</div>
    </div>

    {{-- Form --}}
    <div class="flex items-center justify-center bg-slate-50 px-5 py-10">
        <div class="w-full max-w-md">
            <div class="mb-6 flex items-center gap-3 lg:hidden">
                <div class="grid h-11 w-11 place-items-center rounded-2xl bg-gradient-to-br from-brand-500 to-violet-500 text-white">@include('partials.icon', ['n' => 'cap', 'c' => 'h-6 w-6'])</div>
                <div class="text-lg font-extrabold text-slate-900">SIKPRS</div>
            </div>
            <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Selamat datang</h2>
            <p class="mt-1 text-sm text-slate-500">Masuk untuk melanjutkan ke akun Anda.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input" placeholder="nama@kprs.test">
                    @error('email')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password">Kata sandi</label>
                    <input id="password" name="password" type="password" required class="input" placeholder="••••••••">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600"> Ingat saya</label>
                <button class="btn-primary w-full py-3">Masuk</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
