import monthFilterMixin from "../mixins/monthFilter.js";

const PHOTO_SELECTOR = '[data-photo-id]';
const MOBILE_BREAKPOINT = 768;

export default function gallery() {
    return {
        ...monthFilterMixin(PHOTO_SELECTOR),
        activeId: null,
        showTimeline: false,
        onlySaved: false,
        view: 'filmstrip',
        previewTimer: null,

        _isDestroyed: false,
        _initTimeout: null,
        _scrollListener: null,
        _scrollRaf: null,
        _pageScroll: null,
        _morphHook: null,
        _enforce: null,

        init() {
            this._isDestroyed = false;
            this.view = this.$wire.get('view') || 'filmstrip';
            this.activeId = String(this.$wire.get('photoIds')?.[0] ?? '') || null;
            this.watchMonth();
            this.$watch('onlySaved', () => this.$nextTick(() => { this.refreshVisible(); this.updateActiveItem(); }));
            this.$watch('view', () => this.$nextTick(() => { this.refreshVisible(); this.updateActiveItem(); }));

            this._enforce = () => {
                if (window.innerWidth < MOBILE_BREAKPOINT && this.view !== 'filmstrip') {
                    this.view = 'filmstrip';
                    this.$wire.call('toggleView', 'filmstrip');
                }
            };

            this._enforce();
            window.addEventListener('resize', this._enforce, { passive: true });

            this.$nextTick(() => {
                this.setupScrollListener();
                this.refreshVisible();

                this._initTimeout = setTimeout(() => {
                    this.updateActiveItem();
                }, 100);
            });

            this._morphHook = Livewire.hook('morph', ({ component }) => {
                if (this._isDestroyed) return;
                if (component.id === this.$wire.__instance.id) {
                    this.$nextTick(() => {
                        this.updateActiveItem();
                        this.refreshVisible();
                    });
                }
            });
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

        setupScrollListener() {
            const container = this.$refs.timeline;
            if (!container) return;

            this._scrollListener = () => {
                if (this._scrollRaf) window.cancelAnimationFrame(this._scrollRaf);
                this._scrollRaf = window.requestAnimationFrame(() => {
                    this.updateActiveItem();
                });
            };

            container.addEventListener('scroll', this._scrollListener, { passive: true });

            this._pageScroll = () => {
                if (window.innerWidth < MOBILE_BREAKPOINT) this._scrollListener?.();
            };
            document.addEventListener('scroll', this._pageScroll, { passive: true, capture: true });
        },

        updateActiveItem() {
            const container = this.$refs.galleryContainer;
            const viewport = this.$refs.timeline;
            if (!container || !viewport) return;

            const isPhone = window.innerWidth < MOBILE_BREAKPOINT;
            const viewportRect = viewport.getBoundingClientRect();
            const referencePoint = isPhone ? window.innerHeight / 2 : viewportRect.right - viewportRect.width * 0.1;

            let closestId = null;
            let minDistance = Infinity;

            const items = container.querySelectorAll(PHOTO_SELECTOR);
            for (let i = 0, len = items.length; i < len; i++) {
                const item = items[i];
                const rect = item.getBoundingClientRect();
                const distance = Math.abs(referencePoint - (isPhone ? rect.top + rect.height / 2 : rect.right));

                if (distance < minDistance) {
                    minDistance = distance;
                    closestId = item.dataset.photoId;
                }
            }

            if (closestId && this.activeId !== closestId) {
                this.activeId = closestId;
            }
        },

        galleryPreviewPlay(el) {
            if (!el || el.tagName !== 'VIDEO') return;
            try {
                el.currentTime = 0;
                const p = el.play();
                if (p && typeof p.then === 'function') p.catch(() => {});
                if (this.previewTimer) clearTimeout(this.previewTimer);
                this.previewTimer = setTimeout(() => {
                    try { el.pause(); } catch (e) {}
                }, 1500);
            } catch (e) {}
        },

        galleryPreviewStop(el) {
            if (this.previewTimer) {
                clearTimeout(this.previewTimer);
                this.previewTimer = null;
            }
            if (!el || el.tagName !== 'VIDEO') return;
            try {
                el.pause();
                el.currentTime = 0.1;
            } catch (e) {}
        },

        formatDuration(seconds) {
            if (!seconds || !isFinite(seconds)) return '';
            const total = Math.floor(seconds);
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const time = `${h ? `${h}:${String(m).padStart(2, '0')}` : m}:${String(total % 60).padStart(2, '0')}`;
            return time.replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[digit]);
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

            if (this._initTimeout) {
                clearTimeout(this._initTimeout);
                this._initTimeout = null;
            }

            if (this.previewTimer) {
                clearTimeout(this.previewTimer);
                this.previewTimer = null;
            }

            if (this._scrollRaf) {
                window.cancelAnimationFrame(this._scrollRaf);
                this._scrollRaf = null;
            }

            if (this._pageScroll) {
                document.removeEventListener('scroll', this._pageScroll, true);
                this._pageScroll = null;
            }

            const timeline = this.$refs?.timeline;
            if (timeline && this._scrollListener) {
                timeline.removeEventListener('scroll', this._scrollListener);
                this._scrollListener = null;
            }
        }
    }
}
