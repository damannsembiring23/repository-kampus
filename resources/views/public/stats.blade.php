<x-layouts.public title="Statistik repositori" description="Jumlah koleksi, unduhan, dan karya paling banyak diunduh di repositori kampus.">
    <section class="bg-[#1c2554] text-white">
        <div class="mx-auto max-w-6xl px-5 py-14">
            <h1 class="font-display text-4xl font-semibold tracking-tight sm:text-5xl">Statistik repositori</h1>
            <dl class="mt-8 grid gap-6 sm:grid-cols-3">
                <div><dt class="text-[#cfd4f2]">Karya terbit</dt><dd class="font-display text-5xl font-semibold tabular-nums">{{ number_format($total) }}</dd></div>
                <div><dt class="text-[#cfd4f2]">Berkas terbuka</dt><dd class="font-display text-5xl font-semibold tabular-nums">{{ number_format($open) }}</dd></div>
                <div><dt class="text-[#cfd4f2]">Total unduhan</dt><dd class="font-display text-5xl font-semibold tabular-nums">{{ number_format($downloads) }}</dd></div>
            </dl>
        </div>
    </section>
    <div class="mx-auto max-w-6xl px-5 py-12">@include('partials.stats-body')</div>
</x-layouts.public>
