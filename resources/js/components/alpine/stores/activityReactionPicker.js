import { feedReactions } from './emoji.js';

const EDGE_PX = 8;
const GAP_PX = 6;

export default (Alpine) => {
    Alpine.store('activityReactionPicker', {
        entryId: null,
        top: 0,
        right: 0,
        reactions: feedReactions,

        open(id, el, list = feedReactions) {
            this.entryId = id;
            this.reactions = list;
            const rect = el?.getBoundingClientRect();
            if (rect) {
                this.top = rect.bottom + GAP_PX;
                this.right = window.innerWidth - rect.right;
                Alpine.nextTick?.(() => this._fit(rect));
            }
        },

        _fit(rect) {
            const picker = [...document.querySelectorAll('.reaction-picker')].find((node) => node.getClientRects().length);
            if (!picker) return;

            const { offsetWidth: w, offsetHeight: h } = picker;
            if (rect.left + rect.right < window.innerWidth) this.right = window.innerWidth - rect.left - w;
            const maxRight = Math.max(EDGE_PX, window.innerWidth - w - EDGE_PX);
            this.right = Math.min(Math.max(this.right, EDGE_PX), maxRight);

            if (rect.bottom + GAP_PX + h > window.innerHeight - EDGE_PX) {
                this.top = Math.max(EDGE_PX, rect.top - GAP_PX - h);
            }
        },

        close() {
            this.entryId = null;
        },

        is(id) {
            return id != null && this.entryId === id;
        }
    });
};
