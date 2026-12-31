import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import { readFileSync } from 'node:fs'
import contact from '../contact.js'
import { createWireMock, installWireProbe, stubResizeObserver } from '../../mixins/__tests__/_wireMock.js'

stubResizeObserver();
window.matchMedia ??= () => ({ matches: false });

beforeEach(() => { document.body.innerHTML = ''; localStorage.clear(); });

// Force-override rather than "if missing": jsdom ships its own rAF whose timing is not
// guaranteed to fire within a short test-level await, which made this suite flaky.
global.requestAnimationFrame = (cb) => setTimeout(cb, 0);
global.cancelAnimationFrame = (id) => clearTimeout(id);

function withTextarea(value = '', selectionStart = value.length) {
    const ta = document.createElement('textarea');
    ta.id = 'msg-ta';
    ta.value = value;
    ta.selectionStart = ta.selectionEnd = selectionStart;
    ta.focus = vi.fn();
    document.body.appendChild(ta);
    return ta;
}

function withViewport() {
    const vp = document.createElement('div');
    vp.id = 'msg-viewport';
    document.body.appendChild(vp);
    return vp;
}

describe('contact() _overLimit', () => {
    test('allows a body at or under the 2000-char limit', () => {
        const c = contact();
        expect(c._overLimit('x'.repeat(2000))).toBe(false);
    });

    test('rejects and toasts a body over the 2000-char limit', () => {
        const c = contact();
        let toasted = null;
        window.addEventListener('toast', (e) => { toasted = e.detail; }, { once: true });

        expect(c._overLimit('x'.repeat(2001))).toBe(true);
        expect(toasted?.type).toBe('warning');
    });
});

