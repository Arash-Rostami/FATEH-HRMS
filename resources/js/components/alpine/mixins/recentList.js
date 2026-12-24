import persistentStateMixin from "./persistentState.js";

export default function recentListMixin({scope, max = 6, idOf = (item) => item.id, accept = Array.isArray}) {
    const storageKey = () => `recent:${scope}:${document.documentElement.dataset.uid ?? ''}`;

    return {
        ...persistentStateMixin(),
        recent: [],

        loadRecent() {
            const parsed = this._loadState(storageKey());
            this.recent = accept(parsed) ? parsed : [];
        },

        pushRecent(entry) {
            const id = idOf(entry);
            this.recent = [entry, ...this.recent.filter((r) => idOf(r) !== id)].slice(0, max);
            this._saveState(storageKey(), this.recent);
        },

        clearRecent() {
            this.recent = [];
            this._clearState(storageKey());
        },
    };
}
