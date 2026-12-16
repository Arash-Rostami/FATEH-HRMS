import { prefetchModule } from '../module-runtime.js';
import newTabMixin from '../mixins/newTab.js';

const HISTORY_KEY = 'cmd_history';
const MAX_HISTORY = 5;

export default function search() {
    return {
        ...newTabMixin(),
        open: false,
        selectedIndex: 0,
        recentSearches: [],
        resultsFresh: true,

        init() {
            try {
                this.recentSearches = JSON.parse(localStorage.getItem(HISTORY_KEY)) || [];
            } catch (e) {
                this.recentSearches = [];
            }

            this.$wire.on('close-command-palette', () => {
                this.open = false;
            });

            this.$wire.on('add-recent-search', (data) => {
                const item = data?.item ?? (Array.isArray(data) ? data[0]?.item : null);
                if (item) this.addToHistory(item);
            });

            this.$watch('$wire.query', () => this.resultsFresh = false);
            this.$watch('$wire.results', () => this.resultsFresh = true);
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.$nextTick(() => document.getElementById('command-palette-query')?.focus());
                this.selectedIndex = 0;
            }
        },

        addToHistory(item) {
            if (!item?.action) return;

            const updated = this.recentSearches.filter(i => i.action !== item.action);
            updated.unshift(item);
            this.recentSearches = updated.slice(0, MAX_HISTORY);

            try {
                localStorage.setItem(HISTORY_KEY, JSON.stringify(this.recentSearches));
            } catch (e) {}
        },

        clearHistory() {
            this.recentSearches = [];
            try {
                localStorage.removeItem(HISTORY_KEY);
            } catch (e) {}
        },

        prefetch(action) {
            prefetchModule((this.$wire.results.find(i => i.action === action) ?? this.recentSearches.find(i => i.action === action))?.module);
        },

        pick(action, event = null) {
            const item = this.$wire.results.find(i => i.action === action) ?? this.recentSearches.find(i => i.action === action);
            if (this.wantsNewTab(event) && this.openNewTab(item?.href, event)) {
                this.addToHistory(item);
                return;
            }
            this.prefetch(action);
            this.$wire.selectResult(action);
        },

        selectHistoryItem(item, event = null) {
            if (item?.action) this.pick(item.action, event);
        }
    };
}
