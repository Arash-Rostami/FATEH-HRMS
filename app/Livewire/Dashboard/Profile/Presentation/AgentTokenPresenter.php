<?php

namespace App\Livewire\Dashboard\Profile\Presentation;

use App\Livewire\Dashboard\Profile\Actions\CreateAgentTokenAction;
use App\Models\User;
use App\Services\Mcp\Contracts\AgentModule;
use App\Services\Mcp\Contracts\AgentTool;
use App\Services\Mcp\Modules\Notify\NotifyModule;
use App\Services\McpService;
use App\Traits\Livewire\FormatsMeters;
use Illuminate\Support\Str;

class AgentTokenPresenter
{
    use FormatsMeters;

    private ?array $abilityList = null;

    private const LABELS = [
        'contact:read' => 'خواندن پیام‌های خصوصی',
        'contact:write' => 'ارسال پیام خصوصی و ویرایش پیام‌های اخیر شما',
        'channel:read' => 'خواندن پیام‌های گروه‌ها',
        'channel:write' => 'ارسال پیام در گروه‌ها و ویرایش پیام‌های اخیر شما',
        'announce:read' => 'خواندن اعلان‌ها',
        'reminder:read' => 'خواندن یادآورهای شما',
        'reminder:write' => 'ایجاد یادآور جدید',
        'calendar:read' => 'خواندن رویدادهای تقویم',
        'calendar:write' => 'ایجاد رویداد شخصی در تقویم',
        'taskboard:read' => 'خواندن وظایفی که اجازهٔ دیدنشان را دارید',
        'taskboard:write' => 'ایجاد وظیفهٔ شخصی جدید و نوشتن نظر روی وظایفی که می‌بینید',
        'ths:read' => 'خواندن تیکت‌هایی که اجازهٔ دیدنشان را دارید',
        'ths:write' => 'ثبت تیکت جدید',
        'reservation:read' => 'خواندن رزروهای شما و بررسی منابع آزاد',
        'reservation:write' => 'ثبت رزرو جدید برای شما',
        'faq:read' => 'خواندن پرسش‌های متداول',
        'notify:read' => 'خواندن فهرست اعلان‌های زنگوله',
        'projects:read' => 'خواندن پروژه‌هایی که اجازهٔ دیدنشان را دارید',
        'projects:write' => 'ایجاد وظیفه در پروژه‌هایی که می‌بینید',
    ];

    private const MODULE_LABELS = [
        'contact' => 'پیام‌های خصوصی',
        'channel' => 'گروه‌ها',
        'announce' => 'اعلان‌ها',
        'reminder' => 'یادآورها',
        'calendar' => 'تقویم کاری',
        'taskboard' => 'وظایف',
        'ths' => 'تیکت‌ها',
        'reservation' => 'رزرو منابع',
        'faq' => 'پرسش‌های متداول',
        'notify' => 'اعلان‌های زنگوله',
        'projects' => 'پروژه‌ها',
    ];

    private const READ_PHRASES = [
        'contact' => 'پیام‌های خصوصی',
        'channel' => 'پیام‌های گروه‌ها',
        'announce' => 'اعلانات',
        'reminder' => 'یادآورها',
        'calendar' => 'رویدادهای تقویم',
        'taskboard' => 'وظایف شما و وظایفی که اجازهٔ دیدنشان را دارید',
        'ths' => 'تیکت‌های خودتان و هر تیکتی که اجازهٔ دیدنش را دارید',
        'reservation' => 'رزروهای خودتان و منابع آزاد قابل رزرو برای شما',
        'faq' => 'پرسش‌های متداول سازمان',
        'notify' => 'فهرست اعلان‌های زنگولهٔ شما، فقط از بخش‌هایی که خودتان هم اجازه می‌دهید',
        'projects' => 'پروژه‌هایی که اجازهٔ دیدنشان را دارید، با پیشرفت، نام اعضا و وظایفشان',
    ];

