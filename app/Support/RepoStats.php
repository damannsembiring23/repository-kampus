<?php

namespace App\Support;

use App\Models\DownloadLog;
use App\Models\Item;
use Carbon\Carbon;

/** Angka statistik repositori, dipakai halaman publik dan pustakawan. */
class RepoStats
{
    public static function data(): array
    {
        $published = Item::published();
        $from = now()->startOfMonth()->subMonths(11);
        $logs = DownloadLog::where('created_at', '>=', $from)->get(['created_at'])
            ->groupBy(fn ($l) => $l->created_at->format('Y-m'))->map->count();
        $months = collect(range(0, 11))->map(fn ($i) => $from->copy()->addMonths($i))
            ->map(fn (Carbon $m) => ['label' => $m->translatedFormat('M y'), 'value' => (int) ($logs[$m->format('Y-m')] ?? 0)]);

        return [
            'total' => (clone $published)->count(),
            'downloads' => (int) (clone $published)->sum('downloads'),
            'views' => (int) (clone $published)->sum('views'),
            'open' => (clone $published)->where(fn ($q) => $q->where('access', 'open')->orWhere(fn ($e) => $e->where('access', 'embargo')->whereDate('embargo_until', '<=', now())))->count(),
            'byType' => (clone $published)->selectRaw('type, count(*) as n')->groupBy('type')->pluck('n', 'type')->sortDesc(),
            'byYear' => (clone $published)->selectRaw('year, count(*) as n')->groupBy('year')->orderByDesc('year')->take(6)->pluck('n', 'year'),
            'top' => (clone $published)->with('authors')->orderByDesc('downloads')->take(10)->get(),
            'months' => $months,
        ];
    }
}
