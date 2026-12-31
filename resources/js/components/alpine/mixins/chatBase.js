import { emojis } from "../stores/emoji.js";
import highlightMatchMixin from "./highlightMatch.js";
import headerDeclutterMixin from "./headerDeclutter.js";
import { applyMine, MINE_STEPS, EVENT_TEXT_SIZE, readChatTextStep, watchChatTextSize } from "./chatScale.js";
import persistentStateMixin from "./persistentState.js";

const segmenter = new Intl.Segmenter();
const emojiSet = new Set(emojis.flatMap(c => c.items));
const emojiCache = new Map();
const EMOJI_CACHE_MAX = 1000;
const HTML_TAG_RE = /<[^>]*>/g;
const WS_ONLY_RE = /^\s+$/;
const DIR_RE = /([A-Za-z])|[؀-ۿ]/;
const ID_TAIL_RE = /(\d+)$/;
const MSG_ROW_RE = /message-\d+$/;

const SCROLL_TO_BOTTOM_PX = 999999;
const LOAD_OLDER_PEEK_PX = 96;
const SETTLE_PIN_MS = 300;
const SCROLL_SETTLE_MS = 150;
const POLL_BASE_MS = 10000;
const INCOMING_DEDUPE_MS = 1500;
const RETURN_RING_GRACE_MS = 8000;
const POLL_JITTER = 0.2;
const POLL_JITTER_HIDDEN = 0.5;
const SAFETY_POLL_MS = 5 * 60 * 1000;
const PUSH_REPOLL_JITTER_MS = 800;
const SHARED_DIGEST_FACTOR = 1.5;
const TYPING_PING_MS = 3000;
const PULSE_URL = '/chat/pulse';
const PULSE_MS = 4000;
const PULSE_VERIFY_MS = 8000;
const PULSE_JITTER = 0.4;
const PULSE_TIMEOUT_MS = 10000;
const PULSE_COOLDOWN_MS = 60000;
const PULSE_COALESCE_MS = 150;
const PULSE_SEL = '[data-pulse]';
const OPEN_POLL_CEILING_MS = 20000;
const IDLE_POLL_CEILING_MS = 30000;
const SOCKET_IDLE_POLL_MS = 60000;
const BADGE_RECOUNT_MS = 60000;
const POLL_FALLBACK_EVERY = 10;
const PULSE_FALLBACK_EVERY = 20;
export const NEAR_BOTTOM_PX = 120;

const EVENT_TOAST = 'toast';
const ID_VIEWPORT = 'msg-viewport';
const GHOST_TICK_MS = 1000;
const GHOST_SLOW_MS = 3000;
const AVATAR_SEL = '[wire\\:key="contact-msg-avatar"]';
const GHOST_SETTLE_MS = 1500;
const SEND_SETTLE_WAIT_MS = 4000;
const GHOST_BUBBLE_CLASS = 'px-4 py-2.5 text-sm leading-relaxed break-words whitespace-pre-wrap rounded-2xl bubble-mine shadow-[0_3px_16px_color-mix(in_srgb,var(--md-sys-color-primary)_28%,transparent),inset_0_1px_0_color-mix(in_srgb,white_12%,transparent)] [unicode-bidi:plaintext]';
const GHOST_HTML = `<div class="flex-shrink-0 w-7"></div><div class="max-w-[70%] md:max-w-[60%] lg:max-w-[55%]"><div dir="auto" class="${GHOST_BUBBLE_CLASS}"></div><div class="flex items-center gap-1.5 mt-1.5 justify-start pl-1"><time dir="ltr" class="text-[10px] font-medium text-[var(--md-sys-color-on-surface-variant)] opacity-60"></time><span class="material-symbols-rounded text-[13px] text-[var(--md-sys-color-on-surface-variant)] opacity-70">schedule</span></div></div>`;
const DAYS_CLIENT_TTL_MS = 300000;
const LEAVE_DRAFT_MS = 4000;
const DRAFT_PREFIX = 'chat-draft:';
const DRAFT_TTL_MS = 24 * 60 * 60 * 1000;
const UNREAD_MARK_PREFIX = 'chat-unread:';
const NEWEST_UNREAD_SEL = '[data-newest-unread]';
const SEND_WATCHDOG_MS = 30000;
const SWITCH_WATCHDOG_MS = 15000;
const UPLOAD_STALL_MS = 60000;
const ROW_WAIT_MS = 15000;
const ROW_REFRESHES = 3;
const UNDELIVERED_MSG = 'وضعیت ارسال پیام مشخص نیست';
const CONNECTION_MSG = 'وضعیت ارسال پیام مشخص نیست. پیش از ارسال دوباره، اتصال اینترنت را بررسی کنید. اگر VPN روشن است، آن را خاموش کنید.';
const NOT_SHOWN_MSG = 'پیام ارسال شد. ممکن است کمی دیرتر نمایش داده شود.';
const RELOCATED_MSG = 'برای ادامهٔ نوشتن پیام، به گفت‌وگوی قبلی برگردید.';
const TIMED_OUT = Symbol('timed-out');
const ROOM_SEL = '[data-room]';
const newRev = () => globalThis.crypto?.randomUUID?.() ?? `${Date.now().toString(36)}${Math.random().toString(36).slice(2)}`;
const SETTLE_STOP_EVENTS = ['wheel', 'touchstart', 'touchmove', 'pointerdown', 'keydown'];
const MSG_ROW_SEL = '[data-rf*="message-"]';
const TOTAL_UNREAD_ATTR = 'data-total-unread';
const UNREAD_SEL = `[${TOTAL_UNREAD_ATTR}]`;
const TYPING_SEL = '[data-typing]';
let noEnterTimer = null;
let noEnterLoads = 0;
let roomSwapTimer = null;
let roomEpoch = 0;
const POLL_ACTIONS = new Set(['pollDigest', 'refreshUnread', 'refreshActive', 'messagesStamp', 'markRead']);
const ROOM_SETTERS = new Set(['selectContact', 'selectChannel', 'backToList', 'focusRecord', 'focusMessage', 'joinChannel', 'createChannel', 'leaveChannel', 'deleteChannel']);
const UNREAD_ID_SEL = '[data-unread-id]';
const DAY_SEL = '[data-day]';
const SWIPE_ACTIVATE_PX = 14;
const SWIPE_MAX_PX = 72;
const SWIPE_COMMIT_PX = 40;
let fmt;
const formats = () => fmt ??= {
    day: new Intl.DateTimeFormat('fa-IR-u-ca-persian', { day: 'numeric', month: 'long' }),
    month: new Intl.DateTimeFormat('fa-IR-u-ca-persian', { month: 'long', year: 'numeric' }),
    weekday: new Intl.DateTimeFormat('fa-IR', { weekday: 'long' }),
    seconds: new Intl.NumberFormat('fa-IR'),
    clock: new Intl.DateTimeFormat('fa-IR', { hour: '2-digit', minute: '2-digit' }),
};
const ID_TA = 'msg-ta';
const ID_CHIP_TRACK = 'sender-chip-track';
const ID_SEARCH_INPUT = 'msg-search-input';

const ATTR_MANUAL_RESIZE = 'data-manual-resize';

const byId = (id) => document.getElementById(id);
const idOf = (rf) => parseInt(rf?.match(ID_TAIL_RE)?.[1], 10) || 0;
const byNewest = (a, b) => b.id - a.id;
const byNewestDay = (a, b) => (a.day < b.day ? 1 : -1);

function computeEmojiOnly(text) {
    const stripped = text.replace(HTML_TAG_RE, '').trim();
    if (stripped === '') return false;

    for (const data of segmenter.segment(stripped)) {
        const seg = data.segment;
        if (!emojiSet.has(seg) && !WS_ONLY_RE.test(seg)) return false;
    }
    return true;
}

const FONT_SIZES = [0.7875, null, 0.9625, 1.05, 1.1375];
const FONT_ALL_KEY = 'all';
const FONT_KEY_RE = /^[a-z][a-z0-9-]{0,40}$/;