    private const PROMPTS = [
        'contact' => [
            'بگو از کدام همکاران پیام خوانده‌نشده دارم.',
            'آخرین پیام‌های گفت‌وگوی من با [نام همکار] را خلاصه کن.',
            'برای [نام همکار] یک پیام کوتاه آماده کن و پیش‌نویس را به من نشان بده.',
        ],
        'channel' => ['پیام‌های امروز گروه [نام گروه] را خلاصه کن و موارد مهم را جدا بنویس.'],
        'announce' => ['اعلان‌های خوانده‌نشدهٔ من را بگو.'],
        'reminder' => ['برای جلسهٔ [روز] ساعت [ساعت] یک یادآور بساز.'],
        'calendar' => ['رویدادهای این هفتهٔ تقویمم را بگو.'],
        'taskboard' => ['وظایف باز من را بر اساس اولویت بگو.'],
        'ths' => ['وضعیت تیکت‌های من را بگو؛ برای ثبت تیکت جدید، ابتدا واحدها و انواع درخواست را از فهرست گزینه‌ها بخوان.'],
        'reservation' => ['رزروهای پیش‌رو و منابع آزاد فردا را بگو.'],
        'faq' => ['پاسخ پرسش‌های متداول دربارهٔ [موضوع] را پیدا کن.'],
        'notify' => ['اعلان‌های خوانده‌نشدهٔ زنگولهٔ من را بگو.'],
        'projects' => ['پیشرفت پروژه‌های فعال من را بگو و موارد عقب‌افتاده را جدا کن.'],
    ];

    private const TASKSHEET_PHRASE = ' و گزارش عملکرد شخصی (تسک‌شیت)';

    private const WRITE_PHRASES = [
        'contact' => 'از طرف شما پیام خصوصی بفرستد و پیام‌های اخیر خودتان را ویرایش کند',
        'channel' => 'از طرف شما در گروه‌ها پیام بفرستد و پیام‌های اخیر خودتان را ویرایش کند',
        'reminder' => 'یادآور شخصی بسازد',
        'calendar' => 'رویداد خصوصی در تقویم ثبت کند',
        'taskboard' => 'وظیفهٔ شخصی جدید بسازد و از طرف شما روی وظایفی که می‌بینید نظر بنویسد (افراد مرتبط با وظیفه اعلان می‌گیرند)',
        'projects' => 'در پروژه‌هایی که می‌بینید وظیفهٔ جدید بسازد',
        'ths' => 'تیکت جدید ثبت کند',
        'reservation' => 'با رعایت همهٔ قوانین رزرو و بدون استثنای مدیریتی، منبعی را برای شما رزرو کند',
    ];

