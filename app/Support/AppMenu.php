<?php

namespace App\Support;

use App\Models\User;

class AppMenu
{
    public static function sections(): array
    {
        return [
            'Repositori' => [
                ['label' => 'Unggahan saya', 'route' => 'submissions.mine', 'match' => 'submissions.*', 'can' => 'repo.submit', 'icon' => 'file-text'],
                ['label' => 'Telusur koleksi', 'route' => 'public.search', 'match' => 'public.search', 'can' => 'dashboard.view', 'icon' => 'search', 'blank' => true],
            ],
            'Perpustakaan' => [
                ['label' => 'Verifikasi', 'route' => 'library.queue', 'match' => 'library.queue|library.review', 'can' => 'repo.verify', 'icon' => 'inbox', 'badge' => 'queue'],
                ['label' => 'Koleksi', 'route' => 'library.collection', 'match' => 'library.collection', 'can' => 'repo.verify', 'icon' => 'book'],
                ['label' => 'Statistik', 'route' => 'library.stats', 'match' => 'library.stats', 'can' => 'repo.verify', 'icon' => 'chart'],
            ],
        ];
    }

    public static function hasProfile(User $user, string $requires): bool
    {
        return true;
    }
}
