<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Satu karya ilmiah di repositori: skripsi, tesis, artikel, laporan penelitian, dst. */
class Item extends Model
{
    protected $guarded = ['id'];

    public const TYPES = [
        'skripsi' => 'Skripsi', 'tesis' => 'Tesis', 'disertasi' => 'Disertasi', 'artikel' => 'Artikel jurnal',
        'prosiding' => 'Makalah prosiding', 'penelitian' => 'Laporan penelitian', 'pengabdian' => 'Laporan pengabdian',
    ];

    /** Jenis karya tugas akhir mahasiswa (pembimbing wajib, bukti unggah diterbitkan). */
    public const FINAL_WORKS = ['skripsi', 'tesis', 'disertasi'];

    public const ACCESS = [
        'open' => 'Terbuka untuk umum',
        'campus' => 'Hanya sivitas kampus (masuk akun)',
        'embargo' => 'Embargo sampai tanggal tertentu',
        'metadata' => 'Hanya metadata (berkas tertutup)',
    ];

    public const STATUSES = ['draft' => 'Draf', 'submitted' => 'Menunggu verifikasi', 'revision' => 'Perlu perbaikan', 'published' => 'Terbit', 'rejected' => 'Ditolak', 'withdrawn' => 'Ditarik'];

    public const COLORS = ['draft' => 'bg-slate-100 text-slate-700', 'submitted' => 'bg-amber-100 text-amber-800', 'revision' => 'bg-rose-100 text-rose-700', 'published' => 'bg-emerald-100 text-emerald-800', 'rejected' => 'bg-rose-100 text-rose-700', 'withdrawn' => 'bg-slate-200 text-slate-600'];

