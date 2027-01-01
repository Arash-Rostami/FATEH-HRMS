<?php

namespace App\Livewire\Dashboard\Form\Actions;

use App\Models\Form;
use App\Models\User;

class ApprovePublishAction
{
    public function __construct(private readonly PublishFormAction $publisher)
    {
    }

    public function execute(int $formId, string $token, User $actor): Form
    {
        return $this->publisher->finalize($formId, $token, $actor);
    }
}
