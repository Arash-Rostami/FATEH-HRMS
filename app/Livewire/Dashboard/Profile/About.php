<?php

namespace App\Livewire\Dashboard\Profile;

use App\Livewire\Dashboard\Profile\Actions\SaveAboutAction;
use App\Livewire\Dashboard\Profile\Forms\AboutForm;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class About extends Component
{
    public AboutForm $form;
    public array $extraAnswers = [];

    #[Locked]
    public array $extraKeys = [];

    private const CORE_KEYS = ['bio', 'movies', 'music', 'hobbies', 'food', 'sports'];

    public function placeholder(): View
    {
        return view('livewire.dashboard.profile.about.placeholder');
    }


    public function mount(): void
    {
        $profile = Auth::user()->profile;
        $aboutMe = $profile?->about_me ?? [];

        $safeAboutMe = collect($aboutMe)->filter(fn ($v) => !is_array($v))->toArray();
        if ($safeAboutMe) $this->form->fill($safeAboutMe);

        $this->extraAnswers = collect($aboutMe)
            ->filter(fn ($v, $k) => filled($k) && !is_array($v))
            ->except(self::CORE_KEYS)
            ->toArray();

        $this->extraKeys = array_map('strval', array_keys($this->extraAnswers));
    }

    public function render()
    {
        return view('livewire.dashboard.profile.about');
    }

    public function save(SaveAboutAction $action): void
    {
        $this->validate([
            'extraAnswers.*' => 'nullable|string|max:2000',
        ], [
            'extraAnswers.*.max' => 'این فیلد نباید بیشتر از ۲۰۰۰ کاراکتر باشد.',
        ]);

        $action->execute($this->form, array_intersect_key($this->extraAnswers, array_flip($this->extraKeys)));

        $this->dispatch('toast', message: 'اطلاعات «دربارهٔ من» ذخیره شد.', type: 'success');
        $this->dispatch('profile-saved');
    }
}
