<?php

namespace App\Livewire\Library;

use App\Models\Item;
use Livewire\Component;

/** Pustakawan: antrean verifikasi. */
class Queue extends Component
{
    public function render()
    {
        return view('livewire.library.queue', [
            'items' => Item::with('authors', 'studyProgram', 'submitter')->where('status', 'submitted')->orderBy('submitted_at')->get(),
            'revision' => Item::with('authors')->where('status', 'revision')->latest('updated_at')->take(10)->get(),
        ])->layout('components.layouts.app')->title('Verifikasi unggahan');
    }
}
