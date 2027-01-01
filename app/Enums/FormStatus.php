<?php

namespace App\Enums;

use App\Models\Form;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum FormStatus: string implements HasColor, HasLabel
{
    case Template = 'template';
    case Draft = 'draft';
    case Waiting = 'waiting';
    case Closed = 'closed';
    case Scheduled = 'scheduled';
    case Expired = 'expired';
    case Open = 'open';

    public static function of(Form $form): self
    {
        return match (true) {
            $form->is_template => self::Template,
            !$form->live_id => $form->awaiting ? self::Waiting : self::Draft,
            (bool) $form->closed_at => self::Closed,
            (bool) $form->opens_at?->isFuture() => self::Scheduled,
            (bool) $form->closes_at?->isPast() => self::Expired,
            default => self::Open,
        };
    }

    public function getLabel(): string
    {
        return __("resources/form/strings.statuses.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Template => 'info',
            self::Draft, self::Expired => 'gray',
            self::Closed => 'danger',
            self::Scheduled, self::Waiting => 'warning',
            self::Open => 'success',
        };
    }
}
