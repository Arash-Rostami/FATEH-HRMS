<?php

namespace App\Livewire\Dashboard\Profile;

use App\Actions\Fortify\UpdateUserPassword;
use App\Livewire\Dashboard\Profile\Actions\SaveSignCodeAction;
use App\Livewire\Dashboard\Profile\Forms\PasswordForm;
use App\Livewire\Dashboard\Profile\Forms\SignCodeForm;
use App\Traits\Livewire\FocusOnRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Credentials extends Component
{
    use FocusOnRecord;

    public string $search = '';

    public PasswordForm $passwordForm;

    public SignCodeForm $signCodeForm;

    public function placeholder(): View
    {
        return view('livewire.dashboard.profile.credentials.placeholder');
    }

    public function savePassword(UpdateUserPassword $action): void
    {
        $limiterKey = 'password-change:profile:'.Auth::id();

        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            throw ValidationException::withMessages([
                'passwordForm.current_password' => 'تلاش‌ها بیش از حد مجاز است؛ چند دقیقه بعد دوباره امتحان کنید',
            ]);
        }

        try {
            $this->passwordForm->validate();
        } catch (ValidationException $e) {
            if (filled($this->passwordForm->current_password) && $e->validator->errors()->hasAny(['current_password', 'passwordForm.current_password'])) {
                RateLimiter::hit($limiterKey, 900);
            }

            throw $e;
        }

        $action->update(Auth::user(), [
            'current_password' => $this->passwordForm->current_password,
            'password' => $this->passwordForm->password,
            'password_confirmation' => $this->passwordForm->password_confirmation,
        ]);

        RateLimiter::clear($limiterKey);

        $this->passwordForm->reset();

        $this->dispatch('toast', message: 'رمز عبور با موفقیت تغییر کرد.', type: 'success');
    }

    public function saveSignCode(SaveSignCodeAction $action): void
    {
        $this->signCodeForm->validate();

        try {
            $action->execute($this->signCodeForm->current_password, $this->signCodeForm->code);
        } catch (ValidationException $e) {
            $this->signCodeForm->reset();

            throw $e;
        }

        $this->signCodeForm->reset();
        unset($this->hasSignCode);

        $this->dispatch('toast', message: __('resources/correspondence/strings.profile.sign_code_saved'), type: 'success');
    }

    public function clearSignCode(SaveSignCodeAction $action): void
    {
        $action->clear();

        $this->signCodeForm->reset();
        unset($this->hasSignCode);

        $this->dispatch('toast', message: __('resources/correspondence/strings.profile.sign_code_cleared'), type: 'success');
    }

    #[Computed]
    public function credentials()
    {
        if ($this->open && !Auth::user()->credentials()->whereKey($this->open)->exists()) {
            $this->open = null;
        }

        return Auth::user()->credentials()
            ->when(
                $this->open,
                // FOCUS MODE: pin to the single record chosen in the command palette
                fn($q) => $q->whereKey($this->open),
                // NORMAL MODE: apply the search box.
                fn($q) => $q->when($this->search !== '', fn($q) => $q->where(fn($s) => $s
                    ->where('app_name', 'like', "%{$this->search}%")
                    ->orWhere('username', 'like', "%{$this->search}%")
                ))
            )
            ->get();
    }

    #[Computed]
    public function hasAnyCredentials(): bool
    {
        return $this->credentials->isNotEmpty() || Auth::user()->credentials()->exists();
    }

    #[Computed]
    public function hasSignCode(): bool
    {
        return filled(Auth::user()?->getExtraValue('admin.sign_code_hash'));
    }

    public function render()
    {
        return view('livewire.dashboard.profile.credentials');
    }

    public function updatedSearch(): void
    {
        $this->open = null;
    }
}
