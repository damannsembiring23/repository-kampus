@php $count = \App\Models\Item::published()->count(); @endphp
<div class="self-center rounded-2xl bg-white p-6 text-[#1f2a37] shadow-2xl shadow-black/30 sm:p-8">
    <form action="{{ route('public.search') }}" method="get">
        <label for="hq" class="font-display text-xl font-semibold text-[#1c2554]">Cari di {{ number_format($count) }} karya</label>
        <div class="mt-4 flex gap-2">
            <input id="hq" name="q" type="search" placeholder="Judul, penulis, kata kunci" class="min-w-0 flex-1 rounded-full border border-[#c7cbe8] px-4 py-2.5 focus:border-[#3730a3] focus:outline-none focus:ring-4 focus:ring-[#3730a3]/15">
            <button class="rounded-full bg-[#1c2554] px-5 py-2.5 font-semibold text-white hover:bg-[#3730a3]">Cari</button>
        </div>
    </form>
    <div class="mt-5 flex flex-wrap gap-2 text-sm">
        @foreach (\App\Models\Item::published()->selectRaw('type, count(*) as n')->groupBy('type')->orderByDesc('n')->pluck('n', 'type') as $type => $n)
            <a href="{{ route('public.search', ['jenis' => $type]) }}" class="rounded-full bg-[#eef0fb] px-3 py-1 text-[#3730a3] hover:bg-[#dfe3f8]">{{ \App\Models\Item::TYPES[$type] ?? $type }} <span class="tabular-nums text-[#6b7280]">{{ $n }}</span></a>
        @endforeach
    </div>
</div>
