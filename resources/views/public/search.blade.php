@use('App\Models\Item')
<x-layouts.public title="Telusur koleksi" description="Telusuri skripsi, tesis, artikel, dan laporan penelitian di repositori kampus.">
    <section class="border-b border-[#d9dcf2] bg-[#f7f8fe]">
        <div class="mx-auto max-w-6xl px-5 py-10">
            <form action="{{ route('public.search') }}" method="get" class="flex flex-col gap-3 sm:flex-row">
                <label for="q" class="sr-only">Kata pencarian</label>
                <input id="q" name="q" value="{{ $q }}" type="search" placeholder="Judul, penulis, atau kata kunci" class="min-w-0 flex-1 rounded-full border border-[#c7cbe8] bg-white px-5 py-3 text-lg focus:border-[#3730a3] focus:outline-none focus:ring-4 focus:ring-[#3730a3]/15">
                @foreach (['jenis' => $type, 'tahun' => $year, 'prodi' => $prodi, 'urut' => $sort !== 'terbaru' ? $sort : null] as $k => $v)@if ($v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <button class="rounded-full bg-[#1c2554] px-7 py-3 font-semibold text-white hover:bg-[#3730a3]">Cari</button>
            </form>
        </div>
    </section>
    <div class="mx-auto grid max-w-6xl gap-10 px-5 py-10 lg:grid-cols-[15rem_1fr]">
        <form action="{{ route('public.search') }}" method="get" class="space-y-6 text-sm">
            <input type="hidden" name="q" value="{{ $q }}">
            <div>
                <label for="jenis" class="font-semibold text-[#1c2554]">Jenis</label>
                <select id="jenis" name="jenis" class="mt-2 w-full rounded-lg border-[#c7cbe8]"><option value="">Semua jenis</option>@foreach (Item::TYPES as $v => $l)<option value="{{ $v }}" @selected($type === $v)>{{ $l }}</option>@endforeach</select>
            </div>
            <div>
                <label for="tahun" class="font-semibold text-[#1c2554]">Tahun</label>
                <select id="tahun" name="tahun" class="mt-2 w-full rounded-lg border-[#c7cbe8]"><option value="">Semua tahun</option>@foreach ($years as $y)<option @selected($year === $y)>{{ $y }}</option>@endforeach</select>
            </div>
            <div>
                <label for="prodi" class="font-semibold text-[#1c2554]">Program studi</label>
                <select id="prodi" name="prodi" class="mt-2 w-full rounded-lg border-[#c7cbe8]"><option value="">Semua prodi</option>@foreach ($programs as $p)<option value="{{ $p->id }}" @selected($prodi === $p->id)>{{ $p->name }}</option>@endforeach</select>
            </div>
            <div>
                <label for="urut" class="font-semibold text-[#1c2554]">Urutkan</label>
                <select id="urut" name="urut" class="mt-2 w-full rounded-lg border-[#c7cbe8]"><option value="terbaru">Terbaru terbit</option><option value="tahun" @selected($sort === 'tahun')>Tahun karya</option><option value="unduhan" @selected($sort === 'unduhan')>Paling banyak diunduh</option></select>
            </div>
            <label class="flex items-center gap-2"><input type="checkbox" name="terbuka" value="1" @checked(request()->boolean('terbuka')) class="rounded"> Hanya berkas terbuka</label>
            <button class="w-full rounded-full border-2 border-[#1c2554] px-4 py-2 font-semibold text-[#1c2554] hover:bg-[#1c2554] hover:text-white">Terapkan</button>
        </form>
        <div>
            <p class="text-[#4b5563]">{{ number_format($items->total()) }} karya{{ $q !== '' ? ' untuk “'.$q.'”' : '' }}</p>
            <ul class="mt-2 divide-y divide-[#e5e7eb]">
                @forelse ($items as $item)
                    @include('public.partials.item-row')
                @empty
                    <li class="py-10 text-lg text-[#4b5563]">Tidak ada karya yang cocok. Coba kata lain atau hapus saringan.</li>
                @endforelse
            </ul>
            <div class="mt-6">{{ $items->links() }}</div>
        </div>
    </div>
</x-layouts.public>
