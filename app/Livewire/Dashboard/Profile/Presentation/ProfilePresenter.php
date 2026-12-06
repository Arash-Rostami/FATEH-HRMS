<?php

namespace App\Livewire\Dashboard\Profile\Presentation;

use App\Enums\Position;
use App\Models\SkillUser;
use App\Models\User;
use App\Traits\Livewire\FormatsMeters;

class ProfilePresenter
{
    use FormatsMeters;

    private const FIELDS = [
        'gender' => ['جنسیت', 'form.gender', 2],
        'marital_status' => ['وضعیت تأهل', 'form.marital_status', 2],
        'id_card_number' => ['شماره ملی', 'form.id_card_number', 2],
        'degree' => ['مدرک تحصیلی', 'form.degree', 3],
        'field' => ['رشته تحصیلی', 'form.field', 3],
        'birthdate' => ['تاریخ تولد', 'form.birthYear', 2],
        'cellphone' => ['تلفن همراه', 'form.cellphone', 3],
        'address' => ['آدرس', 'form.address', 3],
        'department_id' => ['واحد', null, null],
        'insurance' => ['شماره بیمه', 'form.insurance', 3],
        'emergency_phone' => ['شمارهٔ تماس اضطراری', 'form.emergency_phone', 3],
    ];

    private const TENANT_FLAGS = [
        'tickets' => 'ths',
        'agent' => 'mcp',
        'appreciations' => 'status:appreciations',
    ];

    public function avatarUrl(User $user): ?string
    {
        return $user->getProfileImageUrl() ?? $user->getInitialsAvatarUrl();
    }

    public function completion(User $user): int
    {
        $filled = collect(self::FIELDS)
            ->keys()
            ->filter(fn (string $field) => $this->isFilled($user, $field))
            ->count();

        return (int) self::percent($filled, count(self::FIELDS));
    }

    public function missingFieldLabels(User $user): array
    {
        return collect(self::FIELDS)
            ->reject(fn (array $row, string $field) => $this->isFilled($user, $field))
            ->map(fn (array $row) => ['label' => $row[0], 'field' => $row[1], 'step' => $row[2]])
            ->values()
            ->all();
    }

    public function departmentName(User $user): string
    {
        return $user->profile?->department?->displayLabel() ?? 'واحد عمومی';
    }

    public function divisionName(User $user): ?string
    {
        return $this->detail($user, 'unit');
    }

    public function sectionName(User $user): ?string
    {
        return $this->detail($user, 'section');
    }

    public function lastSeen(User $user): string
    {
        return $user->last_seen ? toJalaliRelative($user->last_seen) : 'هم‌اکنون';
    }

    public function memberSince(User $user): string
    {
        $date = $user->profile?->start_date ?? $user->created_at;

        if (! $date) {
            return 'تازه';
        }

        $diff = now()->diff($date);

        $parts = array_filter([
            $diff->y ? convertToPersian($diff->y).' سال' : null,
            $diff->m ? convertToPersian($diff->m).' ماه' : null,
        ]);

        if ($parts) {
            return implode(' و ', $parts);
        }

        return $diff->d ? convertToPersian($diff->d).' روز' : 'تازه';
    }

    public function bioSnippet(User $user): ?string
    {
        $about = $user->profile?->about_me;

        $text = is_array($about)
            ? collect($about)->map(fn ($value) => implode(', ', (array) $value))->implode(' | ')
            : (string) $about;

        return filled($text) ? $text : null;
    }

    public function position(User $user): string
    {
        return $this->detail($user, 'display_title')
            ?? Position::tryFrom($user->profile?->position ?? '')?->getLabel()
            ?? Position::Employee->getLabel();
    }

    public function newBadgeVisible(): bool
    {
        return now()->lt(SkillUser::newBadgeUntil());
    }

