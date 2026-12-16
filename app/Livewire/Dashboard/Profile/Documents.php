<?php

namespace App\Livewire\Dashboard\Profile;

use App\Livewire\Dashboard\Profile\Actions\ResetDocumentStateAction;
use App\Livewire\Dashboard\Profile\Actions\UploadCustomDocumentAction;
use App\Livewire\Dashboard\Profile\Actions\UploadStandardDocumentAction;
use App\Livewire\Dashboard\Profile\Forms\DocumentForm;
use App\Livewire\Dashboard\Profile\Presentation\DocumentPresenter;
use App\Models\Profile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\{Computed, Locked, On};
use Livewire\Component;
use Livewire\WithFileUploads;

class Documents extends Component
{
    use WithFileUploads;

    public DocumentForm $form;

    #[Locked] public string $pendingUploadKey = '';
    #[Locked] public string $pendingFileName = '';

    public bool $customModalOpen = false;

    public function placeholder(): View
    {
        return view('livewire.dashboard.profile.documents.placeholder');
    }

    #[On('confirm-upload-documents')]
    public function confirmUpload(
        UploadStandardDocumentAction $standardAction,
        UploadCustomDocumentAction   $customAction): void
    {
        if (!Auth::user()->profile) {
            $this->dispatch('toast', message: 'ابتدا «اطلاعات فردی» را تکمیل و ذخیره کنید.', type: 'error');
            $this->resetUploadState();
            return;
        }

        $isCustom = $this->pendingUploadKey === 'custom_upload_pending';

        $result = $isCustom
            ? $customAction->execute($this->form, $this->pendingFileName)
            : $standardAction->execute($this->form, $this->pendingUploadKey, $this->pendingFileName);

        $this->handleUploadResult($result, $isCustom ? 'custom' : 'standard');
    }

    #[Computed]
    public function profile(): Profile
    {
        return Auth::user()->profile ?? new Profile(['user_id' => Auth::id()]);
    }

    #[On('confirmation-cancelled')]
    public function cancelPendingUpload(mixed $params = null): void
    {
        if ($params !== 'confirm-upload-documents' || $this->pendingUploadKey === '') {
            return;
        }

        if ($this->pendingUploadKey === 'custom_upload_pending') {
            app(ResetDocumentStateAction::class)->resetCustom($this->form);
        } else {
            app(ResetDocumentStateAction::class)->removeFile($this->form, $this->pendingUploadKey);
        }

        $this->resetUploadState();
    }

    public function openCustomModal(ResetDocumentStateAction $resetAction): void
    {
        $resetAction->resetCustom($this->form);
        $this->resetErrorBag(['form.customFile', 'form.customType']);
        $this->resetUploadState();
        $this->customModalOpen = true;
    }

    public function removeFile(string $key, ResetDocumentStateAction $resetAction): void
    {
        $resetAction->removeFile($this->form, $key);
    }

    public function removeCustomFile(): void
    {
        $this->form->customFile = null;
    }

    public function render(DocumentPresenter $presenter, ResetDocumentStateAction $resetAction)
    {
        return view('livewire.dashboard.profile.documents', [
            'profile' => $this->profile,
            'standardTypes' => $presenter->standardTypes(),
            'parsedAttachments' => $presenter->parseAttachments($this->profile->attachments),
            'presenter' => $presenter,
            'resetAction' => $resetAction,
        ]);
    }

    public function showCustomUploadConfirmation(): void
    {
        $this->form->validateCustomUpload();

        $this->pendingUploadKey = 'custom_upload_pending';
        $this->pendingFileName = $this->form->customFile?->getClientOriginalName() ?? 'فایل سفارشی';

        $this->customModalOpen = false;
        $this->dispatchConfirmation("آیا از صحت فایل سفارشی «{$this->pendingFileName}» اطمینان دارید؟");
    }

    public function showUploadConfirmation(string $key): void
    {
        if (! array_key_exists($key, app(DocumentPresenter::class)->standardTypes())) {
            unset($this->form->files[$key]);

            return;
        }

        try {
            $this->form->validateStandardUpload($key);
        } catch (ValidationException $e) {
            unset($this->form->files[$key]);

            throw $e;
        }

        $file = $this->form->files[$key] ?? app(ResetDocumentStateAction::class)->getFile($this->form, $key);

        $this->pendingUploadKey = $key;
        $this->pendingFileName = $file?->getClientOriginalName() ?? 'فایل انتخاب شده';

        $this->dispatchConfirmation("آیا از صحت فایل «{$this->pendingFileName}» اطمینان دارید؟");
    }

    public function updated(string $property, mixed $value): void
    {
        if (str_starts_with($property, 'form.files.')) {
            $this->showUploadConfirmation(str_replace('form.files.', '', $property));
        }
    }

    private function dispatchConfirmation(string $message): void
    {
        $this->dispatch('open-confirmation',
            title: 'تأیید نهایی بارگذاری',
            message: $message,
            method: 'confirmAction',
            params: 'confirm-upload-documents'
        );
    }

    private function handleUploadResult(array $result, string $type): void
    {
        if (!$result['success']) {
            $this->dispatch('toast', message: $result['error'], type: 'error');
            $this->resetUploadState();
            return;
        }

        if ($type === 'custom') {
            $this->customModalOpen = false;
            $this->dispatch('toast', message: 'مدرک سفارشی با موفقیت ثبت نهایی شد.', type: 'success');
        } else {
            $this->dispatch('toast', message: 'مدرک با موفقیت ثبت نهایی شد.', type: 'success');
        }

        $this->resetUploadState();
    }

    private function resetUploadState(): void
    {
        $this->pendingUploadKey = '';
        $this->pendingFileName = '';
    }
}
