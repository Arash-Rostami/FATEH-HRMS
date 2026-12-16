import maximizeMixin from "../mixins/maximize.js";
import kanbanDragMixin from "../mixins/kanbanDrag.js";
import taskFormMixin from "../mixins/taskForm.js";
import spotlightMixin from "../mixins/spotlight.js";
import tableToolsMixin from "../mixins/tableTools.js";
import columnCollapseMixin from "../mixins/columnCollapse.js";
import settings from "./settings.js";

const COLUMN_SELECTOR = "[data-column]";
const FAVORITES_STORAGE_KEY = "taskboard-favorites";
const SWIPE_HINT_STORAGE_KEY = "taskboard-swipe-hint-dismissed";

export default function taskboard() {
    const board = {
        ...maximizeMixin('taskboard'),
        ...kanbanDragMixin(),
        ...spotlightMixin({ storageKey: "taskboard-spotlight" }),
        ...tableToolsMixin('taskboard'),
        ...columnCollapseMixin(),

        maximizedColumn: null,
        favorites: [],
        showFavoritesOnly: false,
        swipeHintDismissed: false,

        _favSet: null,

        init() {
            this.loadFavorites();
            this.initKanbanDrag();
            this.initSpotlight();
            this.swipeHintDismissed = localStorage.getItem(SWIPE_HINT_STORAGE_KEY) === "1";

            this.initTableTools();

            this.$watch('$wire.viewMode', (mode) => {
                if (mode === 'card') return this.$nextTick(() => this.seedCollapsed());
                if (this.maximizedColumn) this.toggleMaximize(this.maximizedColumn);
                this.clearSpotlight();
            });

            this.seedCollapsed();
        },

        boardReady() {
            if (window.matchMedia?.('(max-width: 767.98px)').matches && this.$wire.viewMode === 'card' && !new URLSearchParams(location.search).has('view')) {
                this.$wire.viewMode = 'list';
                this.$wire.setViewMode('list');
            }

            this.initMaximize();
        },

        initPattern() {
            return settings().initPattern();
        },

        loadFavorites() {
            const stored = localStorage.getItem(FAVORITES_STORAGE_KEY);

            if (!stored) {
                this.favorites = [];
                this._favSet = new Set();
                return;
            }

            try {
                this.favorites = JSON.parse(stored) || [];
            } catch {
                this.favorites = [];
            }

            this._favSet = new Set(this.favorites);
        },

        isFavorite(id) {
            return this._favSet.has(id);
        },

        toggleFavorite(id) {
            if (this._favSet.has(id)) {
                this._favSet.delete(id);
                const current = this.favorites;
                const next = [];
                for (let i = 0, len = current.length; i < len; i++) {
                    const fav = current[i];
                    if (fav !== id) next.push(fav);
                }
                this.favorites = next;
            } else {
                this._favSet.add(id);
                this.favorites.push(id);
            }

            try {
                localStorage.setItem(FAVORITES_STORAGE_KEY, JSON.stringify(this.favorites));
            } catch {}
        },

        toggleFavoritesOnly() {
            this.showFavoritesOnly = !this.showFavoritesOnly;
        },

        destroy() {
            this.destroyTableTools();
        },

        dismissSwipeHint() {
            this.swipeHintDismissed = true;
            try { localStorage.setItem(SWIPE_HINT_STORAGE_KEY, "1"); } catch {}
        },

        closeOverlays() {
            if (!this.spotlightColumn) return false;
            this.clearSpotlight();
            return true;
        },

        toggleMaximize(name) {
            if (this.maximizedColumn === name) {
                this.maximizedColumn = null;
                this._persistMaximize(null);
                this.applyMaximize(false);
                return;
            }
            this.maximizedColumn = name;
            this._persistMaximize(name);
            this.clearSpotlight();
            this.applyMaximize(!!name);
        },

        restoreMaximize(value) {
            const columns = document.querySelectorAll(COLUMN_SELECTOR);
            let found = false;
            for (let i = 0, len = columns.length; i < len; i++) {
                if (columns[i].dataset.column === value) {
                    found = true;
                    break;
                }
            }
            if (!found) {
                this._persistMaximize(null);
                return;
            }
            this.maximizedColumn = value;
            this.applyMaximize(true);
        },

        afterSpotlightChange() {
            if (this.spotlightColumn && this.maximizedColumn) {
                this.maximizedColumn = null;
                this._persistMaximize(null);
                this.applyMaximize(false);
            }
        },

    };

    return Object.defineProperties(board, Object.getOwnPropertyDescriptors(taskFormMixin()));
}
