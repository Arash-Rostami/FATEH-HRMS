<?php

namespace App\Livewire\Dashboard\Tab\Presentation;

use App\Enums\FeedCategory;
use App\Models\Comment;
use App\Models\Feed;
use App\Support\LotteryAccessPolicy;
use App\Traits\Livewire\FormatsMeters;
use App\Traits\Livewire\HasTimelineMonths;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

class FeedPresenter
{
    use FormatsMeters;
    use HasTimelineMonths;

    private const CATEGORY_LABELS = [
        'General'          => '📢 عمومی',
        'Event'            => '📅 رویداد',
        'Birthday'         => '🎂 تولد',
        'Work Anniversary' => '🏆 سالگرد کاری',
        'Poll'             => '📊 نظرسنجی',
    ];

    private const BAR_CLASSES = [
        'bg-[var(--md-sys-color-primary)]',
        'bg-[var(--tool-sapphire-bg)]',
        'bg-[var(--tool-gold-bg)]',
        'bg-[var(--tool-amethyst-bg)]',
    ];

    private array $meterMemo = [];
    private array $contentHtmlMemo = [];

    public function categoryValue(mixed $category): string
    {
        return (string) ($category?->value ?? $category);
    }

    public function editedPrefix(Feed $feed): string
    {
        return $feed->updated_at && $feed->created_at && $feed->updated_at->gt($feed->created_at->copy()->addMinute())
            ? 'به‌روزرسانی: '
            : '';
    }

    public function categoryEmoji(Feed $feed): string
    {
        return match ($this->categoryValue($feed->category)) {
            'General'          => '📢',
            'Event'            => '📅',
            'Birthday'         => '🎂',
            'Work Anniversary' => '🏆',
            'Poll'             => '📊',
            default            => '💬',
        };
    }

    public function categoryChips(iterable $categories): array
    {
        $tabs = [[
            'id' => 'all',
            'label' => 'همه',
            'alpine' => '$wire.filterByCategory(null)',
            'activeExpr' => '$wire.selectedCategory === null',
        ]];

        foreach ($categories as $category) {
            $js = Js::from($category);

            $tabs[] = [
                'id' => $category,
                'label' => self::CATEGORY_LABELS[$category] ?? $category,
                'alpine' => "\$wire.filterByCategory({$js})",
                'activeExpr' => "\$wire.selectedCategory === {$js}",
            ];
        }

        return $tabs;
    }

    public function categoryLabels(): array
    {
        return self::CATEGORY_LABELS;
    }

    public function feedFlags(Feed $feed): array
    {
        $isPoll   = $this->categoryValue($feed->category) === FeedCategory::Poll->value;
        $settings = $isPoll
            ? $feed->pollSettings()
            : ['mode' => 'single', 'comments' => true, 'reactions' => true];

        return [
            'isPoll'        => $isPoll,
            'showComments'  => !$isPoll || $settings['comments'],
            'showReactions' => !$isPoll || $settings['reactions'],
            'settings'      => $settings,
        ];
    }

    public function pollData(Feed $feed): array
    {
        $results     = $feed->pollResults();
        $secret      = $feed->poll_secret;
        $secretUntil = !empty($secret['until']) ? Carbon::parse($secret['until']) : null;
        $userVotes   = auth()->check()
            ? $feed->polls->where('user_id', auth()->id())->pluck('option_index')->map(static fn ($v) => (int) $v)->all()
            : [];

        return [
            'isMultiple'  => $feed->pollSettings()['mode'] === 'multiple',
            'options'     => $feed->pollChoices(),
            'total'       => $results['total'],
            'counts'      => $results['counts'],
            'userVotes'   => $userVotes,
            'secretUntil' => $secretUntil,
            'secret'      => $secret !== null,
            'showResults' => $secret !== null
                ? ($secretUntil?->isPast() ?? false)
                : (!auth()->check() || $userVotes !== [] || !LotteryAccessPolicy::canVote($feed)),
        ];
    }