    public const LICENSES = ['CC BY 4.0', 'CC BY-SA 4.0', 'CC BY-NC 4.0', 'CC BY-NC-ND 4.0', 'Hak cipta dilindungi'];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'embargo_until' => 'date',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'similarity' => 'float',
        ];
    }

    public function authors(): HasMany
    {
        return $this->hasMany(ItemAuthor::class)->where('role', 'author')->orderBy('position');
    }

    public function advisors(): HasMany
    {
        return $this->hasMany(ItemAuthor::class)->where('role', 'advisor')->orderBy('position');
    }

    public function people(): HasMany
    {
        return $this->hasMany(ItemAuthor::class)->orderBy('role')->orderBy('position');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ItemFile::class)->orderByRaw("case kind when 'fulltext' then 0 when 'abstract' then 1 else 2 end")->orderBy('id');
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitter_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    /** Pencarian sederhana di judul, abstrak, kata kunci, dan nama penulis (tanpa beda huruf besar/kecil). */
    public function scopeSearch(Builder $q, string $term): Builder
    {
        $words = array_filter(preg_split('/\s+/', mb_strtolower(trim($term))));
        foreach ($words as $w) {
            $like = '%'.$w.'%';
            $q->where(fn ($w2) => $w2->whereRaw('LOWER(title) LIKE ?', [$like])
                ->orWhereRaw('LOWER(abstract) LIKE ?', [$like])
                ->orWhereRaw('LOWER(CAST(keywords AS TEXT)) LIKE ?', [$like])
                ->orWhereHas('people', fn ($p) => $p->whereRaw('LOWER(name) LIKE ?', [$like])));
        }

        return $q;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function accessLabel(): string
    {
        return $this->access === 'embargo' && $this->embargo_until
            ? 'Embargo sampai '.$this->embargo_until->translatedFormat('j F Y')
            : (self::ACCESS[$this->access] ?? $this->access);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusColor(): string
    {
        return self::COLORS[$this->status] ?? 'bg-slate-100 text-slate-700';
    }

    public function isFinalWork(): bool
    {
        return in_array($this->type, self::FINAL_WORKS, true);
    }

    public function isEmbargoed(): bool
    {
        return $this->access === 'embargo' && $this->embargo_until && $this->embargo_until->isFuture();
    }

    /** Akses efektif setelah embargo berakhir: otomatis terbuka. */
    public function effectiveAccess(): string
    {
        return $this->access === 'embargo' && ! $this->isEmbargoed() ? 'open' : $this->access;
    }

    public function canManage(?User $user): bool
    {
        return $user && ($user->id === $this->submitter_id || $user->can('repo.verify'));
    }

    /** Boleh mengunduh berkas jenis tertentu? Abstrak dan sampul selalu terbuka bila karya terbit. */
    public function canDownload(?User $user, ItemFile $file): bool
    {
        if ($this->canManage($user)) {
            return true;
        }
        if ($this->status !== 'published') {
            return false;
        }
        if (in_array($file->kind, ['abstract', 'cover'], true)) {
            return true;
        }

        return match ($this->effectiveAccess()) {
            'open' => true,
            'campus' => $user !== null,
            default => false,
        };
    }

    public function authorNames(): array
    {
        return $this->authors->pluck('name')->all();
    }

    /** Nama "Belakang, D." untuk sitasi. */
    public static function citeName(string $name): string
    {
        $clean = trim(preg_replace('/,\s*[A-Z][A-Za-z.\s]*$/', '', $name));
        $parts = preg_split('/\s+/', $clean);
        $last = array_pop($parts);
        $initials = implode(' ', array_map(fn ($p) => mb_substr($p, 0, 1).'.', $parts));

        return $initials ? $last.', '.$initials : $last;
    }

    public function apa(): string
    {
        $names = array_map([self::class, 'citeName'], $this->authorNames());
        $authors = count($names) > 1 ? implode(', ', array_slice($names, 0, -1)).', & '.end($names) : ($names[0] ?? '');
        $where = $this->isFinalWork()
            ? '['.$this->typeLabel().', '.config('kampus.campus_short', 'Universitas').']'
            : ($this->publisher ? $this->publisher.'.' : '');

        return trim(sprintf('%s (%d). %s %s %s', $authors, $this->year, rtrim($this->title, '.').'.', $where, $this->doi ? 'https://doi.org/'.$this->doi : $this->url()));
    }

    public function ieee(): string
    {
        $names = array_map(function ($n) {
            $c = self::citeName($n);
            [$last, $ini] = array_pad(explode(', ', $c, 2), 2, '');

            return trim($ini.' '.$last);
        }, $this->authorNames());

        return sprintf('%s, "%s," %s, %d. [Daring]. Tersedia: %s', implode(', ', $names), $this->title, $this->isFinalWork() ? $this->typeLabel() : ($this->publisher ?: $this->typeLabel()), $this->year, $this->url());
    }

    public function bibtex(): string
    {
        $key = Str::slug(explode(' ', $this->authors->first()?->name ?? 'anon')[0]).$this->year;
        $type = match ($this->type) {
            'skripsi' => 'bachelorsthesis', 'tesis' => 'mastersthesis', 'disertasi' => 'phdthesis', 'artikel' => 'article', 'prosiding' => 'inproceedings', default => 'techreport',
        };
        $fields = array_filter([
            'title' => $this->title,
            'author' => implode(' and ', $this->authorNames()),
            'year' => (string) $this->year,
            'school' => $this->isFinalWork() ? config('app.name') : null,
            'publisher' => $this->isFinalWork() ? null : $this->publisher,
            'doi' => $this->doi,
            'url' => $this->url(),
            'keywords' => implode(', ', $this->keywords ?? []),
        ]);
        $lines = array_map(fn ($k, $v) => '  '.$k.' = {'.str_replace(['{', '}'], '', $v).'}', array_keys($fields), $fields);

        return '@'.$type.'{'.$key.",\n".implode(",\n", $lines)."\n}";
    }

    public function url(): string
    {
        return $this->slug ? route('public.item', $this->slug) : '';
    }
}
