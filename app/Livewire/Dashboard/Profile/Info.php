<?php

namespace App\Livewire\Dashboard\Profile;

use App\Livewire\Dashboard\Profile\Actions\DeleteProfileImageAction;
use App\Livewire\Dashboard\Profile\Actions\SaveProfileAction;
use App\Livewire\Dashboard\Profile\Forms\ProfileForm;
use App\Livewire\Dashboard\Profile\Presentation\InfoPresenter;
use App\Models\Profile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Morilog\Jalali\Jalalian;

class Info extends Component
{
    use WithFileUploads;

    public ProfileForm $form;

    public ?string $existingImage = null;

    #[On('confirm-delete-profile-image')]
    public function deleteImage(DeleteProfileImageAction $action): void
    {
        $deleted = $action->execute();

        if ($deleted) {
            $this->existingImage = auth()->user()->getInitialsAvatarUrl();
            $this->dispatch('toast', message: 'تصویر پروفایل با موفقیت حذف شد.', type: 'success');
            $this->dispatch('profile-saved');
        }
    }

    public function mount(): void
    {
        $user = Auth::user();
        $profile = $user->profile ?? new Profile(['user_id' => $user->id]);

        $this->form->fill(
            collect($profile->only([
                'gender', 'marital_status', 'number_of_children', 'id_card_number',
                'id_booklet_number', 'degree', 'field', 'landline', 'cellphone',
                'license_plate', 'zip_code', 'address', 'accessibility', 'insurance',
                'emergency_phone', 'emergency_relationship', 'work_experience', 'interests'
            ]))->map(fn($v, $k) => match ($k) {
                    'number_of_children' => (int)($v ?? 0),
                    default => $v ?? '',
                }, ARRAY_FILTER_USE_BOTH)->toArray()
        );

        $this->form->favoriteColors = is_array($profile->favorite_colors)
            ? $profile->favorite_colors
            : (is_string($profile->favorite_colors)
                ? explode(',', $profile->favorite_colors)
                : []);

        if ($profile->birthdate) {
            $jalali = Jalalian::fromCarbon($profile->birthdate);
            $this->form->birthYear = $jalali->getYear();
            $this->form->birthMonth = $jalali->getMonth();
            $this->form->birthDay = $jalali->getDay();
        }

        $this->existingImage = $user->getProfileImageUrl() ?? $user->getInitialsAvatarUrl();
    }

    public function updated(string $property): void
    {
        if ($property === 'form.image') {
            try {
                $this->form->validateOnly('image');
            } catch (ValidationException $e) {
                $this->form->image = null;
                throw $e;
            }
        }
    }

    public function render(InfoPresenter $presenter)
    {
        return view(
            'livewire.dashboard.profile.info',
            $presenter->toView($this->form, $this->existingImage, $this->getErrorBag()->keys())
        );
    }

    public function save(SaveProfileAction $action): void
    {
        try {
            $result = $action->execute($this->form);
        } catch (ValidationException $e) {
            $invalid = InfoPresenter::firstInvalid(array_keys($e->errors()));

            $this->dispatch('profile-invalid', step: $invalid['step'], field: $invalid['field']);
            $this->dispatch('toast', message: 'برای ذخیره، موارد مشخص‌شده در فرم را بررسی کنید (' . convertToPersian((string) $invalid['count']) . ' مورد).', type: 'error');

            throw $e;
        }

        if ($result['imagePath'] ?? null) {
            $this->existingImage = auth()->user()->getProfileImageUrl() ?? auth()->user()->getInitialsAvatarUrl();
            $this->form->image = null;
        }

        $this->dispatch('toast', message: 'اطلاعات پروفایل با موفقیت ذخیره شد.', type: 'success');
        $this->dispatch('profile-saved');
    }
}