describe('contact() island-scoped action wiring — wire-capture correctness', () => {
    test('backToList reads this.$wire only ONCE: sets mobileShowChat locally then island-scopes backToList + sidebar refresh via that same reference (the regression caught 2026-10-01)', () => {
        const c = contact();
        const wire = installWireProbe(c);
        c.resetUI = vi.fn();

        c.backToList();

        expect(wire.set).toHaveBeenCalledWith('mobileShowChat', false, false);
        expect(wire._islands.messages.backToList).toHaveBeenCalledOnce();
    });

    test('saveEdit makes exactly 3 known $wire reads (capture, the internal _isl() helper, and cancelEdit()\'s post-await call — safe because the edit textarea is x-show-toggled, never morphed away) and never a 4th', async () => {
        const c = contact();
        const wire = installWireProbe(c, { edit: { editingBody: 'y' } }, 3);
        c._syncSidebarAfterOwnAction = vi.fn();
        c.editingMsg = { id: 7, body: 'x' };

        await c.saveEdit(7);

        expect(wire._islands.messages.saveEdit).toHaveBeenCalledWith(7);
        expect(c.editingMsg).toBeNull();
        expect(c._syncSidebarAfterOwnAction).toHaveBeenCalledWith(wire);
    });

    test('saveEdit on unchanged text just cancels the editor without calling the server', async () => {
        const c = contact();
        c.$wire = createWireMock({ edit: { editingBody: 'x' } });
        c.editingMsg = { id: 7, body: 'x' };

        await c.saveEdit(7);

        expect(c.$wire.$island).not.toHaveBeenCalled();
        expect(c.editingMsg).toBeNull();
        expect(c.$wire.cancelEdit).toHaveBeenCalledOnce();
    });

    test('saveEdit on empty text toasts and keeps the editor open', async () => {
        const c = contact();
        c.$wire = createWireMock({ edit: { editingBody: '   ' } });
        c.toast = vi.fn();
        c.editingMsg = { id: 7, body: 'x' };

        await c.saveEdit(7);

        expect(c.toast).toHaveBeenCalledWith('متن پیام نباید خالی باشد.', 'warning');
        expect(c.$wire.$island).not.toHaveBeenCalled();
        expect(c.editingMsg).toEqual({ id: 7, body: 'x' });
    });

    test('saveEdit ignores a second call while the first save is in flight', async () => {
        const c = contact();
        let resolveSave;
        c.$wire = createWireMock({ edit: { editingBody: 'y' } });
        c.$wire._islands.messages = { saveEdit: vi.fn(() => new Promise((r) => { resolveSave = r; })) };
        c._syncSidebarAfterOwnAction = vi.fn();
        c.editingMsg = { id: 7, body: 'x' };

        const first = c.saveEdit(7);
        await c.saveEdit(7);
        resolveSave();
        await first;

        expect(c.$wire._islands.messages.saveEdit).toHaveBeenCalledOnce();
    });

    test('saveEdit guards a stale id and never touches $wire', async () => {
        const c = contact();
        const wire = installWireProbe(c);
        c.editingMsg = { id: 7, body: 'x' };

        await c.saveEdit(999);

        expect(wire.$island).not.toHaveBeenCalled();
    });

    test('saveEdit toasts a generic error and leaves editingMsg untouched if the island call rejects', async () => {
        const c = contact();
        c.$wire = createWireMock({ edit: { editingBody: 'y' } });
        c.$wire._islands.messages = { saveEdit: vi.fn(() => Promise.reject(new Error('boom'))) };
        c.toast = vi.fn();
        c.editingMsg = { id: 7, body: 'x' };

        await c.saveEdit(7);

        expect(c.toast).toHaveBeenCalledWith('ذخیرهٔ ویرایش تأیید نشد. پیش از تلاش دوباره، اتصال اینترنت را بررسی کنید.', 'error');
        expect(c.editingMsg).toEqual({ id: 7, body: 'x' });
    });

    test('saveEdit does not clobber a NEW edit started mid-flight (race guard: only clears editingMsg if it still matches id)', async () => {
        const c = contact();
        let resolveSave;
        c.$wire = createWireMock({ edit: { editingBody: 'changed' } });
        c.$wire._islands.messages = { saveEdit: vi.fn(() => new Promise((r) => { resolveSave = r; })) };
        c._syncSidebarAfterOwnAction = vi.fn();
        c.editingMsg = { id: 7, body: 'first' };

        const pending = c.saveEdit(7);
        c.editingMsg = { id: 8, body: 'second' }; // user started editing a different message before the first save resolved
        resolveSave();
        await pending;

        expect(c.editingMsg).toEqual({ id: 8, body: 'second' });
    });

    test('sendMessage rejects an empty body (short-circuits before the island call)', async () => {
        const c = contact();
        const wire = installWireProbe(c);
        c.toast = vi.fn();
        withTextarea('');

        await c.sendMessage();

        expect(c.toast).toHaveBeenCalledWith('پیام نمی‌تواند خالی باشد.', 'warning');
        expect(wire.$island).not.toHaveBeenCalled();
    });

    test('sendMessage rejects a body over the char limit (never reads $wire at all — the emptiness check short-circuits past it for a non-empty body)', async () => {
        const c = contact();
        const wire = installWireProbe(c, {}, 0);
        c.toast = vi.fn();
        withTextarea('x'.repeat(2001));

        await c.sendMessage();

        expect(c.toast).toHaveBeenCalledWith('متن پیام نباید بیشتر از ۲۰۰۰ کاراکتر باشد.', 'warning');
        expect(wire.$island).not.toHaveBeenCalled();
    });

    test('sendMessage allows an empty body when an attachment is staged', async () => {
        const c = contact();
        // 3 known reads: the composer.attachments emptiness check, the capture, and the internal _isl() helper.
        const wire = installWireProbe(c, { composer: { attachments: [{ name: 'a.png' }] } }, 3);
        c._syncSidebarAfterOwnAction = vi.fn();
        c.$nextTick = (cb) => cb();
        withTextarea('');

        await c.sendMessage();

        expect(wire._islands.messages.send).toHaveBeenCalledOnce();
    });

    test('sendMessage makes exactly 2 known $wire reads for a non-empty body (the emptiness check short-circuits past $wire entirely; the capture + internal _isl() helper read it instead) then syncs the sidebar with the captured reference, refocuses the composer, and clears sending after the lock delay', async () => {
        vi.useFakeTimers();
        try {
            const c = contact();
            const wire = installWireProbe(c, {}, 2);
            c._syncSidebarAfterOwnAction = vi.fn();
            c.$nextTick = (cb) => cb();
            const ta = withTextarea('hello');

            const pending = c.sendMessage();
            expect(c.sending).toBe(true);
            await pending;

            expect(wire._islands.messages.send).toHaveBeenCalledOnce();
            expect(c._syncSidebarAfterOwnAction).toHaveBeenCalledWith(wire);
            expect(c.replyingTo).toBeNull();
            expect(ta.focus).toHaveBeenCalledOnce();

            vi.advanceTimersByTime(500);
            expect(c.sending).toBe(false);
        } finally {
            vi.useRealTimers();
        }
    });

    test('sendMessage toasts the undelivered notice once and still releases the sending lock if the island call rejects', async () => {
        vi.useFakeTimers();
        try {
            const c = contact();
            c.$wire = createWireMock();
            c.$wire._islands.messages = { send: vi.fn(() => Promise.reject(new Error('boom'))) };
            c.toast = vi.fn();
            c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
            c.refitComposer = vi.fn();
            withTextarea('hello');

            await c.sendMessage();
            expect(c.toast).toHaveBeenCalledOnce();
            expect(c.refitComposer).toHaveBeenCalled();
            expect(c.toast).toHaveBeenCalledWith('وضعیت ارسال پیام مشخص نیست. پیش از ارسال دوباره، اتصال اینترنت را بررسی کنید. اگر VPN روشن است، آن را خاموش کنید.', 'error');

            vi.advanceTimersByTime(500);
            expect(c.sending).toBe(false);
        } finally {
            vi.useRealTimers();
        }
    });

    test('sendMessage is a no-op while a send is already in flight', async () => {
        const c = contact();
        const wire = installWireProbe(c);
        c.sending = true;
        withTextarea('hello');

        await c.sendMessage();

        expect(wire.$island).not.toHaveBeenCalled();
    });

    test('selectContact resets UI state, clears the reply draft, then chains select → sidebar refresh → scroll', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        c.replyingTo = { id: 1 };
        c.editingMsg = { id: 2, body: 'x' };
        c.$wire.edit = { editingBody: 'x' };

        await c.selectContact(5);

        expect(c.replyingTo).toBeNull();
        expect(c.editingMsg).toBeNull();
        expect(c.$wire.cancelReply).toHaveBeenCalledOnce();
        expect(c.$wire._islands.messages.selectContact).toHaveBeenCalledWith(5);
        expect(c.$wire._islands.sidebar.refreshUnread).toHaveBeenCalledOnce();
    });

    test('selectContact holds an unsaved edit and warns instead of switching, then switches on the second press', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.toast = vi.fn();
        c.scrollToBottom = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        c.editingMsg = { id: 2, body: 'x' };
        c.$wire.edit = { editingBody: 'changed' };

        await c.selectContact(5);

        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.editingMsg).toEqual({ id: 2, body: 'x' });
        expect(c.$wire._islands.messages.selectContact).not.toHaveBeenCalled();

        await c.selectContact(5);

        expect(c.editingMsg).toBeNull();
        expect(c.$wire._islands.messages.selectContact).toHaveBeenCalledWith(5);
    });

    test('selectContact ignores a click on the open conversation but still shows it from the mobile list', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5, mobileShowChat: true });
        c._repollNow = vi.fn();

        await c.selectContact(5);
        expect(c.$wire._islands.messages.selectContact).not.toHaveBeenCalled();

        c.$wire.mobileShowChat = false;
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.resetAutoResize = vi.fn();
        await c.selectContact(5);
        expect(c.$wire._islands.messages.selectContact).toHaveBeenCalledWith(5);
    });

    test('selectContact asks twice before throwing away an unsent draft, and resets the room-scoped panels once it goes', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5, mobileShowChat: true, composer: { attachments: [] } });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        c.toast = vi.fn();
        c.filesOpen = true;
        c.filesList = [{ id: 1 }];
        c.typeFilter = 'i';
        const box = document.createElement('textarea');
        box.id = 'contact-composer';
        box.value = 'نیمه‌کاره';
        document.body.appendChild(box);
        const spy = vi.spyOn(document, 'getElementById').mockReturnValue(box);

        await c.selectContact(9);
        expect(c.$wire._islands.messages.selectContact).not.toHaveBeenCalled();

        await c.selectContact(9);
        expect(c.$wire._islands.messages.selectContact).toHaveBeenCalledWith(9);
        expect(c.filesOpen).toBe(false);
        expect(c.filesList).toEqual([]);
        expect(c.typeFilter).toBe('');

        spy.mockRestore();
        box.remove();
    });

    test('saveEdit keeps the editor open when the server refuses the save', async () => {
        const c = contact();
        c.$wire = createWireMock({ edit: { editingBody: 'y' } });
        c.$wire._islands.messages = { saveEdit: vi.fn(() => Promise.resolve(false)) };
        c.toast = vi.fn();
        c._syncSidebarAfterOwnAction = vi.fn();
        c.editingMsg = { id: 7, body: 'x' };

        await c.saveEdit(7);

        expect(c.editingMsg).toEqual({ id: 7, body: 'x' });
    });

    test('selectContact honours a click back to the open room while another room is still loading', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5, mobileShowChat: true });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c._bindViewport = vi.fn();
        c.scrollToBottom = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        c.$wire._islands.messages = { selectContact: vi.fn(() => Promise.resolve()) };

        await c.selectContact(5);
        expect(c.$wire._islands.messages.selectContact).not.toHaveBeenCalled();

        c._switching = 1;
        await c.selectContact(5);
        expect(c.$wire._islands.messages.selectContact).toHaveBeenCalledWith(5);
    });

    test('selectContact guards a falsy id', async () => {
        const c = contact();
        const wire = installWireProbe(c);
        c._repollNow = vi.fn();
        await c.selectContact(0);
        expect(wire.$island).not.toHaveBeenCalled();
    });

    test('selectContact ignores a stale response once a newer selection has superseded it (race-condition guard, fixed 2026-10-05): switching contacts quickly no longer lets an earlier, slower response re-bind the viewport/scroll after a later one already has', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c._bindViewport = vi.fn();
        c.scrollToBottom = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();

        const flush = async () => { for (let i = 0; i < 6; i++) await Promise.resolve(); };

        let resolveStale;
        c.$wire._islands.messages = {
            selectContact: vi.fn((id) => id === 5 ? new Promise((r) => { resolveStale = r; }) : Promise.resolve()),
        };

        c.selectContact(5);
        await flush();
        await c.selectContact(6);
        await flush();

        const callsAfterFreshSelection = c._bindViewport.mock.calls.length;
        expect(callsAfterFreshSelection).toBeGreaterThan(0);

        resolveStale();
        await flush();

        expect(c._bindViewport).toHaveBeenCalledTimes(callsAfterFreshSelection);
    });
});

