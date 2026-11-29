<?php

namespace App\Livewire;

use App\Modules\Core\Access;
use App\Modules\QualityDocument\Models\QualityDocument;
use Livewire\Component;

class DocumentSearch extends Component
{
    public string $query = '';

    public function render()
    {
        $ids = app(Access::class)->allowedUnits(auth()->user(), 'documents.view');
        $results = mb_strlen($this->query) >= 2 ? QualityDocument::whereIn('unit_id', $ids)->where('name', 'like', '%'.mb_substr($this->query, 0, 100).'%')->limit(8)->get() : collect();

        return view('livewire.document-search', compact('results'));
    }
}
