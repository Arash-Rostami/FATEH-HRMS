<?php

namespace App\Livewire\Dashboard\Tab\Presentation;

use App\Models\FAQ;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

class FaqPresenter
{
    public function categoryChips(iterable $categories): array
    {
        $tabs = [$this->chip('cat-all', null, 'همه', 'selectedCategory', 'filterByCategory')];

        foreach (collect($categories)->values() as $index => $category) {
            $tabs[] = $this->chip("cat-{$index}", $category, $category, 'selectedCategory', 'filterByCategory');
        }

        return $tabs;
    }

    public function departmentChips(array $departments, array $tooltips): array
    {
        $tabs = [$this->chip('dep-all', null, 'همه', 'selectedDepartment', 'filterByDepartment')];

        foreach (array_keys($departments) as $index => $code) {
            $tabs[] = $this->chip("dep-{$index}", (string) $code, $departments[$code], 'selectedDepartment', 'filterByDepartment')
                + ['description' => $tooltips[$code] ?? ''];
        }

        return $tabs;
    }

    public function department(FAQ $faq, array $departments, array $tooltips): ?array
    {
        $code = (string) $faq->department_id;

        return isset($departments[$code])
            ? ['label' => $departments[$code], 'tooltip' => $tooltips[$code] ?? '']
            : null;
    }

    public function showsCards(string $view): bool
    {
        return $view === 'card' && !tenantOff('faq:card');
    }

    public function focusView(): string
    {
        return tenantOff('faq:card') ? 'list' : 'card';
    }

    public function listClass(): string
    {
        return tenantOff('faq:list') ? 'md:hidden' : '';
    }

    public function questionHtml(FAQ $faq): string
    {
        return renderInline($faq->question ?: 'بدون عنوان', 300);
    }

    public function answerHtml(FAQ $faq, string $linkClass): string
    {
        return str_replace('<a ', "<a target='_blank' class='{$linkClass}' ", (string) $faq->answer);
    }

    private function chip(string $id, ?string $value, string $label, string $property, string $action): array
    {
        $js = Js::from($value);

        return [
            'id' => $id,
            'label' => $label,
            'alpine' => "\$wire.\$island('faqs').{$action}({$js})",
            'activeExpr' => "\$wire.{$property} === {$js}",
        ];
    }

    public function badge(FAQ $faq): array
    {
        $isUpdated = $faq->updated_at?->gt($faq->created_at);

        return [
            'isUpdated' => $isUpdated,
            'iconClass' => $isUpdated ? 'text-[var(--md-sys-color-secondary)]' : '',
            'icon' => $isUpdated ? 'edit_calendar' : 'calendar_today',
            'label' => $isUpdated ? 'به‌روزرسانی' : 'ثبت',
            'date' => toJalali($isUpdated ? $faq->updated_at : $faq->created_at, 'j F Y'),
            'colorClasses' => $isUpdated
                ? 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)] border-[var(--md-sys-color-secondary)]/20 shadow-[0_4px_12px_color-mix(in_srgb,var(--md-sys-color-secondary)_25%,transparent)]'
                : 'bg-[color-mix(in_srgb,var(--md-sys-color-surface)_92%,transparent)] dark:bg-[var(--md-sys-color-surface)] text-[var(--md-sys-color-on-surface-variant)] border-[color-mix(in_srgb,var(--md-sys-color-outline-variant)_60%,transparent)] shadow-[0_4px_12px_color-mix(in_srgb,var(--md-sys-color-primary)_10%,transparent)]',
        ];
    }

    public function questionText(FAQ $faq): string
    {
        return superClean($faq->question ?: 'بدون عنوان', 300);
    }

    public function answerText(FAQ $faq): string
    {
        $text = html_entity_decode(preg_replace('/<[^>]+>/', ' ', (string) $faq->answer), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    public function answerSnippet(FAQ $faq): string
    {
        return Str::limit($this->answerText($faq), 140);
    }

    public function copyText(FAQ $faq): string
    {
        return $this->questionText($faq) . "\n\n" . $this->answerText($faq);
    }
}