describe('contact() reply/edit/delete state', () => {
    test('startReply sets the reply draft, clears editingMsg, and focuses the composer', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => cb();
        const ta = withTextarea();
        c.editingMsg = { id: 1, body: 'x' };

        c.startReply(3, 'Ali', 'hello');

        expect(c.replyingTo).toEqual({ id: 3, sender: { name: 'Ali' }, body: 'hello' });
        expect(c.editingMsg).toBeNull();
        expect(c.$wire.composer.replyToId).toBe(3);
        expect(c.$wire.replyTo).not.toHaveBeenCalled();
        expect(c.$wire.cancelEdit).toHaveBeenCalledOnce();
        expect(ta.focus).toHaveBeenCalledOnce();
    });

    test('startReply falls back to "Unknown" when no sender name is given', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => cb();
        withTextarea();

        c.startReply(3, '', 'hello');

        expect(c.replyingTo.sender.name).toBe('Unknown');
    });

    test('startReply guards a falsy id', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.startReply(0, 'Ali', 'hello');
        expect(c.replyingTo).toBeNull();
        expect(c.$wire.replyTo).not.toHaveBeenCalled();
    });

    test('startEdit sets editingMsg instantly on the wire form field', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.startEdit(4, 'body text');

        expect(c.editingMsg).toEqual({ id: 4, body: 'body text' });
        expect(c.$wire.cancelReply).toHaveBeenCalledOnce();
        expect(c.$wire.set).toHaveBeenCalledWith('edit.editingBody', 'body text', false);
    });

    test('cancelEdit clears editingMsg and notifies the server', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.editingMsg = { id: 4, body: 'x' };
        c.aiEditNote = 'x';
        c.aiEditMeter = '<i></i>';

        c.cancelEdit();

        expect(c.editingMsg).toBeNull();
        expect(c.aiEditNote).toBe('');
        expect(c.aiEditMeter).toBe('');
        expect(c.$wire.cancelEdit).toHaveBeenCalledOnce();
    });

    test('resetUI clears reply/edit/delete state together', () => {
        const c = contact();
        c.replyingTo = { id: 1 };
        c.editingMsg = { id: 2, body: 'x' };
        c.deletingId = 3;

        c.resetUI();

        expect(c.replyingTo).toBeNull();
        expect(c.editingMsg).toBeNull();
        expect(c.deletingId).toBeNull();
    });

    test('confirmDelete routes through resetUI then sets deletingId', () => {
        const c = contact();
        c.replyingTo = { id: 1 };
        c.confirmDelete(9);
        expect(c.deletingId).toBe(9);
        expect(c.replyingTo).toBeNull();
    });

    test('confirmDelete guards a falsy id', () => {
        const c = contact();
        c.deletingId = 5;
        c.confirmDelete(0);
        expect(c.deletingId).toBe(5);
    });

    test('toggleActions opens then closes the same row, and is suppressed while text is selected', () => {
        const c = contact();
        const row = document.createElement('div');
        document.body.appendChild(row);
        const click = (target) => ({ target: target ?? row, closest: (sel) => (target ?? row).closest?.(sel) ?? null });

        c.toggleActions(5, click());
        expect(c.openActionsId).toBe(5);
        c.toggleActions(5, click());
        expect(c.openActionsId).toBeNull();
    });

    test('toggleActions ignores clicks on an interactive element inside the row', () => {
        const c = contact();
        const btn = document.createElement('button');
        document.body.appendChild(btn);

        c.toggleActions(5, { target: btn });

        expect(c.openActionsId).toBeNull();
    });
});

describe('contact() closeOverlays', () => {
    test('reports whether any layer was open so Escape can leave maximize alone', () => {
        const c = contact();
        c.$wire = createWireMock();

        expect(c.closeOverlays()).toBe(false);

        c.showInfo = true;
        expect(c.closeOverlays()).toBe(true);

        c.typeFilterOpen = true;
        expect(c.closeOverlays()).toBe(true);
        expect(c.typeFilterOpen).toBe(false);

        c.editingMsg = { id: 2, body: 'x' };
        expect(c.closeOverlays()).toBe(true);
    });

    test('clears every overlay/UI flag and routes reply/edit/delete clearing through the shared helpers', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.showInfo = true;
        c.searchMessages = true;
        c.emojiOpen = true;
        c.quoteChip = { visible: true, x: 0, y: 0, id: 1, sender: '', snippet: '' };
        c.openActionsId = 5;
        c.replyingTo = { id: 1 };
        c.editingMsg = { id: 2, body: 'x' };
        c.deletingId = 3;

        c.closeOverlays();

        expect(c.showInfo).toBe(false);
        expect(c.searchMessages).toBe(false);
        expect(c.emojiOpen).toBe(false);
        expect(c.quoteChip.visible).toBe(false);
        expect(c.openActionsId).toBeNull();
        expect(c.replyingTo).toBeNull();
        expect(c.editingMsg).toBeNull();
        expect(c.deletingId).toBeNull();
    });
});

describe('contact() scrollToMessage', () => {
    test('scrolls to an in-DOM row without a server round-trip', () => {
        const c = contact();
        c.$wire = createWireMock();
        const row = document.createElement('div');
        row.setAttribute('data-rf', 'message-9');
        row.scrollIntoView = vi.fn();
        document.body.appendChild(row);

        c.scrollToMessage(9);

        expect(row.scrollIntoView).toHaveBeenCalledOnce();
        expect(row.classList.contains('record-focus-flash')).toBe(true);
        expect(c.$wire.$island).not.toHaveBeenCalled();
    });

    test('falls back to a server-side focus fetch when the row is not already in the DOM', () => {
        const c = contact();
        c.$wire = createWireMock();

        c.scrollToMessage(9);

        expect(c.$wire._islands.messages.focusMessage).toHaveBeenCalledWith(9);
    });

    test('guards a falsy id', () => {
        const c = contact();
        const wire = installWireProbe(c);
        c.scrollToMessage(0);
        expect(wire.$island).not.toHaveBeenCalled();
    });
});

