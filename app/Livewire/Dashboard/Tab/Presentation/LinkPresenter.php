<?php

namespace App\Livewire\Dashboard\Tab\Presentation;

use App\Enums\LinkIcon;
use App\Models\Link;
use Illuminate\Support\Collection;
use Illuminate\Support\Js;

class LinkPresenter
{
    public function cardData(Link $link, string $kind, string $ip = ''): array
    {
        $isInternal = $kind === 'internal';
        $resolved = $this->absoluteUrl((string) ($isInternal ? $link->resolvedUrl($ip) : $link->url));
        $internal = $isInternal ? $link->resolvedIsInternal($ip) : false;

        return [
            'resolved' => $resolved,
            'internal' => $internal,
            'target' => $internal ? '_self' : '_blank',
            'glyph' => $isInternal ? 'link' : 'open_in_new',
            'pickedIcon' => LinkIcon::tryFrom((string) $link->icon_description),
            'clickPayload' => Js::from([
                'id' => $link->id,
                'title' => $link->url_title,
                'url' => $resolved,
                'icon' => $link->icon_description,
                'internal' => $internal,
            ]),
        ];
    }

    public function launchData(Collection $internalLinks, Collection $externalLinks): array
    {
        return [
            'sections' => [
                ['icon' => 'dataset_linked', 'label' => 'مسیرهای داخلی', 'kind' => 'internal', 'links' => $internalLinks],
                ['icon' => 'public', 'label' => 'پیوندهای بیرونی', 'kind' => 'external', 'links' => $externalLinks],
            ],
            'hasLinks' => $internalLinks->isNotEmpty() || $externalLinks->isNotEmpty(),
        ];
    }

    public function launchLinkData(Link $link, string $kind, string $ip, int &$hk): array
    {
        $card = $this->cardData($link, $kind, $ip);
        $hk++;

        return [
            'resolved' => $card['resolved'],
            'internal' => $card['internal'],
            'hotkey' => $hk <= 9 ? $hk : null,
            'target' => $card['target'],
            'rel' => $card['internal'] ? '' : 'noopener noreferrer',
            'initial' => mb_substr(trim((string) ($link->url_title ?? '')), 0, 1),
            'pickedIcon' => $card['pickedIcon'],
            'clickPayload' => $card['clickPayload'],
        ];
    }

    public function viewModes(): array
    {
        return [
            ['value' => 'rail', 'icon' => 'view_carousel', 'title' => 'نمای ریلی'],
            ['value' => 'launch', 'icon' => 'apps', 'title' => 'نمای شبکه‌ای'],
        ];
    }

    public function sectionTabs(): array
    {
        return array_map(fn(array $tab) => $tab + [
            'alpine' => "showSection('{$tab['id']}')",
            'activeExpr' => "mobileSection === '{$tab['id']}'",
        ], [
            ['id' => 'internal', 'icon' => 'dataset_linked', 'label' => 'داخلی'],
            ['id' => 'external', 'icon' => 'public', 'label' => 'خارجی'],
        ]);
    }

    public function emptyState(string $kind, string $search, ?int $open): ?array
    {
        if ($search !== '') {
            return ['key' => "links-{$kind}-empty-filtered", 'icon' => 'search_off', 'title' => 'نتیجه‌ای یافت نشد', 'description' => 'عبارت جستجو را تغییر دهید.'];
        }

        if ($open) {
            return null;
        }

        return $kind === 'internal'
            ? ['key' => 'links-internal-empty', 'icon' => 'link_off', 'title' => 'هیچ سامانه داخلی تعریف نشده', 'description' => 'سامانه‌های درون‌سازمانی توسط مدیر تعریف می‌شوند.']
            : ['key' => 'links-external-empty', 'icon' => 'public_off', 'title' => 'هیچ سامانه خارجی تعریف نشده', 'description' => 'سامانه‌های اینترنتی توسط مدیر تعریف می‌شوند.'];
    }

    private function absoluteUrl(string $url): string
    {
        return $url === '' || preg_match('~^(?:[/#?]|(?:mailto|tel):|[a-z][a-z0-9+.-]*:(?!\d{1,5}(?:[/?#]|$)))~i', $url)
            ? $url
            : 'http://' . $url;
    }
}