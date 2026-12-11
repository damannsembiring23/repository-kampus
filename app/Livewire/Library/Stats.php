<?php

namespace App\Livewire\Library;

use App\Models\Item;
use App\Support\RepoStats;
use Livewire\Component;

class Stats extends Component
{
    public function render()
    {
        return view('livewire.library.stats', RepoStats::data() + [
            'pipeline' => Item::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ])->layout('components.layouts.app')->title('Statistik repositori');
    }
}