export default function chatBase(scope) {
    const settingsKey = 'chat-settings:' + scope;
    const BOOKMARKS = scope === 'channel' ? 'channel-message' : 'message';
    const roomProp = scope === 'channel' ? 'activeChannelId' : 'activeUserId';
    const drafts = new Map();
    const cleared = new Set();
    let sends = 0;
    let ticks = 0;
    let pulses = 0;
    let applied = null;
    let digest;
    let uploadStallTimer = null;
    const draftKey = (room) => `${DRAFT_PREFIX}${document.documentElement.dataset.uid ?? ''}:${scope}:${room}`;
    const rowSel = (id) => `[data-rf="${BOOKMARKS}-${id}"]`;
    const heardKey = () => `${UNREAD_MARK_PREFIX}${document.documentElement.dataset.uid ?? ''}:${scope}`;

    return {
        ...persistentStateMixin(),
        ...highlightMatchMixin(),
        ...headerDeclutterMixin(),
        fontSteps: {},
        messageFont: 'default',
        mineOpacity: 100,
        _lastIncomingAt: 0,
        _ringPending: null,
        _muteEval: null,

        async _sidebarRound() {
            this._riseOnlyMuted();
            const before = this._readUnread();
            await this._sidebar();
            this._afterSidebar?.();
            const after = this._readUnread();
            const rose = after > before;
            if (rose && document.hidden) this._ringIncoming(null);
            return { changed: after !== before, rose };
        },

        _sendTypingPing() { return this._isl().pingTyping(); },

        _readUnread() {
            return parseInt(document.querySelector(UNREAD_SEL)?.getAttribute(TOTAL_UNREAD_ATTR), 10) || 0;
        },

        _readTypingMarker() {
            return document.querySelector(TYPING_SEL)?.getAttribute('data-typing') ?? null;
        },

        _riseOnlyMuted() {
            if (typeof this._readUnread !== 'function') return false;

            const total = this._readUnread();
            const previous = this._muteEval;
            const sameTotal = previous?.total === total;
            const snap = new Map();
            let mutedRise = 0;
            let otherRise = 0;

            document.querySelectorAll(UNREAD_ID_SEL).forEach((el) => {
                const id = Number(el.dataset.unreadId);
                const count = Number(el.dataset.unread) || 0;
                snap.set(id, count);

                if (sameTotal || !previous) return;
                const rise = count - (previous.snap.get(id) ?? 0);
                if (rise <= 0) return;
                if (this.$store.sound?.isMuted(id, scope)) mutedRise += rise;
                else otherRise += rise;
            });

            const muted = sameTotal
                ? previous.muted
                : previous !== null && previous.snap.size > 0 && otherRise === 0 && mutedRise > 0 && mutedRise >= total - previous.total;
            this._muteEval = { total, snap, muted };
            return muted;
        },
        _pushMessage(total, fallback) {
            const previous = this._pushSnapshot;
            const rows = [...document.querySelectorAll(UNREAD_ID_SEL)];
            this._pushSnapshot = {
                total,
                snap: new Map(rows.map((el) => [Number(el.dataset.unreadId), Number(el.dataset.unread) || 0])),
            };
            if (!previous || total <= previous.total) return ['پیام جدید', fallback];

            const rises = rows.filter((el) => {
                const id = Number(el.dataset.unreadId);
                return Number(el.dataset.unread) > (previous.snap.get(id) ?? 0);
            });
            const row = rises[0];
            const rise = row ? Number(row.dataset.unread) - (previous.snap.get(Number(row.dataset.unreadId)) ?? 0) : 0;
            if (rises.length !== 1 || rise !== total - previous.total || row.dataset.notifyMine === '1' || !row.dataset.notifyName) {
                return ['پیام جدید', fallback];
            }

            const body = row.dataset.notifyBody?.trim() || 'پیام جدید';
            const sender = row.dataset.notifySender?.trim();
            return [row.dataset.notifyName, sender ? `${sender}: ${body}` : body];
        },
        _newestOf(id, marker) {
            const raw = marker ? idOf(marker) || undefined : document.querySelector(NEWEST_UNREAD_SEL)?.dataset.newestUnread;
            if (raw === undefined || (id !== null && this.$store.sound?.isMuted(id, scope))) return undefined;
            return Number(raw) || 0;
        },
        _heard(id, marker) {
            const newest = this._newestOf(id, marker);
            if (newest === undefined) return false;

            try {
                return newest <= (Number(localStorage.getItem(heardKey())) || 0);
            } catch (e) {
                return false;
            }
        },
        _markHeard(id, marker) {
            const newest = this._newestOf(id, marker);
            if (newest === undefined) return;

            try {
                if (newest > (Number(localStorage.getItem(heardKey())) || 0)) localStorage.setItem(heardKey(), newest);
            } catch (e) {}
        },
        _playRing(id, marker) {
            if (this._destroyed || this._heard(id, marker)) return false;
            const now = Date.now();
            if (now - this._lastIncomingAt < INCOMING_DEDUPE_MS) return true;
            this._lastIncomingAt = now;
            this.$store.sound?.playIncoming(id, scope);
            if (!this.$store.sound?.globalHush) this._markHeard(id, marker);
            return true;
        },
        _ringIncoming(id, marker) {
            if (id === null && this._riseOnlyMuted()) return;
            if (document.hidden) {
                this._ringPending = { id, marker };
                return;
            }
            this._playRing(id, marker);
        },
        _flushPendingRing() {
            const pending = this._ringPending;
            if (!pending || document.hidden) return;
            this._ringPending = null;
            if (this._playRing(pending.id, pending.marker)) this._lastIncomingAt = Date.now() + RETURN_RING_GRACE_MS - INCOMING_DEDUPE_MS;
        },
        showScrollFab: false,
        newBelow: 0,
        _programmaticScroll: false,
        _savingEdit: false,
        _scrollSettleTimer: null,
        showInfo: false,
        searchMessages: false,
        bookmarksOpen: false,
        bookmarkList: [],
        daysOpen: false,
        dayList: [],
        dayRows: [],
        daysLoading: false,
        filesOpen: false,
        filesFilter: 'all',
        filesList: [],
        filesLoading: false,
        filesError: false,
        showUndo: false,
        undoTimeout: null,
        sending: false,
        openActionsId: null,
        replyingTo: null,
        deletingId: null,
        emojiOpen: false,
        activeCat: 0,
        emojis,
        isHighlighted: false,
        backgroundPattern: 'off',
        backgroundPatternType: 'mesh',
        searchFullscreen: false,
        searchValue: '',
        messageSearchFullscreen: false,
        messageSearchValue: '',
        typeFilter: '',
        typeFilterOpen: false,
        uploading: 0,
        uploadPct: 0,
        chipScroll: { prev: false, next: false },

        _timer: null,
        _loadingOlder: false,
        _loadingNewer: false,
        _selfMarker: null,
        _markerAdvanced: (after, before) => idOf(after) > idOf(before),
        chars: (text) => Array.from(text || '').length,
        _pollIntervalMs: POLL_BASE_MS,
        _badgeAt: 0,
        _pushRepollTimer: null,
        _pollBc: null,
        _pollLeader: false,
        _pollRequesting: false,
        _pollRelease: null,
        _sharedDigest: null,
        _sharedAt: 0,
        _sharedPulse: null,
        _sharedPulseAt: 0,
        _pulseRetryAt: 0,
        _lastTypingPing: 0,
        _pollInFlight: false,
        _repollQueued: false,
        _destroyed: false,
        _navigating: false,
        _leaveArm: null,
        _leaveUntil: 0,
        _navWatch: false,
        _ghost: null,
        _pendingSend: null,
        _draftQuiet: false,
        _sendSeq: 0,

        _draftRoom() {
            return byId(ID_TA)?.closest(ROOM_SEL)?.dataset.room ?? null;
        },

        _draftDrop(room) {
            if (room == null) return;
            const own = drafts.get(room)?.rev;
            cleared.add(room);
            drafts.delete(room);
            if (own !== undefined && this._loadState(draftKey(room))?.rev === own) this._clearState(draftKey(room));
        },

        _draftSave(room, body) {
            if (room == null) return;
            if (body.trim() === '') return this._draftDrop(room);
            const draft = { body, rev: newRev() };
            cleared.delete(room);
            drafts.set(room, draft);
            this._saveState(draftKey(room), { ...draft, at: Date.now() });
        },

        _draftStored(room) {
            const key = draftKey(room);
            const stored = this._loadState(key);
            if (typeof stored?.body !== 'string' || typeof stored.rev !== 'string') return null;
            if (stored.body.trim() === '' || !(Date.now() - stored.at <= DRAFT_TTL_MS)) {
                this._clearState(key);
                return null;
            }
            return { body: stored.body, rev: stored.rev };
        },

        _draftWrite(body) {
            const el = byId(ID_TA);
            if (el && el.value !== body) el.value = body;
            this.$wire.set('composer.body', body, false);
            if (!el) return;
            this.autoGrow(el, 160);
            this.autoDirection(el);
        },

        _draftGuard(body) {
            const room = this._draftRoom();
            const draft = room == null ? undefined : drafts.get(room);
            if (!draft && room != null && cleared.has(room) && typeof body === 'string' && body.trim() !== '') return this._draftWrite('');
            if (!draft || body === draft.body) return;

            const pending = this._pendingSend;
            if (pending && !pending.failed && pending.rev === draft.rev) return;

            this._draftWrite(draft.body);
        },

        _draftRepair(room) {
            if (room == null || this._draftRoom() !== room) return;
            const draft = drafts.get(room);
            const box = byId(ID_TA);
            if (draft && box && box.value !== draft.body) this._draftWrite(draft.body);
        },

        _draftRestore() {
            const room = this._draftRoom();
            const el = byId(ID_TA);
            if (room == null || !el) return;

            if (el.value !== '') {
                const own = drafts.get(room);
                const foreign = [...drafts].some(([other, draft]) => other !== room && draft.body === el.value);
                if (!foreign || own?.body === el.value) return;

                const next = own ?? this._draftStored(room);
                if (next && !own) drafts.set(room, next);
                this._draftWrite(next?.body ?? '');
                this.toast(RELOCATED_MSG, 'info');
                return;
            }

            const memory = drafts.get(room);
            const stored = memory ?? this._draftStored(room);
            if (!stored) return;

            if (!memory) drafts.set(room, { body: stored.body, rev: stored.rev });
            this._draftQuiet = true;
            this._lastTypingPing = Date.now();
            el.value = stored.body;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            this._draftQuiet = false;
            this.$wire.set('composer.body', stored.body, false);
            this.autoGrow(el, 160);
            this.autoDirection(el);
        },

        _staleGuard(signal) {
            const off = this.$wire.$interceptMessage(({ message, cancel, onSuccess }) => {
                const epoch = roomEpoch;
                onSuccess(({ payload }) => {
                    const actions = message.getActions();
                    if (actions.some((a) => ROOM_SETTERS.has(a.name))) return;
                    const pollOnly = actions.every((a) => POLL_ACTIONS.has(a.name));
                    if (epoch !== roomEpoch && pollOnly) return cancel();
                    const pollOnlyStrict = pollOnly && actions.length > 0;

                    const data = payload?.snapshot?.data;
                    if (pollOnlyStrict && data?.filter !== undefined && String(data.filter) !== String(this.$wire.filter ?? '')) return cancel();
                    const answered = data?.[roomProp];
                    if (answered === undefined) return;
                    if (String(answered ?? '') !== String(this.$wire[roomProp] ?? '')) cancel();
                });
            });
            signal?.addEventListener('abort', () => { try { off?.(); } catch (e) {} }, { once: true });
        },

        _draftInit(signal) {
            this._staleGuard(signal);
            document.addEventListener('input', (e) => {
                if (this._draftQuiet || e.target?.id !== ID_TA) return;
                this._draftSave(this._draftRoom(), e.target.value);
            }, { capture: true, signal });
            this.$watch('$wire.composer.body', (body) => this._draftGuard(body));
            this.$nextTick(() => this._draftRestore());
        },

        _draftSent(detail) {
            const pending = this._pendingSend;
            if (!pending || detail?.rev == null || detail.rev !== pending.rev) return;

            pending.confirmed = true;
            if (drafts.get(pending.room)?.rev !== pending.rev) return;

            drafts.delete(pending.room);
            cleared.add(pending.room);
            if (this._loadState(draftKey(pending.room))?.rev === pending.rev) this._clearState(draftKey(pending.room));
        },

        _undelivered(connection = false) {
            this.toast(connection ? CONNECTION_MSG : UNDELIVERED_MSG, 'error');
        },

        async _awaitRow(id) {
            let timer;
            const limit = new Promise((resolve) => { timer = setTimeout(resolve, ROW_WAIT_MS); });
            const redraw = async () => {
                for (let i = 0; i < ROW_REFRESHES && !document.querySelector(rowSel(id)); i++) {
                    await this._isl().refreshActive().catch(() => {});
                    await this.$nextTick();
                }
            };
            try {
                await Promise.race([redraw(), limit]);
            } finally {
                clearTimeout(timer);
            }
            return !!document.querySelector(rowSel(id));
        },

        async _deliver(body, quiet = false) {
            const room = this._draftRoom();
            const retry = room != null ? this._lastFailed?.[room] ?? null : null;
            const rev = (room != null && drafts.get(room)?.rev) || retry || newRev();
            const n = ++sends;
            this.cancelPoll();
            const pending = this._pendingSend = { room, rev, n, confirmed: false };
            const el = byId(ID_TA);
            if (el && !quiet) el.readOnly = true;
            let timer;

            try {
                let call;
                try {
                    call = quiet ? this._isl().send(body, room, rev, true) : this._isl().send(body, room, rev);
                } catch (e) {
                    pending.failed = true;
                    throw e;
                }
                const settled = Promise.resolve(call).catch(() => TIMED_OUT);
                const limit = new Promise((resolve) => {
                    timer = setTimeout(() => {
                        resolve(TIMED_OUT);
                        try {
                            call?._livewireAction?.cancel?.();
                        } catch {
                        }
                    }, SEND_WATCHDOG_MS);
                });
                let id = await Promise.race([settled, limit]);
                const lost = id === TIMED_OUT;
                if (lost) id = null;
                if (Number.isInteger(id)) {
                    this._draftSent({ id, rev });
                    if (this._lastFailed) delete this._lastFailed[room];
                    if (!quiet && !(await this._awaitRow(id))) this.toast(NOT_SHOWN_MSG, 'info');
                }
                if (!pending.confirmed) {
                    pending.failed = true;
                    if (room != null) this._lastFailed = { ...this._lastFailed, [room]: rev };
                    this._undelivered(lost);
                    this._draftRepair(room);
                }
                return id;
            } finally {
                clearTimeout(timer);
                if (this._pendingSend?.n === n) {
                    const box = byId(ID_TA);
                    if (box) box.readOnly = false;
                    if (el) el.readOnly = false;
                }
            }
        },

        pingTyping() {
            const now = Date.now();
            if (now - this._lastTypingPing < TYPING_PING_MS) return;
            this._lastTypingPing = now;
            this._sendTypingPing().catch(() => {});
        },

        _joinPollGroup(signal) {
            if (this._pollBc || typeof BroadcastChannel === 'undefined' || !('locks' in navigator)) return;
            this._pollBc = new BroadcastChannel(`chat-poll-${scope}`);
            this._pollBc.onmessage = ({ data }) => {
                if (data.key !== this._pollKey()) return;
                if (data.pulse) {
                    this._sharedPulse = data.pulse;
                    this._sharedPulseAt = Date.now();
                    return;
                }
                this._sharedDigest = data.digest;
                this._sharedAt = Date.now();
            };
            const follow = () => (document.hidden ? this._standDownPoll() : this._standUpPoll());
            document.addEventListener('visibilitychange', follow, { signal });
            signal.addEventListener('abort', () => this._leavePollGroup(), { once: true });
            follow();
        },

        _standUpPoll() {
            if (this._destroyed || this._pollLeader || this._pollRequesting) return;
            this._pollRequesting = true;
            navigator.locks.request(`chat-poll-${scope}`, () => new Promise((resolve) => {
                this._pollRequesting = false;
                if (this._destroyed || document.hidden) {
                    resolve();
                    return;
                }
                this._pollLeader = true;
                this._pollRelease = resolve;
            })).catch(() => {
                this._pollRequesting = false;
            });
        },

        _standDownPoll() {
            this._pollLeader = false;
            this._pollRelease?.();
            this._pollRelease = null;
        },

        _leavePollGroup() {
            this._standDownPoll();
            this._pollBc?.close();
            this._pollBc = null;
        },

        _pollKey() {
            let hash = 5381;
            for (const char of document.querySelector('meta[name="csrf-token"]')?.content ?? '') hash = ((hash << 5) + hash + char.charCodeAt(0)) | 0;
            return String(hash);
        },

        async _pollDigest(force = false) {
            const shared = !force && this._pollBc && !this._pollLeader && Date.now() - this._sharedAt < Math.max(this._pollIntervalMs, this._signalHealthy?.() ? SOCKET_IDLE_POLL_MS : 0) * SHARED_DIGEST_FACTOR;
            if (shared) return this._sharedDigest;
            const digest = await this.$wire.pollDigest();
            this._pollBc?.postMessage({ digest, key: this._pollKey() });
            return digest;
        },

        _badgeDue(pulse, force, appliedBv) {
            if (force || !pulse || pulse.bv == null || pulse.bv !== appliedBv) return true;
            return Date.now() - this._badgeAt >= BADGE_RECOUNT_MS;
        },

        _pulseActive() {
            return Date.now() >= this._pulseRetryAt && !document.hidden && !!this.$wire[roomProp] && !!document.querySelector(PULSE_SEL);
        },

        async _pollPulse(force = false) {
            const room = this.$wire[roomProp];
            const epoch = roomEpoch;
            const shared = !force && this._pollBc && !this._pollLeader && this._sharedPulse?.room === room && Date.now() - this._sharedPulseAt < PULSE_MS * SHARED_DIGEST_FACTOR;
            if (shared) return this._sharedPulse;
            const stale = () => this._destroyed || this._switching || epoch !== roomEpoch || room !== this.$wire[roomProp];

            try {
                const response = await fetch(`${PULSE_URL}?scope=${scope}&room=${room}`, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    redirect: 'manual',
                    signal: AbortSignal.timeout(PULSE_TIMEOUT_MS),
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await response.json();
                if (!response.ok || data?.ok !== true || data.room !== room || typeof data.sv !== 'string' || typeof data.rv !== 'string' || typeof data.ty !== 'string') throw new Error('pulse');
                if (stale()) return false;
                const pulse = { sv: data.sv, rv: data.rv, ty: data.ty, bv: typeof data.bv === 'string' ? data.bv : null, room };
                this._pollBc?.postMessage({ pulse, key: this._pollKey() });
                return pulse;
            } catch {
                if (stale()) return false;
                this._pulseRetryAt = Date.now() + PULSE_COOLDOWN_MS;
                return null;
            }
        },

        startPolling(signal) {
            if (signal) {
                navigator.serviceWorker?.addEventListener('message', ({ data }) => {
                    if (data?.type === 'chat-push' && data.scope === scope && !document.hidden && !this._navigating) this._wakeOnPush();
                }, { signal });
                this._joinPollGroup(signal);
                this._signalStart?.(signal)?.catch(() => {});
            }
            if (this._destroyed || this._navigating || this._timer !== null) return;
            if (!this._navWatch) {
                this._navWatch = true;
                const resume = () => {
                    if (this._destroyed) return;
                    this._navigating = false;
                    this._navWatch = false;
                    this.startPolling();
                };
                document.addEventListener('livewire:navigate', () => {
                    this._navigating = true;
                    this.stopPolling();
                }, { once: true });
                document.addEventListener('livewire:navigate-failed', resume, { once: true });
                document.addEventListener('livewire:navigate-aborted', resume, { once: true });
            }
            this._schedulePollTick();
        },

        stopPolling() {
            if (this._timer === null) return;
            clearTimeout(this._timer);
            this._timer = null;
        },

        resetPollInterval() {
            this._pollIntervalMs = POLL_BASE_MS;
        },

        async _pollTick(force = false) {
            const fullSidebar = force || ++ticks % POLL_FALLBACK_EVERY === 0;
            const hard = force && !this._hinted;
            this._hinted = false;
            const roomBefore = this.$wire[roomProp];
            const open = !!roomBefore && !document.hidden;
            const lastBefore = open ? this._readLastMessageMarker() : null;
            const typingBefore = open ? this._readTypingMarker() : null;
            let changed = false;
            let unreadRose = false;
            let pulse = null;

            try {
                pulse = open && this._pulseActive() && ++pulses % PULSE_FALLBACK_EVERY !== 0 ? await this._pollPulse(force) : null;
                if (pulse === false) return;
                if (pulse && !force && applied && this._pulseGap(pulse, applied)) this._signalMissed?.();

                if (!document.hidden && this._badgeDue(pulse, force, applied?.bv)) {
                    this._badgeAt = Date.now();
                    window.Livewire?.dispatch('messaging-poll');
                }

                let d;
                let sidebarDue;
                let threadDue = true;
                if (pulse) {
                    sidebarDue = hard || !applied || pulse.sv !== applied.sv;
                    threadDue = hard || !applied || pulse.room !== applied.room || pulse.rv !== applied.rv || pulse.ty !== applied.ty;
                } else {
                    applied = null;
                    d = await this._pollDigest(force);
                    sidebarDue = fullSidebar || d !== digest;
                }

                const side = sidebarDue ? this._sidebarRound() : null;
                if (side && !pulse) {
                    ({ changed, rose: unreadRose } = await side);
                    digest = d;
                }

                const refreshed = open && threadDue;
                const vp = this._msgViewportEl;
                const nearBefore = !!vp && vp.scrollHeight - vp.scrollTop - vp.clientHeight < NEAR_BOTTOM_PX;
                const topBefore = vp?.scrollTop ?? 0;
                if (pulse) {
                    const refresh = refreshed ? (this._pollCall = this._isl().refreshActive()) : null;
                    const [sideRes, threadRes] = await Promise.allSettled([side, refresh]);
                    if (sideRes.value) ({ changed, rose: unreadRose } = sideRes.value);
                    if (roomBefore !== this.$wire[roomProp]) return;
                    const keep = (k) => (applied?.room === pulse.room ? applied[k] : undefined);
                    const threadFailed = threadRes.status === 'rejected';
                    applied = {
                        room: pulse.room,
                        sv: sideRes.status === 'rejected' ? keep('sv') : pulse.sv,
                        rv: threadFailed ? keep('rv') : pulse.rv,
                        ty: threadFailed ? keep('ty') : pulse.ty,
                        bv: pulse.bv,
                    };
                } else if (open) {
                    await this._refreshThread();
                }

                if (refreshed) {
                    if (roomBefore !== this.$wire[roomProp]) return this._applyPollResult(true, OPEN_POLL_CEILING_MS);
                    const nearBottom = nearBefore && this._msgViewportEl === vp && vp.scrollTop >= topBefore - 4;
                    this.autoDirection(byId(ID_TA));
                    const lastAfter = this._readLastMessageMarker();
                    if (lastAfter !== lastBefore) this._dropFiles();
                    const threadChanged = lastAfter !== lastBefore && lastBefore !== null && lastAfter !== null && lastAfter !== this._selfMarker && this._markerAdvanced(lastAfter, lastBefore);
                    const incoming = threadChanged && !this._lastMessageIsMine();
                    if (threadChanged) {
                        if (nearBottom) this.$nextTick(() => this.scrollToBottom(true));
                        else this.newBelow += this._rowsNewerThan(lastBefore);
                    }
                    if (incoming && nearBottom && !document.hidden && this.$wire.focusAnchorId == null) this.$wire.markRead(this.$wire[roomProp])?.catch?.(() => {});
                    if (incoming) this._ringIncoming(this.$wire[roomProp], lastAfter);
                    else if (unreadRose && !threadChanged) this._ringIncoming(null);
                    changed ||= lastAfter !== lastBefore || this._readTypingMarker() !== typingBefore;
                } else if (open && unreadRose) this._ringIncoming(null);
            } catch {}

            if (!pulse) this._applyPollResult(changed, open ? OPEN_POLL_CEILING_MS : IDLE_POLL_CEILING_MS);
        },

        async _runPollTick(force = false) {
            if (this._navigating || this._switching) return;
            if (document.hidden && this.$store?.push && !this.$store.push.pollsHidden(scope)) {
                this.stopPolling();
                return;
            }
            if (this._pollInFlight) {
                if (force) this._repollQueued = true;
                return;
            }
            this._pollInFlight = true;
            try {
                await this._pollTick(force);
            } finally {
                this._pollInFlight = false;
                if (this._repollQueued) {
                    this._repollQueued = false;
                    if (!this._destroyed && !document.hidden) this._repollNow();
                }
            }
        },

        _wakeOnPush() {
            this._hinted = true;
            const wait = this._pulseActive() ? PULSE_COALESCE_MS + (scope === 'contact' ? 0 : Math.random() * PUSH_REPOLL_JITTER_MS) : scope === 'contact' ? 0 : Math.random() * PUSH_REPOLL_JITTER_MS;
            if (!wait) return this._repollNow();
            if (this._pushRepollTimer) return;
            this._pushRepollTimer = setTimeout(() => {
                this._pushRepollTimer = null;
                this._repollNow();
            }, wait);
        },

        _repollNow(tick = true) {
            this.resetPollInterval();
            if (this._destroyed || document.hidden) return;
            if (this._pollInFlight) {
                if (tick) this._repollQueued = true;
                return;
            }
            this.stopPolling();
            this.startPolling();
            if (tick) this._runPollTick(true).catch(() => {});
        },

        _syncSidebarAfterOwnAction(wire = this.$wire) {
            this._dropFiles();
            this._repollNow(false);
            wire.$island('sidebar').refreshUnread().catch(() => {});
        },

        initAutoResize(el) {
            if (!el || el._autoResizeInit) return;
            el._autoResizeInit = true;
            let programmatic = false;

            new ResizeObserver(() => {
                if (programmatic) {
                    programmatic = false;
                    return;
                }
                el.setAttribute(ATTR_MANUAL_RESIZE, '1');
            }).observe(el);

            el._setAutoHeight = (value) => {
                programmatic = true;
                el.style.height = value;
            };
        },

        autoGrow(el, maxPx) {
            if (!el || el._setAutoHeight === undefined) return;

            if (el._agRaf != null) cancelAnimationFrame(el._agRaf);

            el._agRaf = requestAnimationFrame(() => {
                el._agRaf = null;
                const manual = el.getAttribute(ATTR_MANUAL_RESIZE) === '1';

                if (manual) {
                    if (el.scrollHeight > el.clientHeight) el._setAutoHeight(el.scrollHeight + 'px');
                    return;
                }

                el._setAutoHeight('auto');
                el._setAutoHeight(Math.min(el.scrollHeight, maxPx) + 'px');
            });
        },

        refitComposer() {
            const el = byId(ID_TA);
            if (!el) return;
            if (el.value === '') this.resetAutoResize(el);
            this.autoGrow(el, 160);
        },

        fitEdit(el, top = false) {
            if (!el) return;
            const vp = byId(ID_VIEWPORT);
            const st = vp?.scrollTop;
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 320) + 'px';
            if (vp && vp.scrollTop !== st) this.programmaticScroll(() => { vp.scrollTop = st; });
            if (top) el.scrollTop = 0;
            requestAnimationFrame(() => this.programmaticScroll(() => el.parentElement?.scrollIntoView?.({ block: 'nearest' })));
        },

        openEdit(el, tries = 3) {
            requestAnimationFrame(() => {
                if (!el?.isConnected) return;
                if (!el.getClientRects().length) {
                    if (tries) this.openEdit(el, tries - 1);
                    return;
                }
                el.focus({ preventScroll: true });
                el.selectionStart = el.selectionEnd = el.value.length;
                this.fitEdit(el, true);
            });
        },

        autoDirection(el) {
            if (!el || typeof el.value !== 'string') return;
            const dir = DIR_RE.exec(el.value)?.[1] ? 'ltr' : 'rtl';
            if (el.dir !== dir) el.dir = dir;
        },

        resetAutoResize(el) {
            if (!el) return;

            el.removeAttribute(ATTR_MANUAL_RESIZE);
            if (el._setAutoHeight) el._setAutoHeight('');
            else el.style.height = '';

            if (el._agRaf) {
                cancelAnimationFrame(el._agRaf);
                el._agRaf = null;
            }
        },

        _applyPollResult(changed, ceilingMs) {
            this._pollIntervalMs = changed ? POLL_BASE_MS : Math.min(this._pollIntervalMs * 2, ceilingMs);
        },

        _schedulePollTick() {
            const pulse = this._pulseActive();
            const spread = document.hidden ? POLL_JITTER_HIDDEN : pulse ? PULSE_JITTER : POLL_JITTER;
            const base = document.hidden && this.$store?.push?.live ? SAFETY_POLL_MS : pulse ? (this._signalHealthy?.() ? PULSE_VERIFY_MS : PULSE_MS) : !document.hidden && this._signalHealthy?.() ? SOCKET_IDLE_POLL_MS : this._pollIntervalMs;
            const delay = base * (1 - spread / 2 + Math.random() * spread);
            clearTimeout(this._timer);
            this._timer = setTimeout(() => {
                this._runPollTick().finally(() => {
                    if (this._timer !== null) this._schedulePollTick();
                });
            }, delay);
        },

        toast(message, type = 'info') {
            if (!message) return;
            window.dispatchEvent(new CustomEvent(EVENT_TOAST, { detail: { message, type } }));
        },

        markProgrammaticScroll() {
            this._programmaticScroll = true;
            this._armScrollSettle();
        },

        _armScrollSettle() {
            clearTimeout(this._scrollSettleTimer);
            this._scrollSettleTimer = setTimeout(() => { this._programmaticScroll = false; }, SCROLL_SETTLE_MS);
        },

        programmaticScroll(fn) {
            this.markProgrammaticScroll();
            fn();
        },

        revealRoom() {
            requestAnimationFrame(() => {
                this.roomSwap(false);
                const se = document.scrollingElement;
                if (!se || !matchMedia('(min-width: 768px)').matches) return;
                const toEnd = () => {
                    if (se.scrollHeight - se.clientHeight - se.scrollTop > 2) se.scrollTo({ top: se.scrollHeight, behavior: 'smooth' });
                };
                setTimeout(toEnd, 120);
                setTimeout(toEnd, 650);
            });
        },

        scrollToUnread() {
            const vp = byId(ID_VIEWPORT);
            const mark = vp?.querySelector('[data-new-divider]');
            if (!mark) return this.scrollToBottom(false);
            const top = mark.getBoundingClientRect().top - vp.getBoundingClientRect().top + vp.scrollTop;
            this.programmaticScroll(() => vp.scrollTo({ top: Math.max(top - 56, 0), behavior: 'instant' }));
        },

        roomSwap(on) {
            clearTimeout(roomSwapTimer);
            document.documentElement.classList.toggle('room-swap', on);
            if (on) roomSwapTimer = setTimeout(() => this.roomSwap(false), 2500);
        },

        scrollToBottom(smooth = false) {
            this.programmaticScroll(() => byId(ID_VIEWPORT)?.scrollTo({ top: SCROLL_TO_BOTTOM_PX, behavior: smooth ? 'smooth' : 'instant' }));
        },

        _rowsNewerThan(marker) {
            const floor = idOf(marker);
            let n = 0;
            this._msgViewportEl?.querySelectorAll(MSG_ROW_SEL).forEach(r => { if (idOf(r.dataset.rf) > floor) n++; });
            return n;
        },

        _conv(wire = this.$wire) {
            return [wire.activeChannelId, wire.activeUserId].find(Number.isInteger) ?? null;
        },

        cancelProbe() {
            try { this._probe?._livewireAction?.cancel?.(); } catch {}
            this._probe = null;
        },

        _afterSend() {
            return Promise.race([
                Promise.resolve(this._sendInflight).catch(() => {}),
                new Promise((resolve) => setTimeout(resolve, SEND_SETTLE_WAIT_MS)),
            ]);
        },

        _epochBump() {
            roomEpoch++;
        },

        _switchBegin(seq) {
            roomEpoch++;
            this._switching = seq;
            const box = byId(ID_TA);
            if (box) box.readOnly = true;
        },

        _switchCall(seq, call) {
            let timer;
            const limit = new Promise((_, reject) => {
                timer = setTimeout(() => {
                    reject(new Error('switch timeout'));
                    try {
                        const action = call?._livewireAction;
                        action?.cancel?.();
                        if (action) action._fire = null;
                    } catch {}
                    if (this._switching !== seq) return;
                    this.roomSwap(false);
                    this.toast('گفتگو باز نشد. اتصال اینترنت را بررسی و دوباره تلاش کنید.', 'error');
                    this._repollNow(false);
                }, SWITCH_WATCHDOG_MS);
            });
            return Promise.race([call, limit]).finally(() => clearTimeout(timer));
        },

        watchUpload(active) {
            clearTimeout(uploadStallTimer);
            if (!active) return;
            uploadStallTimer = setTimeout(() => {
                if (!this.uploading) return;
                for (let i = this.uploading; i > 0; i--) this.$wire.cancelUpload('composer.attachments');
                this.uploading = 0;
                this.toast('بارگذاری متوقف شد. دوباره تلاش کنید.', 'warning');
            }, UPLOAD_STALL_MS);
        },

        _switchEnd(seq) {
            if (this._switching !== seq) return;
            this._switching = null;
            const box = byId(ID_TA);
            if (box) box.readOnly = false;
        },

        cancelPoll() {
            try { this._pollCall?._livewireAction?.cancel?.(); } catch {}
            this._pollCall = null;
            this.cancelProbe();
        },

        async _refreshThread() {
            const wire = this.$wire;
            if (typeof wire.messagesStamp !== 'function') return this._isl().refreshActive();

            const shown = () => document.querySelector('[data-room]')?.dataset.room ?? null;
            const conv = this._conv();
            const room = shown();
            const probe = this._probe = wire.messagesStamp();
            const stamp = await probe;
            if (conv !== this._conv() || room !== shown()) return;
            if (stamp !== null && stamp === wire.pollStamp) return;

            return this._pollCall = this._isl().refreshActive();
        },

        _rowOffset(vp, rf) {
            const row = rf && vp.querySelector(`[data-rf="${rf}"]`);

            return row && row.style.display !== 'none' ? row.getBoundingClientRect().top - vp.getBoundingClientRect().top : null;
        },

        _settlePin(vp, pin) {
            const ac = new AbortController();
            const stop = () => ac.abort();
            const end = Date.now() + SETTLE_PIN_MS;

            for (const type of SETTLE_STOP_EVENTS) {
                vp.addEventListener(type, stop, { once: true, passive: true, signal: ac.signal });
            }

            const tick = () => {
                if (ac.signal.aborted) return;
                if (!vp.isConnected || !pin() || Date.now() > end) return stop();
                requestAnimationFrame(tick);
            };

            requestAnimationFrame(tick);
        },

        initSwipeReply() {
            this._swipeAc?.abort();
            this._swipeAc = new AbortController();
            const { signal } = this._swipeAc;
            const sw = { on: false, engaged: false, row: null, bubble: null, id: null, pid: null, x0: 0, y0: 0, dx: 0 };

            const reset = () => {
                if (!sw.on) return;
                const bubble = sw.bubble;
                if (bubble) {
                    bubble.style.transition = 'transform 150ms';
                    bubble.style.transform = '';
                    setTimeout(() => { if (bubble.style.transition) bubble.style.transition = ''; }, 200);
                }
                sw.on = false; sw.engaged = false; sw.row = null; sw.bubble = null; sw.id = null; sw.dx = 0;
            };

            document.addEventListener('pointerdown', (e) => {
                if (sw.on || e.pointerType !== 'touch') return;
                if (e.target.closest?.('a,button,[role=button],label,input,textarea,select,[contenteditable]')) return;
                const row = e.target.closest?.(MSG_ROW_SEL);
                if (!row || !row.closest(`#${ID_VIEWPORT}`)) return;
                const bubble = row.querySelector('.msg-bubble');
                if (!bubble || !row.querySelector('button[data-body]')) return;
                sw.on = true; sw.row = row; sw.bubble = bubble; sw.id = idOf(row.dataset.rf); sw.pid = e.pointerId;
                sw.x0 = e.clientX; sw.y0 = e.clientY; sw.dx = 0;
            }, { passive: true, signal });

            document.addEventListener('pointermove', (e) => {
                if (!sw.on || e.pointerId !== sw.pid) return;
                const dx = e.clientX - sw.x0;
                const dy = e.clientY - sw.y0;
                if (!sw.engaged && (Math.abs(dx) < SWIPE_ACTIVATE_PX || Math.abs(dx) <= Math.abs(dy))) return;
                sw.engaged = true;
                sw.dx = Math.max(-SWIPE_MAX_PX, Math.min(SWIPE_MAX_PX, dx));
                sw.bubble.style.transition = '';
                sw.bubble.style.transform = `translateX(${sw.dx}px)`;
            }, { passive: true, signal });

            document.addEventListener('pointerup', (e) => {
                if (!sw.on || e.pointerId !== sw.pid) return;
                const { row, id, dx, engaged } = sw;
                const commit = engaged && Math.abs(dx) >= SWIPE_COMMIT_PX;
                reset();
                if (!commit) return;
                const btn = row.querySelector('button[data-body]');
                if (!btn) return;
                this.startReply(id, btn.dataset.sender, btn.dataset.body);
            }, { signal });

            document.addEventListener('pointercancel', (e) => { if (e.pointerId === sw.pid) reset(); }, { signal });
        },

        async loadOlderKeepingPlace(load) {
            const vp = byId(ID_VIEWPORT);
            if (!vp || this._loadingOlder) return;

            this._loadingOlder = true;
            const rf = [...vp.querySelectorAll(MSG_ROW_SEL)].find((n) => n.style.display !== 'none')?.dataset.rf ?? null;
            const before = this._rowOffset(vp, rf);
            const beforeHeight = vp.scrollHeight;
            const startTop = vp.scrollTop;
            const conv = this._conv();
            const peek = startTop < 8 ? LOAD_OLDER_PEEK_PX : 0;

            clearTimeout(noEnterTimer);
            noEnterLoads++;
            document.documentElement.classList.add('no-enter');
            try {
                await load();
                if (conv !== this._conv()) return;

                const now = this._rowOffset(vp, rf);

                if (before === null || now === null || vp.scrollTop !== startTop) {
                    const added = vp.scrollHeight - beforeHeight;
                    if (added > 0) this.programmaticScroll(() => { vp.scrollTop += Math.max(added - (vp.scrollTop === startTop ? peek : 0), 0); });
                    return;
                }

                const target = before + Math.min(peek, Math.max(now - before, 0));
                const pin = () => {
                    const current = this._rowOffset(vp, rf);
                    if (current === null) return false;
                    const delta = current - target;
                    if (Math.abs(delta) > 1) this.programmaticScroll(() => { vp.scrollTop += delta; });
                    return true;
                };

                pin();
                this._settlePin(vp, pin);
            } catch {
            } finally {
                this._loadingOlder = false;
                if (--noEnterLoads <= 0) {
                    noEnterLoads = 0;
                    clearTimeout(noEnterTimer);
                    noEnterTimer = setTimeout(() => document.documentElement.classList.remove('no-enter'), 600);
                }
            }
        },

        async loadNewer(load) {
            if (this._loadingNewer) return;

            this._loadingNewer = true;
            try {
                await load();
                await this.$nextTick();
                this._selfMarker = this._readLastMessageMarker();
            } catch {
            } finally {
                this._loadingNewer = false;
            }
        },

        backToLatest() {
            if (this.$wire.focusAnchorId == null) return this.scrollToBottom(true);
            const room = this._conv();
            this.$wire.$island('messages').clearFocus()
                .then(() => this.$nextTick(() => {
                    if (room !== this._conv()) return;
                    this.scrollToBottom();
                    if (!document.hidden) this.$wire.markRead(room)?.catch?.(() => {});
                }))
                .catch(() => {});
        },

        isEmojiOnly(text) {
            if (typeof text !== 'string' || text === '') return false;

            let result = emojiCache.get(text);
            if (result === undefined) {
                result = computeEmojiOnly(text);
                if (emojiCache.size >= EMOJI_CACHE_MAX) emojiCache.clear();
                emojiCache.set(text, result);
            }
            return result;
        },

        toggleHighlight() {
            this.isHighlighted = !this.isHighlighted;
            this.backgroundPattern = this.backgroundPattern === 'on' ? 'off' : 'on';
            queueMicrotask(() => this._persistChatFields({ isHighlighted: this.isHighlighted, backgroundPattern: this.backgroundPattern }));
        },

        setPatternType(id) {
            this.backgroundPatternType = id;
            queueMicrotask(() => this._persistChatFields({ backgroundPatternType: id }));
        },

        fontStep(id) {
            return this.fontSteps[FONT_ALL_KEY] || 0;
        },

        fontAtMin(id) {
            return this.fontStep(id) <= -1;
        },

        fontAtMax(id) {
            return this.fontStep(id) >= FONT_SIZES.length - 2;
        },

        fontFamilyValue() {
            return this.messageFont === 'default' ? '' : '"' + this.messageFont + '",Yekan,IranYekan,sans-serif';
        },

        fontFamilyStyle() {
            const family = this.fontFamilyValue();
            return family ? 'font-family:' + family : '';
        },

        fontStyle(id) {
            const size = FONT_SIZES[this.fontStep(id) + 1];
            return [size ? 'font-size:' + size + 'rem' : '', this.fontFamilyStyle()].filter(Boolean).join(';');
        },

        setMessageFont(key) {
            this.messageFont = typeof key === 'string' && FONT_KEY_RE.test(key) ? key : 'default';
            queueMicrotask(() => this._persistChatFields({ messageFont: this.messageFont }));
        },

        bumpFont(id, delta) {
            const next = Math.max(-1, Math.min(FONT_SIZES.length - 2, this.fontStep(id) + delta));
            const copy = {};
            if (next !== 0) copy[FONT_ALL_KEY] = next;

            this.fontSteps = copy;
            this._persistChatFields({ fontSteps: copy });
            window.dispatchEvent(new CustomEvent(EVENT_TEXT_SIZE, { detail: { scope, steps: copy } }));
        },

        mineAtMin() {
            return this.mineOpacity <= MINE_STEPS[0];
        },

        mineAtMax() {
            return this.mineOpacity >= MINE_STEPS[MINE_STEPS.length - 1];
        },

        stepMine(delta) {
            const next = MINE_STEPS[MINE_STEPS.indexOf(this.mineOpacity) + delta];
            if (!next) return;

            this.mineOpacity = next;
            applyMine(next);
            try {
                const stored = JSON.parse(localStorage.getItem(settingsKey)) || {};
                localStorage.setItem(settingsKey, JSON.stringify({ ...stored, mineOpacity: next }));
            } catch {}
        },

        _persistChatFields(fields) {
            try {
                let stored = {};
                try { stored = JSON.parse(localStorage.getItem(settingsKey)) || {}; } catch {}
                localStorage.setItem(settingsKey, JSON.stringify({ ...stored, ...fields }));
            } catch {}
        },

        _persistChatSettings() {
            this._persistChatFields({ headerDeclutter: this.headerDeclutter && !this._menuForced });
        },

        _loadChatSettings(signal) {
            applyMine(this.mineOpacity);
            if (signal) watchChatTextSize(scope, (step) => {
                if (step !== this.fontStep()) this.fontSteps = step === 0 ? {} : { all: step };
            }, signal);
            try {
                const saved = localStorage.getItem(settingsKey);
                if (!saved) return;
                const d = JSON.parse(saved);
                this.isHighlighted = d.isHighlighted ?? false;
                this.backgroundPattern = d.backgroundPattern ?? 'off';
                this.backgroundPatternType = d.backgroundPatternType ?? 'mesh';
                this.headerDeclutter = d.headerDeclutter ?? false;

                const step = readChatTextStep(d.fontSteps);
                this.fontSteps = step === 0 ? {} : { all: step };
                this.messageFont = typeof d.messageFont === 'string' && FONT_KEY_RE.test(d.messageFont) ? d.messageFont : 'default';
                this.mineOpacity = MINE_STEPS.includes(d.mineOpacity) ? d.mineOpacity : 100;
                applyMine(this.mineOpacity);
            } catch {}
        },

        openMessageSearch() {
            const next = this.searchMessages = !this.searchMessages;
            if (!next) return;

            this.headerDeclutter = false;
            this.typeFilterOpen = false;
            this.bookmarksOpen = false;
            this.daysOpen = false;
            this.$nextTick(() => byId(ID_SEARCH_INPUT)?.focus());
        },

        toggleFilterPanel() {
            const next = this.typeFilterOpen = !this.typeFilterOpen;
            if (next) {
                this.headerDeclutter = false;
                this.searchMessages = false;
                this.bookmarksOpen = false;
                this.daysOpen = false;
            }
        },

        toggleBookmarks() {
            const next = this.bookmarksOpen = !this.bookmarksOpen;
            if (!next) return;

            this.headerDeclutter = false;
            this.searchMessages = false;
            this.typeFilterOpen = false;
            this.daysOpen = false;
            const found = [];
            const missing = [];
            for (const id of this.$store.pinned.getPinned(BOOKMARKS)) {
                const btn = document.querySelector(`[data-rf$="message-${id}"] button[data-sender]`);
                if (btn) found.push({ id, body: btn.dataset.body, sender_name: btn.dataset.sender, time: '' });
                else missing.push(id);
            }

            this.bookmarkList = found.sort(byNewest);
            if (!missing.length) return;

            const token = this._bookmarkToken = (this._bookmarkToken || 0) + 1;
            this.$wire?.$island('messages').bookmarks(missing)
                .then(list => {
                    if (token !== this._bookmarkToken || !this.bookmarksOpen || !Array.isArray(list)) return;
                    const live = (b) => this.$store.pinned.isPinned(b.id, BOOKMARKS);
                    this.bookmarkList = [...found, ...list].filter(live).sort(byNewest);
                })
                .catch(() => {});
        },

        focusBookmark(id) {
            if (!id) return;
            this.bookmarksOpen = false;
            this.scrollToMessage(id);
        },

        _dayRows(days) {
            const f = formats();
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const rows = [];
            let month = '';
            for (const { day, id } of days) {
                const d = new Date(`${day}T00:00:00`);
                const monthLabel = f.month.format(d);
                if (monthLabel !== month) rows.push({ header: true, day: `m-${monthLabel}`, label: month = monthLabel });
                const diff = Math.round((today - d) / 864e5);
                rows.push({
                    day, id,
                    label: diff === 0 ? 'امروز' : diff === 1 ? 'دیروز' : f.day.format(d),
                    weekday: diff > 1 ? f.weekday.format(d) : '',
                    today: diff === 0,
                });
            }
            return rows;
        },

        _setDays(days) {
            this.dayList = days;
            this.dayRows = this._dayRows(days);
        },

        toggleDays() {
            const next = this.daysOpen = !this.daysOpen;
            if (!next) return;

            this.headerDeclutter = false;
            this.searchMessages = false;
            this.typeFilterOpen = false;
            this.bookmarksOpen = false;
            this.daysLoading = false;

            const loaded = [];
            byId(ID_VIEWPORT)?.querySelectorAll(DAY_SEL).forEach(el => {
                let row = el.nextElementSibling;
                while (row && !MSG_ROW_RE.test(row.dataset.rf || '')) row = row.nextElementSibling;
                const id = parseInt(row?.dataset.rf.match(ID_TAIL_RE)[1], 10);
                if (id) loaded.push({ day: el.dataset.day, id });
            });

            const token = this._daysToken = (this._daysToken || 0) + 1;
            const merge = (server) => {
                const firstIds = new Map(server.map(d => [d.day, d.id]));
                for (const d of loaded) d.id = Math.min(d.id, firstIds.get(d.day) ?? d.id);
                const have = new Set(loaded.map(d => d.day));
                this._setDays([...loaded, ...server.filter(d => !have.has(d.day))].sort(byNewestDay));
            };
            this._setDays(loaded.sort(byNewestDay));
            if (!loaded.length || (!this.$wire.hasOlder && this.$wire.focusAnchorId == null)) return;

            const conv = this._conv();
            const cached = this._daysCache;
            if (cached && cached.conv === conv && Date.now() - cached.at < DAYS_CLIENT_TTL_MS) return merge(cached.list);

            this.daysLoading = true;
            this.$wire.$island('messages').days()
                .then(older => {
                    if (!Array.isArray(older)) return;
                    this._daysCache = { conv, at: Date.now(), list: older };
                    if (token === this._daysToken && this.daysOpen) merge(older);
                })
                .catch(() => {})
                .finally(() => { if (token === this._daysToken) this.daysLoading = false; });
        },

        async react(id, emoji) {
            const wire = this.$wire;
            await wire.$island('messages').toggleReaction(id, emoji).catch(() => {});

            const fresh = document.querySelector(`[data-reaction-chip="${id}"][data-emoji="${emoji}"]`);
            if (fresh && fresh.classList.contains('reaction-mine')) this._burstChip(fresh);
        },

        _burstChip(chip) {
            chip.classList.remove('burst-now');
            void chip.offsetWidth;
            chip.classList.add('burst-now');
            clearTimeout(chip._burstTimer);
            chip._burstTimer = setTimeout(() => chip.classList.remove('burst-now'), 1100);
        },

        resetRoomScoped() {
            this.filesOpen = false;
            this.filesList = [];
            this.filesLoading = false;
            this.filesError = false;
            this._filesToken = (this._filesToken || 0) + 1;
            this.bookmarkList = [];
            this._bookmarkToken = (this._bookmarkToken || 0) + 1;
            this.typeFilter = '';
            this.typeFilterOpen = false;
        },

        _editDirty() { return false; },

        holdDraft(id, el, wire = this.$wire) {
            const room = this._draftRoom();
            const text = el?.value ?? '';
            const textKept = room != null && drafts.get(room)?.body === text;
            const dirty = (text.trim() !== '' && !textKept) || (wire.composer?.attachments?.length ?? 0) > 0 || this._editDirty(wire);
            if (this.recording) {
                this.toast('ابتدا ضبط پیام صوتی را پایان دهید یا لغو کنید.', 'warning');
                return true;
            }
            if (this.uploading > 0) {
                this.toast('آپلود فایل در حال انجام است؛ تا پایان آن صبر کنید.', 'warning');
                return true;
            }
            if (!dirty) return false;
            if (this._leaveArm === id && Date.now() < this._leaveUntil) {
                this._leaveArm = null;
                return false;
            }
            this._leaveArm = id;
            this._leaveUntil = Date.now() + LEAVE_DRAFT_MS;
            this.toast('با خروج، پیوست‌ها و تغییرات ذخیره‌نشده از دست می‌روند. برای خروج، دوباره بزنید.', 'warning');
            return true;
        },

        jumpToDay(item) {
            if (!item?.id) return;
            this.daysOpen = false;
            this.scrollToMessage(item.id);
        },

        toggleFiles() {
            this.filesOpen = !this.filesOpen;
            if (!this.filesOpen) return;

            this.filesFilter = 'all';
            const conv = this._conv();
            const cached = this._filesCache;

            if (cached && cached.conv === conv && Date.now() - cached.at < DAYS_CLIENT_TTL_MS) {
                this.filesList = cached.list;
                this.filesLoading = false;
                return;
            }

            const token = this._filesToken = (this._filesToken || 0) + 1;
            const stale = !cached || cached.conv !== conv;

            this.filesList = stale ? [] : cached.list;
            this.filesLoading = stale;
            this.filesError = false;

            this.$wire?.$island('messages').files()
                .then(list => {
                    if (token !== this._filesToken || !Array.isArray(list)) return;
                    this.filesList = list;
                    this._filesCache = { conv, at: Date.now(), list };
                })
                .catch(() => { if (token === this._filesToken) this.filesError = true; })
                .finally(() => { if (token === this._filesToken) this.filesLoading = false; });
        },

        _dropFiles() {
            const loading = this.filesLoading;
            this._filesCache = null;
            this._filesToken = (this._filesToken || 0) + 1;
            this.filesLoading = false;
            if (loading && this.filesOpen) this.retryFiles();
        },

        retryFiles() {
            this.filesOpen = false;
            this.toggleFiles();
        },

        downloadingAttachments: false,
        async downloadMessageFiles(msgId, indices) {
            if (this.downloadingAttachments) return;
            const wire = this.$wire;
            const conv = this._conv(wire);
            this.downloadingAttachments = true;
            this.open = false;
            try {
                for (const index of indices) {
                    if (!wire.$el.isConnected || conv !== this._conv(wire)) break;
                    await wire.$island('messages').downloadAttachment(msgId, index);
                }
            } catch {
                this.toast('دانلود متوقف شد. فایل‌های باقی‌مانده را جداگانه دانلود کنید.', 'error');
            } finally {
                this.downloadingAttachments = false;
            }
        },

        downloadGalleryFile(msgId, index) {
            this.$wire.downloadAttachment(msgId, index)?.catch?.(() => {});
        },

        removeBookmark(id) {
            if (this.$store.pinned.isPinned(id, BOOKMARKS)) this.$store.pinned.togglePin(id, BOOKMARKS);
            this.bookmarkList = this.bookmarkList.filter(b => b.id !== id);
        },

        focusSearchResult(id) {
            if (!id) return;
            this.searchMessages = false;
            this.$wire?.$island('messages').focusMessage(id).catch(() => {});
        },

        insertEmoji(e) {
            if (typeof e !== 'string') return;

            const ta = byId(ID_TA);
            if (!ta || ta.readOnly) return;

            const s = ta.selectionStart;
            const val = ta.value;

            const next = val.substring(0, s) + e + val.substring(s);
            ta.value = next;
            this._draftSave(this._draftRoom(), next);
            this.$wire.set('composer.body', next, false);

            this.$nextTick(() => {
                ta.focus();
                ta.selectionStart = ta.selectionEnd = s + e.length;
            });
        },

        copyMessage(text) {
            if (typeof text !== 'string' || text === '') return;
            this.copyText(text, 'پیام کپی شد', 'info');
        },

        toggleTypeFilter(t) {
            const cur = this.typeFilter;
            this.typeFilter = cur.includes(t) ? cur.replace(t, '') : cur + t;
        },

        clearAllFilters() {
            this.typeFilter = '';
            if (this.activeSender != null) this.clearSenderFilter();
        },

        passesTypeFilter(types) {
            const filter = this.typeFilter;
            if (filter === '') return true;
            if (!types) return false;

            const len = types.length;
            let start = 0;

            while (start < len) {
                let end = types.indexOf(' ', start);
                if (end === -1) end = len;
                if (end > start && filter.includes(types.substring(start, end))) return true;
                start = end + 1;
            }
            return false;
        },

        syncChipScroll() {
            const el = byId(ID_CHIP_TRACK);
            if (!el) return;

            const max = el.scrollWidth - el.clientWidth;
            const pos = Math.abs(el.scrollLeft);
            const prev = max > 2 && pos > 2;
            const next = pos < max - 2;

            const state = this.chipScroll;
            if (state.prev !== prev) state.prev = prev;
            if (state.next !== next) state.next = next;
        },

        pageChips(dir) {
            const el = byId(ID_CHIP_TRACK);
            if (el) el.scrollBy({ left: dir * el.clientWidth * 0.8, behavior: 'smooth' });
        },

        useQuoteChip() {
            const q = this.quoteChip;
            if (q?.visible && q.id) this.startReply(q.id, q.sender, q.snippet);
        },

        cancelReply() {
            this.replyingTo = null;
            this.$wire?.cancelReply();
        },

        cancelDelete() {
            this.deletingId = null;
        },

        async deleteMessage() {
            const id = this.deletingId;
            if (!id) return;

            const wire = this.$wire;
            try {
                await wire.$island('messages').deleteMessage(id);
                this.deletingId = null;
                this.openActionsId = null;
                this._syncSidebarAfterOwnAction(wire);
            } catch {
                this.toast('خطا در حذف پیام.', 'error');
            }
        },

        _ghostMimic(el, viewport, icon, time) {
            icon.textContent = 'done';
            time.textContent = formats().clock.format(new Date());
            el._timer = setTimeout(() => { icon.textContent = 'schedule'; }, GHOST_SLOW_MS);

            const undo = el._undo = [];
            const prev = [...viewport.querySelectorAll(MSG_ROW_SEL)].filter((r) => r.style.display !== 'none').pop();
            const mine = !!prev?.classList.contains('justify-start');
            const bubble = el.querySelector('[dir="auto"]');
            bubble.classList.add('relative', 'msg-bubble', 'select-text');
            el.classList.add(mine ? 'mt-1' : 'mt-4');

            const avatar = mine ? prev.querySelector(AVATAR_SEL) : [...viewport.querySelectorAll(`[data-rf].justify-start ${AVATAR_SEL}`)].pop();
            if (avatar) {
                const copy = avatar.cloneNode(true);
                copy.removeAttribute('wire:key');
                el.firstElementChild.replaceWith(copy);
            }

            if (!mine) return;

            bubble.classList.add('rounded-tl-md');
            const foot = prev.querySelector('[wire\\:key*="msg-footer"]');
            if (foot) {
                foot.style.display = 'none';
                undo.push(() => { foot.style.display = ''; });
            }
            if (avatar) {
                avatar.style.visibility = 'hidden';
                undo.push(() => { avatar.style.visibility = ''; });
            }
            const old = prev.querySelector('.msg-bubble');
            if (old) {
                const was = old.className;
                old.classList.contains('rounded-tl-md') ? old.classList.replace('rounded-tl-md', 'rounded-l-md') : old.classList.add('rounded-bl-md');
                undo.push(() => { old.className = was; });
            }
        },

        _ghostShow(body, mimic = false) {
            const viewport = byId(ID_VIEWPORT);
            if (!viewport) return null;

            const el = document.createElement('div');
            el.className = 'flex items-end gap-2 justify-start' + (mimic ? '' : ' opacity-60');
            el.setAttribute('aria-hidden', 'true');
            el.setAttribute('data-ghost', '');
            el.innerHTML = GHOST_HTML;
            el.querySelector('[dir="auto"]').textContent = body;
            const icon = el.querySelector('.material-symbols-rounded');
            const time = el.querySelector('time');
            if (mimic) {
                this._ghostMimic(el, viewport, icon, time);
            } else {
                icon.classList.add('invisible');
                const started = Date.now();
                el._timer = setInterval(() => {
                    icon.classList.remove('invisible');
                    time.textContent = `${formats().seconds.format(Math.floor((Date.now() - started) / 1000))} ث`;
                }, GHOST_TICK_MS);
            }
            viewport.appendChild(el);
            this._ghost = el;
            this.scrollToBottom();
            return el;
        },

        _noEnterHold() {
            clearTimeout(noEnterTimer);
            document.documentElement.classList.add('no-enter');
        },

        _noEnterRelease() {
            clearTimeout(noEnterTimer);
            if (!noEnterLoads) noEnterTimer = setTimeout(() => document.documentElement.classList.remove('no-enter'), 600);
        },

        _ghostSettle(el) {
            clearTimeout(el._timer);
            el.removeAttribute('aria-hidden');
            el.querySelector('.material-symbols-rounded').textContent = 'done';
            clearTimeout(noEnterTimer);
            document.documentElement.classList.add('no-enter');
            const release = () => {
                clearTimeout(noEnterTimer);
                if (!noEnterLoads) noEnterTimer = setTimeout(() => document.documentElement.classList.remove('no-enter'), 600);
            };
            setTimeout(() => {
                Promise.resolve().then(() => this._isl().refreshActive()).catch(() => {}).finally(() => {
                    this._ghostHide(el, false);
                    release();
                });
            }, GHOST_SETTLE_MS);
        },

        _ghostHide(el = this._ghost, restore = true) {
            if (!el) return;
            clearTimeout(el._timer);
            if (restore) el._undo?.forEach((fn) => fn());
            el.remove();
            if (this._ghost === el) this._ghost = null;
        },

        destroy() {
            this.stopPolling();
            this.watchUpload(false);
            clearTimeout(this._scrollSettleTimer);
            if (this.undoTimeout !== null) clearTimeout(this.undoTimeout);
        }
    };
}
