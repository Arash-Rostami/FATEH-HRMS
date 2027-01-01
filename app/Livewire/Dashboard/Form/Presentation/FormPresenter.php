<?php

namespace App\Livewire\Dashboard\Form\Presentation;

use App\Enums\FormSubmissionStatus;
use App\Livewire\Dashboard\Form\Actions\FillRules;
use App\Livewire\Dashboard\Form\Actions\StoreFormFileAction;
use App\Models\Department;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\Form\AnswerEngine;
use App\Services\Form\FieldCatalog;
use App\Services\Form\SeriesLookup;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\ComponentAttributeBag;

class FormPresenter
{
    public const DEPARTED = 'کاربر غیرفعال';

    public static function statusColor(FormSubmissionStatus $status): string
    {
        return match ($status) {
            FormSubmissionStatus::Draft => 'secondary',
            FormSubmissionStatus::Submitted => 'tertiary',
            FormSubmissionStatus::Returned, FormSubmissionStatus::Cancelled => 'error',
            FormSubmissionStatus::Approved => 'primary',
        };
    }

    public static function card(Form $row, Collection $people): array
    {
        $settings = json_decode($row->live_settings ?? '', true) ?: [];
        $all = $settings['approver_ids'] ?? [];
        $ids = array_diff($all, [Auth::id()]);
        $names = $people->only($ids)->values();
        $late = $settings['late_days'] ?? null;
        $sent = $row->last_status ? FormSubmissionStatus::from($row->last_status) : null;
        $status = $row->draft_edited_at ? FormSubmissionStatus::Draft : $sent;
        $date = fn($value) => toJalali($value, 'j F Y');

        return [
            'serial' => 'FN-' . $row->created_at->format('Ymd') . '-' . str_pad((string) $row->id, 6, '0', STR_PAD_LEFT),
            'key' => match (true) {
                (bool) $row->draft_edited_at => 'form-row-draft',
                (bool) $row->last_sent_at => 'form-row-sent',
                default => 'form-row-new',
            },
            'color' => $status ? self::statusColor($status) : 'default',
            'label' => $status?->getLabel() ?? 'بی‌پاسخ',
            'approver' => match (true) {
                !$all => 'بدون نیاز به تأیید',
                !$ids => 'تأیید با مسئول گزارش‌ها',
                $names->isEmpty() => self::DEPARTED,
                default => $names->first(),
            },
            'others' => $names->count() > 1 ? convertToPersian($names->count() - 1) . '+' : null,
            'approvers' => $names->implode('، '),
            'late' => match (true) {
                $late === null => null,
                $late === 0 => 'فقط ثبت همان روز',
                default => 'تا ' . convertToPersian($late) . ' روز تأخیر',
            },
            'closes' => $row->closes_at ? 'مهلت تا ' . $date($row->closes_at) : null,
            'date' => match (true) {
                (bool) $row->draft_edited_at => 'آخرین ویرایش: ' . $date($row->draft_edited_at),
                (bool) $row->last_sent_at => 'آخرین ثبت: ' . $date($row->last_sent_at),
                default => $date($row->created_at),
            },
        ];
    }

    public static function audience(array $audience): array
    {
        if (!empty($audience['all'])) return [__('resources/form/strings.everyone')];

        $departments = $audience['departments'] ?? [];
        $users = $audience['users'] ?? [];

        return [
            ...($departments ? Department::getCachedOptions()->only($departments)->values()->all() : []),
            ...($users ? User::getCachedAllOptions()->only($users)->values()->all() : []),
        ];
    }

    public static function review(Form $root): array
    {
        $approvers = $root->settings['approver_ids'] ?? [];
        $names = $approvers ? User::getCachedAllOptions() : [];
        $date = fn($value) => $value ? toJalali($value, 'j F Y، H:i') : 'بدون محدودیت';

        return [
            'facts' => [
                'مخاطبان' => implode('، ', self::audience((array) $root->audience)) ?: __('resources/form/strings.nobody'),
                'تأییدکنندگان گزارش' => $approvers ? implode('، ', array_map(fn(int $id) => $names[$id] ?? self::DEPARTED, $approvers)) : 'بدون نیاز به تأیید',
                'شروع ثبت' => $date($root->opens_at),
                'مهلت ثبت' => $date($root->closes_at),
            ],
            'expired' => (bool) $root->closes_at?->isPast(),
        ];
    }

