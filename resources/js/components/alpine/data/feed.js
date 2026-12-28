import maximizeMixin from "../mixins/maximize.js";
import monthFilterMixin from "../mixins/monthFilter.js";
import lotteryDrawMixin from "../mixins/lotteryDraw.js";

const FEED_SELECTOR = '[data-feed]';
const FEED_ID_SELECTOR = '[data-feed-id]';
const DESKTOP_BREAKPOINT = 768;
const SCROLL_THROTTLE_MS = 50;
const COLLAPSE_MS = 300;

export default () => ({
    ...maximizeMixin('feed'),
    ...monthFilterMixin(FEED_SELECTOR),
    ...lotteryDrawMixin(),
    activeId: null,
    loading: false,
    showTimeline: false,
    view: 'filmstrip',
    maximizedFeed: null,

    _isDestroyed: false,
    _scrollListener: null,
    _scrollEl: null,
    _scrollTimeout: null,
    _morphHook: null,
    _enforce: null,
    _syncQueued: false,

    feed(el) {
        return el?.closest(FEED_SELECTOR)?.dataset.feed;
    },

    toggleMaximize(name) {
        this.maximizedFeed = this.maximizedFeed === name ? null : name;
        this._persistMaximize(this.maximizedFeed);
        this.applyMaximize(!!this.maximizedFeed);
    },

    restoreMaximize(value) {
        if (![...document.querySelectorAll(FEED_SELECTOR)].some((el) => el.dataset.feed === value)) {
            this._persistMaximize(null);
            return;
        }

        this.maximizedFeed = value;
        this.applyMaximize(true);
    },

    init() {
        this._isDestroyed = false;
        this.view = this.$wire.get('view') || 'filmstrip';
        this.initMaximize();
        this.watchMonth();

        this._enforce = () => {
            if (window.innerWidth < DESKTOP_BREAKPOINT && this.view !== 'filmstrip') {
                this.view = 'filmstrip';
                this.$wire.call('toggleView', 'filmstrip');
            }
        };

        this._enforce();
        window.addEventListener('resize', this._enforce, { passive: true });

        this._queueSync();

        this._morphHook = Livewire.hook('morph', ({ el }) => {
            if (!this._isDestroyed && this.$root?.contains(el)) this._queueSync();
        });
    },

    _queueSync() {
        if (this._syncQueued) return;
        this._syncQueued = true;

        this.$nextTick(() => {
            this._syncQueued = false;
            this.setupScrollListener();
            this.updateActiveItem();
            this.refreshVisible();
        });
    },

    async loadMore() {
        if (this.loading || !this.$wire.get('hasMorePages')) return;
        this.loading = true;
        try {
            await this.$wire.loadMore();
        } catch (e) {
            console.error(e);
        } finally {
            this.loading = false;
        }
    },

    async focusFeed(id) {
        try {
            await this.$wire.focusRecord(id);
            this.view = 'filmstrip';
        } catch (e) {
            console.error(e);
        }
    },

    scrollNext() {
        this._scrollPage(-1);
    },

    scrollPrev() {
        this._scrollPage(1);
    },

    _scrollPage(direction) {
        const timeline = this.$refs.timeline;
        timeline?.scrollBy({ left: direction * timeline.offsetWidth, behavior: 'smooth' });
    },

    revealComments(el, feedId, alreadyLoaded) {
        const scroller = el?.closest('.scrollbar-hover-reveal');
        if (!scroller) return;

        const scroll = () => {
            setTimeout(() => {
                if (!this._isDestroyed) scroller.scrollTo({ top: scroller.scrollHeight, behavior: 'smooth' });
            }, COLLAPSE_MS);
        };

        if (alreadyLoaded) return scroll();

        this.$wire.openComments(feedId)
            .then(() => this.$nextTick(scroll))
            .catch((e) => console.error(e));
    },

    setupScrollListener() {
        const container = this.$refs.timeline;
        if (!container || container === this._scrollEl) return;

        this._scrollEl?.removeEventListener('scroll', this._scrollListener);
        this._scrollEl = container;

        this._scrollListener = () => {
            this._scrollTimeout ||= setTimeout(() => {
                this._scrollTimeout = null;
                this.updateActiveItem();
            }, SCROLL_THROTTLE_MS);
        };

        container.addEventListener('scroll', this._scrollListener, { passive: true });
    },

    updateActiveItem() {
        const { timeline, feedContainer } = this.$refs;
        if (!timeline || !feedContainer) return;

        const box = timeline.getBoundingClientRect();
        const isDesktop = window.innerWidth >= DESKTOP_BREAKPOINT;
        const target = isDesktop ? box.right - box.width * 0.1 : box.top + box.height / 2;

        let closest = null;
        let minDistance = Infinity;

        for (const item of feedContainer.querySelectorAll(FEED_ID_SELECTOR)) {
            const rect = item.getBoundingClientRect();
            const distance = Math.abs(target - (isDesktop ? rect.right : rect.top + rect.height / 2));

            if (distance < minDistance) {
                minDistance = distance;
                closest = item;
            }
        }

        const id = closest?.dataset.feedId;
        if (id) this.activeId = id;
    },

    destroy() {
        this._isDestroyed = true;
        this.clearDrawTimers();
        this._morphHook?.();
        window.removeEventListener('resize', this._enforce);
        clearTimeout(this._scrollTimeout);
        this._scrollEl?.removeEventListener('scroll', this._scrollListener);
        this._morphHook = this._enforce = this._scrollTimeout = this._scrollListener = this._scrollEl = null;
    },
});
