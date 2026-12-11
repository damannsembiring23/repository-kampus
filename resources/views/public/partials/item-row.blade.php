<li class="py-5">
    <div class="text-sm text-[#6b7280]">{{ $item->typeLabel() }} · {{ $item->year }}@if ($item->studyProgram) · {{ $item->studyProgram->name }}@endif @if ($item->effectiveAccess() !== 'open')<span class="ml-1 rounded-full bg-[#f3f4f6] px-2 py-0.5 text-xs text-[#4b5563]">{{ $item->effectiveAccess() === 'campus' ? 'sivitas' : ($item->isEmbargoed() ? 'embargo' : 'metadata') }}</span>@endif</div>
    <a href="{{ route('public.item', $item->slug) }}" class="mt-1 block font-display text-xl font-semibold leading-snug text-[#1c2554] hover:text-[#3730a3]">{{ $item->title }}</a>
    <div class="mt-1 text-[#4b5563]">{{ $item->authors->pluck('name')->implode(', ') }}</div>
    <p class="mt-2 line-clamp-2 text-[15px] leading-relaxed text-[#6b7280]">{{ \Illuminate\Support\Str::limit($item->abstract, 260) }}</p>
</li>