    public static function stepper(array $fields, array $pages, array $shown, array $open, int $step): array
    {
        return array_map(fn(int $page, int $index) => [
            'icon' => 'edit_note',
            'label' => 'گام ' . convertToPersian($index + 1),
            'meta' => convertToPersian(count(array_filter(FieldCatalog::questions($fields), fn(array $field) => $pages[$field['key']] === $page && ($shown[$field['key']] ?? false)))) . ' پرسش',
            'state' => match (true) {
                $index === $step => 'active',
                $index < $step => 'done',
                default => 'upcoming',
            },
        ], $open, array_keys($open));
    }

    public static function workflowSteps(): array
    {
        return [
            ['step' => 1, 'icon' => 'edit_note', 'title' => 'تکمیل فرم', 'description' => 'فرم را انتخاب کنید و پاسخ دهید.'],
            ['step' => 2, 'icon' => 'send', 'title' => 'ثبت گزارش', 'description' => 'گزارش برای تأیید فرستاده می‌شود.'],
            ['step' => 3, 'icon' => 'fact_check', 'title' => 'تأیید یا برگشت', 'description' => 'گزارش برگشت‌خورده اصلاح و دوباره ثبت می‌شود.'],
            ['step' => 4, 'icon' => 'task_alt', 'title' => 'تأییدشده', 'description' => 'پس از تأیید همهٔ تأییدکنندگان.'],
        ];
    }

