<?php

namespace App\Livewire\Library;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Item;
use App\Models\StudyProgram;
use App\Services\RepositoryService;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Pustakawan: seluruh koleksi; tarik atau terbitkan ulang. */
class Collection extends Component
{
    use HandlesBusinessRules, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $prodi = '';

    public ?int $withdrawId = null;

    public string $withdrawNote = '';

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'type', 'prodi'], true)) {
            $this->resetPage();
        }
    }

    public function withdraw(RepositoryService $service): void
    {
        $this->authorizePermission('repo.verify');
        if ($this->attempt(fn () => $service->withdraw(Item::findOrFail($this->withdrawId), auth()->user(), $this->withdrawNote) ?? true, 'Karya ditarik dari publik.')) {
            $this->reset('withdrawId', 'withdrawNote');
        }
    }

    public function republish(int $id, RepositoryService $service): void
    {
        $this->authorizePermission('repo.verify');
        $this->attempt(fn () => $service->republish(Item::findOrFail($id), auth()->user()) ?? true, 'Karya diterbitkan kembali.');
    }

    public function render()
    {
        $rows = Item::with('authors', 'studyProgram')
            ->when($this->search !== '', fn ($q) => $q->search($this->search))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->type !== '', fn ($q) => $q->where('type', $this->type))
            ->when($this->prodi !== '', fn ($q) => $q->where('study_program_id', $this->prodi))
            ->latest('updated_at')->paginate(20);

        return view('livewire.library.collection', [
            'rows' => $rows,
            'programs' => StudyProgram::orderBy('name')->pluck('name', 'id'),
            'withdrawing' => $this->withdrawId ? Item::find($this->withdrawId) : null,
        ])->layout('components.layouts.app')->title('Koleksi');
    }
}
