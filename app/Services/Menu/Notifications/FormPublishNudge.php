<?php

namespace App\Services\Menu\Notifications;

use App\Filament\Resources\FormResource;
use App\Models\Form;
use App\Models\User;
use App\Services\Menu\Contracts\MenuNudge;
use App\Support\FormAccessPolicy;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class FormPublishNudge implements MenuNudge
{
    public function body($subject, User $user): string
    {
        $form = e($this->name($subject));

        return match (true) {
            (bool) $subject->awaiting => "فرم «{$form}» منتظر تأیید انتشار شماست.",
            $this->outcome($subject) === 'publish_returned' => "فرم «{$form}» برای اصلاح برگشت خورد. دلیل را در صفحهٔ فرم ببینید.",
            default => "فرم «{$form}» تأیید و منتشر شد.",
        };
    }

    public function for($subject): Collection
    {
        $ids = $subject->awaiting['left'] ?? $this->requester($subject);

        return $ids ? User::query()->visibleOnBoard()->whereKey($ids)->get() : collect();
    }

    public function getKey(): string
    {
        return Form::NUDGE_KEY;
    }

    public function badgeSuppressesCreate(): bool
    {
        return false;
    }

    public function refresh(): bool
    {
        return true;
    }

    public function show($subject, User $user): bool
    {
        return true;
    }

    public function stage($subject): int
    {
        return (int) array_key_last(Arr::where($subject->history ?? [], fn(array $entry) => $entry['action'] === 'publish_requested'));
    }

    public function title($subject, User $user): string
    {
        return match (true) {
            (bool) $subject->awaiting => 'فرمی منتظر تأیید انتشار شماست',
            $this->outcome($subject) === 'publish_returned' => 'فرم برای اصلاح برگشت خورد',
            default => 'فرم منتشر شد',
        };
    }

    public function triggers(): array
    {
        return [
            [
                'class' => Form::class,
                'on' => ['updated'],
                'subject' => fn(Form $form) => $form->wasChanged(['awaiting', 'live_id']) ? $form : null,
            ],
            [
                'class' => Form::class,
                'on' => ['deleted'],
                'subject' => fn(Form $form) => $form->root_id === null ? $form : null,
            ],
        ];
    }

    public function url($subject): ?string
    {
        if ($subject->awaiting) return route('forms', ['review' => $subject->getKey()]);

        $requester = User::find($this->requester($subject)[0] ?? null);

        return $requester && FormAccessPolicy::canViewForm($requester)
            ? FormResource::getUrl('view', ['record' => $subject->getKey()], panel: 'admin')
            : null;
    }

    private function name(Form $form): string
    {
        return match (true) {
            (bool) $form->awaiting => $form->title,
            $this->outcome($form) === 'publish_returned' => $this->request($form)['title'] ?? '',
            default => $form->live?->title ?? '',
        };
    }

    private function outcome(Form $form): ?string
    {
        return Arr::last($form->history ?? [], fn(array $entry) => str_starts_with($entry['action'], 'publish'))['action'] ?? null;
    }

    private function requester(Form $form): array
    {
        $steps = array_values(array_filter(array_column($form->history ?? [], 'action'), fn(string $action) => str_starts_with($action, 'publish')));
        $last = array_pop($steps);

        if ($last !== 'publish_returned' && ($last !== 'publish' || end($steps) !== 'publish_approved')) return [];

        $request = $this->request($form);

        return $request ? [$request['by']] : [];
    }

    private function request(Form $form): ?array
    {
        return Arr::last($form->history ?? [], fn(array $entry) => $entry['action'] === 'publish_requested');
    }
}