    public static function legend(): array
    {
        $chips = [
            'primary' => 'bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]',
            'secondary' => 'bg-[var(--md-sys-color-secondary-container)] text-[var(--md-sys-color-on-secondary-container)]',
            'tertiary' => 'bg-[var(--md-sys-color-tertiary-container)] text-[var(--md-sys-color-on-tertiary-container)]',
            'error' => 'bg-[var(--md-sys-color-error-container)] text-[var(--md-sys-color-on-error-container)]',
        ];

        $rows = fn(array $items) => array_map(
            fn(array $item) => ['icon' => $item[0], 'chip' => $chips[$item[1]], 'label' => $item[2], 'text' => $item[3]],
            $items,
        );

        return [
            'tabs' => array_map(fn(array $tab) => $tab + ['alpine' => "tab = '{$tab['id']}'", 'activeExpr' => "tab === '{$tab['id']}'"], [
                ['id' => 'fill', 'icon' => 'edit_note', 'label' => 'تکمیل'],
                ['id' => 'approval', 'icon' => 'task_alt', 'label' => 'تأیید و برگشت'],
                ['id' => 'notes', 'icon' => 'info', 'label' => 'نکات'],
            ]),
            'sections' => [
                'fill' => ['intro' => 'فرم را از فهرست باز کنید، پاسخ دهید و «ثبت گزارش» را بزنید.', 'rows' => $rows([
                    ['draft', 'primary', 'پیش‌نویس', 'برای هر فرم فقط یک پیش‌نویس باز دارید. با بارگذاری نخستین فایل، پیش‌نویس خودکار ذخیره می‌شود. با «حذف پیش‌نویس»، فایل‌های آن هم پاک می‌شوند.'],
                    ['event_available', 'secondary', 'وضعیت در فهرست فرم‌ها', 'فرمی که هنوز پاسخی به آن نداده‌اید نشان قرمز دارد. پس از ذخیرهٔ پیش‌نویس، «پیش‌نویس» با تاریخ آخرین ویرایش و پس از ثبت، وضعیت و تاریخ آخرین گزارش جای آن را می‌گیرد. تأییدکننده، تأخیر مجاز و مهلت فرم هم روی کارت دیده می‌شود.'],
                    ['format_list_numbered', 'primary', 'فرم چندصفحه‌ای', 'فرم‌های بلند در چند گام نشان داده می‌شوند. با «قبلی» و «بعدی» جابه‌جا شوید؛ پاسخ‌ها می‌مانند و «ثبت گزارش» در گام آخر است.'],
                    ['content_copy', 'primary', 'لینک فرم', 'با دکمهٔ کپی روی کارت، لینک فرم را بردارید و بفرستید. لینک دسترسی تازه نمی‌دهد و فقط مخاطبان فرم می‌توانند آن را پر کنند.'],
                    ['history', 'secondary', 'پر شدن خودکار از گزارش قبلی', 'بعضی فیلدها با مقدار گزارش قبلی پر می‌شوند. می‌توانید آن را اصلاح کنید؛ مقدار قبلی زیر فیلد دیده می‌شود.'],
                    ['functions', 'tertiary', 'جمع کل', 'جمع کل از گزارش‌های قبلی تا تاریخ همین گزارش حساب می‌شود و گزارش‌های در انتظار تأیید را هم دارد. اگر گزارشی برگشت بخورد یا لغو شود، عدد تغییر می‌کند.'],
                    ['schedule', 'error', 'ثبت دیرهنگام', 'بعضی فرم‌ها پس از چند روز، گزارش آن تاریخ را نمی‌پذیرند. برای اجازهٔ ثبت، با مسئول گزارش‌ها هماهنگ کنید.'],
                ])],
                'approval' => ['intro' => 'وضعیت گزارش‌های خود را در «گزارش‌های من» دنبال کنید.', 'rows' => $rows([
                    ['group', 'primary', 'تأیید همه لازم است', 'اگر فرم چند تأییدکننده داشته باشد، گزارش پس از تأیید همهٔ آن‌ها تأیید می‌شود. فرم بدون تأییدکننده همان لحظهٔ ثبت تأیید می‌شود. کسی گزارش خودش را تأیید نمی‌کند.'],
                    ['skip_next', 'primary', 'گزارش بعدی خودکار باز می‌شود', 'در «در انتظار اقدام من» پس از تأیید یا برگشت، گزارش منتظر بعدی باز می‌شود. دلیل برگشت پیشین هم بالای گزارشِ دوباره ثبت‌شده دیده می‌شود.'],
                    ['undo', 'secondary', 'گزارش برگشت‌خورده', 'دلیل را بالای گزارش می‌بینید. آن را اصلاح و «ثبت دوباره» کنید؛ حتی اگر فرم بسته شده باشد، تا وقتی فرم برای شماست. گزارش در انتظار تأیید را نمی‌توانید ویرایش کنید.'],
                    ['block', 'error', 'گزارش لغوشده', 'لغو قابل بازگشت نیست. گزارش و دلیل آن را فقط می‌خوانید و اگر لازم باشد گزارش تازه ثبت می‌کنید.'],
                    ['verified', 'tertiary', 'تأیید پیش از انتشار', 'اگر تأییدکنندهٔ انتشار فرمی باشید، آن را در «در انتظار اقدام من» پیش‌نمایش می‌بینید و تأیید می‌کنید یا با ذکر دلیل برمی‌گردانید. در پیش‌نمایش چیزی ذخیره نمی‌شود. فرم پس از تأیید همه منتشر می‌شود.'],
                ])],
            ],
            'notes' => [
                'بعضی فرم‌ها برای هر فرد، تاریخ یا مورد فقط یک گزارش می‌پذیرند.',
                'هر فیلد فایل تا ' . convertToPersian(StoreFormFileAction::MAX_PER_FIELD) . ' فایل و هر گزارش تا ' . convertToPersian(intdiv(StoreFormFileAction::MAX_TOTAL_KB, 1024)) . ' مگابایت فایل می‌پذیرد.',
                '«در انتظار اقدام من» گزارش‌هایی که باید تأیید کنید، گزارش‌های برگشت‌خوردهٔ خودتان و فرم‌های منتظر تأیید انتشار شما را دارد.',
                'اگر همین فرم را در جای دیگری هم پیش‌نویس کرده باشید، با «ادامه روی پیش‌نویس موجود» نوشته‌های این صفحه حفظ می‌شود.',
            ],
        ];
    }

