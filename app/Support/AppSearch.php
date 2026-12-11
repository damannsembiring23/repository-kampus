<?php

namespace App\Support;

use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Collection;

/** Ctrl K: cari karya terbit (semua pengguna) atau semua karya (pustakawan). */
class AppSearch
{
    public static function label(): string
    {
        return 'Karya';
    }

    public static function placeholder(): string
    {
        return 'Cari menu, judul, atau penulis…';
    }

    /** @return Collection<int, array{label: string, sub: string, url: string}> */
    public static function search(User $user, string $term): Collection
    {
        return Item::with('authors')->search($term)
            ->when(! $user->can('repo.verify'), fn ($q) => $q->where(fn ($w) => $w->where('status', 'published')->orWhere('submitter_id', $user->id)))
            ->latest('updated_at')->take(8)->get()
            ->map(fn (Item $i) => [
                'label' => \Illuminate\Support\Str::limit($i->title, 80),
                'sub' => $i->authors->pluck('name')->implode(', ').' · '.$i->statusLabel(),
                'url' => $i->status === 'published' ? route('public.item', $i->slug) : ($user->can('repo.verify') && $i->status === 'submitted' ? route('library.review', $i) : route('submissions.edit', $i)),
            ]);
    }
}
