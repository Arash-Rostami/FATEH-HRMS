<?php

namespace App\Livewire\Dashboard\Tab\Presentation;

use App\Models\Post;
use Illuminate\Support\Collection;

class PostsPresenter
{
    private const UNREAD_TINT = 'bg-[color-mix(in_srgb,var(--md-sys-color-primary)_9%,var(--md-sys-color-surface))]!';
    private const UNREAD_EDGE = 'border-s-4! border-s-[color:var(--md-sys-color-primary)]!';

    public function moduleLinks(): array
    {
        return [
            ['id' => 'feed', 'icon' => 'rss_feed', 'label' => 'اخبار و فیدها', 'condition' => !tenantOff('feed'), 'click' => '$dispatch(\'switch-tab\', { tab: \'feed\' })'],
        ];
    }

    public function row(Post $post, Collection $seenIds, Collection $unreadIds, ?int $selectedId): array
    {
        $isSeen = $seenIds->has($post->id);
        $isUnread = $unreadIds->has($post->id);

        return [
            'isFresh' => $post->isFresh(),
            'isUnread' => $isUnread,
            'unreadExpr' => var_export($isUnread, true),
            'selectedExpr' => var_export($selectedId === $post->id, true),
            'gridHalo' => $isUnread ? self::UNREAD_TINT : '',
            'listHalo' => $isUnread ? self::UNREAD_TINT . ' ' . self::UNREAD_EDGE : '',
            'seenVariant' => $isSeen ? 'neutral' : 'info',
            'seenIcon' => $isSeen ? 'check_circle' : 'new_releases',
            'seenLabel' => $isSeen ? 'دیده شد' : 'جدید',
            'seenColor' => $isSeen ? 'text-[var(--md-sys-color-tertiary)]' : 'text-[var(--md-sys-color-primary)]',
        ];
    }

    public function authorName(Post $post): string
    {
        return $post->user?->name ?? 'ادمین';
    }

    public function details(?Post $post): ?array
    {
        return $post ? [
            'plainTitle' => html_entity_decode(strip_tags($post->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'author' => $post->user?->name ?? 'ادمین سیستم',
            'shareTitle' => addslashes(superClean($post->title, 200)),
            'shareBody' => addslashes(superClean($post->body, 300)),
        ] : null;
    }
}
