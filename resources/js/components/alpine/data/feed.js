import maximizeMixin from "../mixins/maximize.js";
import monthFilterMixin from "../mixins/monthFilter.js";

const FEED_SELECTOR = '[data-feed]';
const FEED_ID_SELECTOR = '[data-feed-id]';
const DESKTOP_BREAKPOINT = 768;
const SCROLL_THROTTLE_MS = 50;
const COLLAPSE_MS = 300;

export default () => ({
    ...maximizeMixin('feed'),
    ...monthFilterMixin(FEED_SELECTOR),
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

    feed(el) {
        return el?.closest(FEED_SELECTOR)?.dataset.feed;
    },

    toggleMaximize(name) {
        this.maximizedFeed = this.maximizedFeed === name ? null : name;
        this._persistMaximize(this.maximizedFeed);
        this.applyMaximize(!!this.maximizedFeed);
    },

    restoreMaximize(value) {
        const feeds = document.querySelectorAll(FEED_SELECTOR);
        let found = false;
        for (let i = 0, len = feeds.length; i < len; i++) {
            if (feeds[i].dataset.feed === value) {
                found = true;
                break;
            }
        }
        if (!found) {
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

        this.$nextTick(() => {
            this.setupScrollListener();
            this.updateActiveItem();
            this.refreshVisible();
        });

        this._morphHook = Livewire.hook('morph', ({ el }) => {
            if (this._isDestroyed) return;
            if (this.$root?.contains(el)) {
                this.$nextTick(() => {
                    this.setupScrollListener();
                    this.updateActiveItem();
                    this.refreshVisible();
                });
            }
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
        const timeline = this.$refs.timeline;
        if (!timeline) return;
        timeline.scrollBy({ left: -timeline.offsetWidth, behavior: 'smooth' });
    },

    scrollPrev() {
        const timeline = this.$refs.timeline;
        if (!timeline) return;
        timeline.scrollBy({ left: timeline.offsetWidth, behavior: 'smooth' });
    },

    revealComments(el, feedId, alreadyLoaded) {
        const scroller = el?.closest('.scrollbar-hover-reveal');
        if (!scroller) return;
        const scroll = () => {
            if (this._isDestroyed) return;
            scroller.scrollTo({ top: scroller.scrollHeight, behavior: 'smooth' });
        };
        if (alreadyLoaded) {
            setTimeout(scroll, COLLAPSE_MS);
            return;
        }
        this.$wire.openComments(feedId)
            .then(() => this.$nextTick(() => setTimeout(scroll, COLLAPSE_MS)))
            .catch((e) => console.error(e));
    },

    setupScrollListener() {
        const container = this.$refs.timeline;
        if (!container || container === this._scrollEl) return;

        this._scrollEl?.removeEventListener('scroll', this._scrollListener);
        this._scrollEl = container;

        this._scrollListener = () => {
            if (this._scrollTimeout) return;
            this._scrollTimeout = setTimeout(() => {
                this._scrollTimeout = null;
                this.updateActiveItem();
            }, SCROLL_THROTTLE_MS);
        };

        container.addEventListener('scroll', this._scrollListener, { passive: true });
    },

    updateActiveItem() {
        const timeline = this.$refs.timeline;
        const feedContainer = this.$refs.feedContainer;
        if (!timeline || !feedContainer) return;

        const containerRect = timeline.getBoundingClientRect();
        const isDesktop = window.innerWidth >= DESKTOP_BREAKPOINT;
        const items = feedContainer.querySelectorAll(FEED_ID_SELECTOR);

        let closestId = null;
        let minDistance = Infinity;

        if (isDesktop) {
            const referencePoint = containerRect.right - containerRect.width * 0.1;
            for (let i = 0, len = items.length; i < len; i++) {
                const rect = items[i].getBoundingClientRect();
                const distance = Math.abs(referencePoint - rect.right);
                if (distance < minDistance) {
                    minDistance = distance;
                    closestId = items[i].dataset.feedId;
                }
            }
        } else {
            const containerCenter = containerRect.top + containerRect.height / 2;
            for (let i = 0, len = items.length; i < len; i++) {
                const rect = items[i].getBoundingClientRect();
                const itemCenter = rect.top + rect.height / 2;
                const distance = Math.abs(containerCenter - itemCenter);
                if (distance < minDistance) {
                    minDistance = distance;
                    closestId = items[i].dataset.feedId;
                }
            }
        }

        if (closestId) this.activeId = closestId;
    },

    destroy() {
        this._isDestroyed = true;

        if (typeof this._morphHook === 'function') {
            this._morphHook();
            this._morphHook = null;
        }

        if (this._enforce) {
            window.removeEventListener('resize', this._enforce);
            this._enforce = null;
        }

        if (this._scrollTimeout) {
            clearTimeout(this._scrollTimeout);
            this._scrollTimeout = null;
        }

        if (this._scrollEl && this._scrollListener) {
            this._scrollEl.removeEventListener('scroll', this._scrollListener);
            this._scrollListener = null;
            this._scrollEl = null;
        }
    }
});
