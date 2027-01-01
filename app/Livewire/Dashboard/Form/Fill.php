<?php

namespace App\Livewire\Dashboard\Form;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\ApprovePublishAction;
use App\Livewire\Dashboard\Form\Actions\DiscardDraftAction;
use App\Livewire\Dashboard\Form\Actions\FillRules;
use App\Livewire\Dashboard\Form\Actions\RemoveFormFileAction;
use App\Livewire\Dashboard\Form\Actions\ReturnPublishAction;
use App\Livewire\Dashboard\Form\Actions\SaveDraftAction;
use App\Livewire\Dashboard\Form\Actions\StoreFormFileAction;
use App\Livewire\Dashboard\Form\Actions\SubmitSubmissionAction;
use App\Livewire\Dashboard\Form\Forms\ResponseForm;
use App\Livewire\Dashboard\Form\Presentation\FormPresenter;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use App\Services\Form\FieldCatalog;
use App\Services\Form\SeriesLookup;
use App\Support\FormAccessPolicy;
use App\Traits\Livewire\AnnouncesInvalidForm;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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

    private const NOTHING_FOUND = ['totals' => [], 'carried' => []];

    public ResponseForm $form;

    public int $step = 0;

    #[Locked]
    public ?bool $back = null;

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
    public array $carried = [];

    #[Locked]
    public array $edited = [];

    #[Locked]
    public ?string $preview = null;

    #[Locked]
    public ?int $taken = null;

    public string $reason = '';

    private array $lookups = [];

    public function mount(int $formId, ?int $submissionId = null, ?string $preview = null): void
    {
        $this->formId = $formId;
        $this->returnedId = $submissionId;
        $this->preview = $preview;
        $draft = $this->draft;
        $this->draftId = $draft?->id;
        $this->lockVersion = $draft?->lock_version;

        if (!$this->root) return;

        if (!$draft && !$this->preview) $this->lastSent = FormSubmission::lastSentId(Auth::id(), $formId);

        $this->revisionId = (int) $this->root->live_id;
        $this->moved = $draft && (int) $draft->revision_id !== $this->revisionId;
        $this->form->seed($this->fields(), $draft?->answers ?? []);

        if ($draft && !$this->returnedId) {
            $this->carried = $draft->carry_state['carried'] ?? [];
            $this->edited = $draft->carry_state['edited'] ?? [];
        }
    }

    #[Computed]
    public function root(): ?Form
    {
        if ($this->preview) {
            $root = Form::query()
                ->waitingForPublishApproval(Auth::user())
                ->find($this->formId, ['id', 'root_id', 'live_id', 'title', 'definition', 'settings', 'audience', 'opens_at', 'closes_at', 'awaiting']);
            $held = $root && $root->awaiting['token'] === $this->preview && FormAccessPolicy::canApprovePublish($root);

            return $held ? $root->setRelation('live', $root) : null;
        }

        if ($this->returnedId && !$this->draft) return null;

        return Form::query()
            ->when($this->returnedId, fn($query) => $query->addressedTo(Auth::user()), fn($query) => $query->availableTo(Auth::user()))
            ->with('live:id,title,definition,settings')
            ->find($this->formId, ['id', 'live_id']);
    }

    #[Computed]
    public function draft(): ?FormSubmission
    {
        if ($this->preview) return null;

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
            [$saved, $answers, $refreshed] = $this->persist($save);

            if ($refreshed) {
                $this->showStepOf(array_flip(array_map(fn(string $key) => "form.answers.{$key}", $refreshed)));

                throw FillRules::fail('suggestion_changed');
            }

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

    public function adopt(): void
    {
        if ($this->preview || $this->returnedId || $this->draftId || !$this->taken) return;

        $offered = $this->taken;
        $this->resetValidation();
        $this->taken = null;
        unset($this->draft);
        $draft = $this->draft;

        if ($draft?->id !== $offered || !$this->root) return;

        if ($full = $this->form->overflowing($this->fields(), $draft->answers ?? [])) {
            $this->taken = $offered;
            $this->addError('form', __('resources/form/strings.errors.rows_limit', ['field' => $full['label']]));
            $this->showStepOf(["form.answers.{$full['key']}" => true]);

            return;
        }

        $this->draftId = $draft->id;
        $this->lockVersion = $draft->lock_version;
        $this->moved = (int) $draft->revision_id !== $this->revisionId;
        $taken = $this->form->keep($this->fields(), $draft->answers ?? [], $draft->carry_state['edited'] ?? [], $this->edited);
        $suggested = array_intersect($taken, $draft->carry_state['carried'] ?? []);
        $this->carried = array_values(array_unique([...array_diff($this->carried, $taken), ...$suggested]));
        $this->edited = array_values(array_unique([...$this->edited, ...array_diff($taken, $suggested)]));
        $this->dispatch('forms-changed');
    }

    public function approve(ApprovePublishAction $action): void
    {
        $this->decide(fn() => $action->execute($this->formId, (string) $this->preview, Auth::user())->awaiting ? 'تأیید شما ثبت شد' : 'فرم تأیید و منتشر شد');
    }

    public function sendBack(ReturnPublishAction $action): void
    {
        $this->decide(function () use ($action) {
            $action->execute($this->formId, (string) $this->preview, $this->reason, Auth::user());

            return 'فرم برای اصلاح برگشت داده شد';
        });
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

    public function updatingStep(int $value): void
    {
        $this->back = $value < $this->step;
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'form.answers.')) {
            $this->markEdited(explode('.', $property)[2]);
        } elseif (str_starts_with($property, 'form.uploads.')) {
            $this->storeUploads(preg_replace('/\.\d+$/', '', Str::after($property, 'form.uploads.')));
        }
    }

    public function render(AnswerEngine $engine, SeriesLookup $series)
    {
        if (!$this->root) return view('livewire.dashboard.form.fill', ['fields' => null]);

        $fields = $this->fields();

        if ((int) $this->root->live_id !== $this->revisionId) {
            $this->form->seed($fields, $this->form->payload($fields));
            $this->revisionId = (int) $this->root->live_id;
            $this->moved = true;
            $this->step = 0;
            $this->back = null;
        }

        [$clean, $tracked, $found, $visible, $values] = $this->suggest($engine, $series);

        if ($found['totals']) $values = $engine->compute($this->root->live->definition, $clean, $found['totals']);

        $settings = $this->root->live->settings ?? [];
        $history = $this->returnedId ? FormPresenter::history($this->draft?->history ?? [], Auth::user()) : [];
        $pages = $this->pages();
        $open = $this->openPages($pages, $visible);
        $this->step = max(0, min($this->step, count($open) - 1));

        return view('livewire.dashboard.form.fill', [
            'pages' => $pages,
            'page' => $open[$this->step] ?? 0,
            'numbers' => array_flip(array_column(array_values(array_filter(FieldCatalog::questions($fields), fn(array $field) => $visible[$field['key']] ?? false)), 'key')),
            'steps' => count($open) > 1 ? FormPresenter::stepper($fields, $pages, $visible, $open, $this->step) : [],
            'notice' => $this->returnedId ? FormPresenter::notice(FormSubmissionStatus::Returned, $history) : null,
            'history' => $history,
            'fields' => $fields,
            'visible' => $visible,
            'calculated' => FormPresenter::calculated($fields, $values),
            'units' => FormPresenter::units($fields),
            'references' => FormPresenter::references($fields, $tracked ? [...$settings['series_by'] ?? [], $settings['date_field'] ?? null] : []),
            'hints' => FormPresenter::hints($fields, $found['carried']) + FormPresenter::lateHint($settings, $this->returnedId),
            'files' => $this->draftId ? FormPresenter::files($this->stored(), $this->draftId) : [],
            'review' => $this->preview ? FormPresenter::review($this->root) : null,
        ]);
    }

    protected function announceInvalidOn(): array
    {
        return ['save', 'submit', 'discard', 'removeFile', '_finishUpload', 'approve', 'sendBack'];
    }

    private function decide(Closure $write): void
    {
        $this->resetValidation();
        $this->dispatch('toast', message: $write(), type: 'success');
        $this->dispatch('form-closed');
        $this->skipRender();
    }

    private function fields(): array
    {
        return $this->root?->live->definition['fields'] ?? [];
    }

    private function pages(): array
    {
        return FieldCatalog::pages($this->fields(), $this->root?->live->settings['per_page'] ?? FieldCatalog::PER_PAGE);
    }

    private function showStepOf(array $errors): void
    {
        $pages = $this->pages();
        $wrong = array_filter(array_map(fn(string $key) => $pages[explode('.', $key)[2] ?? ''] ?? null, array_keys($errors)), 'is_int');

        if (!$wrong) return;

        $engine = app(AnswerEngine::class);
        $definition = $this->root->live->definition;
        $visible = $engine->visibility($definition, $engine->normalize($definition, $this->payload()));
        $open = $this->openPages($pages, $visible);

        if (!$shown = array_intersect($wrong, $open)) return;

        $target = array_search(min($shown), $open, true);

        if ($target === $this->step) return;

        $this->back = $target < $this->step;
        $this->step = $target;
    }

    private function openPages(array $pages, array $visible): array
    {
        $drawn = array_column(array_filter($this->fields(), fn(array $field) => $field['type'] !== 'prefilled' && ($visible[$field['key']] ?? false)), 'key');

        return array_values(array_unique(array_intersect_key($pages, array_flip($drawn))));
    }

    private function stored(): array
    {
        return $this->draftId ? $this->draft?->answers ?? [] : [];
    }

    private function payload(): array
    {
        return $this->form->payload($this->fields(), $this->stored());
    }

    private function markEdited(string $key): void
    {
        $this->carried = array_values(array_diff($this->carried, [$key]));
        $this->edited = array_values(array_unique([...$this->edited, $key]));
    }

    private function storeUploads(string $spot): void
    {
        $files = array_filter(Arr::wrap(data_get($this->form->uploads, $spot)), fn($file) => $file instanceof TemporaryUploadedFile);
        $parts = explode('.', $spot);
        [$key, $rowId] = count($parts) === 3 ? [$parts[2], $parts[1]] : [$spot, null];
        $this->form->uploads = [];

        $this->attempt(function () use ($files, $spot, $key, $rowId) {
            if (!$files) return;

            if (!$this->draftId && $this->root) $this->recheck();

            if (!$this->shows($spot)) throw FillRules::fail('upload_gone');

            if (!$this->draftId) $this->persist(app(SaveDraftAction::class));

            $draft = $this->heldDraft();
            $action = app(StoreFormFileAction::class);

            foreach ($files as $file) {
                $action->execute($draft, $key, $rowId, $file, Auth::user(), $this->revisionId);
                $this->lockVersion = $draft->lock_version;
            }
        });
    }

    private function suggest(AnswerEngine $engine, SeriesLookup $series): array
    {
        $definition = $this->root->live->definition;
        $fields = $this->fields();
        $clean = $engine->normalize($definition, $this->payload());
        $tracked = !$this->preview && array_filter($series->sources($definition)) !== [];
        $found = $tracked ? $this->lookUp($series, $clean) : self::NOTHING_FOUND;
        $suggested = $engine->normalize($definition, $found['carried']);

        if (!$this->returnedId) {
            $before = $this->form->answers;
            $this->carried = $this->form->carry($fields, $suggested, $this->carried, $this->edited);

            if ($this->form->answers !== $before) $clean = $engine->normalize($definition, $this->payload());
        }

        [$visible, $values] = $engine->evaluate($definition, $clean);

        if (!$this->returnedId) $this->carried = $this->form->withdraw($fields, $suggested, $this->carried, $this->edited, $visible);

        return [$clean, $tracked, $found, $visible, $values];
    }

    private function recheck(): array
    {
        if ($this->preview || $this->returnedId || (int) $this->root->live_id !== $this->revisionId) return [];

        $before = $this->form->answers;
        $this->suggest(app(AnswerEngine::class), app(SeriesLookup::class));

        return array_keys(array_filter($this->form->answers, fn(mixed $value, string $key) => $value !== ($before[$key] ?? null), ARRAY_FILTER_USE_BOTH));
    }

    private function lookUp(SeriesLookup $series, array $clean): array
    {
        $settings = $this->root->live->settings ?? [];
        $keys = $settings['series_by'] ?? [];
        $dateField = $settings['date_field'] ?? null;
        $date = $dateField ? $clean[$dateField] ?? null : null;

        if (array_diff($keys, ['@person', '@date'], array_keys($clean)) || (!$date && in_array('@date', $keys, true))) return self::NOTHING_FOUND;

        $date ??= ($this->draftId ? $this->draft?->report_date?->toDateString() : null) ?? today()->toDateString();
        $key = $keys ? $series->hash($keys, $clean, Auth::id(), $date) : null;
        $sent = $this->returnedId ? $this->draft : null;

        return $this->lookups["{$this->revisionId}|{$key}|{$date}"] ??= $series->previous($this->root->live->definition, $this->formId, $key, $date, $sent?->submitted_at, $sent?->id);
    }

    private function shows(string $spot): bool
    {
        if (!$this->root) return false;

        $definition = $this->root->live->definition;
        $engine = app(AnswerEngine::class);

        return $engine->visibility($definition, $engine->normalize($definition, $this->payload()))[$spot] ?? false;
    }

    private function heldDraft(): FormSubmission
    {
        $draft = $this->draftId ? $this->draft : null;

        if (!$draft) throw FillRules::fail('stale');

        if (!$draft->updated_at->isToday()) $this->dispatch('forms-changed');

        $draft->lock_version = $this->lockVersion;

        return $draft;
    }

    private function persist(SaveDraftAction $action): array
    {
        if ($this->preview || !$this->root) throw FillRules::fail('not_allowed');

        $fields = $this->fields();

        if ($broken = $this->form->malformed($fields)) throw ValidationException::withMessages($broken);

        $refreshed = $this->recheck();
        $answers = $this->payload();
        $definition = $this->root->live->definition;
        $engine = app(AnswerEngine::class);
        $clean = $engine->normalize($definition, $answers);
        $unreadable = $this->form->unreadable($fields, $answers, $clean);

        if ($unreadable && $errors = array_intersect_key($unreadable, array_filter($engine->visibility($definition, $clean)))) {
            throw ValidationException::withMessages($errors);
        }

        return [$this->store($action, $answers), $answers, $refreshed];
    }

    private function store(SaveDraftAction $action, array $answers): FormSubmission
    {
        $created = !$this->draftId;
        $keys = array_column($this->fields(), 'key');
        $state = array_map(fn(array $list) => array_values(array_intersect($list, $keys)), ['carried' => $this->carried, 'edited' => $this->edited]);
        $saved = $action->execute($this->root, $created ? null : $this->heldDraft(), $answers, $this->lockVersion, Auth::user(), $this->lastSent, $this->revisionId, $state);
        $this->draftId = $saved->id;
        $this->lockVersion = $saved->lock_version;
        unset($this->draft);
        $this->dispatch('form-saved');

        if ($created) $this->dispatch('forms-changed');

        return $saved;
    }

    private function attempt(Closure $write): mixed
    {
        $this->resetValidation();
        $this->taken = null;

        try {
            return $write();
        } catch (ValidationException $e) {
            unset($this->root);

            if (($e->errors()['form'][0] ?? null) === __('resources/form/strings.errors.draft_exists')) {
                unset($this->draft);
                $this->taken = $this->draft?->id;
            }

            $errors = collect($e->errors())
                ->mapWithKeys(fn(array $messages, string $key) => [$key === 'form' || str_starts_with($key, 'form.') ? $key : "form.answers.{$key}" => $messages])
                ->all();
            $this->showStepOf($errors);

            throw ValidationException::withMessages($errors);
        }
    }
}
