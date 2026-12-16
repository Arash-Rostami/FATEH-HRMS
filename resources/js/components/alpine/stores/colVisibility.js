const STYLE_ID = 'dms-col-visibility-style';
const DOMAINS = ['dms', 'ths', 'reservation', 'taskboard', 'taskboard-table', 'taskboard-list', 'ai-report', 'correspondence', 'launchpad', 'media', 'release-request', 'home'];
const HOME_BLOCKS = ['deck', 'shortcuts', 'guide', 'modules'];
const HOME_ORDER_KEY = 'home-order';
const KEYS = { home: 'home-col-hidden', dms: 'dms-col-hidden', ths: 'ths-col-hidden', reservation: 'reservation-col-hidden', taskboard: 'taskboard-col-hidden', 'taskboard-table': 'taskboard-table-col-hidden', 'taskboard-list': 'taskboard-list-col-hidden', 'ai-report': 'ai-report-col-hidden', correspondence: 'correspondence-col-hidden', launchpad: 'launchpad-col-hidden', media: 'media-col-hidden', 'release-request': 'release-request-col-hidden' };
const SCOPES = { home: '.home-page', dms: '.dms-doc-table', ths: '.ths-ticket-table', reservation: '.reservation-command-table', taskboard: '.taskboard-card', 'taskboard-table': '.taskboard-table', 'taskboard-list': '.taskboard-list', 'ai-report': '.ai-report-table', correspondence: '.correspondence-table', launchpad: '.launchpad-table', media: '.media-episode-table', 'release-request': '.release-request-table' };

let styleEl = null;

export default function colVisibility(Alpine) {
    Alpine.store('colVisibility', {
        maps: { dms: [], ths: [], reservation: [], taskboard: [], 'taskboard-table': [], 'taskboard-list': [], 'ai-report': [], correspondence: [], launchpad: ['description', 'dates'], media: [], 'release-request': [], home: [] },
        homeOrder: [],
        _renderRaf: null,

        init() {
            for (let i = 0; i < DOMAINS.length; i++) {
                const d = DOMAINS[i];
                try {
                    const saved = JSON.parse(localStorage.getItem(KEYS[d]));
                    if (Array.isArray(saved)) {
                        this.maps[d] = saved;
                    }
                } catch {}
            }
            try {
                const order = JSON.parse(localStorage.getItem(HOME_ORDER_KEY));
                if (Array.isArray(order)) {
                    this.homeOrder = order;
                }
            } catch {}
            this.render();
        },

        get homeBlocks() {
            const kept = this.homeOrder.filter((k) => HOME_BLOCKS.includes(k));
            return [...kept, ...HOME_BLOCKS.filter((k) => !kept.includes(k))];
        },

        fade(change) {
            const blocks = [...document.querySelectorAll(SCOPES.home + '>[data-col]')];
            if (this._fading || !blocks.length || !blocks[0].animate || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
                change();
                return;
            }
            this._fading = true;
            const outs = blocks.map((b) => b.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 120, fill: 'forwards' }));
            Promise.all(outs.map((a) => a.finished)).then(() => {
                change();
                requestAnimationFrame(() => {
                    blocks.forEach((b) => b.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 180 }));
                    outs.forEach((a) => a.cancel());
                    this._fading = false;
                });
            }).catch(() => {
                outs.forEach((a) => a.cancel());
                change();
                this._fading = false;
            });
        },

        moveHome(key, step) {
            const list = this.homeBlocks.slice();
            const from = list.indexOf(key);
            const to = from + step;
            if (from === -1 || to < 0 || to >= list.length) return;

            [list[from], list[to]] = [list[to], list[from]];
            this.fade(() => {
                this.homeOrder = list;
                this.render();
            });
            queueMicrotask(() => {
                try {
                    localStorage.setItem(HOME_ORDER_KEY, JSON.stringify(list));
                } catch {}
            });
        },

        resetHome() {
            try {
                localStorage.removeItem(HOME_ORDER_KEY);
            } catch {}
            this.fade(() => {
                this.homeOrder = [];
                this.reset('home');
            });
        },

        get hidden() {
            return this.maps.dms;
        },

        get thsHidden() {
            return this.maps.ths;
        },

        get reservationHidden() {
            return this.maps.reservation;
        },

        isHidden(key, scope = 'dms') {
            const arr = this.maps[scope];
            return arr && arr.indexOf(key) !== -1;
        },

        toggle(key, scope = 'dms') {
            const raw = Alpine.raw(this.maps[scope]);
            if (!raw) return;

            const idx = raw.indexOf(key);
            const next = raw.slice();

            if (idx !== -1) {
                next.splice(idx, 1);
            } else {
                next.push(key);
            }

            this.maps[scope] = next;

            this.persist(scope);
            this.render();
        },

        reset(scope = 'dms') {
            this.maps[scope] = [];
            this.persist(scope);
            this.render();
        },

        persist(scope) {
            const data = Alpine.raw(this.maps[scope]);
            queueMicrotask(() => {
                try {
                    localStorage.setItem(KEYS[scope], JSON.stringify(data));
                } catch {}
            });
        },

        render() {
            if (this._renderRaf) return;

            this._renderRaf = requestAnimationFrame(() => {
                this._renderRaf = null;

                if (!styleEl) {
                    styleEl = document.getElementById(STYLE_ID);
                    if (!styleEl) {
                        styleEl = document.createElement('style');
                        styleEl.id = STYLE_ID;
                        document.head.appendChild(styleEl);
                    }
                }

                let rules = '';

                for (let i = 0; i < DOMAINS.length; i++) {
                    const d = DOMAINS[i];
                    const arr = Alpine.raw(this.maps[d]);
                    const len = arr ? arr.length : 0;

                    if (len === 0) continue;

                    const prefix = SCOPES[d] + ' [data-col="';
                    for (let j = 0; j < len; j++) {
                        rules += prefix + arr[j] + '"]{display:none!important}';
                    }
                }

                const order = this.homeOrder;
                if (order.length) {
                    const blocks = this.homeBlocks;
                    for (let i = 0; i < blocks.length; i++) {
                        rules += SCOPES.home + '>[data-col="' + blocks[i] + '"]{order:' + (i + 1) + '}';
                    }
                }

                if (styleEl.textContent !== rules) {
                    styleEl.textContent = rules;
                }
            });
        }
    });
}
