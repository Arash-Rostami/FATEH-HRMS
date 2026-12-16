import clipboardMixin from "../mixins/clipboard.js";
import persistentStateMixin from "../mixins/persistentState.js";

const API_SERVERS = [
    'https://de2.api.radio-browser.info/json',
    'https://de1.api.radio-browser.info/json',
    'https://nl1.api.radio-browser.info/json',
    'https://fr1.api.radio-browser.info/json',
];

const FALLBACK_STATIONS = {
    jazz:       [{ name: 'Jazz24',       url_resolved: 'https://jazz24.org/streams/high.mp3',           stationuuid: 'fb-jazz' }],
    classical:  [{ name: 'WCRB',         url_resolved: 'https://streams.wgbh.org/wcrb.mp3',             stationuuid: 'fb-classical' }],
    pop:        [{ name: 'Capital UK',   url_resolved: 'https://media-ssl.musicradio.com/CapitalUK',     stationuuid: 'fb-pop' }],
    electronic: [{ name: 'DI.FM House',  url_resolved: 'https://listen.di.fm/public/3/house.mp3',       stationuuid: 'fb-electronic' }],
    lofi:       [{ name: 'Lofi Girl',    url_resolved: 'https://stream.lofi.co/lofi',                   stationuuid: 'fb-lofi' }],
};

const STATUS_CLASSES = {
    'در حال پخش':       'bg-green-100 text-green-800',
    'در حال آماده‌سازی پخش…':   'bg-yellow-100 text-yellow-800',
    'در حال اتصال به ایستگاه…':  'bg-blue-100 text-blue-800',
    'متوقف':            'bg-gray-100 text-gray-800',
    'آماده':            'bg-gray-100 text-gray-800',
    'پخش انجام نشد':              'bg-red-100 text-red-800',
    'هیچ ایستگاهی آمادهٔ پخش نیست':           'bg-red-100 text-red-800',
};

const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';

