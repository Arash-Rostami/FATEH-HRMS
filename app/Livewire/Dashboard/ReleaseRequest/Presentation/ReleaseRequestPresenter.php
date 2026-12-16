<?php

namespace App\Livewire\Dashboard\ReleaseRequest\Presentation;

use App\Enums\ReleaseRequestStatus;
use App\Enums\ReleaseRequestType;
use App\Traits\Livewire\FormatsMeters;

class ReleaseRequestPresenter
{
    use FormatsMeters;

    public function columns(): array
    {
        return [
            'type'        => 'نوع',
            'status'      => 'وضعیت',
            'date'        => 'تاریخ',
            'attachments' => 'پیوست‌ها',
        ];
    }

    public function sortOptions(): array
    {
        return ['created' => 'تاریخ ثبت', 'title' => 'عنوان', 'type' => 'نوع', 'status' => 'وضعیت'];
    }

    public function sortIsDefault(string $sort, string $sortDir): bool
    {
        return $sort === 'created' && $sortDir === 'desc';
    }

    public function typeMeta(string $type): array
    {
        $t = ReleaseRequestType::from($type);
        return ['icon' => $t->getMaterialIcon(), 'color' => $t->getMaterialColor(), 'label' => $t->getLabel()];
    }

    public function statusOptions(): array
    {
        return ReleaseRequestStatus::options();
    }

    public function statusMeta(string $status): array
    {
        $s = ReleaseRequestStatus::from($status);
        $rejected = $s === ReleaseRequestStatus::Rejected;
        return [
            'icon' => $s->getMaterialIcon(),
            'color' => $s->getMaterialColor(),
            'label' => $s->getLabel(),
            'isRejected' => $rejected,
            'responseColor' => $rejected ? 'var(--md-sys-color-error)' : 'var(--md-sys-color-primary)',
            'responseBg' => $rejected ? 'var(--md-sys-color-error-container)' : 'var(--md-sys-color-primary-container)',
            'responseIcon' => $rejected ? 'cancel' : 'forum',
        ];
    }
}