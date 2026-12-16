const FORMATTERS = {};
const normalizeMode = (mode) => mode === 'en' ? 'en' : 'fa';

function savedMode() {
    try { return normalizeMode(localStorage.getItem('timer-mode')); }
    catch { return 'fa'; }
}

function formattersFor(mode) {
    if (!FORMATTERS[mode]) {
        FORMATTERS[mode] = mode === 'fa'
            ? {
                date: new Intl.DateTimeFormat('fa-IR', { year: 'numeric', month: 'long', day: 'numeric', calendar: 'persian', numberingSystem: 'arab' }),
                time: new Intl.DateTimeFormat('fa-IR', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, numberingSystem: 'arab' }),
            }
            : {
                date: new Intl.DateTimeFormat('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' }),
                time: new Intl.DateTimeFormat('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true }),
            };
    }
    return FORMATTERS[mode];
}

export default function timer() {
    return {
        time: '',
        date: '',
        mode: savedMode(),

        init() {
            this.updateTime();
            this._tick = setInterval(() => this.updateTime(), 1000);
            this._storageClock = (event) => {
                if (event.key === 'timer-mode' || event.key === null) this.applyMode(event.newValue);
            };
            this._clockPreference = (event) => this.applyMode(event.detail);
            window.addEventListener('storage', this._storageClock);
            window.addEventListener('prefs:clock-mode', this._clockPreference);
        },

        destroy() {
            clearInterval(this._tick);
            window.removeEventListener('storage', this._storageClock);
            window.removeEventListener('prefs:clock-mode', this._clockPreference);
        },

        toggleMode() {
            this.applyMode(this.mode === 'fa' ? 'en' : 'fa');
            try { localStorage.setItem('timer-mode', this.mode); }
            catch {}
        },

        applyMode(mode) {
            this.mode = normalizeMode(mode);
            this.updateTime();
        },

        updateTime() {
            const now = new Date();
            const f = formattersFor(this.mode);

            this.date = f.date.format(now);
            this.time = f.time.format(now);
        }
    };
}
