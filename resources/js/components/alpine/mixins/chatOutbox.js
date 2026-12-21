const KEY_PREFIX = 'chat-outbox:';
const SEND_URL = '/chat/send';
const BOX_ID = 'msg-outbox';
const TPL_ID = 'msg-outbox-tpl';
const VIEWPORT_ID = 'msg-viewport';
const TEXTAREA_ID = 'msg-ta';
const TIMEOUT_MS = 12000;
const LEASE_MS = 15000;
const EXPIRE_MS = 120000;
const SENT_KEEP_MS = 180000;
const REFRESH_RETRY_MS = 3000;
const REFRESH_RETRIES = 4;
const MAX_TRIES = 6;
const MIN_ARM_MS = 250;
const SIDEBAR_COALESCE_MS = 400;
const STALL_MS = 4000;
const LOCK_RETRY_MS = 5000;
const METRICS_MAX = 200;
const BACKOFF_MS = [1000, 2000, 4000, 8000, 10000];
const ACTIVE_STATES = ['queued', 'unknown', 'sending'];
const SESSION_MSG = 'اعتبار ورود شما به پایان رسیده است. دوباره وارد شوید؛ پیام‌های ارسال‌نشده نگه داشته می‌شوند.';
const NETWORK_MSG = 'ارسال تأیید نشد؛ با «تلاش دوباره» بدون تکرار پیام ارسال می‌شود.';
const FAIL_MSG = 'ارسال نشد.';
const FEATURE_MSG = 'ارسال سریع موقتاً غیرفعال است؛ پیام نگه داشته شد.';
const STORAGE_MSG = 'حافظه مرورگر پر است؛ ارسال خودکار متوقف شد.';
const RADIUS = {
    alone: 'rounded-2xl',
    first: 'rounded-2xl rounded-bl-md',
    last: 'rounded-2xl rounded-tl-md',
    mid: 'rounded-2xl rounded-l-md',
};

const SCOPES = {
    contact: { room: 'activeUserId', row: 'message-' },
    channel: { room: 'activeChannelId', row: 'channel-message-' },
};

const clock = new Intl.DateTimeFormat('fa-IR', { hour: '2-digit', minute: '2-digit' });
const byId = (id) => document.getElementById(id);
const uid = () => document.documentElement.dataset.uid ?? '';
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    ?? document.querySelector('[data-csrf]')?.getAttribute('data-csrf')
    ?? '';
const newCid = () => globalThis.crypto?.randomUUID?.() ?? `${Date.now().toString(36)}${Math.random().toString(36).slice(2)}`;
const keyOf = (cid) => `${KEY_PREFIX}${uid()}:${cid}`;

const BODY_MAX = 8000;
const TIMER_MAX_MS = 3600000;
const RETAIN_MS = 7 * 24 * 3600 * 1000;
const STATES = ['queued', 'sending', 'unknown', 'paused', 'failed', 'sent'];
const CID_RE = /^[A-Za-z0-9-]{8,64}$/;
const ROOM_RE = /^[1-9]\d{0,14}$/;
const finished = new Set();
const rendered = new Set();
const seenSent = new Set();
let suspendedAt = null;

const parse = (raw) => {
    try {
        const v = JSON.parse(raw);
        const limit = Date.now() + 2 * 86400000;
        const num = (x) => x === undefined || (Number.isFinite(x) && x >= 0 && x < limit);
        const ok = v && typeof v.cid === 'string' && CID_RE.test(v.cid) && (v.scope === undefined || Object.hasOwn(SCOPES, v.scope)) && typeof v.room === 'string' && ROOM_RE.test(v.room)
            && typeof v.body === 'string' && v.body !== '' && v.body.length <= BODY_MAX
            && STATES.includes(v.state) && Number.isInteger(v.tries) && v.tries >= 0 && v.tries <= MAX_TRIES + 1
            && Number.isFinite(v.at) && v.at > 0 && v.at < limit
            && num(v.ts) && num(v.keep) && num(v.throttled) && num(v.next) && num(v.lease) && num(v.firstTry) && num(v.sentAt)
            && (v.reason === undefined || (typeof v.reason === 'string' && v.reason.length <= 300));
        return ok ? v : null;
    } catch {
        return null;
    }
};