const STALL_TIMEOUT_MS = 6000;
const MAX_STATIONS = 40;
const clampVolume = (value) => Number.isFinite(value) ? Math.min(1, Math.max(0, value)) : 1;
export const usableStream = (url, protocol = window.location.protocol) => typeof url === 'string' && !!url
    && (protocol !== 'https:' || /^https:\/\//i.test(url));

const GENRES = [
    { value: 'jazz',        label: 'جاز' },
    { value: 'classical',   label: 'کلاسیک' },
    { value: 'pop',         label: 'پاپ' },
    { value: 'electronic',  label: 'الکترونیک' },
    { value: 'lofi',        label: 'لو-فای' },
];

export default function radio(id) {
    const storageKey = `${id}_state`;

    return {
        ...clipboardMixin(),
        ...persistentStateMixin(),
        open: false,
        minimized: false,
        playing: false,
        tab: 'stations',
        isLoading: false,
        status: 'آماده',
        audio: null,
        stations: [],
        currentStationUrl: '',
        stationName: '',
        currentGenre: 'jazz',
        currentServerIndex: 0,
        formattedDisplay: '',
        genres: GENRES,
        volume: 1,
        volDragging: false,

        _windowRadioListener: null,
        _windowKeydownListener: null,
        _mediaStateListener: null,
        _fetchToken: 0,
        _fetchAbort: null,
        _playIntent: false,
        _autoSkipAttempts: 0,
        _lastVolume: 1,
        _stallTimer: null,
        _resumeGesture: null,
        _playToken: 0,
        _teardown: false,
        _channel: null,
        _isLeader: false,
        _lockAbort: null,
        _releaseLock: null,
        _storageListener: null,
        _pagehideHandler: null,
        _pageshowHandler: null,
        _resumeHandler: null,
        _syncing: false,
        _sawLeader: false,
        _gaveUp: false,

        get statusClass() {
            return STATUS_CLASSES[this.status] || STATUS_CLASSES['آماده'];
        },

        get currentStationName() {
            if (!this.currentStationUrl) return 'یک ایستگاه انتخاب کنید';
            return this.stations.find(s => s.url_resolved === this.currentStationUrl)?.name || this.stationName || 'ایستگاه ناشناس';
        },

        get currentGenreLabel() {
            return this.genres.find(g => g.value === this.currentGenre)?.label || 'جاز';
        },

        get faPercent() {
            return this.faDigits(Math.round(this.volume * 100));
        },

        faDigits(n) {
            return String(n).replace(/\d/g, d => FA_DIGITS[d]);
        },

        updateDisplay() {
            this.formattedDisplay = this.currentStationUrl ? this.currentStationName : this.status;
        },

        init() {
            const state = this._loadState(storageKey, null) ?? {};
            this.currentGenre = state.genre || 'jazz';
            this.volume = clampVolume(state.volume);
            if (usableStream(state.stationUrl)) {
                this.currentStationUrl = state.stationUrl;
                this.stationName = state.stationName || '';
            }
            if (state.minimized) this.minimized = true;

            this._windowRadioListener = () => {
                this.minimized = false;
                this.open = true;
                if (!this.stations.length) this.fetchStations(false).catch(() => {});
            };

            this._windowKeydownListener = (e) => {
                const top = this.$store?.toolStack?.top;
                if (top && !this.$root?.contains(top)) return;
                if (e.key === 'Escape' && this.open && !e.defaultPrevented) { e.preventDefault(); this.minimize(); }
            };

            window.addEventListener('radio', this._windowRadioListener);
            window.addEventListener('keydown', this._windowKeydownListener);

            this._mediaStateListener = (e) => {
                if (e.detail?.playing === true && (this.playing || this._playIntent)) {
                    this._playIntent = false;
                    this._clearStallTimer();
                    this.audio?.pause();
                }
            };
            window.addEventListener('media:state', this._mediaStateListener);

            this._channel = 'BroadcastChannel' in window ? new BroadcastChannel(`radio:${id}`) : null;
            if (this._channel) this._channel.onmessage = (e) => this._onMessage(e.data);

            this._storageListener = (e) => {
                if (e.key !== storageKey) return;
                this._sawLeader = true;
                if (e.newValue === null) { this._resetClosed(); return; }
                try { this._syncApply(JSON.parse(e.newValue)); } catch { }
            };
            window.addEventListener('storage', this._storageListener);

            this._pagehideHandler = () => { this._releaseLock?.(); this._releaseLock = null; this._lockAbort?.abort(); this._lockAbort = null; this._isLeader = false; };
            this._pageshowHandler = (e) => {
                if (this._isLeader || !e.persisted) return;
                if (this.audio) { this._playIntent = false; this._clearStallTimer(); this.audio.pause(); }
                this._resyncFromStorage();
                this._electLeader();
            };
            this._resumeHandler = () => { if (!this._isLeader) this._resyncFromStorage(); };
            window.addEventListener('pagehide', this._pagehideHandler);
            window.addEventListener('pageshow', this._pageshowHandler);
            window.addEventListener('resume', this._resumeHandler);

            this.$watch('currentStationUrl', (url) => { this.handleStationChange(url); this.updateDisplay(); });
            this.$watch('currentGenre', (n, o) => {
                if (n === o || this._syncing) return;
                if (this._command('genre', n)) { this.stations = []; return; }
                this.fetchStations(true);
            });

            this.updateDisplay();
            this._electLeader();

            if ((state.playing || state.resume) && this.currentStationUrl) this._resumeOnLoad();
        },

        destroy() {
            this._teardown = true;
            this._playToken++;
            this._fetchToken++;
            this._fetchAbort?.abort();
            this._playIntent = false;
            window.removeEventListener('radio', this._windowRadioListener);
            window.removeEventListener('keydown', this._windowKeydownListener);
            window.removeEventListener('media:state', this._mediaStateListener);
            window.removeEventListener('storage', this._storageListener);
            window.removeEventListener('pagehide', this._pagehideHandler);
            window.removeEventListener('pageshow', this._pageshowHandler);
            window.removeEventListener('resume', this._resumeHandler);
            this._channel?.close();
            this._channel = null;
            this._releaseLock?.();
            this._releaseLock = null;
            this._lockAbort?.abort();
            this._isLeader = false;

            this._clearStallTimer();
            this._disarmResumeGesture();

            if (this.audio) {
                this.audio.pause();
                this.audio.src = '';
                this.audio = null;
            }
        },

        async fetchStations(forceRefetch = false) {
            if (this.stations.length && !forceRefetch) {
                this.updateDisplay();
                return;
            }

            const token = ++this._fetchToken;
            this._fetchAbort?.abort();
            const lookup = this._fetchAbort = new AbortController();

            if (forceRefetch) {
                this.stations = [];
                this.currentStationUrl = '';
            }

            this.isLoading = true;
            if (!this._resumeGesture) this.status = 'در حال اتصال به ایستگاه…';
            this.updateDisplay();

            let fetched = [];

            for (let i = 0; i < API_SERVERS.length; i++) {
                const server = API_SERVERS[this.currentServerIndex];
                const endpoints = [
                    `/stations/bytag/${this.currentGenre}`,
                    `/stations/search?name=${this.currentGenre}&limit=100`,
                ];

                for (const ep of endpoints) {
                    if (token !== this._fetchToken) return;
                    const ctrl = new AbortController();
                    const abort = () => ctrl.abort();
                    lookup.signal.addEventListener('abort', abort, { once: true });
                    const t = setTimeout(() => ctrl.abort(), 5000);
                    try {
                        const res = await fetch(server + ep, { signal: ctrl.signal });
                        if (!res.ok) continue;
                        const data = await res.json();
                        fetched = data.filter(s =>
                            usableStream(s.url_resolved) &&
                            String(s.codec || '').toLowerCase() === 'mp3' &&
                            s.lastcheckok === 1 &&
                            Number(s.bitrate || 0) > 64
                        );
                        if (fetched.length) break;
                    } catch { } finally {
                        clearTimeout(t);
                        lookup.signal.removeEventListener('abort', abort);
                    }
                }

                if (token !== this._fetchToken) return;
                if (fetched.length) break;
                this.currentServerIndex = (this.currentServerIndex + 1) % API_SERVERS.length;
            }

            if (fetched.length) {
                const unique = Array.from(new Map(fetched.map(s => [s.name.trim().toLowerCase(), s])).values());
                this.stations = unique.slice(0, MAX_STATIONS).map(s => ({
                    stationuuid: s.stationuuid,
                    url_resolved: s.url_resolved,
                    name: s.name.length > 40 ? s.name.slice(0, 40) + '...' : s.name,
                }));
            } else {
                this.stations = FALLBACK_STATIONS[this.currentGenre] || [];
            }

            if (this.stations.length) {
                if (!this.currentStationUrl || forceRefetch) {
                    this.$nextTick(() => {
                        if (token !== this._fetchToken) return;
                        this.currentStationUrl = this.stations[0].url_resolved;
                        this.handleStationChange(this.currentStationUrl);
                        this.setupAudio();
                        this.updateDisplay();
                    });
                } else {
                    this.setupAudio();
                    this.updateDisplay();
                }
                if (!this.playing && !this._playIntent && !this._resumeGesture) this.status = 'آماده';
            } else {
                this.status = 'هیچ ایستگاهی آمادهٔ پخش نیست';
                this.updateDisplay();
            }

            this.isLoading = false;
            this._fetchAbort = null;
            this.saveState();
        },

        setupAudio() {
            if (this.audio || (!this._isLeader && (this._channel || navigator.locks))) return;
            this.audio = new Audio();
            const audio = this.audio;
            this.audio.preload = 'none';
            this.audio.volume = this.volume;

            const onPlay = () => { this.playing = true; this.status = 'در حال پخش'; this._autoSkipAttempts = 0; this._clearStallTimer(); this.updateDisplay(); if (this.currentStationUrl) this.saveState(); };
            const onStop = () => {
                this.playing = false;
                if (this._gaveUp) this._gaveUp = false;
                else this.status = 'متوقف';
                this.updateDisplay();
                if (this.currentStationUrl && !this._teardown) this.saveState();
                if (!this._playIntent) { audio.removeAttribute('src'); audio.load(); }
            };
            const onBuffer = () => {                      this.status = 'در حال آماده‌سازی پخش…'; this.updateDisplay(); };
            const onError = () => { if (this._teardown) return; this.playing = false; this.status = 'پخش انجام نشد'; this.updateDisplay(); if (this.currentStationUrl) this.saveState(); if (this._playIntent) this.autoSkipOnFailure(); };

            this.audio.addEventListener('playing', onPlay);
            this.audio.addEventListener('pause', onStop);
            this.audio.addEventListener('ended', onStop);
            this.audio.addEventListener('waiting', onBuffer);
            this.audio.addEventListener('error', onError);
        },

        _startPlayback() {
            const token = ++this._playToken;
            this._disarmResumeGesture();
            this._playIntent = true;
            this._armStallTimer();
            this.audio.play().catch((e) => {
                if (token !== this._playToken) return;
                this._clearStallTimer();
                if (e?.name === 'NotAllowedError') {
                    this._playIntent = false;
                    this.playing = false;
                    this.status = 'متوقف';
                    this.updateDisplay();
                    this._armResumeOnGesture();
                    this.saveState();
                    return;
                }
                if (e?.name === 'AbortError') return;
                this.playing = false;
                this.status = 'پخش انجام نشد';
                this.updateDisplay();
            });
        },

        _armStallTimer() {
            this._clearStallTimer();
            const token = this._playToken;
            this._stallTimer = setTimeout(() => {
                this._stallTimer = null;
                if (token !== this._playToken || this.playing || !this._playIntent) return;
                this.status = 'پخش انجام نشد';
                this.updateDisplay();
                this.autoSkipOnFailure();
            }, STALL_TIMEOUT_MS);
        },

        _clearStallTimer() {
            if (this._stallTimer) { clearTimeout(this._stallTimer); this._stallTimer = null; }
        },

        _armResumeOnGesture() {
            if (this._resumeGesture) return;
            this._resumeGesture = (e) => {
                if (e.target instanceof Element && (e.target.closest('[x-data^="radio("]') || e.target.closest('#tool-dock'))) {
                    window.removeEventListener('pointerup', this._resumeGesture);
                    window.addEventListener('pointerup', this._resumeGesture, { once: true });
                    return;
                }
                this._resumeGesture = null;
                this.togglePlay();
            };
            window.addEventListener('pointerup', this._resumeGesture, { once: true });
        },

        _disarmResumeGesture() {
            if (this._resumeGesture) {
                window.removeEventListener('pointerup', this._resumeGesture);
                this._resumeGesture = null;
            }
        },

        _resumeOnLoad() {
            this.minimized = true;
            this.setupAudio();
            this.status = 'متوقف';
            this._armResumeOnGesture();
            this.fetchStations(false).catch(() => {});
        },

        _electLeader() {
            if (!navigator.locks?.request) {
                this._isLeader = true;
                return;
            }
            this._releaseLock?.();
            this._releaseLock = null;
            this._lockAbort?.abort();
            this._lockAbort = new AbortController();
            navigator.locks.request(`radio-leader:${id}`, { signal: this._lockAbort.signal }, () => new Promise((resolve) => {
                if (this._teardown) { resolve(); return; }
                this._releaseLock = resolve;
                this._isLeader = true;
                this._onLeader();
            })).catch(() => {});
        },

        _onLeader() {
            const state = this._loadState(storageKey, null) ?? {};
            this._syncing = true;
            try {
                if (state.genre && state.genre !== this.currentGenre) { this.currentGenre = state.genre; this.stations = []; }
                this.volume = clampVolume(state.volume);
                if (this.audio) this.audio.volume = this.volume;
                if (usableStream(state.stationUrl)) { this.currentStationUrl = state.stationUrl; this.stationName = state.stationName || ''; }
                if (typeof state.minimized === 'boolean') this.minimized = state.minimized;
                this.updateDisplay();
            } finally {
                this._syncing = false;
            }
            this.playing = false;
            if (this._sawLeader && usableStream(state.stationUrl)) {
                if (state.playing) {
                    this.setupAudio();
                    if (!this.playing) this.togglePlay();
                } else if (state.resume) {
                    this.minimized = true;
                    this._armResumeOnGesture();
                }
            }
        },

        _onMessage(d) {
            if (!d || typeof d !== 'object') return;
            if (d.t === 'snap') {
                this._sawLeader = true;
                this._syncApply(d.s);
            } else if (d.t === 'cmd' && this._isLeader) {
                this._runCommand(d.c, d.p);
            }
        },

        _command(c, p = null) {
            if (this._isLeader || !this._channel) return false;
            this._channel.postMessage({ t: 'cmd', c, p });
            return true;
        },

        _runCommand(c, p) {
            if (c === 'play') {
                this.setupAudio();
                if (!this.playing && this.currentStationUrl) this.togglePlay();
            } else if (c === 'pause') {
                if (this.playing || this._playIntent) {
                    this._playIntent = false;
                    this._clearStallTimer();
                    if (this.audio) this.audio.pause();
                }
            } else if (c === 'next') {
                this.nextStation();
            } else if (c === 'prev') {
                this.prevStation();
            } else if (c === 'close') {
                this.closeModal();
            } else if (c === 'genre' && p && p !== this.currentGenre) {
                this.currentGenre = p;
            }
        },

        _syncApply(s) {
            if (!s || typeof s !== 'object') return;
            this._syncing = true;
            let genreChanged = false;
            try {
                if (s.volume !== undefined) {
                    this.volume = clampVolume(s.volume);
                    if (this.audio) this.audio.volume = this.volume;
                }
                if (s.genre && s.genre !== this.currentGenre) {
                    this.currentGenre = s.genre;
                    this.stations = [];
                    genreChanged = true;
                }
                if (s.stationUrl !== undefined && s.stationUrl !== this.currentStationUrl) {
                    this.currentStationUrl = usableStream(s.stationUrl) ? s.stationUrl : '';
                    this.stationName = this.currentStationUrl ? s.stationName || '' : '';
                }
                if (typeof s.minimized === 'boolean' && s.minimized !== this.minimized) this.minimized = s.minimized;
                if (this._isLeader && genreChanged && !this.stations.length) this.fetchStations(false).catch(() => {});
                const playing = !!s.playing;
                if (!this._isLeader) {
                    if (playing !== this.playing) {
                        this.playing = playing;
                        this.status = playing ? 'در حال پخش' : 'متوقف';
                        this._disarmResumeGesture();
                    }
                } else if (!playing && this.playing) {
                    this._playIntent = false;
                    this._clearStallTimer();
                    this.audio?.pause();
                }
                this.updateDisplay();
            } finally {
                this._syncing = false;
            }
        },

        _resyncFromStorage() {
            const s = this._loadState(storageKey, null);
            if (s) this._syncApply(s); else this._resetClosed();
        },

        _resetClosed() {
            this._playToken++;
            this._fetchToken++;
            this._fetchAbort?.abort();
            this._fetchAbort = null;
            this.isLoading = false;
            this._clearStallTimer();
            this._playIntent = false;
            this.currentStationUrl = '';
            this.stationName = '';
            this._disarmResumeGesture();
            if (this.audio) this.audio.pause();
            this.playing = false;
            this.open = false;
            this.minimized = false;
            this.status = 'آماده';
            this.updateDisplay();
        },

        setVolume(v) {
            this.volume = clampVolume(Number(v));
            if (this.audio) this.audio.volume = this.volume;
            this.saveState();
        },
        toggleMute() {
            if (this.volume > 0) {
                this._lastVolume = this.volume;
                this.setVolume(0);
            } else {
                this.setVolume(this._lastVolume || 1);
            }
        },
        setVolumeFromY(event) {
            const track = this.$refs.volTrack;
            if (!track) return;
            const rect = track.getBoundingClientRect();
            this.setVolume((rect.bottom - event.clientY) / rect.height);
        },
        autoSkipOnFailure() {
            if (!this.stations.length && this._playIntent) this.stations = FALLBACK_STATIONS[this.currentGenre] || [];
            if (!this.stations.length) return;
            this._autoSkipAttempts++;
            if (this._autoSkipAttempts >= this.stations.length) {
                this._autoSkipAttempts = 0;
                this._clearStallTimer();
                this._playIntent = false;
                this._gaveUp = true;
                if (this.audio) this.audio.pause();
                this.status = 'هیچ ایستگاهی آمادهٔ پخش نیست';
                this.updateDisplay();
                return;
            }

            const i = this.stations.findIndex(s => s.url_resolved === this.currentStationUrl);
            const next = this.stations[(i === -1 ? 0 : i + 1) % this.stations.length];
            this.stationName = next.name;
            this.currentStationUrl = next.url_resolved;
            this.setupAudio();
            this.audio.src = next.url_resolved;
            this.audio.load();
            this._startPlayback();
        },

        handleStationChange(newUrl) {
            if (!newUrl) return;
            const match = this.stations.find(s => s.url_resolved === newUrl);
            if (match) this.stationName = match.name;
            this.setupAudio();
            if (!this.audio || this.audio.src === newUrl) {
                this.updateDisplay();
                this.saveState();
                return;
            }

            const wasPlaying = this.playing || this._playIntent;
            this.status = 'در حال اتصال به ایستگاه…';
            this.updateDisplay();
            if (wasPlaying) this.audio.pause();

            this.audio.src = newUrl;
            this.audio.load();

            if (wasPlaying) this._startPlayback();
            this.saveState();
        },

        nextStation() {
            if (this._command('next')) return;
            if (!this.stations.length) return;
            const i = this.stations.findIndex(s => s.url_resolved === this.currentStationUrl);
            this.currentStationUrl = this.stations[(i === -1 ? 0 : i + 1) % this.stations.length].url_resolved;
        },
        prevStation() {
            if (this._command('prev')) return;
            if (!this.stations.length) return;
            const i = this.stations.findIndex(s => s.url_resolved === this.currentStationUrl);
            this.currentStationUrl = this.stations[(i === -1 ? 0 : i - 1 + this.stations.length) % this.stations.length].url_resolved;
        },

        togglePlay() {
            if (this._command(this.playing ? 'pause' : 'play')) {
                this.playing = !this.playing;
                this.status = this.playing ? 'در حال پخش' : 'متوقف';
                this.updateDisplay();
                return;
            }
            if (!this.audio || !this.currentStationUrl) return;
            if (this.playing) {
                this._playIntent = false;
                this._clearStallTimer();
                this.audio.pause();
                return;
            }
            if (this.audio.src !== this.currentStationUrl) {
                this.audio.src = this.currentStationUrl;
                this.audio.load();
            }
            this._startPlayback();
        },

        copyCurrentStation() {
            const text = this.currentStationUrl || this.formattedDisplay;
            if (!text) return;
            this.copyText(text, 'با موفقیت کپی شد.');
        },

        minimize() {
            this.minimized = true;
            this.open = false;
            this.saveState();
        },

        restore()  {
            this.minimized = false;
            this.open = true;
            if (!this.stations.length) this.fetchStations(false).catch(() => {});
            this.saveState();
        },

        closeModal() {
            if (!this._isLeader && this._channel) this._channel.postMessage({ t: 'cmd', c: 'close' });
            this._playToken++;
            this._fetchToken++;
            this._fetchAbort?.abort();
            this._fetchAbort = null;
            this.isLoading = false;
            this._clearStallTimer();
            this._playIntent = false;
            this._disarmResumeGesture();
            if (this.audio) this.audio.pause();
            this.open = false;
            this.minimized = false;
            this.currentStationUrl = '';
            this.stationName = '';
            this._clearState(storageKey);
        },

        saveState() {
            const self = this._isLeader || this._sawLeader;
            const persisted = self ? null : this._loadState(storageKey, {});
            const s = {
                stationUrl: this.currentStationUrl,
                stationName: this.stationName,
                genre: this.currentGenre,
                minimized: this.minimized,
                volume: this.volume,
                playing: self ? (this.playing || this._playIntent) : !!(persisted?.playing),
                resume: self ? !!this._resumeGesture : !!(persisted?.resume)
            };
            this._saveState(storageKey, s);
            if (this._isLeader && this._channel) this._channel.postMessage({ t: 'snap', s });
        },
    };
}
