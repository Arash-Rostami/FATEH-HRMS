<?php

namespace App\Livewire\Dashboard\Tab;

use App\Livewire\Dashboard\Tab\Actions\AddCommentAction;
use App\Livewire\Dashboard\Tab\Actions\BurstLotteryBalloonAction;
use App\Livewire\Dashboard\Tab\Actions\DeleteCommentAction;
use App\Livewire\Dashboard\Tab\Actions\MarkFeedsAsReadAction;
use App\Livewire\Dashboard\Tab\Actions\MarkLotteryWinnerAbsentAction;
use App\Livewire\Dashboard\Tab\Actions\OpenLotteryDrawAction;
use App\Livewire\Dashboard\Tab\Actions\SuggestFeedReplyAction;
use App\Livewire\Dashboard\Tab\Actions\ToggleReactionAction;
use App\Livewire\Dashboard\Tab\Actions\UpdateCommentAction;
use App\Livewire\Dashboard\Tab\Actions\VotePollAction;
use App\Livewire\Dashboard\Tab\Forms\CommentForm;
use App\Livewire\Dashboard\Tab\Presentation\FeedPresenter;
use App\Models\Comment;
use App\Models\Feed;
use App\Services\Cache\ModelCacheVersion;
use App\Traits\Livewire\FocusOnRecord;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Isolate;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

#[Isolate]
#[Lazy]
class Feeds extends Component
{
    use FocusOnRecord;

    private const VIEWS = ['filmstrip', 'magazine'];

    #[Locked]
    public array $feedIds = [];

    #[Locked]
    public string $view = 'filmstrip';

    public ?int $selectedFeedId = null;
    public array $newComments = [];
    public array $replyComments = [];

    public ?int $editingCommentId = null;
    public CommentForm $commentForm;

    public array $openedCommentFeeds = [];

    public string $search = '';
    public ?string $selectedCategory = null;

    public int $perPage = 3;
    public bool $hasMorePages = true;

    public function mount(MarkFeedsAsReadAction $markFeedsAsReadAction): void
    {
        $view = session('feeds_view_mode', 'filmstrip');
        $this->view = $this->allowsView($view) && !preg_match('/Mobi/i', (string) request()->userAgent()) ? $view : 'filmstrip';

        if ($userId = Auth::id()) {
            $markFeedsAsReadAction->execute($userId);
        }

        if ($this->open && $this->isViewable($this->open)) {
            $this->showSingleFeed($this->open);

            return;
        }

        $this->reloadFromStart();
        $this->assetsLoaded = true;
    }

    public function render()
    {
        $this->newComments += array_fill_keys($this->feedIds, '');

        return view('livewire.dashboard.tab.feeds', ['presenter' => new FeedPresenter()]);
    }

    public function placeholder(): View
    {
        return view('livewire.dashboard.tab.feeds.placeholder');
    }

    public function addComment($feedId, AddCommentAction $action, $parentId = null): void
    {
        if (!$this->canInteract($feedId)) return;

        $this->commentForm->content = $parentId
            ? ($this->replyComments[$parentId] ?? '')
            : ($this->newComments[$feedId] ?? '');

        $action->execute($this->commentForm, $feedId, $parentId);

        data_forget($this, $parentId ? "replyComments.$parentId" : "newComments.$feedId");
        $this->commentForm->reset('content');
        unset($this->feeds);
    }

    public function suggestReply($feedId, SuggestFeedReplyAction $action, $parentId = null): void
    {
        if (!$this->canInteract($feedId)) return;

        $parentId = $parentId ? (int) $parentId : null;
        $field = $parentId ? "replyComments.{$parentId}" : "newComments.{$feedId}";

        if (trim((string) data_get($this, $field)) !== '') {
            $this->dispatch('toast', message: config('ai.feed.errors.draft'), type: 'warning');

            return;
        }

        $result = $action->execute((int) $feedId, $parentId);

        if ($result['error'] === null) {
            data_set($this, $field, $result['reply']);
        } elseif ($result['message']) {
            $this->dispatch('toast', message: $result['message'], type: 'warning');
        }
    }