const inScope = (item, scope) => (item.scope ?? 'contact') === scope;

const allFor = (scope) => {
    const out = [];
    const prefix = `${KEY_PREFIX}${uid()}:`;
    try {
        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            const item = key?.startsWith(prefix) ? parse(localStorage.getItem(key)) : null;
            if (item && key === keyOf(item.cid) && inScope(item, scope)) out.push(item);
        }
    } catch {
    }
    return out.sort((a, b) => (a.ts ?? a.at) - (b.ts ?? b.at));
};

const save = (item) => {
    try {
        localStorage.setItem(keyOf(item.cid), JSON.stringify(item));
        return true;
    } catch {
        return false;
    }
};

const stored = (cid) => {
    try {
        return localStorage.getItem(keyOf(cid)) !== null;
    } catch {
        return true;
    }
};

const drop = (cid) => {
    try {
        localStorage.removeItem(keyOf(cid));
    } catch {
    }
};

const heads = (list) => {
    const seen = new Set();
    return list.filter((item) => {
        if (seen.has(item.room) || finished.has(item.cid)) return false;
        if (item.state === 'paused') {
            seen.add(item.room);
            return false;
        }
        if (!ACTIVE_STATES.includes(item.state)) return false;
        seen.add(item.room);
        return true;
    });
};

const retryAfter = (res) => {
    const raw = res.headers.get('Retry-After') ?? '';
    const ms = /^\d+$/.test(raw) ? Number(raw) * 1000 : Date.parse(raw) - Date.now();
    return Math.min(300000, Math.max(1000, Number.isFinite(ms) ? ms : 5000));
};

const due = (item) => (item.state === 'sending' ? item.lease ?? 0 : item.next ?? 0);