    public static function history(array $history, User $viewer): array
    {
        $names = collect([$viewer->id => $viewer->name]);
        $others = array_diff(array_unique(array_column($history, 'by')), [$viewer->id]);

        if ($others) {
            $names = $names->union(User::getCachedActiveOptions());
            $missing = array_filter($others, fn(int $id) => !$names->has($id));

            if ($missing) $names = $names->union(User::query()->whereKey($missing)->pluck('name', 'id'));
        }

        return array_reverse(array_map(fn(array $entry) => [
            'action' => $entry['action'],
            'label' => __("resources/form/strings.history.actions.{$entry['action']}"),
            'name' => $names->get($entry['by']) ?? self::DEPARTED,
            'date' => toJalali($entry['at'], 'j F Y، H:i'),
            'note' => $entry['note'] ?? null,
        ], $history));
    }

    public static function notice(FormSubmissionStatus $status, array $entries): ?array
    {
        $resent = $status === FormSubmissionStatus::Submitted;

        if (!$resent && !in_array($status, [FormSubmissionStatus::Returned, FormSubmissionStatus::Cancelled], true)) return null;

        $action = $resent ? FormSubmissionStatus::Returned->value : $status->value;
        $entry = Arr::first($entries, fn(array $entry) => $entry['action'] === $action);

        return $entry && $resent ? [...$entry, 'label' => 'دلیل برگشت پیشین'] : $entry;
    }

    public static function decisionMessage(FormSubmissionStatus $status): array
    {
        return [
            __("resources/form/strings.decisions.{$status->value}"),
            in_array($status, [FormSubmissionStatus::Submitted, FormSubmissionStatus::Approved], true) ? 'success' : 'warning',
        ];
    }

    public static function model(string $path, bool $live): ComponentAttributeBag
    {
        return new ComponentAttributeBag([$live ? 'wire:model.live' : 'wire:model' => $path]);
    }

    public static function candidates(array $options): array
    {
        return array_map(fn(int|string $key, string $label) => ['id' => $key, 'name' => $label], array_keys($options), $options);
    }

    public static function people(array $people, mixed $current): array
    {
        if (filled($current) && !in_array($current, array_column($people, 'value'))) {
            $people[] = ['value' => (int) $current, 'label' => self::DEPARTED];
        }

        return $people;
    }

    public static function scale(): array
    {
        return array_map(convertToPersian(...), range(0, 10));
    }

    public static function lastYear(): int
    {
        return jdate()->getYear() + 5;
    }

    public static function references(array $fields, array $extra = []): array
    {
        return collect($fields)
            ->flatMap(fn(array $field) => [$field, ...($field['fields'] ?? [])])
            ->flatMap(fn(array $field) => array_filter([$field['show_if']['field'] ?? null, ...($field['calc']['args'] ?? [])]))
            ->merge(array_filter($extra))
            ->flip()
            ->all();
    }

    public static function hints(array $fields, array $carried, ?array $entered = null): array
    {
        $byKey = array_column($fields, null, 'key');
        $hints = [];

        foreach ($fields as $field) {
            $key = $field['key'];

            if (($field['calc']['op'] ?? null) === 'running_total') $hints[$key] = __('resources/form/strings.hints.totals_note');
            if (!isset($carried[$key])) continue;

            $source = $byKey[$field['carry_from']] ?? $field;

            if (in_array($source['type'], ['choice', 'multi_choice'], true) && array_diff((array) $carried[$key], array_column($source['options'] ?? [], 'key'))) continue;

            $was = self::text($source, $carried[$key]);

            if ($entered === null || !isset($entered[$key]) || self::text($field, $entered[$key]) !== $was) {
                $hints[$key] = __('resources/form/strings.hints.previous', ['value' => $was]);
            }
        }

        return $hints;
    }

    public static function lateHint(array $settings, ?int $returnedId): array
    {
        $field = $settings['date_field'] ?? null;
        $late = $settings['late_days'] ?? null;

        if ($returnedId || !$field || $late === null) return [];

        return [$field => __('resources/form/strings.hints.late_limit', ['date' => toJalali(today()->subDays($late), 'j F Y')])];
    }

