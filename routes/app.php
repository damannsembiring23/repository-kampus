<?php

use App\Http\Controllers\RepositoryController;
use App\Livewire\Library\Collection;
use App\Livewire\Library\Queue;
use App\Livewire\Library\Review;
use App\Livewire\Library\Stats;
use App\Livewire\Submit\MySubmissions;
use App\Livewire\Submit\SubmissionForm;
use Illuminate\Support\Facades\Route;

Route::get('/telusur', [RepositoryController::class, 'search'])->name('public.search');
Route::get('/karya/{slug}', [RepositoryController::class, 'item'])->name('public.item');
Route::get('/karya/{slug}/sitasi.bib', [RepositoryController::class, 'bibtex'])->name('public.bibtex');
Route::get('/berkas/{file}', [RepositoryController::class, 'download'])->middleware('throttle:60,1')->name('files.download');
Route::get('/statistik', [RepositoryController::class, 'stats'])->name('public.stats');
Route::get('/verifikasi-unggah', [RepositoryController::class, 'verify'])->middleware('throttle:30,1')->name('public.verify');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/unggahan-saya', MySubmissions::class)->middleware('permission:repo.submit')->name('submissions.mine');
    Route::get('/unggahan/baru', SubmissionForm::class)->middleware('permission:repo.submit|repo.verify')->name('submissions.create');
    Route::get('/unggahan/{item}/ubah', SubmissionForm::class)->name('submissions.edit');
    Route::get('/unggahan/{item}/bukti-unggah.pdf', [RepositoryController::class, 'receipt'])->name('items.receipt');

    Route::middleware('permission:repo.verify')->group(function () {
        Route::get('/verifikasi', Queue::class)->name('library.queue');
        Route::get('/verifikasi/{item}', Review::class)->name('library.review');
        Route::get('/koleksi', Collection::class)->name('library.collection');
        Route::get('/statistik-repositori', Stats::class)->name('library.stats');
        Route::get('/koleksi.xlsx', [RepositoryController::class, 'export'])->name('library.export');
    });
});