    public function tabs(): array
    {
        return array_filter([
            'info' => ['label' => 'اطلاعات فردی', 'icon' => 'person', 'sub' => 'مشخصات و تماس', 'title' => 'ویرایش اطلاعات فردی', 'component' => 'dashboard.profile.info', 'key' => 'tab-info', 'lazy' => false],
            'details' => ['label' => 'اطلاعات تکمیلی', 'icon' => 'list_alt', 'sub' => 'سوابق کاری و اطلاعات تکمیلی', 'title' => 'اطلاعات تکمیلی پرسنلی', 'component' => 'dashboard.profile.details', 'key' => 'tab-details', 'lazy' => 'on-load'],
            'skills' => ['label' => 'استعدادها', 'icon' => 'military_tech', 'sub' => 'مهارت‌ها و تخصص‌ها', 'title' => 'استعدادها و مهارت‌ها', 'component' => 'dashboard.profile.skills', 'key' => 'tab-skills', 'lazy' => 'on-load', 'isNew' => $this->newBadgeVisible()],
            'about' => ['label' => 'درباره من', 'icon' => 'psychology', 'sub' => 'معرفی کوتاه و علایق', 'title' => 'درباره من', 'component' => 'dashboard.profile.about', 'key' => 'tab-about', 'lazy' => 'on-load'],
            'appreciations' => ['label' => 'قدردانی‌ها', 'icon' => 'volunteer_activism', 'sub' => 'دریافت‌شده و ارسال‌شده', 'title' => 'قدردانی‌ها', 'component' => 'dashboard.profile.appreciations', 'key' => 'tab-appreciations', 'lazy' => false],
            'documents' => ['label' => 'مدارک و اسناد', 'icon' => 'cloud_upload', 'sub' => 'بارگذاری و پیگیری مدارک', 'title' => 'مدیریت مدارک و مستندات', 'component' => 'dashboard.profile.documents', 'key' => 'tab-docs', 'lazy' => 'on-load'],
            'credentials' => ['label' => 'دسترسی و امنیت', 'icon' => 'vpn_key', 'sub' => 'اطلاعات ورود، رمز عبور و کد امضا', 'title' => 'دسترسی‌ها و امنیت حساب', 'component' => 'dashboard.profile.credentials', 'key' => 'tab-creds', 'lazy' => 'on-load'],
            'agent' => ['label' => 'دستیار', 'icon' => 'smart_toy', 'sub' => 'اتصال دستیار هوشمند به حساب', 'title' => 'اتصال دستیار', 'component' => 'dashboard.profile.agent', 'key' => 'tab-agent', 'lazy' => 'on-load', 'ai' => true],
            'tickets' => ['label' => 'پشتیبانی و تیکت‌ها', 'icon' => 'support_agent', 'sub' => 'پیگیری تیکت‌ها و بازخوردها', 'title' => 'پشتیبانی و تیکت‌های من', 'component' => 'dashboard.profile.tickets', 'key' => 'tab-tickets', 'lazy' => 'on-load'],
            'notifications' => ['label' => 'اعلان‌ها و یادآوری‌ها', 'icon' => 'notifications', 'sub' => 'پیگیری پیام‌ها و موعدها', 'title' => 'اعلان‌ها و یادآوری‌های من', 'component' => 'dashboard.profile.notifications', 'key' => 'tab-notifications', 'lazy' => 'on-load'],
            'onboarding' => ['label' => 'آنبوردینگ', 'icon' => 'apartment', 'sub' => 'آشنایی با شرکت', 'title' => 'آنبوردینگ (آشنایی با شرکت)', 'component' => 'dashboard.profile.onboarding', 'key' => 'tab-onboarding', 'lazy' => 'on-load'],
            'settings' => ['label' => 'تنظیمات', 'icon' => 'tune', 'sub' => 'تنظیمات شخصی و تمرکز', 'title' => 'تنظیمات', 'component' => 'dashboard.profile.settings', 'key' => 'tab-settings', 'lazy' => 'on-load'],
        ], fn (string $tab) => !tenantOff(self::TENANT_FLAGS[$tab] ?? $tab), ARRAY_FILTER_USE_KEY);
    }

    private function isFilled(User $user, string $field): bool
    {
        $value = $user->profile?->{$field};

        return $value !== null && $value !== '';
    }

    private function detail(User $user, string $key): ?string
    {
        $value = $user->profile?->detailsMap()->get($key);

        return filled($value) ? (string) $value : null;
    }
}
