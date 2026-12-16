import { clearVisits, readVisits, visitIdForItem } from '../../../core/nav-tracker.js';

const USAGE_KEY = 'qa.usage';
const PINNED_KEY = 'qa.pinned';
const MAX_SHORTCUTS = 8;

export const PINS_KEY = PINNED_KEY;
export const PINS_EVENT = 'qa-pinned';
export const PIN_LIMIT = MAX_SHORTCUTS;
export const OLD_PINS_KEY = 'pinned-menu-items';

export function readPins() {
    try {
        const saved = JSON.parse(localStorage.getItem(PINNED_KEY));
        return Array.isArray(saved) ? saved : [];
    } catch (e) {
        return [];
    }
}

export function writePins(list) {
    let saved = true;
    try {
        localStorage.setItem(PINNED_KEY, JSON.stringify(list));
    } catch (e) {
        saved = false;
    }
    window.dispatchEvent(new Event(PINS_EVENT));
    return saved;
}

export const eligiblePinCount = (list, exists) => list.filter(exists).length;

const RECENT_COUNT = 3;
const DEBOUNCE_MS = 800;
const MS_PER_DAY = 86400000;
const COUNT_WEIGHT = 2;
const RECENCY_BOOST = 5;

export default function shortcut(catalog = [], { recent: recentCount = RECENT_COUNT, track: trackUsage = true } = {}) {
    return {
        catalog,
        usage: {},
        visits: [],
        pinned: [],
        editing: false,
        _last: { key: null, at: 0 },
        _switchTabHandler: null,
        _pinsHandler: null,

        init() {
            this.usage = this._read(USAGE_KEY, {});
            this.pinned = this._read(PINNED_KEY, []);
            this.visits = readVisits();

            this._switchTabHandler = (e) => {
                const d = e?.detail;
                const tab = d?.tab ?? (Array.isArray(d) ? d[0]?.tab : null);
                if (tab) this._trackTab(tab);
            };

            this._pinsHandler = (e) => {
                if (!e.key || e.key === PINNED_KEY) this.pinned = readPins();
            };

            if (trackUsage) {
                window.addEventListener('switch-tab', this._switchTabHandler);
                window.addEventListener(PINS_EVENT, this._pinsHandler);
                window.addEventListener('storage', this._pinsHandler);
            }
        },

        reload() {
            this.usage = this._read(USAGE_KEY, {});
            this.pinned = this._read(PINNED_KEY, []);
            this.visits = readVisits();
        },

        destroy() {
            if (this._switchTabHandler) {
                window.removeEventListener('switch-tab', this._switchTabHandler);
                this._switchTabHandler = null;
            }
            window.removeEventListener(PINS_EVENT, this._pinsHandler);
            window.removeEventListener('storage', this._pinsHandler);
        },

        _read(key, fallback) {
            try {
                return JSON.parse(localStorage.getItem(key)) ?? fallback;
            } catch (e) {
                return fallback;
            }
        },

        _save(key, val) {
            try {
                localStorage.setItem(key, JSON.stringify(val));
            } catch (e) {}
        },

        track(key) {
            if (!key || !trackUsage) return;
            const now = Date.now();
            if (this._last.key === key && now - this._last.at < DEBOUNCE_MS) return;

            this._last = { key, at: now };

            const e = this.usage[key] ? { ...this.usage[key] } : { count: 0, last: 0 };
            e.count++;
            e.last = now;

            this.usage = { ...this.usage, [key]: e };
            this._save(USAGE_KEY, this.usage);
        },

        _trackTab(tab) {
            const item = this.catalog.find(i => i.type === 'tab' && i.target === tab);
            if (item) this.track(item.key);
        },

        score(key, now = Date.now()) {
            const u = this.usage[key];
            if (!u) return 0;
            const days = (now - u.last) / MS_PER_DAY;
            return (u.count * COUNT_WEIGHT) + Math.max(0, RECENCY_BOOST - days);
        },

        get manual() {
            return this.pinned.some(k => this.itemByKey(k));
        },

        get shortcuts() {
            if (this.manual) {
                return this.pinned
                    .map(k => this.catalog.find(i => i.key === k))
                    .filter(Boolean)
                    .slice(0, MAX_SHORTCUTS);
            }

            const now = Date.now();

            return this.catalog
                .map(item => ({ item, score: this.score(item.key, now) }))
                .filter(mapped => mapped.score > 0)
                .sort((a, b) => b.score - a.score)
                .slice(0, MAX_SHORTCUTS)
                .map(mapped => mapped.item);
        },

        get recent() {
            const byVisitId = new Map(this.catalog.map(i => [visitIdForItem(i), i]));

            return this.visits.map(id => byVisitId.get(id)).filter(Boolean).slice(0, recentCount);
        },

        clearRecent() {
            this.visits = [];
            clearVisits();
        },

        get showEmpty() {
            return !this.manual && this.shortcuts.length === 0;
        },

        isPinned(key) {
            return this.pinned.includes(key);
        },

        itemByKey(key) {
            return this.catalog.find(i => i.key === key);
        },

        open(item) {
            this.go(item);
        },

        go(item) {
            if (!item) return;

            if (item.type === 'tab' && location.pathname !== '/dashboard') {
                const href = item.target === 'home' ? '/dashboard' : `/dashboard?tab=${item.target}`;
                window.Livewire ? window.Livewire.navigate(href) : (window.location.href = href);
            } else if (item.type === 'tab') {
                this.$dispatch('switch-tab', { tab: item.target });
            } else {
                this.track(item.key);
                window.Livewire ? window.Livewire.navigate(item.url) : (window.location.href = item.url);
            }
        },

        toggleEdit() {
            this.editing = !this.editing;
        },

        pin(key) {
            if (!this.pinned.includes(key)) {
                if (eligiblePinCount(this.pinned, k => this.itemByKey(k)) >= MAX_SHORTCUTS) {
                    this.$dispatch('toast', { message: 'لیست پر است', type: 'warning' });
                    return;
                }
                this.pinned = [...this.pinned, key];
                writePins(this.pinned);
            }
        },

        unpin(key) {
            const newPinned = this.pinned.filter(k => k !== key);
            if (newPinned.length !== this.pinned.length) {
                this.pinned = newPinned;
                writePins(this.pinned);
            }
        },

        move(key, d) {
            const i = this.pinned.indexOf(key);
            const j = i + d;
            if (i < 0 || j < 0 || j >= this.pinned.length) return;

            const a = [...this.pinned];
            [a[i], a[j]] = [a[j], a[i]];
            this.pinned = a;
            writePins(this.pinned);
        },

        resetToSmart() {
            this.pinned = [];
            if (writePins(this.pinned)) {
                try {
                    localStorage.removeItem(OLD_PINS_KEY);
                } catch (e) {}
            }
        },
    };
}
