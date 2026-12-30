<?php

namespace App\Livewire\Dashboard\Form;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\DiscardDraftAction;
use App\Livewire\Dashboard\Form\Actions\RemoveFormFileAction;
use App\Livewire\Dashboard\Form\Actions\SaveDraftAction;
use App\Livewire\Dashboard\Form\Actions\StoreFormFileAction;
use App\Livewire\Dashboard\Form\Actions\SubmitSubmissionAction;
use App\Livewire\Dashboard\Form\Forms\ResponseForm;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use App\Services\Form\SeriesLookup;
use App\Traits\Livewire\AnnouncesInvalidForm;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Fill extends Component
{
    use AnnouncesInvalidForm;
    use WithFileUploads;

    public ResponseForm $form;

    #[Locked]
    public int $formId;

    #[Locked]
    public ?int $draftId = null;

    #[Locked]
    public ?int $lockVersion = null;

    #[Locked]
    public ?int $revisionId = null;

    #[Locked]
    public bool $moved = false;

    #[Locked]
    public ?int $lastSent = null;

    #[Locked]
    public ?int $returnedId = null;

    #[Locked]
    public array $lookup = [];

    public function mount(int $formId, ?int $submissionId = null): void
    {
        $this->formId = $formId;
        $this->returnedId = $submissionId;
        $draft = $this->draft;
        $this->draftId = $draft?->id;
        $this->lockVersion = $draft?->lock_version;

        if (!$this->root) return;

        if (!$draft) $this->lastSent = FormSubmission::lastSentId(Auth::id(), $formId);

        $this->revisionId = (int) $this->root->live_id;
        $this->moved = $draft && (int) $draft->revision_id !== $this->revisionId;
        $this->form->seed($this->fields(), $draft?->answers ?? []);
    }

    #[Computed]
    public function root(): ?Form
    {
        if ($this->returnedId && !$this->draft) return null;

        return Form::query()
            ->when($this->returnedId, fn($query) => $query->addressedTo(Auth::user()), fn($query) => $query->availableTo(Auth::user()))
            ->with('live:id,title,definition,settings')
            ->find($this->formId, ['id', 'live_id']);
    }

    #[Computed]
    public function draft(): ?FormSubmission
    {
        return FormSubmission::query()
            ->where('user_id', Auth::id())
            ->where('form_id', $this->formId)
            ->where('status', $this->returnedId ? FormSubmissionStatus::Returned : FormSubmissionStatus::Draft)
            ->when($this->returnedId ?? $this->draftId, fn($query, int $id) => $query->whereKey($id))
            ->first();
    }

    #[Computed]
    public function people(): array
    {
        return User::getCachedActiveOptions()->map(fn(string $name, int $id) => ['value' => $id, 'label' => $name])->values()->all();
    }

    public function save(SaveDraftAction $action): void
    {
        $this->attempt(fn() => $this->persist($action));
        $this->dispatch('toast', message: $this->returnedId ? 'تغییرات ذخیره شد' : 'پیش‌نویس ذخیره شد', type: 'success');
    }

    public function submit(SaveDraftAction $save, SubmitSubmissionAction $action): void
    {
        $sent = $this->attempt(function () use ($save, $action) {
            [$saved, $answers] = $this->persist($save);

            return $action->execute($saved, $answers, $saved->lock_version, (int) $this->revisionId, Auth::user());
        });

        $this->dispatch('toast', message: ($this->root->live->settings['completion_text'] ?? '') ?: 'گزارش ثبت شد', type: 'success');
        $this->dispatch('form-submitted', id: $sent->id);
        $this->skipRender();
    }

    public function discard(DiscardDraftAction $action): void
    {
        $this->attempt(fn() => $action->execute($this->heldDraft(), Auth::user()));
        $this->dispatch('toast', message: 'پیش‌نویس حذف شد', type: 'success');
        $this->dispatch('form-closed');
        $this->skipRender();
    }

    public function addRow(string $key): void
    {
        if ($this->root) $this->form->addRow($this->fields(), $key);
    }

    public function removeRow(string $key, string $rowId): void
    {
        $this->form->removeRow($key, $rowId);
    }

    public function removeFile(string $fileId, RemoveFormFileAction $action): void
    {
        $this->attempt(function () use ($fileId, $action) {
            $draft = $this->heldDraft();
            $action->execute($draft, $fileId, Auth::user(), $this->revisionId);
            $this->lockVersion = $draft->lock_version;
        });
    }

    public function updated(string $property): void
    {
        if (!str_starts_with($property, 'form.uploads.')) return;

        $spot = preg_replace('/\.\d+$/', '', substr($property, strlen('form.uploads.')));
        $files = array_filter(Arr::wrap(data_get($this->form->uploads, $spot)), fn($file) => $file instanceof TemporaryUploadedFile);
        $parts = explode('.', $spot);
        [$key, $rowId] = count($parts) === 3 ? [$parts[2], $parts[1]] : [$spot, null];
        $this->form->uploads = [];

        $this->attempt(function () use ($files, $spot, $key, $rowId) {
            if (!$files) return;

            if (!$this->shows($spot)) throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.upload_gone')]);

            if (!$this->draftId) $this->store(app(SaveDraftAction::class), $this->form->payload($this->fields()));

            $draft = $this->heldDraft();

            foreach ($files as $file) {
                app(StoreFormFileAction::class)->execute($draft, $key, $rowId, $file, Auth::user(), $this->revisionId);
                $this->lockVersion = $draft->lock_version;
            }
        });
    }

    public function render(AnswerEngine $engine, SeriesLookup $series)
    {
        if (!$this->root) return view('livewire.dashboard.form.fill', ['fields' => null]);

        $definition = $this->root->live->definition;
        $fields = $this->fields();

        if ((int) $this->root->live_id !== $this->revisionId) {
            $this->form->seed($fields, $this->form->payload($fields));
            $this->revisionId = (int) $this->root->live_id;
            $this->moved = true;
        }

        $stored = $this->draftId ? $this->draft?->answers ?? [] : [];
        $clean = $engine->normalize($definition, $this->form->payload($fields, $stored));
        $tracked = array_filter($series->sources($definition)) !== [];

        if ($tracked && $this->lookUp($series, $engine, $clean)) {
            $clean = $engine->normalize($definition, $this->form->payload($fields, $stored));
        }

        [$visible, $values] = $engine->evaluate($definition, $clean);

        if ($this->lookup['totals'] ?? []) $values = $engine->compute($definition, $clean, $this->lookup['totals']);

        $settings = $this->root->live->settings ?? [];
        $history = $this->returnedId ? FormPresenter::history($this->draft?->history ?? [], Auth::user()) : [];

        return view('livewire.dashboard.form.fill', [
            'notice' => $this->returnedId ? FormPresenter::notice(FormSubmissionStatus::Returned, $history) : null,
            'history' => $history,
            'fields' => $fields,
            'visible' => $visible,
            'calculated' => FormPresenter::calculated($fields, $values),
            'references' => FormPresenter::references($fields, $tracked ? [...$settings['series_by'] ?? [], $settings['date_field'] ?? null] : []),
            'hints' => FormPresenter::hints($fields, $this->lookup['carried'] ?? []),
            'files' => $this->draftId ? FormPresenter::files($stored, $this->draftId) : [],
        ]);
    }

    protected function announceInvalidOn(): array
    {
        return ['save', 'submit', 'discard', 'removeFile', '_finishUpload'];
    }

    private function fields(): array
    {
        return $this->root?->live->definition['fields'] ?? [];
    }

    private function lookUp(SeriesLookup $series, AnswerEngine $engine, array $clean): bool
    {
        $definition = $this->root->live->definition;
        $settings = $this->root->live->settings ?? [];
        $keys = $settings['series_by'] ?? [];
        $dateField = $settings['date_field'] ?? null;
        $date = $dateField ? $clean[$dateField] ?? null : null;
        $unknown = array_diff($keys, ['@person', '@date'], array_keys($clean)) || (!$date && in_array('@date', $keys, true));
        $date ??= ($this->draftId ? $this->draft?->report_date?->toDateString() : null) ?? today()->toDateString();
        $key = $keys && !$unknown ? $series->hash($keys, $clean, Auth::id(), $date) : null;
        $at = $unknown ? [] : [$this->revisionId, $key, $date];

        if (($this->lookup['at'] ?? null) === $at) return false;

        $sent = $this->returnedId ? $this->draft : null;
        $found = $unknown ? ['totals' => [], 'carried' => []] : $series->previous($definition, $this->formId, $key, $date, $sent?->submitted_at, $sent?->id);
        $state = $this->returnedId ? [] : $this->form->carry($this->fields(), $engine->normalize($definition, $found['carried']), $this->lookup['state'] ?? []);
        $this->lookup = ['at' => $at, 'state' => $state] + $found;

        return !$this->returnedId;
    }

    private function shows(string $spot): bool
    {
        if (!$this->root) return false;

        $definition = $this->root->live->definition;
        $engine = app(AnswerEngine::class);
        $answers = $this->form->payload($this->fields(), $this->draftId ? $this->draft?->answers ?? [] : []);

        return $engine->visibility($definition, $engine->normalize($definition, $answers))[$spot] ?? false;
    }

    private function heldDraft(): FormSubmission
    {
        $draft = $this->draftId ? $this->draft : null;

        if (!$draft) throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.stale')]);

        $draft->lock_version = $this->lockVersion;

        return $draft;
    }

    private function persist(SaveDraftAction $action): array
    {
        if (!$this->root) throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.not_allowed')]);

        $fields = $this->fields();

        if ($broken = $this->form->malformed($fields)) throw ValidationException::withMessages($broken);

        $answers = $this->form->payload($fields, $this->draftId ? $this->draft?->answers ?? [] : []);
        $engine = app(AnswerEngine::class);
        $clean = $engine->normalize($this->root->live->definition, $answers);
        $errors = array_intersect_key($this->form->unreadable($fields, $answers, $clean), array_filter($engine->visibility($this->root->live->definition, $clean)));

        if ($errors) throw ValidationException::withMessages($errors);

        return [$this->store($action, $answers), $answers];
    }

    private function store(SaveDraftAction $action, array $answers): FormSubmission
    {
        if (!$this->root) throw ValidationException::withMessages(['form' => __('resources/form/strings.errors.not_allowed')]);

        $created = !$this->draftId;
        $saved = $action->execute($this->root, $created ? null : $this->heldDraft(), $answers, $this->lockVersion, Auth::user(), $this->lastSent, $this->revisionId);
        $this->draftId = $saved->id;
        $this->lockVersion = $saved->lock_version;
        unset($this->draft);

        if ($created) $this->dispatch('forms-changed');

        return $saved;
    }

    private function attempt(Closure $write): mixed
    {
        $this->resetValidation();

        try {
            return $write();
        } catch (ValidationException $e) {
            unset($this->root);

            throw ValidationException::withMessages(collect($e->errors())
                ->mapWithKeys(fn(array $messages, string $key) => [$key === 'form' || str_starts_with($key, 'form.') ? $key : "form.answers.{$key}" => $messages])
                ->all());
        }
    }
}
