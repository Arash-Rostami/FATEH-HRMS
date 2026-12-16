<?php

namespace App\View\Composers;

use App\Services\Menu\StateService as MenuStateService;
use Illuminate\View\View;

class MenuStateComposer
{
    public function __construct(private MenuStateService $state) {}

    public function compose(View $view): void
    {
        $state = $this->state->snapshot();

        $view->with(['menuState' => $state['map'], 'menuRevs' => $state['revs']]);
    }
}