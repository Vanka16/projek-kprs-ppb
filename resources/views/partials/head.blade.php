<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
{{-- Tailwind CSS (Play CDN) agar langsung jalan tanpa build. Untuk produksi, pindahkan ke Vite. --}}
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: { extend: {
            fontFamily: { sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
            colors: { brand: { 50: '#eef2ff', 100: '#e0e7ff', 500: '#6366f1', 600: '#4f46e5', 700: '#4338ca', 900: '#312e81', 950: '#1e1b4b' } },
            boxShadow: { soft: '0 1px 2px rgba(15,23,42,.04), 0 8px 24px -12px rgba(15,23,42,.12)' }
        } }
    }
</script>
<style type="text/tailwindcss">
    @layer components {
        .card { @apply rounded-2xl border border-slate-200/70 bg-white p-5 shadow-soft; }
        .card-title { @apply text-base font-bold text-slate-900; }
        .label { @apply mb-1.5 block text-xs font-semibold text-slate-500; }
        .input { @apply block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-100; }
        .btn { @apply inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-4 disabled:cursor-not-allowed disabled:opacity-50; }
        .btn-primary { @apply btn bg-gradient-to-r from-brand-600 to-violet-600 text-white shadow-md shadow-brand-600/20 hover:from-brand-700 hover:to-violet-700 focus:ring-brand-100; }
        .btn-green { @apply btn bg-emerald-600 text-white shadow-md shadow-emerald-600/20 hover:bg-emerald-700 focus:ring-emerald-100; }
        .btn-red { @apply btn bg-rose-600 text-white shadow-md shadow-rose-600/20 hover:bg-rose-700 focus:ring-rose-100; }
        .btn-ghost { @apply btn border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus:ring-slate-100; }
        .th { @apply bg-slate-50/80 px-4 py-3 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500 first:rounded-l-xl last:rounded-r-xl; }
        .td { @apply px-4 py-3.5 align-top text-sm text-slate-700; }
        .pill { @apply inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-semibold; }
    }
</style>
