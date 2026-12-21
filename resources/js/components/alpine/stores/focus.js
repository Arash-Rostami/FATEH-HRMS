const EVENT_EXPIRED = 'focus-mode-expired';
const TITLE_PREFIX = 'تمرکز · ';
const DECLUTTER_KEY = 'menu-declutter';

export default function focusStore(Alpine) {
    Alpine.store('focus', {
        active: false,
        declutter: false,
        until: null,
        _timerId: null,

        get hideTools() {
            return this.declutter || this.active;
        },

        init() {
            const root = document.documentElement;
            const sync = () => {
                root.classList.toggle('focus-on', this.active);
                this.syncDeclutter();
                this.render();
            };
            this.declutter = root.classList.contains('declutter');
            new MutationObserver(() => { this.declutter = root.classList.contains('declutter'); })
                .observe(root, { attributes: true, attributeFilter: ['class'] });
            Alpine.effect(sync);
            window.addEventListener('livewire:navigated', sync);
        },

        setDeclutter(on) {
            on = !!on;
            try { localStorage.setItem(DECLUTTER_KEY, on ? 'true' : 'false'); } catch (e) {}
            document.documentElement.classList.toggle('declutter', on);
            window.dispatchEvent(new CustomEvent('declutter', { detail: { on } }));
        },

        syncDeclutter() {
            let on = false;
            try { on = localStorage.getItem(DECLUTTER_KEY) === 'true'; } catch (e) {}
            document.documentElement.classList.toggle('declutter', on);
        },

        render() {
            const push = Alpine.store('push');
            const strip = (t) => (t.startsWith(TITLE_PREFIX) ? t.slice(TITLE_PREFIX.length) : t);
            const base = push?._count ? push.badgeText() : strip(push?._baseTitle ?? document.title);
            const title = (this.active ? TITLE_PREFIX : '') + base;
            if (document.title !== title) document.title = title;
        },

        schedule(endsAt) {
            if (this._timerId !== null) {
                clearTimeout(this._timerId);
            }

            if (!endsAt) {
                this._timerId = null;
                return;
            }

            const now = Date.now();
            const delay = endsAt > now ? endsAt - now : 0;

            this._timerId = setTimeout(() => {
                this._timerId = null;
                window.dispatchEvent(new CustomEvent(EVENT_EXPIRED));
            }, delay);
        },

        clear() {
            if (this._timerId !== null) {
                clearTimeout(this._timerId);
                this._timerId = null;
            }
        }
    });
}