    public function rows(User $user): array
    {
        return $user->mcpTokens()
            ->select(['id', 'tokenable_id', 'tokenable_type', 'name', 'abilities', 'last_used_at', 'expires_at'])
            ->orderByRaw('(expires_at > ?) DESC', [now()])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(function ($token): array {
                $expired = $token->expires_at?->isPast() ?? false;
                $daysLeft = $expired ? null : (int) ceil(now()->diffInHours($token->expires_at, false) / 24);

                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'abilities' => array_map(fn (string $ability): string => self::LABELS[$ability] ?? $ability, $token->abilities ?? []),
                    'expired' => $expired,
                    'waiting' => !$expired && $token->last_used_at === null,
                    'connected' => !$expired && $token->last_used_at !== null,
                    'expires' => toJalali($token->expires_at, 'Y/m/d'),
                    'expiryNote' => match (true) {
                        $daysLeft === null || $daysLeft > User::MCP_EXPIRY_NOTICE_DAYS => null,
                        $token->expires_at->isToday() => 'اعتبار امروز تمام می‌شود',
                        $daysLeft === 1 => 'تا ۲۴ ساعت دیگر اعتبار دارد',
                        default => 'تا ' . convertToPersian((string) $daysLeft) . ' روز دیگر اعتبار دارد',
                    },
                    'lastUsed' => $token->last_used_at ? toJalali($token->last_used_at) : 'هنوز استفاده نشده',
                ];
            })
            ->all();
    }

    public function connection(?string $token = null): array
    {
        $endpoint = url('/mcp');
        $header = 'Authorization: Bearer ' . ($token ?? '<token>');
        $name = McpService::serverKey();
        $tokenVar = Str::upper(str_replace('-', '_', $name)) . '_MCP_TOKEN';
        $tokenVar = (ctype_digit($tokenVar[0]) ? 'MCP_' : '') . $tokenVar;
        $prompt = "read -rsp 'MCP token: ' {$tokenVar} && printf '\\n' && export {$tokenVar} && ";
        $shellHeader = 'Authorization: Bearer $' . $tokenVar;

        return [
            ['label' => 'نشانی سرور', 'value' => $endpoint],
            ['label' => 'روش اتصال', 'value' => 'Streamable HTTP'],
            ['label' => 'سربرگ اتصال', 'value' => $header, 'secret' => true],
            ['label' => 'Claude Code در Bash یا Git Bash', 'value' => "{$prompt}claude mcp add --transport http {$name} {$endpoint} --header \"{$shellHeader}\"", 'client' => 'claude'],
            ['label' => 'OpenAI Codex در Bash یا Git Bash', 'value' => "{$prompt}codex mcp add {$name} --url {$endpoint} --bearer-token-env-var {$tokenVar}", 'client' => 'codex'],
            ['label' => 'Gemini CLI در Bash یا Git Bash', 'value' => "{$prompt}gemini mcp add --transport http --header \"{$shellHeader}\" {$name} {$endpoint}", 'client' => 'gemini'],
            ['label' => 'فایل mcp.json برای Cursor', 'value' => json_encode(
                ['mcpServers' => [$name => ['url' => $endpoint, 'headers' => ['Authorization' => 'Bearer ' . ($token ?? '<token>')]]]],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
            ), 'secret' => true, 'client' => 'cursor'],
            ['label' => 'فایل تنظیمات برای اتصال stdio', 'value' => json_encode(
                ['mcpServers' => [$name => ['command' => 'npx', 'args' => ['mcp-remote', $endpoint, '--header', 'Authorization:${AUTH_HEADER}'], 'env' => ['AUTH_HEADER' => 'Bearer ' . ($token ?? '<token>')]]]],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
            ), 'secret' => true, 'client' => 'stdio'],
        ];
    }

    public function capacity(array $rows): array
    {
        $used = count(array_filter($rows, fn (array $row): bool => !$row['expired']));
        $cap = CreateAgentTokenAction::MAX_LIVE_TOKENS;
        $full = $used >= $cap;

        return [
            'used' => $used,
            'cap' => $cap,
            'pct' => min(100, (int) round($used * 100 / $cap)),
            'full' => $full,
            'tone' => $this->meterTone($full),
        ];
    }

    public function prompts(): array
    {
        return array_merge(...array_map(fn (string $key): array => self::PROMPTS[$key] ?? [], $this->moduleKeys()));
    }

    public function readSummary(): string
    {
        return $this->phrases(self::READ_PHRASES, fn (string $key): bool => true);
    }

    public function writeSummary(): string
    {
        $abilities = $this->abilities();

        return $this->phrases(self::WRITE_PHRASES, fn (string $key): bool => in_array(McpService::abilityFor($key, AgentTool::WRITE), $abilities, true));
    }

    private function phrases(array $map, callable $include): string
    {
        return collect($this->moduleKeys())
            ->filter(fn (string $key): bool => isset($map[$key]) && $include($key))
            ->map(fn (string $key): string => $map[$key] . ($map === self::READ_PHRASES && $key === 'taskboard' && !tenantOff('tasksheet') ? self::TASKSHEET_PHRASE : ''))
            ->implode('، ');
    }

    public function guide(): array
    {
        return [
            'ساخت' => [
                ['title' => '۱. کلید دسترسی بسازید', 'text' => 'برای کلید یک نام بنویسید، مثلاً «دستیار لپ‌تاپ». مدت اعتبار را انتخاب کنید و «ساخت کلید» را بزنید. برای شروع، «فقط خواندن» را انتخاب کنید.'],
                ['title' => '۲. کلید را کپی کنید', 'text' => 'کلید فقط همین بار نمایش داده می‌شود. پیش از بستن کادر، آن را کپی کنید و در جای امن نگه دارید.'],
            ],
            'اتصال' => [
                ['title' => '۳. تنظیمات دستیار را باز کنید', 'text' => 'در برنامهٔ دستیار، بخش سرورهای MCP را باز کنید و برای اتصال مستقیم، نوع Streamable HTTP را انتخاب کنید.'],
                ['title' => '۴. اطلاعات اتصال را وارد کنید', 'text' => 'نشانی سرور و سربرگ Authorization را از «تنظیمات اتصال» بردارید. در مقدار سربرگ، کلید را بعد از Bearer با یک فاصله وارد کنید.'],
                ['title' => '۵. نمونهٔ برنامهٔ خود را ببینید', 'text' => 'در «تنظیمات اتصال»، برنامهٔ دستیار را انتخاب کنید. برای Cursor یا اتصال stdio، نمونه را در فایل تنظیمات همان برنامه بگذارید. برای نمونه‌های خط فرمان، کلید را وقتی ترمینال خواست وارد کنید.'],
            ],
            'آزمایش' => [
                ['title' => '۶. اتصال را امتحان کنید', 'text' => 'یکی از درخواست‌های زیر را کپی کنید و به دستیار بدهید. اگر دستیار اطلاعات شما را نشان داد، اتصال درست است.'],
            ],
            'رفع مشکل' => [
                ['title' => '۷. اگر وصل نشد', 'text' => 'در خطای ۴۰۱، کلید و اعتبار آن را بررسی کنید. در خطای ۴۰۴، نشانی را بررسی کنید و مطمئن شوید قابلیت برای سازمانتان فعال است. در خطای ۴۲۹، یک دقیقه صبر کنید و دوباره تلاش کنید.'],
            ],
            'امنیت' => [
                ['title' => '۸. از کلید دسترسی محافظت کنید', 'text' => 'کلید را برای کسی نفرستید. اگر کلید در اختیار فرد دیگری قرار گرفت یا دستگاهتان را گم کردید، آن را لغو کنید. برای ادامهٔ اتصال پیش از پایان اعتبار، کلید تازه بسازید و در برنامهٔ دستیار وارد کنید.'],
                ['title' => '۹. پیش از ارسال یا ویرایش بررسی کنید', 'text' => 'دستیار ممکن است دستورهای داخل پیام دیگران را اجرا کند. فقط در صورت نیاز دسترسی نوشتن بدهید و پیش‌نویس یا تغییر پیشنهادی دستیار را پیش از ارسال یا ویرایش بررسی کنید.'],
            ],
        ];
    }

    public function moduleOptions(): array
    {
        $abilities = $this->abilities();

        return array_map(
            fn (AgentModule $module): array => [
                'key' => $module->key(),
                'label' => self::MODULE_LABELS[$module->key()] ?? $module->key(),
                'writable' => in_array(McpService::abilityFor($module->key(), AgentTool::WRITE), $abilities, true),
            ],
            $this->modules(),
        );
    }

    public function moduleKeys(): array
    {
        return array_map(fn (AgentModule $module): string => $module->key(), $this->modules());
    }

    public function abilityOptions(): array
    {
        $keys = $this->moduleKeys();

        return array_map(
            fn (string $ability): array => ['value' => $ability, 'label' => self::LABELS[$ability] ?? $ability],
            array_values(array_filter($this->abilities(), fn (string $ability): bool => in_array(McpService::moduleOf($ability), $keys, true))),
        );
    }

    private function abilities(): array
    {
        return $this->abilityList ??= McpService::abilities();
    }

    private function modules(): array
    {
        return array_values(array_filter(
            McpService::modules(),
            fn (AgentModule $module): bool => $module->key() !== 'notify' || $this->bellHasSource(),
        ));
    }

    private function bellHasSource(): bool
    {
        foreach (NotifyModule::BELL_KEY_MODULES as $module) {
            if (!tenantOff($module . ':mcp')) {
                return true;
            }
        }

        return false;
    }
}
