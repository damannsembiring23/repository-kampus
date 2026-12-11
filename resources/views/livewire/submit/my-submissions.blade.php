<div>
    <x-page-header title="Unggahan saya" subtitle="Karya yang Anda unggah, dari draf sampai terbit.">
        <x-slot:actions><a href="{{ route('submissions.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Unggah karya</a></x-slot:actions>
    </x-page-header>

    <div class="space-y-4">
        @forelse ($items as $item)
            <div class="card card-body" wire:key="i-{{ $item->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2"><span class="badge {{ $item->statusColor() }}">{{ $item->statusLabel() }}</span><span class="text-sm text-slate-500">{{ $item->typeLabel() }} · {{ $item->year }}</span></div>
                        <h2 class="mt-2 font-semibold leading-snug">{{ $item->title }}</h2>
                        <div class="text-sm text-slate-500">{{ $item->authors->pluck('name')->implode(', ') }}</div>
                        @if ($item->verification_note && in_array($item->status, ['revision', 'rejected']))<p class="mt-2 rounded-lg bg-rose-50 p-3 text-sm text-rose-900">{{ $item->verification_note }}</p>@endif
                        @if ($item->status === 'published')
                            <div class="mt-2 text-sm text-slate-600">Handle <span class="font-mono">{{ $item->handle }}</span> · {{ number_format($item->views) }} dilihat · {{ number_format($item->downloads) }} diunduh</div>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if ($item->status === 'published')
                            <a href="{{ route('public.item', $item->slug) }}" class="btn-secondary btn-sm">Lihat halaman</a>
                            @if ($item->receipt_code)<a href="{{ route('items.receipt', $item) }}" target="_blank" class="btn-primary btn-sm">Bukti unggah (PDF)</a>@endif
                        @elseif (in_array($item->status, ['draft', 'revision']))
                            <a href="{{ route('submissions.edit', $item) }}" wire:navigate class="btn-primary btn-sm">{{ $item->status === 'revision' ? 'Perbaiki' : 'Lanjutkan' }}</a>
                            @if ($item->status === 'draft')<button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Hapus draf ini?" class="btn-secondary btn-sm">Hapus</button>@endif
                        @else
                            <a href="{{ route('submissions.edit', $item) }}" wire:navigate class="btn-secondary btn-sm">Lihat</a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card card-body text-center text-sm text-slate-500">Belum ada unggahan. Mahasiswa tingkat akhir wajib mengunggah skripsi sebagai syarat bebas pustaka.</div>
        @endforelse
    </div>
</div>