export default function chatOutbox(scope) {
    let observer, armTimer, stallTimer, busy = false, refreshing = false, again = false, sidebarQueued = false, refreshFails = 0;
    const { room: roomProp, row: rowPrefix } = SCOPES[scope];
    const all = () => allFor(scope);

    return {
        _obNotified: false,

        _obLive() {
            return byId(TEXTAREA_ID)?.closest('[data-room]')?.dataset.live === '1';
        },

        _obInit(signal) {
            const wake = () => this._obWake();
            window.addEventListener('online', wake, { signal });
            window.addEventListener('pageshow', wake, { signal });
            window.addEventListener('storage', (e) => {
                if (e.key && !e.key.startsWith(`${KEY_PREFIX}${uid()}:`)) return;
                const changed = e.newValue ? parse(e.newValue) : null;
                if (changed?.state === 'sent') seenSent.add(changed.cid);
                this._obPaint();
                if (changed?.state === 'sent' && inScope(changed, scope) && e.key === keyOf(changed.cid) && changed.room === String(this.$wire[roomProp])) this._obRefresh();
                if (suspendedAt !== null && !all().some((item) => item.state === 'paused')) suspendedAt = null;
                this._obDrain();
                this._obArm();
            }, { signal });
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) wake();
            }, { signal });
            signal.addEventListener('abort', () => {
                observer?.disconnect();
                clearTimeout(armTimer);
                clearTimeout(stallTimer);
            }, { once: true });
            this._obBind();
            const stale = Date.now() - EXPIRE_MS;
            const held = new Set(all().filter((item) => item.state === 'paused').map((item) => item.room));
            for (const item of all()) {
                if (item.state === 'queued' && item.firstTry === undefined && item.at < stale && !held.has(item.room)) this._obFail(item, NETWORK_MSG);
            }
            wake();
        },

        _obBind() {
            observer?.disconnect();
            const viewport = byId(VIEWPORT_ID);
            if (!viewport) return;

            observer = new MutationObserver((list) => {
                const box = byId(BOX_ID);
                if (box && list.every((m) => box.contains(m.target))) return;
                this._obPaint();
            });
            observer.observe(viewport, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-ob-run', 'data-tail'] });
            this._obPaint();
        },

        _obWake() {
            suspendedAt = null;
            const open = String(this.$wire[roomProp] ?? '');
            if (all().some((item) => (item.state === 'sent' || (item.state === 'failed' && item.reason === NETWORK_MSG)) && item.room === open && !rendered.has(item.cid))) this._obRefresh();
            const list = all();
            const blocked = new Set(list.filter((i) => i.state === 'paused').map((i) => i.room));
            for (const item of list) {
                if (item.state === 'queued' && item.firstTry === undefined && blocked.has(item.room)) {
                    item.at = Date.now();
                    this._obCommit(item);
                }
                if (item.state !== 'paused' || (item.reason === 'off' && !this._obLive())) continue;
                item.state = 'queued';
                item.at = Date.now();
                delete item.reason;
                delete item.firstTry;
                item.next = 0;
                this._obCommit(item);
            }
            this._obPaint();
            this._obDrain();
        },

        _obTry() {
            if (!this._obLive() || this._switching || suspendedAt !== null) return false;

            const wire = this.$wire;
            if (wire.composer?.attachments?.length || this.replyingTo || wire.hasNewer) return false;

            const box = byId(TEXTAREA_ID);
            const body = box?.value?.trim() ?? '';
            const room = this._draftRoom();
            if (!body || room == null || !ROOM_RE.test(String(room))) return false;
            if (this._overLimit(body)) return true;

            const stamp = Date.now();
            const item = { cid: newCid(), scope, room: String(room), body, at: stamp, ts: stamp, state: 'queued', tries: 0, next: 0 };
            if (!save(item)) return false;

            this._noEnterHold();
            this._draftDrop(room);
            box.value = '';
            wire.set('composer.body', '', false);
            this.refitComposer();
            this._obPaint();
            this.scrollToBottom(false);
            this.$nextTick(() => byId(TEXTAREA_ID)?.focus());
            this.$store.sound?.playOutgoing(Number(room), scope);
            this._obDrain();
            return true;
        },

        _obNext() {
            if (suspendedAt !== null) return null;
            const now = Date.now();
            for (const item of heads(all())) {
                if (item.state === 'sending' && (item.lease ?? 0) > now) continue;
                if (now - (item.keep ?? item.ts ?? item.at) > RETAIN_MS) {
                    drop(item.cid);
                    this._obPaint();
                    this._noEnterRelease();
                    continue;
                }
                if (item.firstTry !== undefined && now - item.firstTry >= EXPIRE_MS + (item.throttled ?? 0)) {
                    this._obFail(item, NETWORK_MSG);
                    continue;
                }
                if (due(item) <= now) return item;
            }
            return null;
        },

        _obDrain() {
            if (busy || suspendedAt !== null) return;
            busy = true;

            const run = async () => {
                try {
                    for (let item = this._obNext(); item; item = this._obNext()) await this._obSend(item);
                } finally {
                    busy = false;
                    this._obArm();
                }
            };

            if (navigator.locks?.request) navigator.locks.request(`chat-outbox:${uid()}`, run).catch(() => {
                busy = false;
                clearTimeout(armTimer);
                armTimer = setTimeout(() => this._obDrain(), LOCK_RETRY_MS);
            });
            else run();
        },

        _obArm() {
            clearTimeout(armTimer);
            if (suspendedAt !== null) return;
            const waits = heads(all()).map((item) => Math.min(due(item), item.firstTry === undefined ? Infinity : item.firstTry + EXPIRE_MS + (item.throttled ?? 0)));
            if (!waits.length) return;
            armTimer = setTimeout(() => this._obDrain(), Math.min(TIMER_MAX_MS, Math.max(MIN_ARM_MS, Math.min(...waits) - Date.now())));
        },

        async _obSend(item) {
            if (item.tries >= MAX_TRIES) {
                this._obFail(item, NETWORK_MSG);
                return;
            }

            const token = csrf();
            item.state = 'sending';
            item.tries += 1;
            item.firstTry ??= Date.now();
            item.lease = Date.now() + LEASE_MS;
            if (!save(item)) {
                finished.add(item.cid);
                this.toast(STORAGE_MSG, 'error');
                this._noEnterRelease();
                return;
            }
            this._obPaint();

            const controller = new AbortController();
            const abortTimer = setTimeout(() => controller.abort(), TIMEOUT_MS);
            let res = null;
            let data = null;

            try {
                res = await fetch(SEND_URL, {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    redirect: 'manual',
                    signal: controller.signal,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ _token: token, uid: uid(), scope, room: Number(item.room), body: item.body, cid: item.cid }),
                });
                if ((res.headers.get('content-type') ?? '').includes('application/json')) data = await res.json().catch(() => null);
            } catch {
                res = null;
            } finally {
                clearTimeout(abortTimer);
            }

            this._obSettle(item, res, data);
        },

        _obSettle(item, res, data) {
            const status = res?.status ?? 0;
            const now = Date.now();
            this._obMetric({ cid: item.cid.slice(0, 8), answer: now - item.at, status, tries: item.tries, dup: data?.dup === true });

            const authStop = res?.type === 'opaqueredirect' || status === 401 || status === 419 || (status === 409 && data?.reason === 'identity') || (status === 404 && data?.reason === 'off');
            if (!stored(item.cid)) {
                this._noEnterRelease();
                return;
            }

            const acked = res?.ok && data?.ok === true && data.cid === item.cid && Number.isSafeInteger(data.id) && data.id > 0;

            if (!acked && all().find((i) => i.cid === item.cid)?.state === 'sent') {
                this._noEnterRelease();
                return;
            }

            if (acked) {
                seenSent.add(item.cid);
                item.state = 'sent';
                item.sentAt = now;
                item.id = data.id;
                item.next = 0;
                if (!save(item)) {
                    finished.add(item.cid);
                    drop(item.cid);
                }
                this._obPaint();
                this._obNotified = false;
                this._obAfterSent(item);
                return;
            }

            if (data?.ok === false && [403, 404, 422].includes(status) && !(status === 404 && data.reason === 'off')) {
                this._obFail(item, typeof data.message === 'string' ? data.message.slice(0, 300) : FAIL_MSG);
                return;
            }

            if (authStop) {
                suspendedAt ??= now;
                item.state = 'paused';
                item.tries = Math.max(0, item.tries - 1);
                item.reason = data?.reason === 'off' ? 'off' : undefined;
                if (item.tries === 0) delete item.firstTry;
                this._obCommit(item);
                this._obPaint();
                this._noEnterRelease();
                if (!this._obNotified) {
                    this._obNotified = true;
                    this.toast(item.reason === 'off' ? FEATURE_MSG : SESSION_MSG, 'error');
                }
                return;
            }

            if (status === 429) {
                item.state = 'unknown';
                item.tries = Math.max(0, item.tries - 1);
                const wait = retryAfter(res);
                item.next = now + wait;
                item.throttled = (item.throttled ?? 0) + wait;
                this._obCommit(item);
                this._obPaint();
                return;
            }

            if (item.tries >= MAX_TRIES) {
                this._obFail(item, NETWORK_MSG);
                return;
            }

            item.state = 'unknown';
            item.next = now + BACKOFF_MS[Math.min(item.tries - 1, BACKOFF_MS.length - 1)] * (0.8 + Math.random() * 0.4);
            this._obCommit(item);
            this._obPaint();
        },

        _obCommit(item) {
            if (save(item)) {
                finished.delete(item.cid);
                return true;
            }
            finished.add(item.cid);
            this.toast(STORAGE_MSG, 'error');
            this._noEnterRelease();
            return false;
        },

        _obFail(item, message) {
            item.state = 'failed';
            item.reason = message || FAIL_MSG;
            this._obCommit(item);
            this._obPaint();
            this._noEnterRelease();
            this.toast(item.reason, 'error');
            if (message === NETWORK_MSG && item.room === String(this.$wire[roomProp])) this._obRefresh();
        },

        _obAfterSent(item) {
            if (item.room !== String(this.$wire[roomProp])) {
                this._obPaint();
                this._obSidebar();
                this._noEnterRelease();
                return;
            }
            this._obRefresh();
        },

        _obSidebar() {
            if (sidebarQueued) return;
            sidebarQueued = true;
            setTimeout(() => {
                sidebarQueued = false;
                this._syncSidebarAfterOwnAction();
            }, SIDEBAR_COALESCE_MS);
        },

        async _obRefresh(scheduled = false) {
            if (this._destroyed) return;
            if (!scheduled) refreshFails = 0;
            if (refreshing) {
                again = true;
                return;
            }
            refreshing = true;
            const room = this.$wire[roomProp];
            let fresh = true;
            try {
                do {
                    again = false;
                    fresh = await this._isl().refreshActive().then(() => true, () => false);
                    await this.$nextTick();
                    this._obPaint();
                } while (again);
                this._obSidebar();
                const vp = byId(VIEWPORT_ID);
                const nearBottom = !!vp && vp.scrollHeight - vp.scrollTop - vp.clientHeight < 120;
                if (fresh && nearBottom && !document.hidden && room && room === this.$wire[roomProp] && this.$wire.focusAnchorId == null) this.$wire.markRead(Number(room))?.catch?.(() => {});
                if (fresh) refreshFails = 0;
                else if (++refreshFails <= REFRESH_RETRIES) setTimeout(() => this._obRefresh(true), REFRESH_RETRY_MS * refreshFails);
            } finally {
                refreshing = false;
                this._noEnterRelease();
            }
        },

        _obRetry(cid) {
            const item = all().find((i) => i.cid === cid);
            if (!item || !['failed', 'paused'].includes(item.state)) return;
            if (item.reason === 'off' && !this._obLive()) return;
            finished.delete(cid);
            suspendedAt = null;
            item.state = 'queued';
            item.at = Date.now();
            item.keep = item.at;
            item.tries = 0;
            item.next = 0;
            delete item.firstTry;
            delete item.reason;
            this._obCommit(item);
            this._obPaint();
            this._obDrain();
        },

        _obDelete(cid) {
            const item = all().find((i) => i.cid === cid);
            if (!item || !['failed', 'paused'].includes(item.state)) return;
            drop(cid);
            if (item.room === String(this._draftRoom() ?? '') && !byId(TEXTAREA_ID)?.value) {
                this._draftWrite(item.body);
                this._draftSave(item.room, item.body);
            }
            if (!all().some((i) => i.state === 'paused')) suspendedAt = null;
            this._obPaint();
            this._obDrain();
        },

        _obMetric(entry) {
            const list = globalThis.__chatMetrics ??= [];
            list.push({ t: Date.now(), ...entry });
            if (list.length > METRICS_MAX) list.shift();
        },

        _obPaint() {
            const box = byId(BOX_ID);
            const viewport = byId(VIEWPORT_ID);
            const tpl = byId(TPL_ID);
            if (this._destroyed || !box || !viewport || !tpl) return;

            const room = String(this.$wire[roomProp] ?? '');
            const now = Date.now();
            const live = [];
            let promoted = false;

            for (const item of all()) {
                if ((item.state !== 'sending' && now - (item.keep ?? item.ts ?? item.at) > RETAIN_MS) || (item.state === 'sent' && now - (item.sentAt ?? item.at) > SENT_KEEP_MS)) {
                    drop(item.cid);
                    continue;
                }
                if (item.room !== room) continue;
                if (rendered.has(item.cid)) continue;
                if (viewport.querySelector(`[data-cid="${item.cid}"][data-mine]`)) {
                    this._obMetric({ cid: item.cid.slice(0, 8), row: now - item.at });
                    rendered.add(item.cid);
                    if (item.state !== 'sent') {
                        item.state = 'sent';
                        item.sentAt = now;
                        this._obCommit(item);
                        this._noEnterRelease();
                        promoted = true;
                    }
                    continue;
                }
                if (item.state === 'sent' && !seenSent.has(item.cid)) continue;
                live.push(item);
            }

            if (suspendedAt !== null && !all().some((i) => i.state === 'paused')) suspendedAt = null;
            if (promoted) this._obDrain();

            const tail = viewport.querySelector('[data-tail="mine"]');
            const days = viewport.querySelectorAll('[data-day]');
            const lastDay = days.length ? days[days.length - 1].dataset.day : null;
            const hidden = this.$wire.hasNewer || !live.length;
            const needSep = !hidden && lastDay !== tpl.dataset.today;
            const run = !hidden && !!tail && !needSep;

            viewport.querySelectorAll('[data-ob-run]').forEach((node) => {
                if (node !== tail || !run) delete node.dataset.obRun;
            });
            if (run && tail.dataset.obRun !== '1') tail.dataset.obRun = '1';

            if (hidden) {
                if (box.childElementCount) box.replaceChildren();
                box.dataset.sig = '';
                return;
            }

            const stalled = (item) => item.state !== 'sent' && now - (item.ts ?? item.at) > STALL_MS;
            clearTimeout(stallTimer);
            const fresh = live.filter((i) => ACTIVE_STATES.includes(i.state) && !stalled(i));
            const sentLeft = live.filter((i) => i.state === 'sent').map((i) => (i.sentAt ?? i.at) + SENT_KEEP_MS + 100);
            const wakes = [...fresh.map((i) => Math.min(i.ts ?? i.at, now) + STALL_MS + 100), ...sentLeft];
            if (wakes.length) stallTimer = setTimeout(() => this._obPaint(), Math.min(TIMER_MAX_MS, Math.max(MIN_ARM_MS, Math.min(...wakes) - now)));
            const sig = `${live.map((i) => `${i.cid}:${i.state}:${stalled(i) ? 1 : 0}:${i.reason ?? ''}`).join('|')}#${needSep ? 1 : 0}${run ? 1 : 0}`;
            if (box.dataset.sig === sig && box.childElementCount) return;

            const avatar = [...viewport.querySelectorAll(`[data-rf^="${rowPrefix}"][class*="justify-start"] [wire\\:key$="-msg-avatar"]`)].pop();
            const frag = document.createDocumentFragment();
            if (needSep) frag.append(tpl.content.querySelector('[data-ob-sep]').cloneNode(true));

            live.forEach((item, index) => {
                const last = index === live.length - 1;
                const first = index === 0 && !run;
                const failed = item.state === 'failed' || item.state === 'paused';
                const row = tpl.content.querySelector('[data-ob]').cloneNode(true);

                row.dataset.ob = item.cid;
                row.dataset.obState = item.state;
                row.classList.add(first ? 'mt-4' : 'mt-1');
                if (!failed) row.setAttribute('aria-hidden', 'true');
                row.querySelector('[data-ob-bubble]').className += ` ${RADIUS[first ? (last ? 'alone' : 'first') : (last ? 'last' : 'mid')]}`;
                row.querySelector('[data-ob-text]').textContent = item.body;

                const avatarBox = row.querySelector('[data-ob-avatar]');
                const spacer = row.querySelector('[data-ob-spacer]');
                if (last) {
                    spacer.remove();
                    if (avatar) avatarBox.replaceChildren(...avatar.cloneNode(true).childNodes);
                } else {
                    avatarBox.remove();
                }

                const footer = row.querySelector('[data-ob-footer]');
                if (!last && !failed) {
                    footer.remove();
                } else {
                    footer.querySelector('[data-ob-time]').textContent = clock.format(item.ts ?? item.at);
                    const icon = footer.querySelector('[data-ob-icon]');
                    icon.textContent = failed ? 'error' : stalled(item) ? 'schedule' : 'done';
                    if (failed) {
                        icon.classList.add('text-[var(--md-sys-color-error)]');
                        const reason = footer.querySelector('[data-ob-reason]');
                        reason.textContent = item.state === 'paused' ? (item.reason === 'off' ? FEATURE_MSG : SESSION_MSG) : item.reason || FAIL_MSG;
                        reason.classList.remove('hidden');
                        const retry = footer.querySelector('[data-ob-retry]');
                        const del = footer.querySelector('[data-ob-del]');
                        retry.classList.remove('hidden');
                        del.classList.remove('hidden');
                        retry.onclick = () => this._obRetry(item.cid);
                        del.onclick = () => this._obDelete(item.cid);
                    }
                }

                frag.append(row);
            });

            box.replaceChildren(frag);
            box.dataset.sig = sig;
        },
    };
}