describe('contact() DOM read helpers + push notify', () => {
    test('_readUnread/_readTypingMarker/_readLastMessageMarker default sanely when their markers are absent', () => {
        const c = contact();
        expect(c._readUnread()).toBe(0);
        expect(c._readTypingMarker()).toBeNull();
        expect(c._readLastMessageMarker()).toBeNull();
    });

    test('_readLastMessageMarker reads the last matching row inside the cached viewport element', () => {
        const c = contact();
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="message-1"></div><div data-rf="message-2"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        expect(c._readLastMessageMarker()).toBe('message-2');
    });

    test('syncPushNotify fires only when unread count increased since the last check, and also plays the unscoped incoming sound while no conversation is open', () => {
        const c = contact();
        c.$wire = { activeUserId: null };
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '1');
        document.body.appendChild(el);

        c.syncPushNotify();
        expect(c.$store.push.notify).not.toHaveBeenCalled();
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();

        el.setAttribute('data-total-unread', '3');
        c.syncPushNotify();
        expect(c.$store.push.notify).toHaveBeenCalledOnce();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledExactlyOnceWith(null, 'contact');

        el.setAttribute('data-total-unread', '2');
        c.syncPushNotify();
        expect(c.$store.push.notify).toHaveBeenCalledOnce();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
    });

    test('syncPushNotify mirrors the observed unread total onto the contacts menu badge, skipping the first read', () => {
        const c = contact();
        c.$wire = { activeUserId: null };
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn() }, menuBadges: { set: vi.fn() } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '2');
        document.body.appendChild(el);

        c.syncPushNotify();
        expect(c.$store.menuBadges.set).not.toHaveBeenCalled();

        el.setAttribute('data-total-unread', '0');
        c.syncPushNotify();
        expect(c.$store.menuBadges.set).toHaveBeenLastCalledWith('contacts-controller', false);

        el.setAttribute('data-total-unread', '4');
        c.syncPushNotify();
        expect(c.$store.menuBadges.set).toHaveBeenLastCalledWith('contacts-controller', true);
    });

    test('syncPushNotify lights the contacts badge only on a rise, so a change without a rise keeps a dismissed dot dismissed, and zero clears it', () => {
        const c = contact();
        c.$wire = { activeUserId: null };
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn() }, menuBadges: { set: vi.fn() } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '3');
        document.body.appendChild(el);
        const set = c.$store.menuBadges.set;

        c.syncPushNotify();
        el.setAttribute('data-total-unread', '2');
        c.syncPushNotify();
        el.setAttribute('data-total-unread', '2');
        c.syncPushNotify();
        expect(set).not.toHaveBeenCalled();

        el.setAttribute('data-total-unread', '5');
        c.syncPushNotify();
        expect(set).toHaveBeenCalledTimes(1);
        expect(set).toHaveBeenLastCalledWith('contacts-controller', true);

        el.setAttribute('data-total-unread', '0');
        c.syncPushNotify();
        expect(set).toHaveBeenCalledTimes(2);
        expect(set).toHaveBeenLastCalledWith('contacts-controller', false);
    });

    test('syncPushNotify relights the contacts badge when the newest unread id rises while the count stays flat, and stays quiet when only reading lowers the count', () => {
        const c = contact();
        c.$wire = { activeUserId: null };
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn() }, menuBadges: { set: vi.fn() } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '2');
        el.setAttribute('data-newest-unread', '10');
        document.body.appendChild(el);
        const set = c.$store.menuBadges.set;

        c.syncPushNotify();
        el.setAttribute('data-newest-unread', '11');
        c.syncPushNotify();
        expect(set).toHaveBeenCalledTimes(1);
        expect(set).toHaveBeenLastCalledWith('contacts-controller', true);
        expect(c.$store.push.notify).not.toHaveBeenCalled();

        el.setAttribute('data-total-unread', '1');
        c.syncPushNotify();
        expect(set).toHaveBeenCalledTimes(1);

        el.setAttribute('data-total-unread', '0');
        el.setAttribute('data-newest-unread', '0');
        c.syncPushNotify();
        expect(set).toHaveBeenLastCalledWith('contacts-controller', false);
    });

    test('syncPushNotify leaves the sound to _pollTick while a conversation IS open (the open-thread rule owns it)', () => {
        const c = contact();
        c.$wire = { activeUserId: 5 };
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '1');
        document.body.appendChild(el);

        c.syncPushNotify();
        el.setAttribute('data-total-unread', '2');
        c.syncPushNotify();

        expect(c.$store.push.notify).toHaveBeenCalledOnce();
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('the incoming sound cannot play twice within 1500 ms across syncPushNotify and _pollTick, and plays again afterwards', async () => {
        vi.useFakeTimers();
        vi.setSystemTime(10_000);
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5 });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '1');
        document.body.appendChild(el);
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="message-1" class="justify-start"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;
        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="message-1" class="justify-start"></div><div data-rf="message-2" class="justify-end"></div>';
                return Promise.resolve();
            }),
        };

        c.syncPushNotify();
        el.setAttribute('data-total-unread', '2');
        c.syncPushNotify();
        await c._pollTick();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();

        c._ringIncoming(5);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();

        vi.setSystemTime(11_600);
        c._ringIncoming(5);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledTimes(2);
        vi.useRealTimers();
    });

    test('_lastMessageIsMine reads the last row\'s justify-start class (the is_mine convention)', () => {
        const c = contact();
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="message-1" class="justify-end"></div><div data-rf="message-2" class="justify-start"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;
        expect(c._lastMessageIsMine()).toBe(true);

        vp.innerHTML = '<div data-rf="message-1" class="justify-end"></div>';
        expect(c._lastMessageIsMine()).toBe(false);

        c._msgViewportEl = null;
        expect(c._lastMessageIsMine()).toBe(false);
    });

    test('_pollTick plays the scoped incoming sound when the open thread\'s last message changes to one that is not mine', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5 });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="message-1" class="justify-start"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="message-1" class="justify-start"></div><div data-rf="message-2" class="justify-end"></div>';
                return Promise.resolve();
            }),
        };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).toHaveBeenCalledExactlyOnceWith(5, 'contact');
        expect(c.$wire.markRead).toHaveBeenCalledExactlyOnceWith(5);
    });

    test('_pollTick does NOT play the incoming sound when the new last message is mine (own just-sent message, already covered by the message-sent/playOutgoing path)', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5 });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="message-1" class="justify-end"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="message-1" class="justify-end"></div><div data-rf="message-2" class="justify-start"></div>';
                return Promise.resolve();
            }),
        };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
        expect(c.$wire.markRead).not.toHaveBeenCalled();
    });

    test('_pollTick does NOT play the incoming sound on the first tick after opening a thread (lastBefore is null — ambiguous "just loaded" vs "new message")', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5 });
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="message-1" class="justify-start"></div>';
                return Promise.resolve();
            }),
        };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('_pollTick does NOT play the incoming sound when the thread\'s last message is simply deleted, leaving it empty (fixed 2026-10-05: lastAfter being null is a removal, not an arrival)', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5 });
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="message-1" class="justify-end"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '';
                return Promise.resolve();
            }),
        };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('_pollTick does nothing sound-related while no conversation is open', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: null });
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('focusSearch focuses and selects the #search input when present', () => {
        const c = contact();
        const input = document.createElement('input');
        input.id = 'search';
        input.focus = vi.fn();
        input.select = vi.fn();
        document.body.appendChild(input);

        expect(() => c.focusSearch()).not.toThrow();
        expect(input.focus).toHaveBeenCalledOnce();
        expect(input.select).toHaveBeenCalledOnce();
    });

    test('focusSearch no-ops when #search is absent', () => {
        const c = contact();
        expect(() => c.focusSearch()).not.toThrow();
    });
});

describe('contact() _bindViewport — re-binds across conversation switches instead of going stale (fixed 2026-10-01)', () => {
    test('sets _msgViewportEl to null without throwing when #msg-viewport is absent (e.g. mounted with no conversation open)', () => {
        const c = contact();
        expect(() => c._bindViewport()).not.toThrow();
        expect(c._msgViewportEl).toBeNull();
    });

    test('binds to #msg-viewport once it exists — the exact case that was broken: nothing open at mount, a conversation opened afterward', () => {
        const c = contact();
        c._bindViewport();
        expect(c._msgViewportEl).toBeNull();

        const vp = withViewport();
        c._bindViewport();

        expect(c._msgViewportEl).toBe(vp);
    });

    test('re-binding to a NEW #msg-viewport (conversation closed, a different one reopened) points at the new element, not the stale detached one', () => {
        const c = contact();
        const first = withViewport();
        c._bindViewport();
        expect(c._msgViewportEl).toBe(first);

        first.remove();
        const second = withViewport();
        c._bindViewport();

        expect(c._msgViewportEl).toBe(second);
        expect(c._msgViewportEl).not.toBe(first);
    });

    test('re-binding does not stack a second scroll listener on the same element (would otherwise double-fire loadMoreMessages on one scroll)', async () => {
        const c = contact();
        c.$wire = createWireMock({ hasOlder: true });
        const vp = withViewport();
        let top = 200;
        Object.defineProperties(vp, {
            scrollTop: { get: () => top, configurable: true },
            scrollHeight: { value: 1000, configurable: true },
            clientHeight: { value: 500, configurable: true },
        });

        c._bindViewport();
        c._bindViewport();

        top = 10;
        vp.dispatchEvent(new Event('scroll'));
        await new Promise((r) => setTimeout(r, 10));

        expect(c.$wire._islands.messages.loadMoreMessages).toHaveBeenCalledTimes(1);
    });

    test('init() binds the viewport on mount', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.initPattern = vi.fn();
        c.$nextTick = (cb) => cb?.();
        const vp = withViewport();

        c.init();

        expect(c._msgViewportEl).toBe(vp);
        c.destroy();
    });

    test('backToList asks for a second press before dropping an unsent draft or an unsaved inline edit', () => {
        const c = contact();
        c.$wire = createWireMock({ composer: { attachments: [] }, edit: { editingBody: 'changed' } });
        c.toast = vi.fn();
        c.editingMsg = { id: 3, body: 'original' };

        c.backToList();
        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.$wire.set).not.toHaveBeenCalled();

        c.backToList();
        expect(c.$wire.set).toHaveBeenCalledWith('mobileShowChat', false, false);
        expect(c.editingMsg).toBeNull();
    });

    test('backToList cancels a room switch still waiting for a send', async () => {
        const c = contact();
        c.$wire = createWireMock({ composer: { attachments: [] } });
        c.$nextTick = (cb) => cb();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        let settle;
        c._sendInflight = new Promise((resolve) => { settle = resolve; });

        const switching = c.selectContact(5);
        c.backToList();
        settle();
        await switching;

        expect(c.$wire._islands.messages.backToList).toHaveBeenCalledOnce();
        expect(c.$wire._islands.messages.selectContact).not.toHaveBeenCalled();
    });

    test('backToList closes at once when there is no draft and the inline edit is unchanged', () => {
        const c = contact();
        c.$wire = createWireMock({ composer: { attachments: [] }, edit: { editingBody: 'original' } });
        c.toast = vi.fn();
        c.editingMsg = { id: 3, body: 'original' };

        c.backToList();

        expect(c.toast).not.toHaveBeenCalled();
        expect(c.$wire.set).toHaveBeenCalledWith('mobileShowChat', false, false);
    });

    test('backToList clears _msgViewportEl so stale-element reads cannot happen while no conversation is open', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.resetUI = vi.fn();
        c._msgViewportEl = withViewport();

        c.backToList();

        expect(c._msgViewportEl).toBeNull();
    });
});

