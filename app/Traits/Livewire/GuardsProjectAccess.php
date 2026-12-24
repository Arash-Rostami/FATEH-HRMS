<?php

namespace App\Traits\Livewire;

use App\Models\Project;

trait GuardsProjectAccess
{
    public function renderingGuardsProjectAccess(): void
    {
        abort_if($this->activeProjectId && !Project::visibleTo(auth()->user())->whereKey($this->activeProjectId)->exists(), 403);
    }
}
