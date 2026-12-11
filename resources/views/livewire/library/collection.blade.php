@use('App\Models\Item')
<div>
    <x-page-header title="Koleksi" subtitle="Semua karya di repositori, termasuk draf dan yang ditarik." />
    <div class="card">
        <div class="flex flex-wrap gap-3 border-b border-slate-200 p-4">
            <input wire:model.live.debounce.300ms="search" class="input max-w-xs" placeholder="Cari judul, penulis, kata kunci" aria-label="Cari">
            <select wire:model.live="status" class="input w-auto" aria-label="Status"><option value="">Semua status</option>@foreach (Item::STATUSES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
            <select wire:model.live="type" class="input w-auto" aria-label="Jenis"><option value="">Semua jenis</option>@foreach (Item::TYPES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
            <select wire:model.live="prodi" class="input w-auto" aria-label="Program studi"><option value="">Semua prodi</option>@foreach ($programs as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Karya</th><th>Jenis</th><th>Akses</th><th class="text-right">Unduh</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($rows as $item)
                        <tr wire:key="c-{{ $item->id }}">
                            <td class="max-w-lg"><div class="font-medium leading-snug">{{ $item->title }}</div><div class="text-xs text-slate-500">{{ $item->authors->pluck('name')->implode(', ') }} · {{ $item->year }}@if ($item->handle) · <span class="font-mono">{{ $item->handle }}</span>@endif</div></td>
                            <td class="text-sm">{{ $item->typeLabel() }}</td>
                            <td class="text-sm">{{ $item->accessLabel() }}</td>
                            <td class="text-right tabular-nums">{{ number_format($item->downloads) }}</td>
                            <td><span class="badge {{ $item->statusColor() }}">{{ $item->statusLabel() }}</span></td>
                            <td class="whitespace-nowrap text-right text-sm">
                                @if ($item->status === 'published')
                                    <a href="{{ route('public.item', $item->slug) }}" class="text-indigo-700 hover:underline">Lihat</a> ·
                                    <button type="button" wire:click="$set('withdrawId', {{ $item->id }})" class="text-rose-700 hover:underline">Tarik</button>
                                @elseif ($item->status === 'withdrawn')
                                    <button type="button" wire:click="republish({{ $item->id }})" class="text-indigo-700 hover:underline">Terbitkan lagi</button>
                                @elseif ($item->status === 'submitted')
                                    <a href="{{ route('library.review', $item) }}" wire:navigate class="text-indigo-700 hover:underline">Periksa</a>
                                @endif
                                @if ($item->status !== 'withdrawn') · <a href="{{ route('submissions.edit', $item) }}" wire:navigate class="text-indigo-700 hover:underline">Ubah</a>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-500">Tidak ada karya yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4">{{ $rows->links() }}</div>
    </div>

    <x-modal :show="(bool) $withdrawing" title="Tarik karya dari publik" close="$set('withdrawId', null)">
        @if ($withdrawing)
            <form wire:submit="withdraw" class="space-y-4">
                <p class="text-sm">“{{ $withdrawing->title }}” tidak akan tampil di pencarian dan halamannya menampilkan keterangan ditarik. Handle tetap tercatat.</p>
                <div><label class="label" for="wn">Alasan</label><textarea id="wn" wire:model="withdrawNote" rows="3" class="input" placeholder="Mis. permintaan penulis karena sedang diajukan paten"></textarea></div>
                <div class="flex justify-end gap-2"><button type="button" wire:click="$set('withdrawId', null)" class="btn-secondary">Batal</button><button type="submit" class="btn-primary">Tarik</button></div>
            </form>
        @endif
    </x-modal>
</div>
