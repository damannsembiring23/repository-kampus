@use('App\Models\Item')
<div>
    <x-page-header title="Statistik repositori" subtitle="Koleksi terbit, unduhan 12 bulan terakhir, dan karya paling banyak diunduh.">
        <x-slot:actions><a href="{{ route('library.export') }}" class="btn-secondary">Ekspor koleksi (Excel)</a></x-slot:actions>
    </x-page-header>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat icon="book" label="Karya terbit" :value="number_format($total)" />
        <x-stat icon="external" label="Total unduhan" :value="number_format($downloads)" />
        <x-stat icon="search" label="Total dilihat" :value="number_format($views)" />
        <x-stat icon="inbox" label="Menunggu verifikasi" :value="$pipeline['submitted'] ?? 0" />
    </div>
    @include('partials.stats-body')
</div>
