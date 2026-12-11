@use('App\Models\Item')
<x-layouts.public :title="$item->title" :description="\Illuminate\Support\Str::limit($item->abstract, 155)">
    <x-slot:head>
        @if ($item->status === 'published')
            <meta name="citation_title" content="{{ $item->title }}">
            @foreach ($item->authors as $a)<meta name="citation_author" content="{{ $a->name }}">@endforeach
            <meta name="citation_publication_date" content="{{ $item->year }}">
            @if ($item->isFinalWork())<meta name="citation_dissertation_institution" content="{{ $campus['name'] }}">@elseif ($item->publisher)<meta name="citation_journal_title" content="{{ $item->publisher }}">@endif
            @if ($item->doi)<meta name="citation_doi" content="{{ $item->doi }}">@endif
            <meta name="citation_language" content="{{ $item->language }}">
            <meta name="citation_keywords" content="{{ implode('; ', $item->keywords) }}">
            @php $main = $item->files->firstWhere('kind', 'fulltext'); @endphp
            @if ($main && $item->effectiveAccess() === 'open')<meta name="citation_pdf_url" content="{{ route('files.download', $main) }}">@endif
        @endif
    </x-slot:head>

    <div class="mx-auto max-w-6xl px-5 py-10">
        <nav class="text-sm text-[#6b7280]" aria-label="Remah roti"><a href="{{ route('public.search') }}" class="hover:text-[#1c2554]">Telusur</a> › <a href="{{ route('public.search', ['jenis' => $item->type]) }}" class="hover:text-[#1c2554]">{{ $item->typeLabel() }}</a> › {{ $item->year }}</nav>

        @if ($item->status === 'withdrawn')
            <div class="mt-6 rounded-2xl border-2 border-[#9ca3af] p-6">
                <h1 class="font-display text-2xl font-semibold text-[#1c2554]">Karya ini telah ditarik</h1>
                <p class="mt-2 text-[#4b5563]">Handle {{ $item->handle }} tetap tercatat, tetapi isi dan berkasnya tidak lagi tersedia.</p>
            </div>
        @else
            <div class="mt-4 grid gap-10 lg:grid-cols-[1fr_20rem]">
                <article>
                    <h1 class="font-display text-3xl font-semibold leading-tight text-[#1c2554] sm:text-4xl">{{ $item->title }}</h1>
                    @if ($item->title_en)<p class="mt-2 text-lg italic text-[#4b5563]">{{ $item->title_en }}</p>@endif
                    <p class="mt-4 text-lg text-[#1f2a37]">{{ $item->authors->pluck('name')->implode(', ') }}</p>
                    @if ($item->advisors->isNotEmpty())<p class="mt-1 text-[#4b5563]">{{ $item->isFinalWork() ? 'Pembimbing' : 'Kontributor' }}: {{ $item->advisors->pluck('name')->implode(', ') }}</p>@endif

                    <h2 class="mt-8 font-display text-xl font-semibold text-[#1c2554]">Abstrak</h2>
                    <p class="mt-2 whitespace-pre-line text-[17px] leading-relaxed text-[#1f2a37]">{{ $item->abstract }}</p>
                    @if ($item->abstract_en)
                        <h2 class="mt-6 font-display text-xl font-semibold text-[#1c2554]">Abstract</h2>
                        <p class="mt-2 whitespace-pre-line text-[17px] italic leading-relaxed text-[#374151]">{{ $item->abstract_en }}</p>
                    @endif
                    <div class="mt-5 flex flex-wrap gap-2">@foreach ($item->keywords as $k)<a href="{{ route('public.search', ['q' => $k]) }}" class="rounded-full bg-[#eef0fb] px-3 py-1 text-sm text-[#3730a3] hover:bg-[#dfe3f8]">{{ $k }}</a>@endforeach</div>

                    <h2 class="mt-10 font-display text-xl font-semibold text-[#1c2554]">Kutip karya ini</h2>
                    <div x-data="{ tab: 'apa' }" class="mt-3 rounded-2xl border border-[#d9dcf2]">
                        <div class="flex gap-1 border-b border-[#d9dcf2] px-3 pt-2" role="tablist">
                            @foreach (['apa' => 'APA', 'ieee' => 'IEEE', 'bib' => 'BibTeX'] as $k => $l)
                                <button type="button" role="tab" @click="tab = '{{ $k }}'" :aria-selected="tab === '{{ $k }}'" :class="tab === '{{ $k }}' ? 'border-[#3730a3] text-[#1c2554]' : 'border-transparent text-[#6b7280]'" class="border-b-2 px-3 py-2 text-sm font-semibold">{{ $l }}</button>
                            @endforeach
                        </div>
                        <div class="p-4 text-[15px] leading-relaxed">
                            <p x-show="tab === 'apa'">{{ $item->apa() }}</p>
                            <p x-show="tab === 'ieee'" x-cloak>{{ $item->ieee() }}</p>
                            <div x-show="tab === 'bib'" x-cloak><pre class="overflow-x-auto whitespace-pre-wrap rounded-lg bg-[#f7f8fe] p-3 font-mono text-xs">{{ $item->bibtex() }}</pre><a href="{{ route('public.bibtex', $item->slug) }}" class="mt-2 inline-block text-sm font-semibold text-[#3730a3] underline">Unduh .bib</a></div>
                        </div>
                    </div>
                </article>

                <aside class="space-y-6">
                    <section class="rounded-2xl border border-[#d9dcf2] p-5">
                        <h2 class="font-display text-lg font-semibold text-[#1c2554]">Berkas</h2>
                        <ul class="mt-3 space-y-3">
                            @foreach ($item->files as $f)
                                @php $allowed = $item->canDownload($user, $f); @endphp
                                <li>
                                    @if ($allowed)
                                        <a href="{{ route('files.download', $f) }}" class="group flex items-start gap-3"><span class="mt-0.5 rounded bg-[#1c2554] px-1.5 py-0.5 text-[10px] font-bold text-white">PDF</span><span><span class="block font-semibold text-[#1c2554] group-hover:underline">{{ $f->label }}</span><span class="text-sm text-[#6b7280]">{{ $f->humanSize() }}</span></span></a>
                                    @else
                                        <div class="flex items-start gap-3 text-[#6b7280]"><span class="mt-0.5 rounded bg-[#d1d5db] px-1.5 py-0.5 text-[10px] font-bold text-white">PDF</span><span><span class="block font-semibold">{{ $f->label }}</span>
                                            <span class="text-sm">
                                                @if ($item->isEmbargoed()) Embargo sampai {{ $item->embargo_until->translatedFormat('j F Y') }}
                                                @elseif ($item->effectiveAccess() === 'campus') <a href="{{ route('login') }}" class="text-[#3730a3] underline">Masuk</a> dengan akun kampus untuk mengunduh
                                                @else Berkas tidak dibuka untuk umum @endif
                                            </span></span></div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                    <section class="rounded-2xl bg-[#f7f8fe] p-5 text-sm">
                        <dl class="space-y-3">
                            <div><dt class="text-[#6b7280]">Jenis</dt><dd class="font-medium">{{ $item->typeLabel() }}</dd></div>
                            @if ($item->studyProgram)<div><dt class="text-[#6b7280]">Program studi</dt><dd class="font-medium">{{ $item->studyProgram->full_name }}</dd></div>@endif
                            @if ($item->publisher)<div><dt class="text-[#6b7280]">Terbitan</dt><dd class="font-medium">{{ $item->publisher }}</dd></div>@endif
                            @if ($item->doi)<div><dt class="text-[#6b7280]">DOI</dt><dd><a href="https://doi.org/{{ $item->doi }}" class="font-mono text-[#3730a3] underline">{{ $item->doi }}</a></dd></div>@endif
                            <div><dt class="text-[#6b7280]">Handle</dt><dd class="font-mono">{{ $item->handle }}</dd></div>
                            <div><dt class="text-[#6b7280]">Akses</dt><dd class="font-medium">{{ $item->accessLabel() }}</dd></div>
                            <div><dt class="text-[#6b7280]">Lisensi</dt><dd class="font-medium">{{ $item->license }}</dd></div>
                            <div class="flex gap-6"><div><dt class="text-[#6b7280]">Dilihat</dt><dd class="font-semibold tabular-nums">{{ number_format($item->views) }}</dd></div><div><dt class="text-[#6b7280]">Diunduh</dt><dd class="font-semibold tabular-nums">{{ number_format($item->downloads) }}</dd></div></div>
                        </dl>
                    </section>
                </aside>
            </div>

            @if ($related->isNotEmpty())
                <section class="mt-14 border-t border-[#d9dcf2] pt-8">
                    <h2 class="font-display text-2xl font-semibold text-[#1c2554]">Karya lain dari program studi yang sama</h2>
                    <ul class="mt-2 divide-y divide-[#e5e7eb]">@foreach ($related as $item)@include('public.partials.item-row')@endforeach</ul>
                </section>
            @endif
        @endif
    </div>
</x-layouts.public>
