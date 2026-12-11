<div>
    <x-page-header :title="$i->typeLabel().' · '.$i->year" :subtitle="'Diunggah '.$i->submitter->name.($i->submitted_at ? ', diajukan '.$i->submitted_at->translatedFormat('j F Y H:i') : '')">
        <x-slot:actions>
            <a href="{{ route('submissions.edit', $i) }}" wire:navigate class="btn-secondary">Ubah metadata</a>
        </x-slot:actions>
    </x-page-header>

    @if ($duplicates->isNotEmpty())
        <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">Judul yang sama sudah terbit: @foreach ($duplicates as $d)<a href="{{ route('public.item', $d->slug) }}" class="underline">{{ $d->handle }}</a> @endforeach</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card card-body space-y-4 lg:col-span-2">
            <div class="flex flex-wrap items-center gap-2"><span class="badge {{ $i->statusColor() }}">{{ $i->statusLabel() }}</span><span class="badge bg-slate-100 text-slate-700">{{ $i->accessLabel() }}</span><span class="badge bg-slate-100 text-slate-700">{{ $i->license }}</span></div>
            <h2 class="text-xl font-semibold leading-snug">{{ $i->title }}</h2>
            @if ($i->title_en)<p class="italic text-slate-600">{{ $i->title_en }}</p>@endif
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Penulis</dt><dd>@foreach ($i->authors as $a){{ $a->name }}@if ($a->identity_number) <span class="font-mono text-xs text-slate-500">{{ $a->identity_number }}</span>@endif<br>@endforeach</dd></div>
                <div><dt class="text-slate-500">{{ $i->isFinalWork() ? 'Pembimbing' : 'Kontributor' }}</dt><dd>@forelse ($i->advisors as $a){{ $a->name }}<br>@empty — @endforelse</dd></div>
                <div><dt class="text-slate-500">Program studi</dt><dd>{{ $i->studyProgram?->full_name ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Halaman · bahasa</dt><dd>{{ $i->pages ?? '—' }} · {{ $i->language === 'en' ? 'Inggris' : 'Indonesia' }}</dd></div>
                @if ($i->publisher)<div class="sm:col-span-2"><dt class="text-slate-500">Terbitan</dt><dd>{{ $i->publisher }}@if ($i->doi) · DOI {{ $i->doi }}@endif</dd></div>@endif
            </dl>
            <div><div class="text-sm font-medium text-slate-500">Abstrak</div><p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $i->abstract }}</p></div>
            <div class="flex flex-wrap gap-2">@foreach ($i->keywords as $k)<span class="badge bg-indigo-50 text-indigo-800">{{ $k }}</span>@endforeach</div>
            <div>
                <div class="text-sm font-medium text-slate-500">Berkas</div>
                <ul class="mt-2 space-y-1 text-sm">@foreach ($i->files as $f)<li><a href="{{ route('files.download', $f) }}" target="_blank" class="text-indigo-700 hover:underline">{{ $f->label }} — {{ $f->name }}</a> <span class="text-slate-500">({{ $f->humanSize() }})</span></li>@endforeach</ul>
            </div>
        </div>

        <aside class="card card-body space-y-4 self-start">
            <h3 class="font-semibold">Pemeriksaan</h3>
            <div class="space-y-2 text-sm">
                @foreach ($checklist as $key => $label)
                    <label class="flex items-start gap-2"><input type="checkbox" wire:model="checks.{{ $key }}" class="mt-0.5 rounded border-slate-300"> {{ $label }}</label>
                @endforeach
            </div>
            <div><label class="label" for="sim">Tingkat kemiripan (%)</label><input id="sim" type="number" step="0.01" min="0" max="100" wire:model="similarity" class="input" placeholder="Hasil cek plagiarisme">@error('similarity')<p class="error">{{ $message }}</p>@enderror<p class="mt-1 text-xs text-slate-500">Batas {{ config('kampus.max_similarity') }}%.</p></div>
            <div><label class="label" for="nt">Catatan untuk pengunggah</label><textarea id="nt" wire:model="note" rows="3" class="input" placeholder="Wajib bila minta perbaikan atau menolak"></textarea></div>
            @if ($i->status === 'submitted')
                <div class="grid gap-2">
                    <button type="button" wire:click="decide('approve')" class="btn-primary justify-center">Terbitkan</button>
                    <button type="button" wire:click="decide('revise')" class="btn-secondary justify-center">Minta perbaikan</button>
                    <button type="button" wire:click="decide('reject')" wire:confirm="Tolak karya ini?" class="btn-secondary justify-center text-rose-700">Tolak</button>
                </div>
            @endif
        </aside>
    </div>
</div>
