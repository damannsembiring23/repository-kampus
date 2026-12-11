@use('App\Models\Item')
<div>
    <x-page-header :title="$current ? 'Ubah karya' : 'Unggah karya ilmiah'" :subtitle="$current ? $current->statusLabel().($current->handle ? ' · handle '.$current->handle : '') : 'Simpan sebagai draf, lengkapi berkas, lalu ajukan untuk diverifikasi pustakawan.'">
        <x-slot:actions><a href="{{ route('submissions.mine') }}" wire:navigate class="btn-secondary">Kembali</a></x-slot:actions>
    </x-page-header>

    @if ($current?->verification_note && in_array($current->status, ['revision', 'rejected']))
        <div class="mb-6 rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900"><span class="font-semibold">Catatan pustakawan:</span> {{ $current->verification_note }}</div>
    @endif

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-3">
        <fieldset class="space-y-6 lg:col-span-2" @disabled(! $editable)>
            <section class="card card-body grid gap-4 sm:grid-cols-4">
                <div class="sm:col-span-2">
                    <label class="label" for="ty">Jenis karya</label>
                    <select id="ty" wire:model.live="form.type" class="input">@foreach (Item::TYPES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                </div>
                <div><label class="label" for="yr">Tahun</label><input id="yr" type="number" wire:model="form.year" class="input">@error('form.year')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="lg">Bahasa</label><select id="lg" wire:model="form.language" class="input"><option value="id">Indonesia</option><option value="en">Inggris</option></select></div>
                <div class="sm:col-span-4"><label class="label" for="tt">Judul</label><textarea id="tt" wire:model="form.title" rows="2" class="input"></textarea>@error('form.title')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-4"><label class="label" for="te">Judul bahasa Inggris (opsional)</label><input id="te" wire:model="form.title_en" class="input"></div>
                <div class="sm:col-span-4"><label class="label" for="ab">Abstrak</label><textarea id="ab" wire:model="form.abstract" rows="8" class="input"></textarea><p class="mt-1 text-xs text-slate-500">Minimal 200 karakter: tujuan, metode, hasil, kesimpulan.</p>@error('form.abstract')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-4"><label class="label" for="ae">Abstract (English, opsional)</label><textarea id="ae" wire:model="form.abstract_en" rows="4" class="input"></textarea></div>
                <div class="sm:col-span-4"><label class="label" for="kw">Kata kunci (pisahkan dengan koma)</label><input id="kw" wire:model="form.keywords" class="input" placeholder="sistem informasi, laravel, usability">@error('form.keywords')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2">
                    <label class="label" for="sp">Program studi</label>
                    <select id="sp" wire:model="form.study_program_id" class="input"><option value="">—</option>@foreach ($programs as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
                </div>
                <div><label class="label" for="pg">Jumlah halaman</label><input id="pg" type="number" wire:model="form.pages" class="input">@error('form.pages')<p class="error">{{ $message }}</p>@enderror</div>
                @unless ($finalWork)
                    <div class="sm:col-span-3"><label class="label" for="pb">Jurnal / penerbit / forum</label><input id="pb" wire:model="form.publisher" class="input" placeholder="Mis. Jurnal Sistem Informasi Nusantara, Vol. 8 No. 2"></div>
                    <div class="sm:col-span-4"><label class="label" for="doi">DOI (opsional)</label><input id="doi" wire:model="form.doi" class="input font-mono" placeholder="10.12345/jsin.v8i2.1234">@error('form.doi')<p class="error">{{ $message }}</p>@enderror</div>
                @endunless
            </section>

            @foreach (['authors' => ['Penulis', 'NIM / NIDN'], 'advisors' => [$finalWork ? 'Pembimbing' : 'Kontributor (opsional)', 'NIDN']] as $list => [$heading, $idLabel])
                <section class="card card-body">
                    <div class="flex items-center justify-between"><h2 class="font-semibold">{{ $heading }}</h2><button type="button" wire:click="addPerson('{{ $list }}')" class="text-sm text-indigo-700 hover:underline">+ Tambah</button></div>
                    <div class="mt-3 space-y-2">
                        @foreach ($$list as $i => $p)
                            <div class="flex gap-2" wire:key="{{ $list }}-{{ $i }}">
                                <span class="w-6 pt-2 text-right text-sm text-slate-400">{{ $i + 1 }}</span>
                                <input wire:model="{{ $list }}.{{ $i }}.name" class="input flex-1" placeholder="Nama lengkap dengan gelar bila ada" aria-label="Nama {{ strtolower($heading) }} {{ $i + 1 }}">
                                <input wire:model="{{ $list }}.{{ $i }}.identity_number" class="input w-40" placeholder="{{ $idLabel }}" aria-label="{{ $idLabel }} {{ $i + 1 }}">
                                <button type="button" wire:click="removePerson('{{ $list }}', {{ $i }})" class="px-2 text-slate-400 hover:text-rose-600" aria-label="Hapus">&times;</button>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </fieldset>

        <aside class="space-y-6">
            <section class="card card-body space-y-4">
                <h2 class="font-semibold">Berkas</h2>
                @if ($current)
                    <ul class="space-y-2 text-sm">
                        @forelse ($current->files as $f)
                            <li class="flex items-start justify-between gap-2 rounded-lg bg-slate-50 px-3 py-2">
                                <span class="min-w-0"><span class="block font-medium">{{ $f->label }}</span><a href="{{ route('files.download', $f) }}" class="block truncate text-indigo-700 hover:underline">{{ $f->name }}</a><span class="text-xs text-slate-500">{{ $f->humanSize() }}</span></span>
                                @if ($editable)<button type="button" wire:click="removeFile({{ $f->id }})" wire:confirm="Hapus berkas ini?" class="text-slate-400 hover:text-rose-600" aria-label="Hapus berkas">&times;</button>@endif
                            </li>
                        @empty
                            <li class="text-slate-500">Belum ada berkas.</li>
                        @endforelse
                    </ul>
                @endif
                @if ($editable)
                    <div><label class="label" for="fu">Naskah lengkap (PDF, maks. 10 MB)</label><input id="fu" type="file" wire:model="fulltext" accept="application/pdf" class="block w-full text-sm">@error('fulltext')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="fa">Abstrak & halaman depan (PDF){{ $finalWork ? '' : ', opsional' }}</label><input id="fa" type="file" wire:model="abstractFile" accept="application/pdf" class="block w-full text-sm"><p class="mt-1 text-xs text-slate-500">Sampul, lembar pengesahan, abstrak. Selalu terbuka untuk umum.</p>@error('abstractFile')<p class="error">{{ $message }}</p>@enderror</div>
                    <div><label class="label" for="fl">Lampiran (opsional)</label><input id="fl" type="file" wire:model="attachments" multiple class="block w-full text-sm">@error('attachments.*')<p class="error">{{ $message }}</p>@enderror</div>
                @endif
            </section>

            <section class="card card-body space-y-4">
                <h2 class="font-semibold">Akses & lisensi</h2>
                <fieldset class="space-y-2 text-sm" @disabled(! $editable)>
                    @foreach (Item::ACCESS as $v => $l)
                        <label class="flex items-start gap-2"><input type="radio" wire:model.live="form.access" value="{{ $v }}" class="mt-0.5"> {{ $l }}</label>
                    @endforeach
                </fieldset>
                @if ($form['access'] === 'embargo')
                    <div><label class="label" for="em">Embargo sampai</label><input id="em" type="date" wire:model="form.embargo_until" min="{{ now()->addDay()->toDateString() }}" max="{{ now()->addYears(config('kampus.max_embargo_years'))->toDateString() }}" class="input" @disabled(! $editable)><p class="mt-1 text-xs text-slate-500">Mis. karena sedang diajukan ke jurnal atau paten. Setelah tanggal ini berkas otomatis terbuka.</p></div>
                @endif
                <div><label class="label" for="lc">Lisensi</label><select id="lc" wire:model="form.license" class="input" @disabled(! $editable)>@foreach (Item::LICENSES as $l)<option>{{ $l }}</option>@endforeach</select></div>
            </section>

            @if ($editable)
                <section class="card card-body space-y-3">
                    <button type="submit" class="btn-secondary w-full justify-center">Simpan draf</button>
                    @if ($current && $isOwner && in_array($current->status, ['draft', 'revision']))
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" wire:model="originality" class="mt-0.5 rounded border-slate-300"> <span>Saya menyatakan karya ini asli, tidak melanggar hak cipta, dan menyetujui publikasinya di repositori sesuai pilihan akses dan lisensi di atas.</span></label>
                        <button type="button" wire:click="submit" class="btn-primary w-full justify-center">Ajukan untuk verifikasi</button>
                    @endif
                </section>
            @endif
        </aside>
    </form>
</div>