    #[Computed]
    public function categories()
    {
        return $this->cachedForDepartment('categories', fn () => Feed::forViewer()->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category'));
    }

    public function filterByCategory(?string $category): void
    {
        $this->selectedCategory = $category === 'all' ? null : $category;
        $this->reloadFromStart();
    }

    public function updatedSearch(): void
    {
        $this->reloadFromStart();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'selectedCategory']);
        $this->reloadFromStart();
    }

    #[On("delete-comment-confirmed")]
    public function deleteComment($commentId, DeleteCommentAction $action): void
    {
        $action->execute($commentId);
        unset($this->feeds);
    }

    #[Computed]
    public function feeds()
    {
        if (!$this->feedIds) return collect();

        $feeds = Feed::with(['user.profile', 'reactions.user.profile', 'polls'])
            ->withCount('comments')
            ->forViewer()
            ->whereIn('id', $this->feedIds)
            ->orderByRaw('FIELD(id, ' . implode(',', $this->feedIds) . ')')
            ->get();

        if ($openIds = array_keys(array_filter($this->openedCommentFeeds))) {
            $feeds->whereIn('id', $openIds)->load([
                'comments' => fn ($q) => $q->whereNull('parent_id')->latest(),
                'comments.user.profile',
                'comments.children.user.profile',
            ]);
        }

        return $feeds;
    }

    public function loadInitialFeeds(): void
    {
        $this->feedIds = $this->fetchPageIds(0);
        $this->selectedFeedId = $this->feedIds[0] ?? null;

        unset($this->feeds);
    }

    public function loadMore(): void
    {
        if (!$this->hasMorePages || !$newIds = $this->fetchPageIds(count($this->feedIds))) return;

        $this->feedIds = array_values(array_unique(array_merge($this->feedIds, $newIds)));
        unset($this->feeds);
    }

    public function focusRecord(int $id): bool
    {
        if (!$this->isViewable($id)) return false;

        $this->open = $id;
        $this->showSingleFeed($id);
        unset($this->feeds);

        return true;
    }

    public function toggleView(string $view): void
    {
        if (!$this->allowsView($view)) return;

        $this->view = $view;
        session(['feeds_view_mode' => $view]);
    }

    public function restoreAfterFocus(): void
    {
        $this->reloadFromStart();
    }

    public function openComments(int $feedId): void
    {
        $this->openedCommentFeeds[$feedId] = true;
    }

    public function startEditing($commentId): void
    {
        if ($comment = Comment::where('user_id', Auth::id())->find($commentId)) {
            $this->editingCommentId = $commentId;
            $this->commentForm->content = $comment->content;
        }
    }

    public function toggleReaction($feedId, $emoji, ToggleReactionAction $action): void
    {
        if (!$this->canInteract($feedId)) return;

        $action->execute($feedId, $emoji);
        unset($this->feeds);
    }

    public function vote($feedId, $optionIndex, VotePollAction $action): void
    {
        if (!$this->canInteract($feedId)) return;

        if (!$action->execute($feedId, (int) $optionIndex)) {
            $this->dispatch('toast', message: 'مهلت رأی‌گیری تمام شده است.', type: 'warning');
        }

        unset($this->feeds);
    }

    #[Renderless]
    public function openDraw(int $feedId, OpenLotteryDrawAction $action): ?array
    {
        return $this->canInteract($feedId) ? $action->execute($feedId, Auth::user()) : null;
    }

    #[Renderless]
    public function burst(int $feedId, int $seen, BurstLotteryBalloonAction $action): ?array
    {
        return $this->canInteract($feedId) ? $action->execute($feedId, Auth::user(), $seen) : null;
    }

    #[Renderless]
    public function markAbsent(int $feedId, int $winnerId, MarkLotteryWinnerAbsentAction $action): ?array
    {
        return $this->canInteract($feedId) ? $action->execute($feedId, Auth::user(), $winnerId) : null;
    }

    #[Computed]
    public function totalFeeds(): int
    {
        return $this->cachedForDepartment('total_count', fn () => Feed::forViewer()->count());
    }

    public function updateComment(UpdateCommentAction $action): void
    {
        if (!$this->editingCommentId) return;

        $action->execute($this->commentForm, $this->editingCommentId);

        unset($this->feeds);
        $this->reset(['editingCommentId', 'commentForm']);
    }

    private function canInteract($feedId): bool
    {
        return Auth::check() && in_array($feedId, $this->feedIds, true);
    }

    private function isViewable($feedId): bool
    {
        return Feed::forViewer()->whereKey($feedId)->exists();
    }

    private function allowsView($view): bool
    {
        return in_array($view, self::VIEWS, true) && !tenantOff("feed:{$view}");
    }

    private function showSingleFeed($feedId): void
    {
        $this->view = 'filmstrip';
        $this->feedIds = [$feedId];
        $this->selectedFeedId = $feedId;
        $this->hasMorePages = false;
        $this->assetsLoaded = true;
    }

    private function reloadFromStart(): void
    {
        $this->open = null;
        $this->loadInitialFeeds();
    }

    private function fetchPageIds(int $offset): array
    {
        $size = $this->search !== '' || $this->selectedCategory !== null ? 30 : $this->perPage;

        $ids = Feed::forViewer()
            ->when($this->search !== '', fn ($q) => $q->where('content', 'like', "%{$this->search}%"))
            ->when($this->selectedCategory, fn ($q, $category) => $q->where('category', $category))
            ->latest()
            ->orderByDesc('id')
            ->skip($offset)
            ->take($size + 1)
            ->pluck('id')
            ->all();

        $this->hasMorePages = count($ids) > $size;

        return array_slice($ids, 0, $size);
    }

    private function cachedForDepartment(string $key, Closure $callback): mixed
    {
        $department = Auth::user()?->profile?->department_id;

        return ModelCacheVersion::remember(Feed::class, "{$key}:{$department}", now()->addMinutes(15), $callback);
    }
}
