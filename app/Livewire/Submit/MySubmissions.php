<?php

namespace App\Livewire\Submit;

use App\Livewire\Concerns\HandlesBusinessRules;
use App\Models\Item;
use App\Services\RepositoryService;
use Livewire\Component;

class MySubmissions extends Component
{
    use HandlesBusinessRules;

    public function delete(int $id, RepositoryService $service): void
    {
        $item = Item::where('submitter_id', auth()->id())->findOrFail($id);
        $this->attempt(fn () => $service->deleteDraft($item, auth()->user()) ?? true, 'Draf dihapus.');
    }

    public function render()
    {
        return view('livewire.submit.my-submissions', [
            'items' => Item::with('authors')->where('submitter_id', auth()->id())->latest('updated_at')->get(),
        ])->layout('components.layouts.app')->title('Unggahan saya');
    }
}
