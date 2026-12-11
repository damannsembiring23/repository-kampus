<?php

namespace App\Support;

class PublicNav
{
    public static function items(): array
    {
        return [
            ['label' => 'Telusur', 'href' => route('public.search'), 'active' => request()->routeIs('public.search', 'public.item')],
            ['label' => 'Statistik', 'href' => route('public.stats'), 'active' => request()->routeIs('public.stats')],
            ['label' => 'Verifikasi bukti unggah', 'href' => route('public.verify'), 'active' => request()->routeIs('public.verify')],
            ['label' => 'Pengumuman', 'href' => route('public.announcements'), 'active' => request()->routeIs('public.announcements', 'public.announcement')],
        ];
    }

    public static function sitemap(): array
    {
        return array_merge([route('public.search'), route('public.stats')],
            \App\Models\Item::published()->latest('published_at')->take(500)->pluck('slug')->map(fn ($s) => route('public.item', $s))->all());
    }

    public static function cta(): array
    {
        return [['Telusur koleksi', route('public.search')], ['Unggah karya', route('login')]];
    }
}
