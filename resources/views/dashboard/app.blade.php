@isset($app['mine'])
    <div class="card">
        <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Unggahan saya</span><a href="{{ route('submissions.create') }}" wire:navigate class="text-sm text-indigo-700 hover:underline">Unggah karya</a></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($app['mine'] as $i)
                <li><a href="{{ $i->status === 'published' ? route('public.item', $i->slug) : route('submissions.edit', $i) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span class="min-w-0 truncate">{{ $i->title }}</span><span class="badge {{ $i->statusColor() }}">{{ $i->statusLabel() }}</span></a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Belum ada unggahan. Unggah skripsi Anda setelah lulus sidang untuk syarat bebas pustaka.</li>
            @endforelse
        </ul>
    </div>
@endisset
@isset($app['stats'])
    @push('dashboard-stats')
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat icon="book" label="Karya terbit" :value="number_format($app['stats']['published'])" />
        <x-stat icon="plus" label="Terbit bulan ini" :value="$app['stats']['month']" />
        <x-stat icon="external" label="Total unduhan" :value="number_format($app['stats']['downloads'])" />
        <x-stat icon="clock" label="Sedang diembargo" :value="$app['stats']['embargo']" />
    </div>
    @endpush
    <div class="card">
        <div class="flex items-baseline justify-between border-b border-slate-200 px-5 py-3"><span class="font-semibold">Menunggu verifikasi</span><a href="{{ route('library.queue') }}" wire:navigate class="text-sm text-indigo-700 hover:underline">Semua</a></div>
        <ul class="divide-y divide-slate-100">
            @forelse ($app['queue'] as $i)
                <li><a href="{{ route('library.review', $i) }}" wire:navigate class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-slate-50"><span class="min-w-0"><span class="block truncate font-medium">{{ $i->title }}</span><span class="text-sm text-slate-500">{{ $i->authors->pluck('name')->implode(', ') }} · {{ $i->typeLabel() }}</span></span><span class="shrink-0 text-sm text-slate-500">{{ $i->submitted_at->diffForHumans() }}</span></a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Antrean kosong.</li>
            @endforelse
        </ul>
    </div>
@endisset
