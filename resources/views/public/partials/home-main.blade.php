@php $latest = \App\Models\Item::published()->with('authors', 'studyProgram')->latest('published_at')->take(6)->get(); @endphp
<section class="mx-auto max-w-6xl px-5 py-16">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h2 class="font-display text-3xl font-semibold tracking-tight text-[#1c2554] sm:text-4xl">Baru terbit</h2>
        <a href="{{ route('public.search') }}" class="font-semibold text-[#3730a3] underline decoration-[#f2b63d] decoration-2 underline-offset-4">Semua koleksi</a>
    </div>
    <ul class="mt-6 grid gap-x-12 divide-y divide-[#e5e7eb] md:grid-cols-2 md:divide-y-0">
        @foreach ($latest as $item)
            @include('public.partials.item-row')
        @endforeach
    </ul>
</section>
<section class="border-t border-[#d9dcf2]">
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-16 md:grid-cols-3">
        <div><h3 class="font-display text-xl font-semibold text-[#1c2554]">Untuk mahasiswa</h3><p class="mt-2 leading-relaxed text-[#4b5563]">Unggah skripsi setelah lulus sidang. Setelah pustakawan memverifikasi, unduh surat keterangan unggah ber-QR untuk syarat bebas pustaka.</p></div>
        <div><h3 class="font-display text-xl font-semibold text-[#1c2554]">Untuk dosen</h3><p class="mt-2 leading-relaxed text-[#4b5563]">Arsipkan artikel jurnal, prosiding, dan laporan penelitian agar mudah ditemukan dan dikutip, lengkap dengan DOI.</p></div>
        <div><h3 class="font-display text-xl font-semibold text-[#1c2554]">Akses berkas</h3><p class="mt-2 leading-relaxed text-[#4b5563]">Penulis memilih: terbuka untuk umum, khusus sivitas, embargo hingga dua tahun, atau hanya metadata.</p></div>
    </div>
</section>