    public static function report(FormSubmission $submission): array
    {
        $definition = $submission->revision->definition;
        $answers = $submission->answers ?? [];
        $engine = app(AnswerEngine::class);
        $found = app(SeriesLookup::class)->forReport($submission, $definition, $submission->revision->settings ?? []);

        return self::answers(
            $definition['fields'],
            $found['totals'] ? $engine->compute($definition, $answers, $found['totals']) : $answers,
            $engine->visibility($definition, $answers),
            self::files($answers, $submission->id),
            hints: self::hints($definition['fields'], $found['carried'], $answers),
            units: self::units($definition['fields']),
        );
    }

    public static function units(array $fields): array
    {
        $types = FieldCatalog::types($fields);

        return collect($fields)
            ->flatMap(fn(array $field) => [$field, ...($field['fields'] ?? [])])
            ->mapWithKeys(fn(array $field) => [$field['key'] => match (true) {
                $field['type'] === 'duration' => __('resources/form/strings.units.minutes'),
                ($field['calc']['op'] ?? null) === 'duration' => __('resources/form/strings.units.' . (($types[$field['calc']['args'][0]] ?? null) === 'date' ? 'days' : 'minutes')),
                default => null,
            }])
            ->filter()
            ->all();
    }

    public static function calculated(array $fields, array $values, string $prefix = ''): array
    {
        $found = [];

        foreach ($fields as $field) {
            $key = $field['key'];

            if ($field['type'] === 'calculated') {
                $found[$prefix . $key] = convertToPersian($values[$key] ?? null) ?? '';
            } elseif ($field['type'] === 'rows') {
                foreach ($values[$key] ?? [] as $row) {
                    $found += self::calculated($field['fields'], $row, "{$prefix}{$key}.{$row['_id']}.");
                }
            }
        }

        return $found;
    }

    public static function files(array $answers, int $submissionId): array
    {
        $files = [];

        foreach (FillRules::files($answers) as $id => [$slot, $file]) {
            $files[$slot][] = [
                'id' => $id,
                'name' => $file['name'],
                'image' => str_starts_with($file['mime'] ?? '', 'image/'),
                'size' => convertToPersian((string) max(1, (int) round($file['size'] / 1024))) . ' کیلوبایت',
                'url' => route('form.file', [$submissionId, $id]),
            ];
        }

        return $files;
    }

    public static function answers(array $fields, array $values, array $visible, array $files, string $prefix = '', array $hints = [], array $units = []): array
    {
        $items = [];

        foreach ($fields as $field) {
            $spot = $prefix . $field['key'];

            if ($field['type'] === 'note' || $field['type'] === 'prefilled' || !($visible[$spot] ?? false)) continue;

            $value = $values[$field['key']] ?? null;

            $items[] = [
                'spot' => $spot,
                'label' => $field['label'],
                'type' => $field['type'],
                'wide' => ($field['width'] ?? 'full') !== 'half' || $field['type'] === 'rows' || $field['type'] === 'heading',
                'text' => $value === null || in_array($field['type'], ['rows', 'file'], true) ? null : trim(self::text($field, $value) . ' ' . ($units[$field['key']] ?? '')),
                'files' => $files[$spot] ?? [],
                'hint' => $hints[$spot] ?? null,
                'rows' => $field['type'] === 'rows'
                    ? array_map(fn(array $row) => self::answers($field['fields'], $row, $visible, $files, "{$spot}.{$row['_id']}.", units: $units), $value ?? [])
                    : [],
            ];
        }

        return $items;
    }

    private static function text(array $field, mixed $value): string
    {
        $labels = array_column($field['options'] ?? [], 'label', 'key');

        return match ($field['type']) {
            'choice', 'multi_choice' => implode('، ', array_map(fn($key) => $labels[$key] ?? $key, (array) $value)),
            'boolean' => __('resources/form/strings.' . ($value ? 'yes' : 'no')),
            'person' => (string) $value['name'],
            'date' => toJalali($value, 'j F Y'),
            'integer', 'decimal', 'slider', 'scale', 'duration', 'calculated', 'time' => (string) convertToPersian($value),
            default => (string) $value,
        };
    }
}