    public function lotteryData(Feed $feed): ?array
    {
        $lottery = $feed->lotterySettings();

        if (!$lottery) return null;

        $winners = $lottery['winners'] ?? [];
        $present = count($feed->presentWinnerIds());
        $closesAt = Carbon::parse($lottery['closes_at']);
        $choices = $feed->pollChoices();
        $pool = array_filter(array_map(static fn ($index) => $choices[$index] ?? null, $lottery['pool'] ?? []));

        return [
            'drawn' => $winners ? $this->jalaliDateTime(Carbon::parse($winners[0]['at'])) : null,
            'winners' => $winners,
            'finished' => $present >= ($lottery['planned'] ?? 1),
            'delayed' => !$winners && $closesAt->copy()->endOfDay()->isPast(),
            'prize' => $lottery['prize'] ?? null,
            'participants' => $lottery['participants'] ?? null,
            'closes' => $this->jalaliDateTime($closesAt),
            'rule' => !$winners ? null : ($pool ? 'رأی‌دهندگان «' . implode('»، «', $pool) . '»' : 'همهٔ رأی‌دهندگان'),
            'canRun' => LotteryAccessPolicy::canRun($feed, auth()->user()),
            'title' => $feed->lotteryTitle(),
        ];
    }

    public function hasRunnableLottery(iterable $feeds): bool
    {
        $user = auth()->user();

        foreach ($feeds as $feed) {
            if (LotteryAccessPolicy::canRun($feed, $user)) return true;
        }

        return false;
    }

    public function optionState(int $index, array $pollData): array
    {
        $count = $pollData['counts'][$index] ?? 0;

        return [
            'count'  => $count,
            'pct'    => (int) self::percent($count, $pollData['total']),
            'isMine' => in_array($index, $pollData['userVotes'], true),
        ];
    }

    public function avatarUrl(?Model $user): string
    {
        return (string) ($user?->getProfileImageUrl() ?? $user?->getInitialsAvatarUrl() ?? asset('images/default-avatar.png'));
    }

    public function commentMeta(Comment $comment, ?int $editingCommentId): array
    {
        return [
            'user'      => $comment->user,
            'isOwner'   => auth()->id() === $comment->user_id,
            'isEditing' => $editingCommentId === $comment->id,
            'ago'       => convertToPersian(toJalaliRelative($comment->created_at)),
            'date'      => $comment->created_at ? convertToPersian(toJalali($comment->created_at, 'j F Y')) : '',
        ];
    }

    public function mediaGrid(array $media): array
    {
        $items  = array_values(array_filter($media));
        $count  = count($items);
        $cols   = $count > 1 ? 2 : 1;

        return [
            'items'  => $items,
            'cols'   => $cols,
            'rows'   => (int) ceil($count / $cols),
        ];
    }

    public function mediaCellData(string $url): array
    {
        $isImage = !isVideo($url);

        return [
            'isImage'  => $isImage,
            'cellClass' => 'relative group overflow-hidden w-full h-full' . ($isImage ? ' cursor-zoom-in' : ''),
        ];
    }

    public function contentHtml(Feed $feed): string
    {
        return $this->contentHtmlMemo[$feed->id] ??= $feed->content ? Str::sanitizeHtml($feed->content) : '';
    }

    public function magazineData(Feed $feed): array
    {
        $media         = $feed->media_urls ?? [];
        $flags         = $this->feedFlags($feed);
        $commentCount  = (int) ($feed->comments_count ?? 0);
        $reactionCount = $feed->reactions->count();
        $prefix        = $this->editedPrefix($feed);

        return [
            'monthKey'      => toJalali($feed->created_at, 'F Y'),
            'dateLabel'     => $prefix . toJalali($feed->updated_at ?? $feed->created_at, 'j F Y'),
            'relLabel'      => $prefix . toJalaliRelative($feed->updated_at ?? $feed->created_at),
            'media'         => $media,
            'lead'          => $media[0] ?? null,
            'snippet'       => $this->contentHtml($feed),
            'flags'         => $flags,
            'commentCount'  => $commentCount,
            'reactionCount' => $reactionCount,
            'hasEngagement' => $commentCount > 0 || $reactionCount > 0 || $flags['isPoll'],
            'barClass'      => self::BAR_CLASSES[abs(crc32((string) ($feed->category ?? ''))) % 4],
        ];
    }

    public function reactionState(Feed $feed): array
    {
        return ['selectedEmoji' => $feed->reactions->firstWhere('user_id', auth()->id())?->emoji];
    }

    public function composerState(): array
    {
        $authUser = auth()->user();

        return [
            'authUser' => $authUser,
            'aiMeter' => $authUser && feedAiOn() ? ($this->meterMemo[$authUser->id] ??= Feed::quotaMeter((int) $authUser->id)) : null,
        ];
    }

    private function jalaliDateTime(Carbon $date): string
    {
        return convertToPersian(toJalali($date, 'j F Y') . ' ساعت ' . $date->format('H:i'));
    }
}