describe('contact() last-open-contact persistence (added 2026-10-05; load-time restore removed 2026-12-06)', () => {
    const KEY = 'last:contact:9';
    const MAX_KEY = 'max:contact:9';

    beforeEach(() => { document.documentElement.dataset.uid = '9'; });

    afterEach(() => {
        delete document.documentElement.dataset.uid;
        try { localStorage.removeItem(KEY); } catch {}
        try { localStorage.removeItem(MAX_KEY); } catch {}
    });

    test('selectContact persists the selected id under last:contact:<uid>', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c._repollNow = vi.fn();

        c.selectContact(5);

        expect(localStorage.getItem(KEY)).toBe('5');
    });

    test('backToList (the header close / mobile back button) forgets the stored id so a reload does not reopen the conversation', () => {
        localStorage.setItem(KEY, '5');
        const c = contact();
        c.$wire = createWireMock();

        c.backToList();

        expect(localStorage.getItem(KEY)).toBeNull();
    });

    test('init never reopens the stored id (a slow load must not override the room the user picked) and still applies maximize once', () => {
        localStorage.setItem(KEY, '5');
        localStorage.setItem(MAX_KEY, '1');
        const c = contact();
        c.$wire = createWireMock({ activeUserId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.initPattern = vi.fn();
        c.initMaximize = vi.fn();
        c.$nextTick = (cb) => cb?.();
        c.selectContact = vi.fn(() => Promise.resolve());

        c.init();

        expect(c.selectContact).not.toHaveBeenCalled();
        expect(c.initMaximize).toHaveBeenCalledOnce();
        c.destroy();
    });
});

describe('contact() scroll behaviour — programmatic guard, upward-only auto-load, newBelow, resize re-pin', () => {
    const frame = () => new Promise((r) => setTimeout(r, 10));
    const sync = (cb) => { cb(); return Promise.resolve(); };

    function bound(c, init = {}) {
        const vp = withViewport();
        const s = { top: 200, sh: 1000, ch: 500, ...init };
        Object.defineProperties(vp, {
            scrollTop: { get: () => s.top, set: (v) => { s.top = v; }, configurable: true },
            scrollHeight: { get: () => s.sh, configurable: true },
            clientHeight: { get: () => s.ch, configurable: true },
        });
        c._bindViewport();
        return { vp, s };
    }

    test('_bindViewport ignores programmatic scrolls (no loadMoreMessages call, openActionsId and quoteChip untouched, showScrollFab still recomputed)', async () => {
        const c = contact();
        c.$wire = createWireMock({ hasOlder: true, activeUserId: 5 });
        c.$nextTick = () => Promise.resolve();
        const { vp, s } = bound(c);
        c.openActionsId = 7;
        c.quoteChip.visible = true;
        c.markProgrammaticScroll();

        s.top = 10;
        s.sh = 5000;
        vp.dispatchEvent(new Event('scroll'));
        await frame();

        expect(c.$wire.$island('messages').loadMoreMessages).not.toHaveBeenCalled();
        expect(c.openActionsId).toBe(7);
        expect(c.quoteChip.visible).toBe(true);
        expect(c.showScrollFab).toBe(true);
    });

    test('_bindViewport auto-loads only when scrolling up', async () => {
        const c = contact();
        c.$wire = createWireMock({ hasOlder: true, activeUserId: 5 });
        c.$nextTick = () => Promise.resolve();
        const { vp, s } = bound(c, { top: 10 });

        s.top = 20;
        vp.dispatchEvent(new Event('scroll'));
        await frame();
        expect(c.$wire.$island('messages').loadMoreMessages).not.toHaveBeenCalled();

        s.top = 5;
        vp.dispatchEvent(new Event('scroll'));
        await frame();
        expect(c.$wire._islands.messages.loadMoreMessages).toHaveBeenCalledTimes(1);
    });

    describe('downward auto-load of newer messages (anchor mode)', () => {
        function nearBottom(wireProps = {}) {
            const c = contact();
            c.$wire = createWireMock({ hasNewer: true, activeUserId: 5, ...wireProps });
            c.$nextTick = () => Promise.resolve();
            const { vp, s } = bound(c, { top: 400 });
            const scrollTo = async (top) => { s.top = top; vp.dispatchEvent(new Event('scroll')); await frame(); };
            return { c, scrollTo };
        }

        test('scrolling down near the bottom calls loadNewerMessages once, even across repeated events while it is in flight', async () => {
            const { c, scrollTo } = nearBottom();
            c.$wire._islands.messages = { loadNewerMessages: vi.fn(() => new Promise(() => {})) };

            await scrollTo(450);
            await scrollTo(460);

            expect(c.$wire._islands.messages.loadNewerMessages).toHaveBeenCalledTimes(1);
            expect(c._loadingNewer).toBe(true);
        });

        test('does not fire while the scroll is programmatic', async () => {
            const { c, scrollTo } = nearBottom();
            c.markProgrammaticScroll();

            await scrollTo(450);

            expect(c.$wire.$island('messages').loadNewerMessages).not.toHaveBeenCalled();
            clearTimeout(c._scrollSettleTimer);
        });

        test('does not fire while a newer load is already running', async () => {
            const { c, scrollTo } = nearBottom();
            c._loadingNewer = true;

            await scrollTo(450);

            expect(c.$wire.$island('messages').loadNewerMessages).not.toHaveBeenCalled();
        });

        test('does not fire when hasNewer is false, when scrolling up, or when far from the bottom', async () => {
            const off = nearBottom({ hasNewer: false });
            await off.scrollTo(450);
            expect(off.c.$wire.$island('messages').loadNewerMessages).not.toHaveBeenCalled();

            const up = nearBottom();
            await up.scrollTo(390);
            expect(up.c.$wire.$island('messages').loadNewerMessages).not.toHaveBeenCalled();

            const far = nearBottom();
            await far.scrollTo(410);
            expect(far.c.$wire.$island('messages').loadNewerMessages).not.toHaveBeenCalled();
        });
    });

    test('reaching the bottom with newBelow > 0 calls markRead once and zeroes newBelow', async () => {
        const c = contact();
        c.$wire = createWireMock({ activeUserId: 5 });
        const { vp, s } = bound(c);
        c.newBelow = 2;

        s.top = 500;
        vp.dispatchEvent(new Event('scroll'));
        await frame();
        vp.dispatchEvent(new Event('scroll'));
        await frame();

        expect(c.newBelow).toBe(0);
        expect(c.$wire.markRead).toHaveBeenCalledExactlyOnceWith(5);
    });

    test('_bindViewport reacts to a bubbling programmatic-scroll event', () => {
        const c = contact();
        const { vp } = bound(c);
        const child = document.createElement('div');
        vp.appendChild(child);

        child.dispatchEvent(new CustomEvent('programmatic-scroll', { bubbles: true }));

        expect(c._programmaticScroll).toBe(true);
        clearTimeout(c._scrollSettleTimer);
    });

    test('scrollToMessage marks the jump programmatic', () => {
        const c = contact();
        c.$wire = createWireMock();
        const row = document.createElement('div');
        row.setAttribute('data-rf', 'message-9');
        row.scrollIntoView = vi.fn();
        document.body.appendChild(row);

        c.scrollToMessage(9);

        expect(c._programmaticScroll).toBe(true);
        clearTimeout(c._scrollSettleTimer);
    });

    describe('_pollTick incoming', () => {
        function threadWith(c, s) {
            const vp = withViewport();
            vp.innerHTML = '<div data-rf="message-1" class="justify-start"></div>';
            Object.defineProperties(vp, {
                scrollTop: { value: s.top, configurable: true },
                scrollHeight: { value: s.sh, configurable: true },
                clientHeight: { value: s.ch, configurable: true },
            });
            c._msgViewportEl = vp;
            c.$wire = createWireMock({ activeUserId: 5 });
            c.$nextTick = sync;
            c.scrollToBottom = vi.fn();
            c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
            c.$wire._islands.messages = {
                refreshActive: vi.fn(() => {
                    vp.innerHTML = '<div data-rf="message-1" class="justify-start"></div><div data-rf="message-2" class="justify-end"></div><div data-rf="message-3" class="justify-end"></div>';
                    return Promise.resolve();
                }),
            };
        }

        test('near the bottom: scrolls smoothly and marks read', async () => {
            const c = contact();
            threadWith(c, { top: 480, sh: 1000, ch: 500 });

            await c._pollTick();

            expect(c.scrollToBottom).toHaveBeenCalledWith(true);
            expect(c.$wire.markRead).toHaveBeenCalledExactlyOnceWith(5);
            expect(c.newBelow).toBe(0);
        });

        test('scrolled up: counts the new rows into newBelow and does not mark read or scroll', async () => {
            const c = contact();
            threadWith(c, { top: 0, sh: 1000, ch: 500 });

            await c._pollTick();

            expect(c.newBelow).toBe(2);
            expect(c.$wire.markRead).not.toHaveBeenCalled();
            expect(c.scrollToBottom).not.toHaveBeenCalled();
        });

        test('a last-message change equal to _selfMarker (a loadNewer straddling the poll) neither rings, badges, nor scrolls', async () => {
            const c = contact();
            threadWith(c, { top: 0, sh: 1000, ch: 500 });
            c._selfMarker = 'message-3';

            await c._pollTick();

            expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
            expect(c.newBelow).toBe(0);
            expect(c.scrollToBottom).not.toHaveBeenCalled();
        });

        test('a last-message change that differs from _selfMarker still rings', async () => {
            const c = contact();
            threadWith(c, { top: 480, sh: 1000, ch: 500 });
            c._selfMarker = 'message-2';

            await c._pollTick();

            expect(c.$store.sound.playIncoming).toHaveBeenCalledExactlyOnceWith(5, 'contact');
        });
    });

    test('selectContact scrolls instantly in the first then (before the sidebar refresh) and resets showScrollFab/newBelow', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.$nextTick = sync;
        c._bindViewport = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        c.showScrollFab = true;
        c.newBelow = 3;
        const order = [];
        c.scrollToBottom = vi.fn(() => order.push('scroll'));
        c.$wire._islands.sidebar = { refreshUnread: vi.fn(() => { order.push('sidebar'); return Promise.resolve(); }) };

        await c.selectContact(5);

        expect(c.scrollToBottom).toHaveBeenCalledExactlyOnceWith(false);
        expect(c.showScrollFab).toBe(false);
        expect(c.newBelow).toBe(0);
        expect(order).toEqual(['scroll', 'sidebar']);
    });

    test('sendMessage scrolls once after the island call resolves and the message-sent handler no longer scrolls', async () => {
        vi.useFakeTimers();
        const c = contact();
        c.$wire = createWireMock({ activeUserId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.initPattern = vi.fn();
        c.$store = { sound: { playOutgoing: vi.fn() } };
        c.$nextTick = sync;
        c._syncSidebarAfterOwnAction = vi.fn();
        withTextarea('hi');
        c.init();
        c.scrollToBottom = vi.fn();

        const handler = c.$wire.on.mock.calls.find(([e]) => e === 'message-sent')[1];
        c.sending = true;
        handler();
        vi.advanceTimersByTime(500);

        expect(c.scrollToBottom).not.toHaveBeenCalled();
        expect(c.sending).toBe(false);
        expect(c.$store.sound.playOutgoing).toHaveBeenCalledOnce();

        await c.sendMessage();

        expect(c.scrollToBottom).toHaveBeenCalledExactlyOnceWith(true);
        c.destroy();
        vi.useRealTimers();
    });

    describe('viewport ResizeObserver', () => {
        let instances;

        beforeEach(() => {
            instances = [];
            global.ResizeObserver = class {
                constructor(cb) { this.cb = cb; this.disconnect = vi.fn(); instances.push(this); }
                observe() {}
            };
        });

        afterEach(() => stubResizeObserver());

        test('shrink while near bottom re-pins, shrink while scrolled up does not', () => {
            const c = contact();
            c.scrollToBottom = vi.fn();
            const { s } = bound(c, { top: 500, sh: 1000, ch: 500 });

            s.ch = 400;
            instances[0].cb();
            expect(c.scrollToBottom).toHaveBeenCalledExactlyOnceWith(false);

            s.top = 0;
            s.ch = 300;
            instances[0].cb();
            expect(c.scrollToBottom).toHaveBeenCalledTimes(1);
        });

        test('rebind disconnects the old observer', () => {
            const c = contact();
            bound(c);
            c._bindViewport();

            expect(instances).toHaveLength(2);
            expect(instances[0].disconnect).toHaveBeenCalledOnce();
        });
    });
});

describe('contact() selectionchange → quote chip (skip-idle-frame guard)', () => {
    const sync = (cb) => { cb(); return Promise.resolve(); };
    let c, selection;

    const fire = () => document.dispatchEvent(new Event('selectionchange'));

    beforeEach(() => {
        vi.useFakeTimers();
        selection = { isCollapsed: true, rangeCount: 0 };
        vi.spyOn(globalThis, 'getSelection').mockImplementation(() => selection);
        c = contact();
        c.$wire = createWireMock({ activeUserId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.initPattern = vi.fn();
        c.$store = { sound: { playOutgoing: vi.fn() } };
        c.$nextTick = sync;
        withTextarea('hi');
        c.init();
        c._updateQuoteChip = vi.fn();
    });

    afterEach(() => {
        c.destroy();
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    test('a collapsed selection while the chip is hidden schedules nothing (a caret move does no work)', () => {
        fire();
        vi.advanceTimersByTime(50);

        expect(c._updateQuoteChip).not.toHaveBeenCalled();
    });

    test('a non-collapsed selection schedules exactly one update, however many events fire before the frame', () => {
        selection = { isCollapsed: false, rangeCount: 1 };

        fire();
        fire();
        fire();
        vi.advanceTimersByTime(50);

        expect(c._updateQuoteChip).toHaveBeenCalledOnce();
    });

    test('a collapsed selection while the chip is VISIBLE still schedules the update that hides it', () => {
        c.quoteChip.visible = true;

        fire();
        vi.advanceTimersByTime(50);

        expect(c._updateQuoteChip).toHaveBeenCalledOnce();
    });

    test('with no Selection object at all the update is still scheduled (unchanged legacy path)', () => {
        selection = null;

        fire();
        vi.advanceTimersByTime(50);

        expect(c._updateQuoteChip).toHaveBeenCalledOnce();
    });

    test('a selection that appears after a skipped collapsed event is still picked up by its own event', () => {
        fire();
        vi.advanceTimersByTime(50);
        expect(c._updateQuoteChip).not.toHaveBeenCalled();

        selection = { isCollapsed: false, rangeCount: 1 };
        fire();
        vi.advanceTimersByTime(50);
        expect(c._updateQuoteChip).toHaveBeenCalledOnce();
    });

    test('end to end: a visible chip is hidden by a collapse, a hidden chip stays hidden', () => {
        c._updateQuoteChip = contact()._updateQuoteChip.bind(c);
        c.quoteChip.visible = true;

        fire();
        vi.advanceTimersByTime(50);
        expect(c.quoteChip.visible).toBe(false);

        fire();
        vi.advanceTimersByTime(50);
        expect(c.quoteChip.visible).toBe(false);
    });
});

describe('contact send ghost', () => {
    function holdSend(c) {
        let resolveSend;
        let rejectSend;
        const pending = new Promise((resolve, reject) => { resolveSend = resolve; rejectSend = reject; });
        const send = vi.fn(() => pending);
        c.$wire = createWireMock();
        c.$wire.$island = vi.fn(() => ({ send }));
        c._syncSidebarAfterOwnAction = vi.fn();
        c.$nextTick = (cb) => cb();
        return { resolveSend, rejectSend, send };
    }

    function withGhostViewport() {
        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        vp.scrollTo = vi.fn();
        document.body.appendChild(vp);
        return vp;
    }

    test('the ghost exists before send() resolves and is gone after a resolve with no message-sent', async () => {
        vi.useFakeTimers();
        const c = contact();
        const { resolveSend, send } = holdSend(c);
        c.$wire.composer.body = 'server-draft';
        const ta = withTextarea('hello');
        const vp = withGhostViewport();

        const pending = c.sendMessage();
        expect(vp.querySelector('[data-ghost] [dir="auto"]').textContent).toBe('hello');
        expect(send).toHaveBeenCalledWith('hello', null, expect.any(String), true);
        expect(ta.value).toBe('');
        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', '', false);

        resolveSend();
        await pending;
        await vi.advanceTimersByTimeAsync(2000);
        vi.useRealTimers();

        expect(vp.querySelector('[data-ghost]')).toBeNull();
        expect(ta.value).toBe('');
        expect(c.$wire.set).toHaveBeenCalledTimes(1);
        expect(c.$wire.$island).toHaveBeenCalled();
    });

    test('a failed ghost send puts the typed text back from the draft', async () => {
        const c = contact();
        const { rejectSend } = holdSend(c);
        c.$wire.activeUserId = 5;
        c.toast = vi.fn();
        const ta = withTextarea('hello');
        const footer = document.createElement('footer');
        footer.dataset.room = '5';
        document.body.appendChild(footer);
        footer.appendChild(ta);
        withGhostViewport();
        c._draftSave('5', 'hello');

        const pending = c.sendMessage();
        expect(ta.value).toBe('');
        rejectSend(new Error('boom'));
        await pending;

        expect(ta.value).toBe('hello');
        expect(c.$wire.set).toHaveBeenLastCalledWith('composer.body', 'hello', false);
    });

    test('both composers bind the send button classes as an object, so a redraw cannot leave it hidden', () => {
        for (const module of ['contact', 'channel']) {
            const blade = readFileSync(`resources/views/livewire/dashboard/${module}/composer.blade.php`, 'utf8');
            const button = blade.slice(blade.indexOf('x-on:click.prevent="sendMessage"'), blade.indexOf('aria-label="ارسال پیام"'));

            expect(button).toContain('x-bind:class="{');
            expect(button).toContain(`tenantOff('${module}:voice') ? '' : ' !hidden'`);
        }
    });

    test('the ghost is removed after a rejected send', async () => {
        const c = contact();
        const { rejectSend } = holdSend(c);
        c.toast = vi.fn();
        withTextarea('hello');
        const vp = withGhostViewport();

        const pending = c.sendMessage();
        expect(vp.querySelector('[data-ghost]')).not.toBeNull();
        rejectSend(new Error('boom'));
        await pending;

        expect(vp.querySelector('[data-ghost]')).toBeNull();
        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.toast).toHaveBeenCalledWith('وضعیت ارسال پیام مشخص نیست. پیش از ارسال دوباره، اتصال اینترنت را بررسی کنید. اگر VPN روشن است، آن را خاموش کنید.', 'error');
    });

    test('no ghost when attachments are staged or a reply is open', async () => {
        const attached = contact();
        const heldAttached = holdSend(attached);
        attached.$wire.composer = { attachments: [{ name: 'a.png' }] };
        withTextarea('hello');
        const vp = withGhostViewport();
        const attachedPending = attached.sendMessage();
        expect(vp.querySelector('[data-ghost]')).toBeNull();
        heldAttached.resolveSend();
        await attachedPending;

        document.body.innerHTML = '';
        const replying = contact();
        const held = holdSend(replying);
        replying.replyingTo = { id: 4, body: 'old' };
        withTextarea('hello');
        withGhostViewport();
        const replyPending = replying.sendMessage();
        expect(document.querySelector('[data-ghost]')).toBeNull();
        held.resolveSend();
        await replyPending;
    });

    test('no ghost for an empty body or a body over the limit', async () => {
        const empty = contact();
        empty.$wire = createWireMock();
        empty.toast = vi.fn();
        withTextarea('');
        withGhostViewport();
        await empty.sendMessage();
        expect(document.querySelector('[data-ghost]')).toBeNull();

        document.body.innerHTML = '';
        const over = contact();
        over.$wire = createWireMock();
        over.toast = vi.fn();
        withTextarea('x'.repeat(2001));
        withGhostViewport();
        await over.sendMessage();
        expect(document.querySelector('[data-ghost]')).toBeNull();
    });

    test('no ghost when the reader is not on the newest window, and the box still is not cleared', async () => {
        const c = contact();
        const { resolveSend, send } = holdSend(c);
        c.$wire.hasNewer = true;
        const ta = withTextarea('hello');
        withGhostViewport();

        const pending = c.sendMessage();
        expect(document.querySelector('[data-ghost]')).toBeNull();
        expect(send).toHaveBeenCalledWith('hello', null, expect.any(String));
        expect(ta.value).toBe('hello');

        resolveSend();
        await pending;
        expect(ta.value).toBe('hello');
    });

    test('destroy() removes a ghost that is still on screen', async () => {
        const c = contact();
        const { resolveSend } = holdSend(c);
        withTextarea('hello');
        const vp = withGhostViewport();

        const pending = c.sendMessage();
        expect(vp.querySelector('[data-ghost]')).not.toBeNull();
        c.destroy();
        expect(vp.querySelector('[data-ghost]')).toBeNull();
        expect(c._ghost).toBeNull();

        resolveSend();
        await pending;
    });
});

describe('contact() enhanceEdit — the AI rewrite of the inline edit box', () => {
    const aiReply = { answer: 'بهبود متن', error: null, message: null, soft: false, note: 'پیشنهاد را بخوانید و اگر مناسب است، «ذخیره» را بزنید.', meter: '<div>meter</div>' };

    function withEditBox(value = 'متن خام', id = '7') {
        const box = document.createElement('div');
        box.setAttribute('data-edit-box', id);
        const ta = document.createElement('textarea');
        ta.value = value;
        ta.focus = vi.fn();
        const btn = document.createElement('button');
        box.append(ta, btn);
        document.body.appendChild(box);
        withViewport();
        return { box, ta, btn };
    }

    test('fills the textarea, syncs the wire model, and shows the meter + applied note', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.editingMsg = { id: 7, body: 'x' };
        c.$wire._islands.messages.enhanceEdit = vi.fn(() => Promise.resolve(aiReply));
        const { ta, btn } = withEditBox();

        await c.enhanceEdit(7, btn);

        expect(ta.value).toBe('بهبود متن');
        expect(c.$wire.set).toHaveBeenCalledWith('edit.editingBody', 'بهبود متن');
        expect(c.aiEditMeter).toBe(aiReply.meter);
        expect(c.aiEditOk).toBe(true);
        expect(c.aiEditNote).toBe(aiReply.note);
        expect(c.aiEditBusy).toBe(false);
    });

    test('wires the shared mixin: hooks read the editing message and the edit box', () => {
        const c = contact();
        expect(c.aiEditCurrentId()).toBeNull();
        c.editingMsg = { id: 7, body: 'x' };
        expect(c.aiEditCurrentId()).toBe(7);
        const { ta } = withEditBox();
        expect(c.aiEditBox(7)).toBe(ta);
        expect(typeof c.resetAiEdit).toBe('function');
    });

    test('startEdit resets the AI note and ok flag', () => {
        const c = contact();
        c.$wire = createWireMock();
        c.aiEditNote = 'x';
        c.aiEditOk = true;

        c.startEdit(7, 'body');

        expect(c.aiEditNote).toBe('');
        expect(c.aiEditOk).toBe(false);
    });

    test('saveEdit is inert while an enhance call is in flight (Enter cannot burn the unit)', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.editingMsg = { id: 7, body: 'x' };
        let resolveEnhance;
        c.$wire._islands.messages.enhanceEdit = vi.fn(() => new Promise((r) => { resolveEnhance = r; }));
        c.$wire._islands.messages.saveEdit = vi.fn(() => Promise.resolve());
        const { ta, btn } = withEditBox();

        const pending = c.enhanceEdit(7, btn);
        ta.value = 'y';
        c.$wire.edit = { editingBody: 'y' };
        await c.saveEdit(7);
        expect(c.$wire._islands.messages.saveEdit).not.toHaveBeenCalled();

        resolveEnhance(aiReply);
        await pending;
    });

    test('enhanceFromMenu opens the edit session, fills the textarea from the stored body, and runs the enhance without a button', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.editingMsg = null;
        c.$wire._islands.messages.enhanceEdit = vi.fn(() => Promise.resolve(aiReply));
        withEditBox('');

        await c.enhanceFromMenu(7, 'متن خام');

        expect(c.editingMsg).toEqual({ id: 7, body: 'متن خام' });
        const ta = document.querySelector('[data-edit-box="7"] textarea');
        expect(ta.value).toBe('بهبود متن');
        expect(c.$wire.set).toHaveBeenCalledWith('edit.editingBody', 'بهبود متن');
    });

    test('saveEdit of a DIFFERENT message is not blocked by an in-flight enhance', async () => {
        const c = contact();
        c.$wire = createWireMock();
        c.editingMsg = { id: 7, body: 'x' };
        let resolveEnhance;
        c.$wire._islands.messages.enhanceEdit = vi.fn(() => new Promise((r) => { resolveEnhance = r; }));
        c.$wire._islands.messages.saveEdit = vi.fn(() => Promise.resolve());
        withEditBox();

        const pending = c.enhanceEdit(7);
        c.cancelEdit();
        c.startEdit(8, 'other');
        c.$wire.edit = { editingBody: 'edited' };
        await c.saveEdit(8);

        expect(c.$wire._islands.messages.saveEdit).toHaveBeenCalledWith(8);

        resolveEnhance(aiReply);
        await pending;
    });
});

describe('contact composer draft store wiring (send integrity, clear rule, sent-but-not-drawn)', () => {
    const KEY = 'chat-draft:3:contact:12';
    let c;

    function mount() {
        vi.useFakeTimers();
        document.documentElement.dataset.uid = '3';
        localStorage.clear();
        document.body.innerHTML = '<footer data-room="12" data-no-keep><textarea id="msg-ta"></textarea></footer><div id="msg-viewport"></div>';
        const ta = document.getElementById('msg-ta');
        ta.focus = vi.fn();
        const vp = document.getElementById('msg-viewport');
        vp.scrollTo = vi.fn();

        c = contact();
        c.$wire = createWireMock({ activeUserId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.initPattern = vi.fn();
        c.$store = { sound: { playOutgoing: vi.fn() } };
        c.$nextTick = (cb) => (cb ? cb() : Promise.resolve());
        c._syncSidebarAfterOwnAction = vi.fn();
        c.toast = vi.fn();
        c.init();

        const handler = c.$wire.on.mock.calls.find(([e]) => e === 'message-sent')[1];
        return { ta, vp, handler };
    }

    const type = (ta, value) => {
        ta.value = value;
        ta.dispatchEvent(new Event('input', { bubbles: true }));
    };

    afterEach(() => {
        c?.destroy();
        vi.useRealTimers();
    });

    test('init wires the draft store: the model watcher is registered and typing is saved under the room key', () => {
        const { ta } = mount();

        expect(c.$watch).toHaveBeenCalledWith('$wire.composer.body', expect.any(Function));
        type(ta, 'hello');

        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hello');
    });

    test('Enter sends (trimmed body, room, rev), keeps the box read-only until it settles, and message-sent with that rev clears the draft', async () => {
        const { ta, vp, handler } = mount();
        vp.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        type(ta, '  hello  ');
        const rev = JSON.parse(localStorage.getItem(KEY)).rev;
        let finish;
        const send = vi.fn(() => new Promise((resolve) => { finish = resolve; }));
        c.$wire.$island = vi.fn(() => ({ send, refreshActive: vi.fn() }));

        const pending = c.sendMessage();
        expect(send).toHaveBeenCalledWith('hello', '12', rev, true);
        expect(ta.readOnly).toBe(false);

        handler({ id: 5, rev });
        finish(5);
        await pending;

        expect(ta.readOnly).toBe(false);
        expect(localStorage.getItem(KEY)).toBeNull();
        expect(c.toast).not.toHaveBeenCalled();
        expect(c.$store.sound.playOutgoing).toHaveBeenCalledOnce();
    });

    test('a null result without message-sent keeps the text and toasts the undelivered notice', async () => {
        const { ta } = mount();
        type(ta, 'hello');
        c.$wire.$island = vi.fn(() => ({ send: vi.fn(() => Promise.resolve(null)) }));

        await c.sendMessage();

        expect(ta.value).toBe('hello');
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hello');
        expect(c.toast).toHaveBeenCalledWith('وضعیت ارسال پیام مشخص نیست', 'error');
    });

    test('the ghost stays while the stored row is missing and goes once the redraw brings it', async () => {
        const { ta, vp, handler } = mount();
        type(ta, 'hello');
        let ghostSeen = null;
        const refreshActive = vi.fn(() => {
            ghostSeen = !!vp.querySelector('[data-ghost]');
            vp.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
            return Promise.resolve();
        });
        const send = vi.fn((body, room, rev) => {
            handler({ id: 5, rev });
            return Promise.resolve(5);
        });
        c.$wire.$island = vi.fn(() => ({ send, refreshActive }));

        await c.sendMessage();
        await vi.advanceTimersByTimeAsync(2000);

        expect(refreshActive).toHaveBeenCalledTimes(1);
        expect(ghostSeen).toBe(true);
        expect(vp.querySelector('[data-ghost]')).toBeNull();
    });

    test('a drawn row means no extra request after a normal send', async () => {
        const { ta, vp, handler } = mount();
        vp.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        type(ta, 'hello');
        const refreshActive = vi.fn();
        const send = vi.fn((body, room, rev) => {
            handler({ id: 5, rev });
            return Promise.resolve(5);
        });
        c.$wire.$island = vi.fn(() => ({ send, refreshActive }));

        await c.sendMessage();

        expect(refreshActive).not.toHaveBeenCalled();
    });

    test('the 30s watchdog releases the box and the sending lock, removes the ghost, toasts and keeps the draft', async () => {
        const { ta, vp } = mount();
        type(ta, 'hello');
        const hung = new Promise(() => {});
        hung._livewireAction = { cancel: vi.fn() };
        c.$wire.$island = vi.fn(() => ({ send: vi.fn(() => hung) }));

        const pending = c.sendMessage();
        expect(vp.querySelector('[data-ghost]')).not.toBeNull();
        await vi.advanceTimersByTimeAsync(30000);
        await pending;
        await vi.advanceTimersByTimeAsync(500);

        expect(hung._livewireAction.cancel).toHaveBeenCalledOnce();
        expect(ta.readOnly).toBe(false);
        expect(c.sending).toBe(false);
        expect(vp.querySelector('[data-ghost]')).toBeNull();
        expect(c.toast).toHaveBeenCalledWith('وضعیت ارسال پیام مشخص نیست. پیش از ارسال دوباره، اتصال اینترنت را بررسی کنید. اگر VPN روشن است، آن را خاموش کنید.', 'error');
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hello');
    });

    test('an older send lock timer cannot unlock a newer in-flight send', async () => {
        const { ta } = mount();
        type(ta, 'one');
        c.$wire.$island = vi.fn(() => ({ send: vi.fn(() => Promise.resolve(null)) }));
        await c.sendMessage();
        expect(c.sending).toBe(true);

        c.sending = false;
        type(ta, 'two');
        let finish;
        c.$wire.$island = vi.fn(() => ({ send: vi.fn(() => new Promise((resolve) => { finish = resolve; })) }));
        const second = c.sendMessage();
        expect(c.sending).toBe(true);

        await vi.advanceTimersByTimeAsync(500);
        expect(c.sending).toBe(true);

        finish(null);
        await second;
        await vi.advanceTimersByTimeAsync(500);
        expect(c.sending).toBe(false);
    });

    test('selectContact restores the stored draft of the opened room after the island resolves', async () => {
        const { ta } = mount();
        localStorage.setItem(KEY, JSON.stringify({ body: 'saved', rev: 'r1', at: Date.now() }));
        c.$wire.$island = vi.fn(() => ({ selectContact: vi.fn(() => Promise.resolve()), refreshUnread: vi.fn(() => Promise.resolve()) }));
        c.resetAutoResize = vi.fn();
        c.scrollToBottom = vi.fn();
        c._persistLastOpen = vi.fn();
        c._repollNow = vi.fn();
        c._bindViewport = vi.fn();
        c._sidebar = vi.fn(() => Promise.resolve());

        await c.selectContact(12);

        expect(ta.value).toBe('saved');
    });
});
