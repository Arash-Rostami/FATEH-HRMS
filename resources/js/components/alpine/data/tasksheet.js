import persistentStateMixin from "../mixins/persistentState.js";

const RECIPIENT_KEY = 'tasksheet_last_recipients';

export default function tasksheet(readOnly = false) {
    return {
        ...persistentStateMixin(),
        expanded: { projects: null, standalone: null },
        printMode: false,

        init() {
            const remembered = this._loadState(RECIPIENT_KEY);
            if (!readOnly && Array.isArray(remembered) && remembered.length && !this.$wire.shareRecipientIds.length) {
                this.$wire.set('shareRecipientIds', remembered, false);
            }
            window.addEventListener('afterprint', () => { this.printMode = false; });
        },

        rememberRecipient(ids) {
            this._saveState(RECIPIENT_KEY, Array.from(ids, Number));
        },

        isExpanded(group, key) {
            if (readOnly || this.printMode) return true;
            const state = this.expanded[group];
            return state === key || state === 'all';
        },

        toggleExpanded(group, key) {
            const expanded = this.expanded;
            expanded[group] = expanded[group] === key ? null : key;
        },

        printExpandAll() {
            this.printMode = true;
            this.$nextTick(() => setTimeout(() => window.print(), 300));
        },
    };
}
