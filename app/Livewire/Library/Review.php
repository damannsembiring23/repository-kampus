<?php

namespace App\Livewire\Library;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Item;
use App\Services\RepositoryService;
use Livewire\Component;

/** Pustakawan: periksa satu unggahan dan putuskan. */
class Review extends Component
{
    use HandlesBusinessRules;

    public Item $item;

    public string $similarity = '';

    public string $note = '';

    public array $checks = [];

    public const CHECKLIST = [
        'metadata' => 'Judul, penulis, dan tahun sama dengan halaman sampul',
        'abstract' => 'Abstrak lengkap dan sesuai naskah',
        'approval' => 'Lembar pengesahan bertanda tangan (karya tugas akhir)',
        'format' => 'Berkas PDF bisa dibuka, tidak terkunci, sesuai panduan',
        'access' => 'Pilihan akses dan embargo masuk akal',
    ];

    public function mount(Item $item): void
    {
        $this->item = $item;
        $this->similarity = $item->similarity !== null ? (string) $item->similarity : '';
    }

    public function decide(string $decision, RepositoryService $service)
    {
        $this->authorizePermission('repo.verify');
        $this->validate(['similarity' => ['nullable', 'numeric', 'between:0,100']], [], ['similarity' => 'tingkat kemiripan']);
        if ($decision === 'approve' && count(array_filter($this->checks)) < count(self::CHECKLIST)) {
            $this->dispatch('notify', message: 'Centang semua butir pemeriksaan sebelum menerbitkan.', type: 'error');

            return;
        }
        $done = $this->attempt(fn () => $service->verify($this->item, auth()->user(), $decision, $this->note, $this->similarity === '' ? null : (float) $this->similarity),
            ['approve' => 'Karya terbit.', 'revise' => 'Dikembalikan untuk perbaikan.', 'reject' => 'Karya ditolak.'][$decision] ?? null);
        if ($done) {
            return $this->redirectRoute('library.queue', navigate: true);
        }
    }

    public function render()
    {
        $item = $this->item->fresh(['authors', 'advisors', 'files', 'studyProgram', 'submitter']);

        return view('livewire.library.review', [
            'i' => $item,
            'checklist' => self::CHECKLIST,
            'duplicates' => Item::published()->where('id', '!=', $item->id)->whereRaw('LOWER(title) = ?', [mb_strtolower($item->title)])->get(),
        ])->layout('components.layouts.app')->title('Periksa unggahan');
    }
}
