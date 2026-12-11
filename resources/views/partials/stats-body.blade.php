@use('App\Models\Item')
@php $max = max(1, $months->max('value')); @endphp
<div class="grid gap-6 lg:grid-cols-3">
    <section class="card card-body lg:col-span-2">
        <h2 class="font-semibold">Unduhan per bulan</h2>
        <div class="mt-6 flex h-48 items-end gap-2" role="img" aria-label="Grafik unduhan 12 bulan terakhir">
            @foreach ($months as $m)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1">
                    <span class="text-xs tabular-nums text-slate-500">{{ $m['value'] }}</span>
                    <div class="w-full rounded-t bg-indigo-600" style="height: {{ max(2, round($m['value'] / $max * 100)) }}%"></div>
                    <span class="text-[11px] text-slate-500">{{ $m['label'] }}</span>
                </div>
            @endforeach
        </div>
    </section>
    <section class="card card-body">
        <h2 class="font-semibold">Menurut jenis</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($byType as $type => $n)
                <li class="flex justify-between"><span>{{ Item::TYPES[$type] ?? $type }}</span><span class="font-semibold tabular-nums">{{ $n }}</span></li>
            @endforeach
        </ul>
        <h2 class="mt-6 font-semibold">Menurut tahun</h2>
        <ul class="mt-3 space-y-2 text-sm">
            @foreach ($byYear as $year => $n)
                <li class="flex justify-between"><span>{{ $year }}</span><span class="font-semibold tabular-nums">{{ $n }}</span></li>
            @endforeach
        </ul>
    </section>
</div>
<section class="card mt-6 overflow-x-auto">
    <div class="border-b border-slate-200 px-5 py-3 font-semibold">Paling banyak diunduh</div>
    <table class="table-base">
        <thead><tr><th class="w-10">#</th><th>Karya</th><th class="text-right">Dilihat</th><th class="text-right">Diunduh</th></tr></thead>
        <tbody>
            @foreach ($top as $i => $item)
                <tr>
                    <td class="tabular-nums text-slate-500">{{ $i + 1 }}</td>
                    <td><a href="{{ route('public.item', $item->slug) }}" class="font-medium hover:text-indigo-700">{{ $item->title }}</a><div class="text-xs text-slate-500">{{ $item->authors->pluck('name')->implode(', ') }} · {{ $item->typeLabel() }} {{ $item->year }}</div></td>
                    <td class="text-right tabular-nums">{{ number_format($item->views) }}</td>
                    <td class="text-right tabular-nums">{{ number_format($item->downloads) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
