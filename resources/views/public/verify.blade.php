<x-layouts.public title="Verifikasi bukti unggah" description="Periksa keaslian bukti unggah karya ilmiah ke repositori kampus.">
    <section class="bg-[#1c2554] text-white">
        <div class="mx-auto max-w-3xl px-5 py-14">
            <h1 class="font-display text-4xl font-semibold tracking-tight sm:text-5xl">Verifikasi bukti unggah</h1>
            <p class="mt-3 text-lg text-[#cfd4f2]">Bagian akademik dan perpustakaan dapat memeriksa bukti unggah tugas akhir dengan QR atau kode 10 karakter.</p>
            <form action="{{ route('public.verify') }}" method="get" class="mt-8 flex flex-col gap-3 sm:flex-row">
                <label for="kode" class="sr-only">Kode verifikasi</label>
                <input id="kode" name="kode" value="{{ $code }}" required maxlength="16" placeholder="Mis. 7KQ2M9XA4B" class="min-w-0 flex-1 rounded-full border-0 bg-white px-5 py-3 font-mono uppercase text-[#1f2a37] focus:ring-4 focus:ring-[#f2b63d]">
                <button type="submit" class="rounded-full bg-[#f2b63d] px-6 py-3 font-semibold text-[#1c2554] hover:bg-[#ffd27a]">Periksa</button>
            </form>
        </div>
    </section>
    <div class="mx-auto max-w-3xl px-5 py-12">
        @if ($found)
            <div class="rounded-2xl border-2 border-emerald-600 p-7">
                <div class="flex items-center gap-3 text-emerald-700"><span class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100"><x-icon name="check" class="h-6 w-6" /></span><span class="font-display text-2xl font-semibold">Bukti unggah asli</span></div>
                <dl class="mt-6 grid gap-x-8 gap-y-4 sm:grid-cols-2">
                    <div><dt class="text-sm text-[#6b7280]">Penulis</dt><dd class="font-semibold text-[#1c2554]">{{ $found->authors->pluck('name')->implode(', ') }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">Handle</dt><dd class="font-mono font-semibold text-[#1c2554]">{{ $found->handle }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-sm text-[#6b7280]">Judul</dt><dd class="font-medium">{{ $found->title }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">Jenis</dt><dd class="font-medium">{{ $found->typeLabel() }} · {{ $found->studyProgram?->name }}</dd></div>
                    <div><dt class="text-sm text-[#6b7280]">Diverifikasi</dt><dd class="font-medium">{{ $found->published_at?->translatedFormat('j F Y') }}</dd></div>
                </dl>
                <p class="mt-6 text-sm">Status saat ini: <span class="font-semibold">{{ $found->statusLabel() }}</span>@if ($found->status === 'published') · <a href="{{ route('public.item', $found->slug) }}" class="text-[#3730a3] underline">lihat karya</a>@endif</p>
            </div>
        @elseif ($code !== '')
            <div class="rounded-2xl border-2 border-rose-500 p-7"><div class="font-display text-2xl font-semibold text-rose-700">Kode tidak ditemukan</div><p class="mt-2 text-[#4b5563]">Periksa kembali penulisan kode.</p></div>
        @endif
    </div>
</x-layouts.public>
