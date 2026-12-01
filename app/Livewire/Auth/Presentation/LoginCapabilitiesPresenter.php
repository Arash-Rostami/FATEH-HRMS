<?php

namespace App\Livewire\Auth\Presentation;

use App\Livewire\Auth\Actions\SendLoginCodeAction;
use App\Models\Launchpad;
use App\Services\Ai\AiClient;
use Illuminate\Support\Collection;

class LoginCapabilitiesPresenter
{
    private const MIN_ITEMS = 3;

    private const FILL_COUNT = 12;

    public function items(): array
    {
        $items = $this->capabilities()
            ->filter(fn (array $item) => $item['enabled'])
            ->values();

        return $items->count() >= self::MIN_ITEMS
            ? $this->scatter($items)->all()
            : [];
    }

    public function ticker(): array
    {
        $items = array_reverse($this->items());

        return [
            'items' => $items,
            'repeat' => $items ? max(1, (int) ceil(self::FILL_COUNT / count($items))) : 0,
        ];
    }

    private function capabilities(): Collection
    {
        $launchpad = ! tenantOff('launchpad');

        return collect([
            ['psychology', 'قابلیت‌های هوشمند', true, $this->aiFeatures()],
            ['auto_awesome', 'AI', true, aiAssistantEnabled()],
            ['document_scanner', 'خوانش هوشمند اسناد', true, aiDocumentEnabled()],
            ['smart_toy', 'قابل اتصال به ایجنت شخصی', true, ! tenantOff('mcp')],
            ['lock_person', 'SSO', false, $launchpad && Launchpad::ssoSites() !== []],
            ['shield_lock', 'قفل چندلایه ماژول', false, ! config('locks.disabled')],
            ['pin', 'OTP', false, SendLoginCodeAction::available()],
            ['notifications_active', 'اعلانات چندکاناله هوشمند', false, $this->notifications()],
            ['rocket_launch', 'استقرار اپ درون برنامه ای', false, $launchpad],
            ['api', 'API اتصال خودکار', false, $launchpad],
            ['corporate_fare', 'Multi-Tenancy', false, true],
            ['devices', 'ماژول‌های کاملاً رسپانسیو', false, true],
            ['edit_document', 'CMS', false, true],
            ['install_mobile', 'قابل نصب', false, true],
            ['tune', 'قابل شخصی‌سازی کامل', false, true],
        ])->map(fn (array $c) => [
            'icon' => $c[0],
            'label' => $c[1],
            'ai' => $c[2],
            'enabled' => $c[3],
        ]);
    }

    private function scatter(Collection $items): Collection
    {
        [$ai, $rest] = $items->partition(fn (array $item) => $item['ai']);

        if ($ai->isEmpty() || $rest->isEmpty()) {
            return $items;
        }

        $groups = $rest->values()->split($ai->count());

        return $ai->values()->flatMap(
            fn (array $item, int $i) => [$item, ...($groups[$i] ?? collect())]
        );
    }

    private function notifications(): bool
    {
        return $this->mailOrSms() || $this->push();
    }

    private function mailOrSms(): bool
    {
        return ! tenantOff('notify')
            && (! tenantOff('notify:mail') || ! tenantOff('notify:sms'));
    }

    private function push(): bool
    {
        return filled(config('services.webpush.public'))
            && filled(config('services.webpush.private'))
            && filled(config('services.webpush.subject'))
            && (! tenantOff('channel') || ! tenantOff('contact'));
    }

    private function aiFeatures(): bool
    {
        return AiClient::isConfigured() && collect(config('modules'))->contains(
            fn (array $module) => in_array('ai', $module['views'] ?? [], true)
                && ! tenantOff($module['id'])
                && ! tenantOff("{$module['id']}:ai")
        );
    }
}
