<div>
    <x-page-header title="Verifikasi unggahan" :subtitle="'Periksa metadata, berkas, dan hasil cek kemiripan (maks. '.config('kampus.max_similarity').'%) sebelum menerbitkan.'" />
    <div class="card mb-6">
        <div class="border-b border-slate-200 px-5 py-3 font-semibold">Menunggu verifikasi ({{ $items->count() }})</div>
        <ul class="divide-y divide-slate-100">
            @forelse ($items as $item)
                <li><a href="{{ route('library.review', $item) }}" wire:navigate class="grid gap-2 px-5 py-4 hover:bg-slate-50 sm:grid-cols-[1fr_auto] sm:items-center">
                    <span class="min-w-0">
                        <span class="text-sm text-slate-500">{{ $item->typeLabel() }} · {{ $item->studyProgram?->name ?? 'Umum' }} · {{ $item->year }}</span>
                        <span class="block font-medium leading-snug">{{ $item->title }}</span>
                        <span class="block text-sm text-slate-500">{{ $item->authors->pluck('name')->implode(', ') }}</span>
                    </span>
                    <span class="text-sm {{ $item->submitted_at->lt(now()->subWeekdays(3)) ? 'font-semibold text-rose-600' : 'text-slate-500' }}">diajukan {{ $item->submitted_at->diffForHumans() }}</span>
                </a></li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">Antrean kosong.</li>
            @endforelse
        </ul>
    </div>
    @if ($revision->isNotEmpty())
        <div class="card">
            <div class="border-b border-slate-200 px-5 py-3 font-semibold">Sedang diperbaiki pengunggah</div>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($revision as $item)
                    <li class="px-5 py-3"><span class="font-medium">{{ $item->title }}</span> <span class="text-slate-500">· {{ $item->authors->pluck('name')->implode(', ') }} · {{ $item->verification_note }}</span></li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
