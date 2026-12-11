<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemFile;
use App\Models\StudyProgram;
use App\Services\RepositoryService;
use App\Support\CampusInfo;
use App\Support\ExcelExport;
use App\Support\Pdf;
use App\Support\QrCode;
use App\Support\RepoStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Halaman publik repositori (telusur, detail, unduh, sitasi, statistik) dan dokumen. */
class RepositoryController extends Controller
{
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = array_key_exists($request->query('jenis', ''), Item::TYPES) ? $request->query('jenis') : null;
        $year = $request->integer('tahun') ?: null;
        $prodi = $request->integer('prodi') ?: null;
        $sort = in_array($request->query('urut'), ['terbaru', 'unduhan', 'tahun'], true) ? $request->query('urut') : 'terbaru';

        $items = Item::published()->with('authors', 'studyProgram')
            ->when($q !== '', fn ($w) => $w->search($q))
            ->when($type, fn ($w) => $w->where('type', $type))
            ->when($year, fn ($w) => $w->where('year', $year))
            ->when($prodi, fn ($w) => $w->where('study_program_id', $prodi))
            ->when($request->boolean('terbuka'), fn ($w) => $w->where(fn ($a) => $a->where('access', 'open')->orWhere(fn ($e) => $e->where('access', 'embargo')->whereDate('embargo_until', '<=', now()))))
            ->when($sort === 'unduhan', fn ($w) => $w->orderByDesc('downloads'), fn ($w) => $sort === 'tahun' ? $w->orderByDesc('year')->orderBy('title') : $w->orderByDesc('published_at'))
            ->paginate(15)->withQueryString();

        return view('public.search', [
            'campus' => CampusInfo::get(),
            'items' => $items,
            'q' => $q, 'type' => $type, 'year' => $year, 'prodi' => $prodi, 'sort' => $sort,
            'programs' => StudyProgram::orderBy('name')->get(),
            'years' => Item::published()->distinct()->orderByDesc('year')->pluck('year'),
        ]);
    }

    public function item(Request $request, string $slug)
    {
        $item = Item::with('authors', 'advisors', 'files', 'studyProgram.faculty')->where('slug', $slug)->whereIn('status', ['published', 'withdrawn'])->firstOrFail();
        if ($item->status === 'published') {
            $key = 'viewed.'.$item->id;
            if (! $request->session()->has($key) && ! $item->canManage($request->user())) {
                $request->session()->put($key, true);
                $item->increment('views');
            }
        }

        return view('public.item', [
            'campus' => CampusInfo::get(),
            'item' => $item,
            'user' => $request->user(),
            'related' => $item->status === 'published' ? Item::published()->with('authors')->where('id', '!=', $item->id)
                ->where(fn ($q) => $q->where('study_program_id', $item->study_program_id)->where('type', $item->type))->latest('published_at')->take(4)->get() : collect(),
        ]);
    }

    public function download(Request $request, ItemFile $file, RepositoryService $service)
    {
        $item = $file->item;
        $user = $request->user();
        if (! $item->canDownload($user, $file)) {
            if (! $user && $item->effectiveAccess() === 'campus') {
                return redirect()->guest(route('login'));
            }
            abort(403, $item->isEmbargoed() ? 'Berkas ini masih diembargo sampai '.$item->embargo_until->translatedFormat('j F Y').'.' : 'Berkas ini tidak dibuka untuk umum.');
        }
        abort_unless(Storage::disk('local')->exists($file->path), 404);
        $service->recordDownload($item, $file, $user, $request->ip().'|'.$request->userAgent());

        return Storage::disk('local')->response($file->path, $file->name, ['Content-Type' => 'application/pdf'], 'inline');
    }

    public function bibtex(string $slug)
    {
        $item = Item::published()->with('authors')->where('slug', $slug)->firstOrFail();

        return response($item->bibtex(), 200, ['Content-Type' => 'application/x-bibtex; charset=utf-8', 'Content-Disposition' => 'attachment; filename="'.str_replace(['/', '.'], '-', $item->handle).'.bib"']);
    }

    public function stats()
    {
        return view('public.stats', ['campus' => CampusInfo::get()] + RepoStats::data());
    }

    /** Bukti unggah karya tugas akhir (syarat bebas pustaka), ber-QR. */
    public function receipt(Request $request, Item $item)
    {
        abort_unless($item->canManage($request->user()), 403);
        abort_unless($item->status === 'published' && $item->receipt_code, 404, 'Bukti unggah terbit setelah karya tugas akhir diverifikasi.');
        $item->load('authors', 'advisors', 'studyProgram.faculty', 'verifier');
        $url = route('public.verify', ['kode' => $item->receipt_code]);

        return Pdf::stream('pdf.receipt', [
            'i' => $item, 'campus' => CampusInfo::get(),
            'qr' => 'data:image/svg+xml;base64,'.base64_encode(QrCode::svg($url, 160)), 'verifyUrl' => $url,
        ], 'bukti-unggah-'.($item->authors->first()?->identity_number ?? $item->id).'.pdf');
    }

    public function verify(Request $request)
    {
        $code = strtoupper(trim((string) $request->query('kode', '')));

        return view('public.verify', [
            'campus' => CampusInfo::get(),
            'code' => $code,
            'found' => $code !== '' ? Item::with('authors', 'studyProgram')->where('receipt_code', $code)->first() : null,
        ]);
    }

    public function export(Request $request)
    {
        abort_unless($request->user()->can('repo.verify'), 403);
        $rows = Item::with('authors', 'advisors', 'studyProgram')->orderBy('year')->orderBy('id')->get()->map(fn (Item $i) => [
            $i->handle, $i->typeLabel(), $i->title, $i->authors->pluck('name')->implode('; '), $i->advisors->pluck('name')->implode('; '),
            $i->year, $i->studyProgram?->name, implode('; ', $i->keywords ?? []), $i->accessLabel(), $i->statusLabel(), $i->similarity,
            $i->published_at?->format('d/m/Y'), $i->views, $i->downloads, $i->url(),
        ]);

        return ExcelExport::download('koleksi-repositori-'.now()->format('Ymd').'.xlsx',
            ['Handle', 'Jenis', 'Judul', 'Penulis', 'Pembimbing', 'Tahun', 'Prodi', 'Kata kunci', 'Akses', 'Status', 'Kemiripan %', 'Terbit', 'Dilihat', 'Diunduh', 'URL'],
            $rows, 'Koleksi repositori');
    }
}
