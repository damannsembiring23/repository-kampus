<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\DownloadLog;
use App\Models\Item;
use App\Models\ItemFile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Alur repositori: unggah (draf) → ajukan → verifikasi pustakawan (cek metadata & kemiripan)
 * → terbit dengan handle permanen; akses berkas mengikuti pilihan terbuka/sivitas/embargo/metadata.
 */
class RepositoryService
{
    /**
     * Simpan draf baru atau perbarui draf/revisi.
     *
     * @param  array<int, array{name: string, identity_number?: ?string}>  $authors
     * @param  array<int, array{name: string, identity_number?: ?string}>  $advisors
     * @param  array{fulltext?: ?UploadedFile, abstract?: ?UploadedFile, attachments?: array<int, UploadedFile>}  $uploads
     */
    public function save(?Item $item, User $user, array $data, array $authors, array $advisors, array $uploads = []): Item
    {
        if ($item && ! $this->canEdit($item, $user)) {
            throw new BusinessRuleException('Karya yang sedang diverifikasi atau sudah terbit hanya bisa diubah pustakawan.');
        }
        $authors = array_values(array_filter($authors, fn ($a) => filled($a['name'] ?? null)));
        $advisors = array_values(array_filter($advisors, fn ($a) => filled($a['name'] ?? null)));
        if ($authors === []) {
            throw new BusinessRuleException('Isi minimal satu penulis.');
        }
        if (in_array($data['type'], Item::FINAL_WORKS, true)) {
            if ($advisors === []) {
                throw new BusinessRuleException('Skripsi, tesis, dan disertasi wajib mencantumkan pembimbing.');
            }
            if (empty($data['study_program_id'])) {
                throw new BusinessRuleException('Pilih program studi.');
            }
        }
        $embargo = null;
        if ($data['access'] === 'embargo') {
            if (empty($data['embargo_until'])) {
                throw new BusinessRuleException('Isi tanggal berakhirnya embargo.');
            }
            $embargo = Carbon::parse($data['embargo_until']);
            if ($embargo->lte(now()) || $embargo->gt(now()->addYears((int) config('kampus.max_embargo_years')))) {
                throw new BusinessRuleException('Embargo paling lama '.config('kampus.max_embargo_years').' tahun dari sekarang.');
            }
        }
        $keywords = collect(is_array($data['keywords']) ? $data['keywords'] : explode(',', (string) $data['keywords']))
            ->map(fn ($k) => trim(mb_strtolower($k)))->filter()->unique()->values()->all();

        return DB::transaction(function () use ($item, $user, $data, $authors, $advisors, $uploads, $embargo, $keywords) {
            $attrs = [
                'type' => $data['type'],
                'title' => trim(preg_replace('/\s+/', ' ', $data['title'])),
                'title_en' => trim((string) ($data['title_en'] ?? '')) ?: null,
                'abstract' => trim($data['abstract']),
                'abstract_en' => trim((string) ($data['abstract_en'] ?? '')) ?: null,
                'keywords' => $keywords,
                'year' => (int) $data['year'],
                'study_program_id' => ($data['study_program_id'] ?? null) ?: null,
                'language' => $data['language'] ?? 'id',
                'pages' => ($data['pages'] ?? null) ?: null,
                'publisher' => trim((string) ($data['publisher'] ?? '')) ?: null,
                'doi' => trim((string) ($data['doi'] ?? '')) ?: null,
                'license' => $data['license'] ?? 'CC BY-NC 4.0',
                'access' => $data['access'],
                'embargo_until' => $embargo?->toDateString(),
            ];
            $item = $item ? tap($item)->update($attrs) : Item::create($attrs + ['submitter_id' => $user->id, 'status' => 'draft']);

            $item->people()->delete();
            foreach ($authors as $i => $a) {
                $item->people()->create(['name' => trim($a['name']), 'identity_number' => trim((string) ($a['identity_number'] ?? '')) ?: null, 'role' => 'author', 'position' => $i + 1]);
            }
            foreach ($advisors as $i => $a) {
                $item->people()->create(['name' => trim($a['name']), 'identity_number' => trim((string) ($a['identity_number'] ?? '')) ?: null, 'role' => 'advisor', 'position' => $i + 1]);
            }

            foreach (['fulltext' => 'Naskah lengkap', 'abstract' => 'Abstrak & halaman depan'] as $kind => $label) {
                if (! empty($uploads[$kind])) {
                    foreach ($item->files()->where('kind', $kind)->get() as $old) {
                        Storage::disk('local')->delete($old->path);
                        $old->delete();
                    }
                    $this->storeFile($item, $uploads[$kind], $kind, $label);
                }
            }
            foreach ($uploads['attachments'] ?? [] as $file) {
                $this->storeFile($item, $file, 'attachment', 'Lampiran: '.pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
            }

            return $item->fresh();
        });
    }

    public function removeFile(ItemFile $file, User $user): void
    {
        if (! $this->canEdit($file->item, $user)) {
            throw new BusinessRuleException('Berkas tidak bisa dihapus pada status ini.');
        }
        Storage::disk('local')->delete($file->path);
        $file->delete();
    }

    public function submit(Item $item, User $user, bool $originality): Item
    {
        if ($item->submitter_id !== $user->id) {
            throw new BusinessRuleException('Hanya pengunggah yang bisa mengajukan karya ini.');
        }
        if (! in_array($item->status, ['draft', 'revision'], true)) {
            throw new BusinessRuleException('Karya ini sudah diajukan.');
        }
        $missing = [];
        if (! $item->files()->where('kind', 'fulltext')->exists()) {
            $missing[] = 'naskah lengkap (PDF)';
        }
        if (mb_strlen($item->abstract) < 200) {
            $missing[] = 'abstrak minimal 200 karakter';
        }
        if (count($item->keywords ?? []) < 3) {
            $missing[] = 'minimal 3 kata kunci';
        }
        if ($item->isFinalWork() && ! $item->files()->where('kind', 'abstract')->exists()) {
            $missing[] = 'berkas abstrak & halaman depan (lembar pengesahan)';
        }
        if ($missing) {
            throw new BusinessRuleException('Lengkapi dulu: '.implode(', ', $missing).'.');
        }
        if (! $originality) {
            throw new BusinessRuleException('Centang pernyataan keaslian karya dan persetujuan publikasi.');
        }
        $item->update(['status' => 'submitted', 'submitted_at' => now()]);

        return $item;
    }

    public function deleteDraft(Item $item, User $user): void
    {
        if ($item->submitter_id !== $user->id || $item->status !== 'draft') {
            throw new BusinessRuleException('Hanya draf milik sendiri yang bisa dihapus.');
        }
        foreach ($item->files as $f) {
            Storage::disk('local')->delete($f->path);
        }
        $item->delete();
    }

    /** Pustakawan memutuskan: terbitkan, minta perbaikan, atau tolak. */
    public function verify(Item $item, User $librarian, string $decision, ?string $note, ?float $similarity): Item
    {
        if ($item->status !== 'submitted') {
            throw new BusinessRuleException('Karya ini tidak sedang menunggu verifikasi.');
        }
        if (in_array($decision, ['revise', 'reject'], true) && blank($note)) {
            throw new BusinessRuleException('Tulis catatan untuk pengunggah.');
        }
        if ($decision === 'approve') {
            if ($similarity === null) {
                throw new BusinessRuleException('Isi hasil cek kemiripan (%) sebelum menerbitkan.');
            }
            $max = (float) config('kampus.max_similarity');
            if ($similarity > $max) {
                throw new BusinessRuleException('Tingkat kemiripan '.rtrim(rtrim(number_format($similarity, 2, ',', ''), '0'), ',').'% melebihi batas '.$max.'%. Minta perbaikan naskah.');
            }
        }

        return DB::transaction(function () use ($item, $librarian, $decision, $note, $similarity) {
            $attrs = ['verification_note' => $note ?: null, 'verified_by' => $librarian->id, 'similarity' => $similarity];
            if ($decision === 'approve') {
                $seq = Item::whereNotNull('handle')->where('year', $item->year)->count() + 1;
                $attrs += [
                    'status' => 'published',
                    'published_at' => now(),
                    'slug' => Str::limit(Str::slug($item->title), 150, '').'-'.$item->id,
                    'handle' => sprintf('%s/%d.%04d', config('kampus.handle_prefix'), $item->year, $seq),
                    'receipt_code' => $item->isFinalWork() ? $this->uniqueCode() : null,
                ];
            } else {
                $attrs['status'] = match ($decision) {
                    'revise' => 'revision',
                    'reject' => 'rejected',
                    default => throw new BusinessRuleException('Keputusan tidak dikenal.'),
                };
            }
            $item->update($attrs);

            return $item->fresh();
        });
    }

    public function withdraw(Item $item, User $librarian, string $note): void
    {
        if ($item->status !== 'published') {
            throw new BusinessRuleException('Hanya karya terbit yang bisa ditarik.');
        }
        if (blank($note)) {
            throw new BusinessRuleException('Tulis alasan penarikan.');
        }
        $item->update(['status' => 'withdrawn', 'verification_note' => $note, 'verified_by' => $librarian->id]);
    }

    public function republish(Item $item, User $librarian): void
    {
        if ($item->status !== 'withdrawn') {
            throw new BusinessRuleException('Karya ini tidak dalam status ditarik.');
        }
        $item->update(['status' => 'published', 'verified_by' => $librarian->id]);
    }

    /** Catat unduhan; pengunjung yang sama dalam satu jam dihitung sekali. */
    public function recordDownload(Item $item, ItemFile $file, ?User $user, string $visitor): void
    {
        $visitor = hash('sha256', $visitor.'|'.config('app.key'));
        $recent = DownloadLog::where('item_file_id', $file->id)->where('visitor', $visitor)->where('created_at', '>=', now()->subHour())->exists();
        if ($recent || $item->canManage($user)) {
            return;
        }
        DownloadLog::create(['item_id' => $item->id, 'item_file_id' => $file->id, 'user_id' => $user?->id, 'visitor' => $visitor, 'created_at' => now()]);
        $file->increment('downloads');
        $item->increment('downloads');
    }

    public function canEdit(Item $item, User $user): bool
    {
        return ($item->submitter_id === $user->id && in_array($item->status, ['draft', 'revision'], true))
            || ($user->can('repo.verify') && $item->status !== 'withdrawn');
    }

    private function storeFile(Item $item, UploadedFile $file, string $kind, string $label): ItemFile
    {
        return $item->files()->create([
            'kind' => $kind,
            'label' => Str::limit($label, 100, ''),
            'path' => $file->store('items/'.$item->id, 'local'),
            'name' => $file->getClientOriginalName(),
            'size' => (int) $file->getSize(),
        ]);
    }

    private function uniqueCode(): string
    {
        do {
            $code = strtr(strtoupper(Str::random(10)), ['O' => '7', 'I' => '8', 'L' => '9', '0' => 'X', '1' => 'Y']);
        } while (Item::where('receipt_code', $code)->exists());

        return $code;
    }
}
