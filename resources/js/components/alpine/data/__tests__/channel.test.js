import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import channel from '../channel.js'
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

describe('channel() mentionMatches pure-logic filtering', () => {
    const names = ['Ali', 'Sara', 'Aliya', 'Bob', 'Alireza', 'Nina', 'Omid', 'Parsa', 'Reza', 'Sam'];

    const withMentions = (overrides = {}) => Object.assign(channel(), {
        $wire: { mentionMemberNames: names },
        mentionOpen: true,
        mentionQuery: '',
        ...overrides,
    });

    test('returns empty array when the picker is closed, regardless of query', () => {
        const c = withMentions({ mentionOpen: false, mentionQuery: 'ali' });
        expect(c.mentionMatches).toEqual([]);
    });

    test('returns the first 8 names unfiltered when the query is empty', () => {
        const c = withMentions();
        expect(c.mentionMatches).toEqual(names.slice(0, 8));
    });

    test('filters case-insensitively by substring match', () => {
        const c = withMentions({ mentionQuery: 'ali' });
        expect(c.mentionMatches).toEqual(['Ali', 'Aliya', 'Alireza']);
    });

    test('caps results at 8 even when more than 8 names match', () => {
        const manyAs = Array.from({ length: 12 }, (_, i) => `Ali${i}`);
        const c = withMentions({ $wire: { mentionMemberNames: manyAs }, mentionQuery: 'ali' });
        expect(c.mentionMatches).toHaveLength(8);
        expect(c.mentionMatches).toEqual(manyAs.slice(0, 8));
    });

    test('returns an empty array when nothing matches', () => {
        const c = withMentions({ mentionQuery: 'zzz' });
        expect(c.mentionMatches).toEqual([]);
    });
});

describe('channel() _overLimit', () => {
    test('allows a body at or under the 4000-char limit', () => {
        const c = channel();
        expect(c._overLimit('x'.repeat(4000))).toBe(false);
    });

    test('rejects and toasts a body over the 4000-char limit', () => {
        const c = channel();
        let toasted = null;
        window.addEventListener('toast', (e) => { toasted = e.detail; }, { once: true });

        expect(c._overLimit('x'.repeat(4001))).toBe(true);
        expect(toasted?.type).toBe('warning');
    });
});

describe('channel() detectMention — @-segment extraction while typing', () => {
    test('opens the picker on a bare @ preceded by whitespace/start-of-line', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.resetPollInterval = vi.fn();
        c.pingTyping = vi.fn();

        const ta = withTextarea('hi @al', 6);
        c.detectMention({ target: ta });

        expect(c.mentionOpen).toBe(true);
        expect(c.mentionQuery).toBe('al');
        expect(c.$wire.loadMentionMemberNames).toHaveBeenCalledOnce();
    });

    test('closes the picker when there is no @ before the cursor', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.resetPollInterval = vi.fn();
        c.pingTyping = vi.fn();
        c.mentionOpen = true;

        const ta = withTextarea('hello', 5);
        c.detectMention({ target: ta });

        expect(c.mentionOpen).toBe(false);
    });

    test('closes the picker once the @-segment contains whitespace (mention finished/abandoned)', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.resetPollInterval = vi.fn();
        c.pingTyping = vi.fn();
        c.mentionOpen = true;

        const ta = withTextarea('@ali done ', 10);
        c.detectMention({ target: ta });

        expect(c.mentionOpen).toBe(false);
    });

    test('closes the picker when the @ is not itself preceded by whitespace (e.g. an email-like token)', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.resetPollInterval = vi.fn();
        c.pingTyping = vi.fn();

        const ta = withTextarea('a@b', 3);
        c.detectMention({ target: ta });

        expect(c.mentionOpen).toBe(false);
    });

    test('does not re-fetch member names on every keystroke while already open', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.resetPollInterval = vi.fn();
        c.pingTyping = vi.fn();
        c.mentionOpen = true;

        const ta = withTextarea('@a', 2);
        c.detectMention({ target: ta });

        expect(c.$wire.loadMentionMemberNames).not.toHaveBeenCalled();
    });
});

describe('channel() onComposerKeydown — mention picker navigation + send-on-enter', () => {
    function withOpenPicker(matchCount) {
        const c = channel();
        c.mentionOpen = true;
        c.mentionActiveIndex = 0;
        Object.defineProperty(c, 'mentionMatches', { get: () => Array.from({ length: matchCount }, (_, i) => `n${i}`) });
        c.pickMention = vi.fn();
        c.sendMessage = vi.fn();
        return c;
    }

    const keyEvent = (key, shiftKey = false) => ({ key, shiftKey, preventDefault: vi.fn() });

    test('ArrowDown/ArrowUp wrap around the match list', () => {
        const c = withOpenPicker(3);
        c.onComposerKeydown(keyEvent('ArrowDown'));
        expect(c.mentionActiveIndex).toBe(1);
        c.onComposerKeydown(keyEvent('ArrowUp'));
        expect(c.mentionActiveIndex).toBe(0);
        c.onComposerKeydown(keyEvent('ArrowUp'));
        expect(c.mentionActiveIndex).toBe(2);
    });

    test('Enter/Tab pick the active match instead of sending', () => {
        const c = withOpenPicker(3);
        c.onComposerKeydown(keyEvent('Enter'));
        expect(c.pickMention).toHaveBeenCalledWith(0);
        expect(c.sendMessage).not.toHaveBeenCalled();
    });

    test('Escape closes the picker without picking', () => {
        const c = withOpenPicker(3);
        c.onComposerKeydown(keyEvent('Escape'));
        expect(c.mentionOpen).toBe(false);
        expect(c.pickMention).not.toHaveBeenCalled();
    });

    test('plain Enter (no shift, picker closed) sends the message', () => {
        const c = channel();
        c.sendMessage = vi.fn();
        c.onComposerKeydown(keyEvent('Enter'));
        expect(c.sendMessage).toHaveBeenCalledOnce();
    });

    test('Shift+Enter does not send (newline)', () => {
        const c = channel();
        c.sendMessage = vi.fn();
        c.onComposerKeydown(keyEvent('Enter', true));
        expect(c.sendMessage).not.toHaveBeenCalled();
    });

    test('an empty match list falls through to the plain-Enter send path even while "open"', () => {
        const c = withOpenPicker(0);
        c.onComposerKeydown(keyEvent('Enter'));
        expect(c.sendMessage).toHaveBeenCalledOnce();
    });
});

describe('channel() pickMention / openMentionPicker — textarea splice logic', () => {
    test('pickMention replaces the @query with the chosen name and repositions the caret', () => {
        const c = channel();
        c.$nextTick = (cb) => cb();
        Object.defineProperty(c, 'mentionMatches', { get: () => ['Alireza'] });
        const ta = withTextarea('hi @ali', 7);
        // wire:model mirrors composer.body onto the textarea reactively in the real browser;
        // simulate that sync so the caret math (which reads the post-splice ta.value) is testable.
        c.$wire = createWireMock({ set: vi.fn((path, value) => { if (path === 'composer.body') ta.value = value; }) });

        c.pickMention(0);

        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', 'hi @Alireza ', false);
        expect(c.mentionOpen).toBe(false);
        expect(ta.selectionStart).toBe('hi @Alireza '.length);
    });

    test('openMentionPicker inserts a leading @ (with a space if needed) and fetches member names', () => {
        const c = channel();
        c.$wire = createWireMock();
        const ta = withTextarea('hi', 2);

        c.openMentionPicker();

        expect(ta.value).toBe('hi @');
        expect(c.$wire.loadMentionMemberNames).toHaveBeenCalledOnce();
        expect(c.mentionOpen).toBe(true);
    });
});

describe('channel() island-scoped action wiring — wire-capture correctness', () => {
    test('doCancelInvite captures $wire ONCE and reuses it for both the cancelInvite call and the trailing sidebar refresh (the regression caught 2026-10-01)', async () => {
        const c = channel();
        const wire = installWireProbe(c);

        await c.doCancelInvite(1, 2);

        expect(wire._islands.messages.cancelInvite).toHaveBeenCalledWith(1, 2);
        expect(wire._islands.sidebar.refreshUnread).toHaveBeenCalledOnce();
    });

    test('closeCreate/leaveChannel/createChannel/joinChannel/toggleBrowse/openCreate each read this.$wire only ONCE and reuse it for both calls (toggleBrowse/openCreate fixed 2026-10-01, Fable-5 review)', async () => {
        for (const [method, args] of [['closeCreate', []], ['leaveChannel', [5]], ['createChannel', []], ['joinChannel', [5]], ['toggleBrowse', []], ['openCreate', []]]) {
            const c = channel();
            c.syncChannelCount = vi.fn();
            c.$nextTick = (cb) => cb();
            const wire = installWireProbe(c);

            await c[method](...args);

            expect(wire._islands.messages[method]).toHaveBeenCalled();
            expect(wire._islands.sidebar.refreshUnread).toHaveBeenCalledOnce();
        }
    });

    test('leaveChannel no longer gates on a native confirm() — confirmation now happens upstream via the shared open-confirmation modal before this method is ever invoked', async () => {
        const c = channel();
        global.confirm = () => false;
        const wire = installWireProbe(c);

        await c.leaveChannel(5);

        expect(wire._islands.messages.leaveChannel).toHaveBeenCalled();
    });

    test('leaveChannel guards a falsy id', async () => {
        const c = channel();
        const wire = installWireProbe(c);

        await c.leaveChannel(0);

        expect(wire.$island).not.toHaveBeenCalled();
    });

    test('backToList reads this.$wire only ONCE: sets mobileShowChat locally then island-scopes the backToList + sidebar refresh via that same reference', () => {
        const c = channel();
        const wire = installWireProbe(c);

        c.backToList();

        expect(wire.set).toHaveBeenCalledWith('mobileShowChat', false, false);
        expect(wire._islands.messages.backToList).toHaveBeenCalledOnce();
    });

    test('selectChannel resets per-channel UI state, clears the reply draft, then chains select → sidebar refresh → scroll', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.scheduleChipsFade = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        c.replyingTo = { id: 1 };
        c.activeSender = 'Ali';
        c.isEditing = true;
        c.aiAnswer = 'خلاصه';
        c.aiQuestion = 'کی؟';
        c.aiNote = 'ناقص';
        c.aiMessage = 'خطا';
        c.aiMeter = '<b>۱ / ۵</b>';
        c.aiSoft = true;
        c.aiBusy = true;

        await c.selectChannel(5);

        expect(c.replyingTo).toBeNull();
        expect(c.activeSender).toBeNull();
        expect(c.isEditing).toBe(false);
        expect(c).toMatchObject({ aiAnswer: '', aiQuestion: '', aiNote: '', aiMessage: '', aiSoft: false, aiBusy: false });
        expect(c.aiMeter).toBe('<b>۱ / ۵</b>');
        expect(c.$wire.cancelReply).toHaveBeenCalledOnce();
        expect(c.$wire._islands.messages.selectChannel).toHaveBeenCalledWith(5);
        expect(c.$wire._islands.sidebar.refreshUnread).toHaveBeenCalledOnce();
    });

    test('selectChannel swallows a switch that was given up, and unlocks', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c._switchCall = vi.fn(() => Promise.reject(new Error('switch timeout')));

        await expect(c.selectChannel(5)).resolves.toBeUndefined();
        expect(c._switching).toBeNull();
    });

    test('selectChannel ignores a click on the open channel unless the browse or create view is showing', async () => {
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: 3, mobileShowChat: true, browseMode: false, createMode: false });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.scheduleChipsFade = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();

        await c.selectChannel(3);
        expect(c.$wire._islands.messages.selectChannel).not.toHaveBeenCalled();

        c.$wire.browseMode = true;
        await c.selectChannel(3);
        expect(c.$wire._islands.messages.selectChannel).toHaveBeenCalledWith(3);
    });

    test('a failed send keeps the reply preview and only message-sent clears it', async () => {
        const c = channel();
        c.$wire = createWireMock({ composer: { attachments: [] } });
        c.$wire._islands.messages = { send: vi.fn(() => Promise.resolve()) };
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c._syncSidebarAfterOwnAction = vi.fn();
        c.scrollToBottom = vi.fn();
        c.replyingTo = { id: 4 };
        const el = document.createElement('textarea');
        el.value = 'سلام';
        vi.spyOn(document, 'getElementById').mockReturnValue(el);

        await c.sendMessage();

        expect(c.replyingTo).toEqual({ id: 4 });
        document.getElementById.mockRestore();
    });

    test('onComposerKeydown ignores Enter while an IME is composing a word and sends on the next Enter', () => {
        const c = channel();
        c.sendMessage = vi.fn();
        const press = (isComposing) => ({ key: 'Enter', shiftKey: false, isComposing, preventDefault: vi.fn() });

        c.onComposerKeydown(press(true));
        expect(c.sendMessage).not.toHaveBeenCalled();

        c.onComposerKeydown(press(false));
        expect(c.sendMessage).toHaveBeenCalledOnce();
    });

    test('backToList cancels a room switch still waiting for a send', async () => {
        const c = channel();
        c.$wire = createWireMock({ composer: { attachments: [] } });
        c.$nextTick = (cb) => cb();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();
        let settle;
        c._sendInflight = new Promise((resolve) => { settle = resolve; });

        const switching = c.selectChannel(5);
        c.backToList();
        settle();
        await switching;

        expect(c.$wire._islands.messages.backToList).toHaveBeenCalledOnce();
        expect(c.$wire._islands.messages.selectChannel).not.toHaveBeenCalled();
    });

    test('backToList asks for a second press before dropping an unsaved inline edit', () => {
        const c = channel();
        c.$wire = createWireMock({ composer: { attachments: [] } });
        c.toast = vi.fn();
        c.isEditing = true;
        c.editingMsgId = 3;
        c.editingOriginal = 'original';
        c.editingBody = 'changed';

        c.backToList();
        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.$wire.set).not.toHaveBeenCalled();

        c.backToList();
        expect(c.$wire.set).toHaveBeenCalledWith('mobileShowChat', false, false);
    });

    test('selectChannel guards a falsy id', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c._repollNow = vi.fn();
        await c.selectChannel(0);
        expect(c.$wire.$island).not.toHaveBeenCalled();
    });

    test('selectChannel ignores a stale response once a newer selection has superseded it (race-condition guard, fixed 2026-10-05): switching channels quickly no longer lets an earlier, slower response re-bind the viewport/scroll after a later one already has', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c._bindViewport = vi.fn();
        c.scrollToBottom = vi.fn();
        c.scheduleChipsFade = vi.fn();
        c.resetAutoResize = vi.fn();
        c._repollNow = vi.fn();

        const flush = async () => { for (let i = 0; i < 6; i++) await Promise.resolve(); };

        let resolveStale;
        c.$wire._islands.messages = {
            selectChannel: vi.fn((id) => id === 5 ? new Promise((r) => { resolveStale = r; }) : Promise.resolve()),
        };

        c.selectChannel(5);
        await flush();
        await c.selectChannel(6);
        await flush();

        const callsAfterFreshSelection = c._bindViewport.mock.calls.length;
        expect(callsAfterFreshSelection).toBeGreaterThan(0);

        resolveStale();
        await flush();

        expect(c._bindViewport).toHaveBeenCalledTimes(callsAfterFreshSelection);
    });
});

describe('channel() edit flow', () => {
    test('startEdit populates local edit state and marks the edit without a request', () => {
        const c = channel();
        c.$wire = createWireMock();

        c.startEdit(7, 'original body');

        expect(c.isEditing).toBe(true);
        expect(c.editingMsgId).toBe(7);
        expect(c.editingBody).toBe('original body');
        expect(c.editingOriginal).toBe('original body');
        expect(c.$wire.cancelReply).toHaveBeenCalledOnce();
        expect(c.$wire.editingMsg).toEqual({ id: 7, body: 'original body' });
        expect(c.$wire.editMessage).not.toHaveBeenCalled();
    });

    test('cancelEdit clears all four edit fields and notifies the server', () => {
        const c = channel();
        c.$wire = createWireMock();
        Object.assign(c, { isEditing: true, editingMsgId: 7, editingBody: 'x', editingOriginal: 'x' });

        c.cancelEdit();

        expect(c.isEditing).toBe(false);
        expect(c.editingMsgId).toBeNull();
        expect(c.editingBody).toBe('');
        expect(c.editingOriginal).toBe('');
        expect(c.$wire.cancelEdit).toHaveBeenCalledOnce();
    });

    test('startEdit is ignored while a save is pending, or a send is pending with a box already open', () => {
        const c = channel();
        c.$wire = createWireMock();

        c._savingEdit = true;
        c.startEdit(7, 'a');
        expect(c.editingMsgId).toBeNull();

        c._savingEdit = false;
        c.sending = true;
        c.startEdit(7, 'a');
        expect(c.editingMsgId).toBe(7);

        c.startEdit(8, 'b');
        expect(c.editingMsgId).toBe(7);
    });

    test('saveEdit refuses a blank text and keeps the box open', async () => {
        const c = channel();
        c.$wire = createWireMock();
        Object.assign(c, { isEditing: true, editingMsgId: 7, editingBody: '   ', editingOriginal: 'old' });
        c.toast = vi.fn();

        await c.saveEdit(7);

        expect(c.$wire.$island).not.toHaveBeenCalled();
        expect(c.isEditing).toBe(true);
        expect(c.toast).toHaveBeenCalledOnce();
    });

    test('saveEdit on an unchanged body cancels the editor without calling the server', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.editingMsgId = 7;
        c.isEditing = true;
        c.editingOriginal = 'same';
        c.editingBody = 'same';

        await c.saveEdit(7);

        expect(c.$wire.$island).not.toHaveBeenCalled();
        expect(c.isEditing).toBe(false);
        expect(c.$wire.cancelEdit).toHaveBeenCalledOnce();
    });

    test('saveEdit ignores a second call while the first save is in flight', async () => {
        const c = channel();
        let resolveSave;
        c.$wire = createWireMock();
        c.$wire._islands.messages = { saveEdit: vi.fn(() => new Promise((r) => { resolveSave = r; })) };
        c._syncSidebarAfterOwnAction = vi.fn();
        c.editingMsgId = 7;
        c.editingOriginal = 'old';
        c.editingBody = 'new';

        const first = c.saveEdit(7);
        await c.saveEdit(7);
        resolveSave();
        await first;

        expect(c.$wire._islands.messages.saveEdit).toHaveBeenCalledOnce();
    });

    test('saveEdit no-ops for a stale id or an over-limit body', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.editingMsgId = 7;
        c.editingOriginal = 'same';
        c.editingBody = 'same';

        await c.saveEdit(999); // stale id
        expect(c.$wire.$island).not.toHaveBeenCalled();

        c.editingBody = 'x'.repeat(4001);
        c.toast = vi.fn();
        await c.saveEdit(7);
        expect(c.$wire.$island).not.toHaveBeenCalled();
        expect(c.toast).toHaveBeenCalledWith('متن پیام نباید بیشتر از ۴۰۰۰ کاراکتر باشد.', 'warning');
    });

    test('saveEdit reads this.$wire for the capture + the internal _isl() helper (2 pre-await reads, both the same object) then syncs the sidebar with that captured reference — never a 3rd, post-await read', async () => {
        const c = channel();
        const wire = installWireProbe(c, {}, 2);
        c._syncSidebarAfterOwnAction = vi.fn();
        c.editingMsgId = 7;
        c.editingOriginal = 'old';
        c.editingBody = 'new';
        c.isEditing = true;
        c.aiEditNote = 'x';
        c.aiEditMeter = '<i></i>';

        await c.saveEdit(7);

        expect(wire._islands.messages.saveEdit).toHaveBeenCalledWith(7, 'new');
        expect(c._syncSidebarAfterOwnAction).toHaveBeenCalledWith(wire);
        expect(c.isEditing).toBe(false);
        expect(c.aiEditNote).toBe('');
        expect(c.aiEditMeter).toBe('');
    });

    test('saveEdit toasts a generic error if the island call rejects', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$wire._islands.messages = { saveEdit: vi.fn(() => Promise.reject(new Error('boom'))) };
        c.toast = vi.fn();
        c.editingMsgId = 7;
        c.editingOriginal = 'old';
        c.editingBody = 'new';

        await c.saveEdit(7);

        expect(c.toast).toHaveBeenCalledWith('ذخیرهٔ ویرایش تأیید نشد. پیش از تلاش دوباره، اتصال اینترنت را بررسی کنید.', 'error');
    });
});

describe('channel() smart edit — shared aiEdit mixin', () => {
    test('wires the mixin state and methods', () => {
        const c = channel();

        expect(c.aiEditBusy).toBe(false);
        expect(c.aiEditMeter).toBe('');
        expect(typeof c.enhanceEdit).toBe('function');
        expect(typeof c.enhanceFromMenu).toBe('function');
        expect(typeof c.resetAiEdit).toBe('function');
    });

    test('hooks return the edited id only while editing, and the edit box textarea', () => {
        const c = channel();
        expect(c.aiEditCurrentId()).toBeNull();

        c.editingMsgId = 7;
        expect(c.aiEditCurrentId()).toBeNull();
        c.isEditing = true;
        expect(c.aiEditCurrentId()).toBe(7);

        const box = document.createElement('div');
        box.setAttribute('data-edit-box', '7');
        const ta = document.createElement('textarea');
        box.appendChild(ta);
        document.body.appendChild(box);
        expect(c.aiEditBox(7)).toBe(ta);
        box.remove();
    });

    test('aiEditApply writes the suggestion into the editing body', () => {
        const c = channel();
        c.aiEditApply('بهبود متن');
        expect(c.editingBody).toBe('بهبود متن');
    });

    test('startEdit and cancelEdit reset the AI note and ok flag', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.aiEditNote = 'x';
        c.aiEditOk = true;
        c.startEdit(7, 'body');
        expect(c.aiEditNote).toBe('');
        expect(c.aiEditOk).toBe(false);

        c.aiEditNote = 'y';
        c.aiEditOk = true;
        c.cancelEdit();
        expect(c.aiEditNote).toBe('');
        expect(c.aiEditOk).toBe(false);
    });

    test('a server-confirmed save clears the AI state through the editingMsg watcher path', () => {
        const c = channel();
        c.aiEditNote = 'x';
        c.aiEditOk = true;

        c._clearEdit();

        expect(c.aiEditNote).toBe('');
        expect(c.aiEditOk).toBe(false);
    });

    test('enhanceEdit rewrites the draft through the channel island and the editing body', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$wire._islands.messages.enhanceEdit = vi.fn(() => Promise.resolve({ answer: 'بهبود متن', note: 'ok', soft: false, meter: '<i></i>' }));
        c.startEdit(7, 'متن خام');
        const box = document.createElement('div');
        box.setAttribute('data-edit-box', '7');
        const ta = document.createElement('textarea');
        ta.value = 'متن خام';
        ta.focus = vi.fn();
        box.appendChild(ta);
        document.body.appendChild(box);

        await c.enhanceEdit(7);

        expect(c.$wire._islands.messages.enhanceEdit).toHaveBeenCalledWith(7, 'متن خام');
        expect(c.editingBody).toBe('بهبود متن');
        expect(c.aiEditOk).toBe(true);
        expect(c.aiEditMeter).toBe('<i></i>');
        box.remove();
    });
});

describe('channel() reply/delete/sender-filter state', () => {
    test('startReply sets the reply draft, clears the quote chip, and focuses the composer', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => cb();
        const ta = withTextarea();

        c.startReply(3, 'Ali', 'hello');

        expect(c.replyingTo).toEqual({ id: 3, sender: { name: 'Ali' }, body: 'hello' });
        expect(c.$wire.composer.replyToId).toBe(3);
        expect(c.$wire.replyTo).not.toHaveBeenCalled();
        expect(c.$wire.cancelEdit).toHaveBeenCalledOnce();
        expect(ta.focus).toHaveBeenCalledOnce();
    });

    test('confirmDelete sets deletingId and clears any in-progress reply/edit', () => {
        const c = channel();
        c.replyingTo = { id: 1 };
        c.isEditing = true;
        c.confirmDelete(9);
        expect(c.deletingId).toBe(9);
        expect(c.replyingTo).toBeNull();
        expect(c.isEditing).toBe(false);
    });

    test('clearSenderFilter is a no-op when no sender is active, otherwise clears it via the messages island', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => cb();
        c.scrollToBottom = vi.fn();

        await c.clearSenderFilter();
        expect(c.$wire.$island).not.toHaveBeenCalled();

        c.activeSender = 'Ali';
        await c.clearSenderFilter();
        expect(c.activeSender).toBeNull();
        expect(c.$wire._islands.messages.clearFocus).toHaveBeenCalledOnce();
    });

    test('toggleActions opens then closes the same row', () => {
        const c = channel();
        c.toggleActions(5);
        expect(c.openActionsId).toBe(5);
        c.toggleActions(5);
        expect(c.openActionsId).toBeNull();
    });

    test('closeOverlays routes create/browse-mode exit through the island-scoped wrappers, never a bare $wire.set (fixed 2026-10-01, Fable-5 review — a bare set() skips the island, leaving the pane stuck on screen)', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.closeCreate = vi.fn();
        c.toggleBrowse = vi.fn();
        c.$wire.set.mockClear();

        c.$wire.createMode = false;
        c.$wire.browseMode = false;
        c.closeOverlays();
        expect(c.closeCreate).not.toHaveBeenCalled();
        expect(c.toggleBrowse).not.toHaveBeenCalled();

        c.$wire.createMode = true;
        c.closeOverlays();
        expect(c.closeCreate).toHaveBeenCalledOnce();

        c.$wire.createMode = false;
        c.$wire.browseMode = true;
        c.closeOverlays();
        expect(c.toggleBrowse).toHaveBeenCalledOnce();

        expect(c.$wire.set).not.toHaveBeenCalledWith('createMode', false);
        expect(c.$wire.set).not.toHaveBeenCalledWith('browseMode', false);
    });

    test('closeOverlays reports whether any layer was open so Escape can leave maximize alone', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$wire.createMode = false;
        c.$wire.browseMode = false;

        expect(c.closeOverlays()).toBe(false);

        c.showInfo = true;
        expect(c.closeOverlays()).toBe(true);
        expect(c.showInfo).toBe(false);

        c.typeFilterOpen = true;
        expect(c.closeOverlays()).toBe(true);
        expect(c.typeFilterOpen).toBe(false);

        c.replyingTo = { id: 1 };
        expect(c.closeOverlays()).toBe(true);

        c.isEditing = true;
        expect(c.closeOverlays()).toBe(true);
    });
});

describe('channel() _bindViewport — re-binds across channel switches instead of going stale (fixed 2026-10-01)', () => {
    test('sets _msgViewportEl to null without throwing when #msg-viewport is absent (e.g. mounted with no channel open)', () => {
        const c = channel();
        expect(() => c._bindViewport()).not.toThrow();
        expect(c._msgViewportEl).toBeNull();
    });

    test('binds to #msg-viewport once it exists — the exact case that was broken: nothing open at mount, a channel opened afterward', () => {
        const c = channel();
        c._bindViewport();
        expect(c._msgViewportEl).toBeNull();

        const vp = withViewport();
        c._bindViewport();

        expect(c._msgViewportEl).toBe(vp);
    });

    test('re-binding to a NEW #msg-viewport (channel closed, a different one reopened) points at the new element, not the stale detached one', () => {
        const c = channel();
        const first = withViewport();
        c._bindViewport();
        expect(c._msgViewportEl).toBe(first);

        first.remove();
        const second = withViewport();
        c._bindViewport();

        expect(c._msgViewportEl).toBe(second);
        expect(c._msgViewportEl).not.toBe(first);
    });

    test('re-binding does not stack a second scroll listener on the same element (would otherwise double-fire loadOlder on one scroll)', async () => {
        const c = channel();
        c.$wire = createWireMock({ hasOlder: true });
        const vp = withViewport();
        let top = 200;
        Object.defineProperties(vp, {
            scrollTop: { get: () => top, configurable: true },
            scrollHeight: { value: 1000, configurable: true },
            clientHeight: { value: 500, configurable: true },
        });

        c._bindViewport();
        c._bindViewport(); // re-bind to the SAME element — must replace, not add, the listener

        top = 10;
        vp.dispatchEvent(new Event('scroll'));
        await new Promise((r) => setTimeout(r, 10));

        expect(c.$wire._islands.messages.loadOlder).toHaveBeenCalledTimes(1);
    });

    test("init() binds the viewport on mount", () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.$nextTick = (cb) => cb?.();
        const vp = withViewport();

        c.init();

        expect(c._msgViewportEl).toBe(vp);
        c.destroy();
    });

    test('backToList clears _msgViewportEl so stale-element reads cannot happen while no channel is open', () => {
        const c = channel();
        c.$wire = createWireMock();
        c._msgViewportEl = withViewport();

        c.backToList();

        expect(c._msgViewportEl).toBeNull();
    });
});

describe('channel() chip auto-fade', () => {
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    test('scheduleChipsFade hides the chip strip after 3s; revealChips cancels a pending fade', () => {
        const c = channel();
        c.scheduleChipsFade();
        expect(c.chipsVisible).toBe(true);

        vi.advanceTimersByTime(3000);
        expect(c.chipsVisible).toBe(false);

        c.chipsVisible = true;
        c.scheduleChipsFade();
        c.revealChips();
        vi.advanceTimersByTime(3000);
        expect(c.chipsVisible).toBe(true);
    });
});

describe('channel() DOM read helpers', () => {
    test('syncChannelCount reads data-channel-count, defaulting to 0 when absent/invalid', () => {
        const c = channel();
        expect(() => c.syncChannelCount()).not.toThrow();
        expect(c.channelCount).toBe(0);

        const el = document.createElement('div');
        el.setAttribute('data-channel-count', '7');
        document.body.appendChild(el);
        c.syncChannelCount();
        expect(c.channelCount).toBe(7);
    });

    test('syncPushNotify fires a push notification only when unread count increased since last check, and also plays the unscoped incoming sound while no channel is open', () => {
        const c = channel();
        c.$wire = { activeChannelId: null };
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '2');
        document.body.appendChild(el);

        c.syncPushNotify();
        expect(c.$store.push.notify).not.toHaveBeenCalled();
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();

        el.setAttribute('data-total-unread', '5');
        c.syncPushNotify();
        expect(c.$store.push.notify).toHaveBeenCalledOnce();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledExactlyOnceWith(null, 'channel');

        el.setAttribute('data-total-unread', '5');
        c.syncPushNotify();
        expect(c.$store.push.notify).toHaveBeenCalledOnce();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
    });

    test('syncPushNotify leaves the sound to _pollTick while a channel IS open (the open-thread rule owns it)', () => {
        const c = channel();
        c.$wire = { activeChannelId: 9 };
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '2');
        document.body.appendChild(el);

        c.syncPushNotify();
        el.setAttribute('data-total-unread', '5');
        c.syncPushNotify();

        expect(c.$store.push.notify).toHaveBeenCalledOnce();
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('the incoming sound cannot play twice within 1500 ms across syncPushNotify and _pollTick, and plays again afterwards', async () => {
        vi.useFakeTimers();
        vi.setSystemTime(10_000);
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: 9 });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.$store = { push: { notify: vi.fn() }, sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const el = document.createElement('div');
        el.setAttribute('data-total-unread', '1');
        document.body.appendChild(el);
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="channel-message-1" class="justify-start"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;
        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="channel-message-1" class="justify-start"></div><div data-rf="channel-message-2" class="justify-end"></div>';
                return Promise.resolve();
            }),
        };

        c.syncPushNotify();
        el.setAttribute('data-total-unread', '2');
        c.syncPushNotify();
        await c._pollTick();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();

        c._ringIncoming(9);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();

        vi.setSystemTime(11_600);
        c._ringIncoming(9);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledTimes(2);
        vi.useRealTimers();
    });

    test('_lastMessageIsMine reads the last row\'s justify-start class (the is_mine convention)', () => {
        const c = channel();
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="channel-message-1" class="justify-end"></div><div data-rf="channel-message-2" class="justify-start"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;
        expect(c._lastMessageIsMine()).toBe(true);

        vp.innerHTML = '<div data-rf="channel-message-1" class="justify-end"></div>';
        expect(c._lastMessageIsMine()).toBe(false);

        c._msgViewportEl = null;
        expect(c._lastMessageIsMine()).toBe(false);
    });

    test('_pollTick plays the scoped incoming sound when the open thread\'s last message changes to one that is not mine', async () => {
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: 9 });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="channel-message-1" class="justify-start"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="channel-message-1" class="justify-start"></div><div data-rf="channel-message-2" class="justify-end"></div>';
                return Promise.resolve();
            }),
        };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).toHaveBeenCalledExactlyOnceWith(9, 'channel');
        expect(c.$wire.markRead).toHaveBeenCalledExactlyOnceWith(9);
    });

    test('_pollTick does NOT play the incoming sound when the new last message is mine (own just-sent message, already covered by the message-sent/playOutgoing path)', async () => {
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: 9 });
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c.scrollToBottom = vi.fn();
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="channel-message-1" class="justify-end"></div>';
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="channel-message-1" class="justify-end"></div><div data-rf="channel-message-2" class="justify-start"></div>';
                return Promise.resolve();
            }),
        };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('_pollTick does NOT play the incoming sound when the channel\'s last message is simply deleted, leaving it empty (fixed 2026-10-05: lastAfter being null is a removal, not an arrival)', async () => {
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: 9 });
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="channel-message-1" class="justify-end"></div>';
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
        expect(c.$wire.markRead).not.toHaveBeenCalled();
    });

    test('_pollTick does NOT play the incoming sound on the first tick after opening a thread (lastBefore is null — ambiguous "just loaded" vs "new message")', async () => {
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: 9 });
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
        const vp = document.createElement('div');
        document.body.appendChild(vp);
        c._msgViewportEl = vp;

        c.$wire._islands.messages = {
            refreshActive: vi.fn(() => {
                vp.innerHTML = '<div data-rf="channel-message-1" class="justify-start"></div>';
                return Promise.resolve();
            }),
        };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('_pollTick does nothing sound-related while no channel is open', async () => {
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: null });
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };

        await c._pollTick();

        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });
});

describe('channel() last-open-channel persistence (added 2026-10-05; load-time restore removed 2026-12-06)', () => {
    const KEY = 'last:channel:9';
    const MAX_KEY = 'max:channel:9';

    beforeEach(() => { document.documentElement.dataset.uid = '9'; });

    afterEach(() => {
        delete document.documentElement.dataset.uid;
        try { localStorage.removeItem(KEY); } catch {}
        try { localStorage.removeItem(MAX_KEY); } catch {}
    });

    test('selectChannel persists the selected id under last:channel:<uid>', () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$nextTick = (cb) => { cb(); return Promise.resolve(); };
        c._repollNow = vi.fn();

        c.selectChannel(5);

        expect(localStorage.getItem(KEY)).toBe('5');
    });

    test('backToList (the header close / mobile back button) forgets the stored id so a reload does not reopen the channel', () => {
        localStorage.setItem(KEY, '5');
        const c = channel();
        c.$wire = createWireMock();

        c.backToList();

        expect(localStorage.getItem(KEY)).toBeNull();
    });

    test('init never reopens the stored id (a slow load must not override the room the user picked) and still applies maximize once', () => {
        localStorage.setItem(KEY, '5');
        localStorage.setItem(MAX_KEY, '1');
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.initMaximize = vi.fn();
        c.$nextTick = (cb) => cb?.();
        c.selectChannel = vi.fn(() => Promise.resolve());

        c.init();

        expect(c.selectChannel).not.toHaveBeenCalled();
        expect(c.initMaximize).toHaveBeenCalledOnce();
        c.destroy();
    });
});

describe('channel() scroll behaviour — programmatic guard, upward-only auto-load, newBelow, resize re-pin', () => {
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

    test('_bindViewport ignores programmatic scrolls (no loadOlder call, openActionsId and quoteChip untouched, showScrollFab still recomputed)', async () => {
        const c = channel();
        c.$wire = createWireMock({ hasOlder: true, activeChannelId: 9 });
        c.$nextTick = () => Promise.resolve();
        const { vp, s } = bound(c);
        c.openActionsId = 7;
        c.quoteChip.visible = true;
        c.markProgrammaticScroll();

        s.top = 10;
        s.sh = 5000;
        vp.dispatchEvent(new Event('scroll'));
        await frame();

        expect(c.$wire.$island('messages').loadOlder).not.toHaveBeenCalled();
        expect(c.openActionsId).toBe(7);
        expect(c.quoteChip.visible).toBe(true);
        expect(c.showScrollFab).toBe(true);
    });

    test('_bindViewport auto-loads only when scrolling up', async () => {
        const c = channel();
        c.$wire = createWireMock({ hasOlder: true, activeChannelId: 9 });
        c.$nextTick = () => Promise.resolve();
        const { vp, s } = bound(c, { top: 10 });

        s.top = 20;
        vp.dispatchEvent(new Event('scroll'));
        await frame();
        expect(c.$wire.$island('messages').loadOlder).not.toHaveBeenCalled();

        s.top = 5;
        vp.dispatchEvent(new Event('scroll'));
        await frame();
        expect(c.$wire._islands.messages.loadOlder).toHaveBeenCalledTimes(1);
    });

    describe('downward auto-load of newer messages (anchor mode)', () => {
        function nearBottom(wireProps = {}) {
            const c = channel();
            c.$wire = createWireMock({ hasNewer: true, activeChannelId: 9, ...wireProps });
            c.$nextTick = () => Promise.resolve();
            const { vp, s } = bound(c, { top: 400 });
            const scrollTo = async (top) => { s.top = top; vp.dispatchEvent(new Event('scroll')); await frame(); };
            return { c, scrollTo };
        }

        test('scrolling down near the bottom calls loadNewer once, even across repeated events while it is in flight', async () => {
            const { c, scrollTo } = nearBottom();
            c.$wire._islands.messages = { loadNewer: vi.fn(() => new Promise(() => {})) };

            await scrollTo(450);
            await scrollTo(460);

            expect(c.$wire._islands.messages.loadNewer).toHaveBeenCalledTimes(1);
            expect(c._loadingNewer).toBe(true);
        });

        test('does not fire while the scroll is programmatic', async () => {
            const { c, scrollTo } = nearBottom();
            c.markProgrammaticScroll();

            await scrollTo(450);

            expect(c.$wire.$island('messages').loadNewer).not.toHaveBeenCalled();
            clearTimeout(c._scrollSettleTimer);
        });

        test('does not fire while a newer load is already running', async () => {
            const { c, scrollTo } = nearBottom();
            c._loadingNewer = true;

            await scrollTo(450);

            expect(c.$wire.$island('messages').loadNewer).not.toHaveBeenCalled();
        });

        test('does not fire when hasNewer is false, when scrolling up, or when far from the bottom', async () => {
            const off = nearBottom({ hasNewer: false });
            await off.scrollTo(450);
            expect(off.c.$wire.$island('messages').loadNewer).not.toHaveBeenCalled();

            const up = nearBottom();
            await up.scrollTo(390);
            expect(up.c.$wire.$island('messages').loadNewer).not.toHaveBeenCalled();

            const far = nearBottom();
            await far.scrollTo(410);
            expect(far.c.$wire.$island('messages').loadNewer).not.toHaveBeenCalled();
        });
    });

    test('reaching the bottom with newBelow > 0 calls markRead once and zeroes newBelow', async () => {
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: 9 });
        const { vp, s } = bound(c);
        c.newBelow = 2;

        s.top = 500;
        vp.dispatchEvent(new Event('scroll'));
        await frame();
        vp.dispatchEvent(new Event('scroll'));
        await frame();

        expect(c.newBelow).toBe(0);
        expect(c.$wire.markRead).toHaveBeenCalledExactlyOnceWith(9);
    });

    test('_bindViewport reacts to a bubbling programmatic-scroll event', () => {
        const c = channel();
        const { vp } = bound(c);
        const child = document.createElement('div');
        vp.appendChild(child);

        child.dispatchEvent(new CustomEvent('programmatic-scroll', { bubbles: true }));

        expect(c._programmaticScroll).toBe(true);
        clearTimeout(c._scrollSettleTimer);
    });

    test('scrollToMessage marks the jump programmatic', () => {
        const c = channel();
        c.$wire = createWireMock();
        const row = document.createElement('div');
        row.setAttribute('data-rf', 'channel-message-9');
        row.scrollIntoView = vi.fn();
        document.body.appendChild(row);

        c.scrollToMessage(9);

        expect(c._programmaticScroll).toBe(true);
        clearTimeout(c._scrollSettleTimer);
    });

    describe('_pollTick incoming', () => {
        function threadWith(c, s) {
            const vp = withViewport();
            vp.innerHTML = '<div data-rf="channel-message-1" class="justify-start"></div>';
            Object.defineProperties(vp, {
                scrollTop: { value: s.top, configurable: true },
                scrollHeight: { value: s.sh, configurable: true },
                clientHeight: { value: s.ch, configurable: true },
            });
            c._msgViewportEl = vp;
            c.$wire = createWireMock({ activeChannelId: 9 });
            c.$nextTick = sync;
            c.scrollToBottom = vi.fn();
            c.$store = { sound: { playIncoming: vi.fn(), isMuted: () => false } };
            c.$wire._islands.messages = {
                refreshActive: vi.fn(() => {
                    vp.innerHTML = '<div data-rf="channel-message-1" class="justify-start"></div><div data-rf="channel-message-2" class="justify-end"></div><div data-rf="channel-message-3" class="justify-end"></div>';
                    return Promise.resolve();
                }),
            };
        }

        test('near the bottom: scrolls smoothly and marks read', async () => {
            const c = channel();
            threadWith(c, { top: 480, sh: 1000, ch: 500 });

            await c._pollTick();

            expect(c.scrollToBottom).toHaveBeenCalledWith(true);
            expect(c.$wire.markRead).toHaveBeenCalledExactlyOnceWith(9);
            expect(c.newBelow).toBe(0);
        });

        test('scrolled up: counts the new rows into newBelow and does not mark read or scroll', async () => {
            const c = channel();
            threadWith(c, { top: 0, sh: 1000, ch: 500 });

            await c._pollTick();

            expect(c.newBelow).toBe(2);
            expect(c.$wire.markRead).not.toHaveBeenCalled();
            expect(c.scrollToBottom).not.toHaveBeenCalled();
        });

        test('a last-message change equal to _selfMarker (a loadNewer straddling the poll) neither rings, badges, nor scrolls', async () => {
            const c = channel();
            threadWith(c, { top: 0, sh: 1000, ch: 500 });
            c._selfMarker = 'channel-message-3';

            await c._pollTick();

            expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
            expect(c.newBelow).toBe(0);
            expect(c.scrollToBottom).not.toHaveBeenCalled();
        });

        test('a last-message change that differs from _selfMarker still rings', async () => {
            const c = channel();
            threadWith(c, { top: 480, sh: 1000, ch: 500 });
            c._selfMarker = 'channel-message-2';

            await c._pollTick();

            expect(c.$store.sound.playIncoming).toHaveBeenCalledExactlyOnceWith(9, 'channel');
        });
    });

    test('selectChannel scrolls instantly in the first then (before the sidebar refresh) and resets showScrollFab/newBelow', async () => {
        const c = channel();
        c.$wire = createWireMock();
        c.$nextTick = sync;
        c._bindViewport = vi.fn();
        c.resetAutoResize = vi.fn();
        c.scheduleChipsFade = vi.fn();
        c._repollNow = vi.fn();
        c.showScrollFab = true;
        c.newBelow = 3;
        const order = [];
        c.scrollToBottom = vi.fn(() => order.push('scroll'));
        c.$wire._islands.sidebar = { refreshUnread: vi.fn(() => { order.push('sidebar'); return Promise.resolve(); }) };

        await c.selectChannel(5);

        expect(c.scrollToBottom).toHaveBeenCalledExactlyOnceWith(false);
        expect(c.showScrollFab).toBe(false);
        expect(c.newBelow).toBe(0);
        expect(order).toEqual(['scroll', 'sidebar']);
    });

    test('sendMessage scrolls once after the island call resolves and the message-sent handler no longer scrolls', async () => {
        vi.useFakeTimers();
        const c = channel();
        c.$wire = createWireMock({ activeChannelId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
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
            const c = channel();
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
            const c = channel();
            bound(c);
            c._bindViewport();

            expect(instances).toHaveLength(2);
            expect(instances[0].disconnect).toHaveBeenCalledOnce();
        });
    });
});

describe('channel() selectionchange → quote chip (skip-idle-frame guard)', () => {
    let c, selection;

    const fire = () => document.dispatchEvent(new Event('selectionchange'));

    beforeEach(() => {
        vi.useFakeTimers();
        selection = { isCollapsed: true, rangeCount: 0 };
        vi.spyOn(globalThis, 'getSelection').mockImplementation(() => selection);
        c = channel();
        c.$wire = createWireMock({ activeChannelId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
        c.initMaximize = vi.fn();
        c.$nextTick = (cb) => cb?.();
        c.init();
        c._selectionChip = vi.fn(() => undefined);
    });

    afterEach(() => {
        c.destroy();
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    test('a collapsed selection while the chip is hidden schedules nothing', () => {
        fire();
        vi.advanceTimersByTime(50);

        expect(c._selectionChip).not.toHaveBeenCalled();
    });

    test('a non-collapsed selection schedules exactly one update however many events fire before the frame', () => {
        selection = { isCollapsed: false, rangeCount: 1 };

        fire();
        fire();
        fire();
        vi.advanceTimersByTime(50);

        expect(c._selectionChip).toHaveBeenCalledOnce();
    });

    test('a collapsed selection while the chip is VISIBLE still schedules the update that hides it', () => {
        c.quoteChip.visible = true;

        fire();
        vi.advanceTimersByTime(50);

        expect(c._selectionChip).toHaveBeenCalledOnce();
        expect(c.quoteChip.visible).toBe(false);
    });

    test('with no Selection object at all the update is still scheduled (legacy path)', () => {
        selection = null;

        fire();
        vi.advanceTimersByTime(50);

        expect(c._selectionChip).toHaveBeenCalledOnce();
    });

    test('a selection appearing after a skipped collapsed event is picked up by its own event', () => {
        fire();
        vi.advanceTimersByTime(50);
        expect(c._selectionChip).not.toHaveBeenCalled();

        selection = { isCollapsed: false, rangeCount: 1 };
        fire();
        vi.advanceTimersByTime(50);
        expect(c._selectionChip).toHaveBeenCalledOnce();
    });
});

describe('channel send ghost', () => {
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
        const c = channel();
        const { resolveSend, send } = holdSend(c);
        c.$wire.composer.body = 'server-draft';
        const ta = withTextarea('hello');
        const vp = withGhostViewport();

        const pending = c.sendMessage();
        expect(vp.querySelector('[data-ghost] [dir="auto"]').textContent).toBe('hello');
        expect(send).toHaveBeenCalledWith('hello', null, expect.any(String));
        expect(ta.value).toBe('hello');
        expect(c.$wire.composer.body).toBe('server-draft');
        expect(c.$wire.set).not.toHaveBeenCalled();

        resolveSend();
        await pending;

        expect(vp.querySelector('[data-ghost]')).toBeNull();
        expect(ta.value).toBe('hello');
        expect(c.$wire.composer.body).toBe('server-draft');
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('the ghost is removed after a rejected send', async () => {
        const c = channel();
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
        const attached = channel();
        const heldAttached = holdSend(attached);
        attached.$wire.composer = { attachments: [{ name: 'a.png' }] };
        withTextarea('hello');
        const vp = withGhostViewport();
        const attachedPending = attached.sendMessage();
        expect(vp.querySelector('[data-ghost]')).toBeNull();
        heldAttached.resolveSend();
        await attachedPending;

        document.body.innerHTML = '';
        const replying = channel();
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
        const empty = channel();
        empty.$wire = createWireMock();
        empty.toast = vi.fn();
        withTextarea('');
        withGhostViewport();
        await empty.sendMessage();
        expect(document.querySelector('[data-ghost]')).toBeNull();

        document.body.innerHTML = '';
        const over = channel();
        over.$wire = createWireMock();
        over.toast = vi.fn();
        withTextarea('x'.repeat(4001));
        withGhostViewport();
        await over.sendMessage();
        expect(document.querySelector('[data-ghost]')).toBeNull();
    });

    test('no ghost when the reader is not on the newest window, and the box still is not cleared', async () => {
        const c = channel();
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
        const c = channel();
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

describe('channel() react — burst fires only on giving, once, island-routed (added 2026-11-16)', () => {
    const makeChip = (mine) => {
        const chip = document.createElement('button');
        chip.className = mine ? 'reaction-burst reaction-mine' : 'reaction-burst';
        chip.dataset.reactionChip = '7';
        chip.dataset.emoji = 'fire';
        document.body.appendChild(chip);
        return chip;
    };

    test('giving on an existing chip bursts it once after the island lands and toggles island-routed (wire captured pre-await)', async () => {
        const c = channel();
        const wire = installWireProbe(c, {}, 1);
        const chip = makeChip(false);
        wire._islands.messages = {
            toggleReaction: vi.fn(() => {
                chip.classList.add('reaction-mine');
                return Promise.resolve();
            }),
        };

        await c.react(7, 'fire');

        expect(chip.classList.contains('burst-now')).toBe(true);
        expect(wire._islands.messages.toggleReaction).toHaveBeenCalledWith(7, 'fire');
        expect(wire._islands.messages.toggleReaction).toHaveBeenCalledTimes(1);
    });

    test('removing (mine chip) never bursts but still toggles', async () => {
        const c = channel();
        const wire = createWireMock();
        c.$wire = wire;
        const chip = makeChip(true);
        wire._islands.messages = {
            toggleReaction: vi.fn(() => {
                chip.classList.remove('reaction-mine');
                return Promise.resolve();
            }),
        };

        await c.react(7, 'fire');

        expect(chip.classList.contains('burst-now')).toBe(false);
        expect(wire._islands.messages.toggleReaction).toHaveBeenCalledWith(7, 'fire');
    });

    test('a brand-new chip (picker give of an emoji not yet on the message) bursts after the island lands', async () => {
        const c = channel();
        const wire = createWireMock();
        c.$wire = wire;
        wire._islands.messages = {
            toggleReaction: vi.fn(() => {
                makeChip(true);
                return Promise.resolve();
            }),
        };

        await c.react(7, 'fire');

        const fresh = document.querySelector('[data-reaction-chip="7"]');
        expect(fresh.classList.contains('burst-now')).toBe(true);
        expect(wire._islands.messages.toggleReaction).toHaveBeenCalledWith(7, 'fire');
    });

    test('a give that did not land (chip still not mine after the toggle) never bursts', async () => {
        const c = channel();
        const wire = createWireMock();
        c.$wire = wire;
        const chip = makeChip(false);
        wire._islands.messages = { toggleReaction: vi.fn(() => Promise.resolve()) };

        await c.react(7, 'fire');

        expect(chip.classList.contains('burst-now')).toBe(false);
        expect(wire._islands.messages.toggleReaction).toHaveBeenCalledTimes(1);
    });
});

describe('channel() type change — island-routed call', () => {
    test('doChangeType calls the messages island and refreshes the sidebar', async () => {
        const c = channel();
        const wire = createWireMock();
        c.$wire = wire;
        wire._islands.messages = { changeChannelType: vi.fn(() => Promise.resolve()) };
        wire._islands.sidebar = { refreshUnread: vi.fn() };

        await c.doChangeType(5, 'open');

        expect(wire._islands.messages.changeChannelType).toHaveBeenCalledWith(5, 'open');
        expect(wire._islands.sidebar.refreshUnread).toHaveBeenCalledTimes(1);
    });

    test('doChangeType toasts an error on failure', async () => {
        const c = channel();
        const wire = createWireMock();
        c.$wire = wire;
        c.toast = vi.fn();
        wire._islands.messages = { changeChannelType: vi.fn(() => Promise.reject(new Error('x'))) };

        await c.doChangeType(5, 'private');

        expect(c.toast).toHaveBeenCalledWith('خطا در تغییر نوع گروه.', 'error');
    });

    test('doChangeType does nothing without a channel id', async () => {
        const c = channel();
        const wire = createWireMock();
        c.$wire = wire;
        wire._islands.messages = { changeChannelType: vi.fn() };

        await c.doChangeType(0, 'open');

        expect(wire._islands.messages.changeChannelType).not.toHaveBeenCalled();
    });

    test('openManageAdmins reads $wire only ONCE, calls the parent method and is a no-op without an id', async () => {
        const c = channel();
        const wire = installWireProbe(c);

        await c.openManageAdmins(0);
        expect(wire.openManageAdmins).not.toHaveBeenCalled();

        await c.openManageAdmins(7);
        expect(wire.openManageAdmins).toHaveBeenCalledWith(7);
    });
});

describe('channel() AI assistant tab — state lives in Alpine, one renderless $wire call', () => {
    const reply = (over = {}) => ({ answer: 'خلاصه', error: null, message: null, soft: false, note: null, meter: '<i>۱ / ۵</i>', ...over });

    const withAi = (askAi, aiQuota = vi.fn(() => Promise.resolve('<i>۰ / ۵</i>'))) => {
        const c = channel();
        c.$wire = { askAi, aiQuota };
        c.toggleFiles = vi.fn();
        return c;
    };

    test('openAiPanel closes the files tab, opens the assistant view in the info panel and loads the usage bar', async () => {
        const c = withAi(vi.fn());
        c.filesOpen = true;

        c.openAiPanel();
        await Promise.resolve();

        expect(c.toggleFiles).toHaveBeenCalledTimes(1);
        expect(c.aiOpen).toBe(true);
        expect(c.showInfo).toBe(true);
        expect(c.$wire.aiQuota).toHaveBeenCalledTimes(1);
        expect(c.aiMeter).toBe('<i>۰ / ۵</i>');
    });

    test('a failed usage-bar load clears the bar instead of keeping a stale one', async () => {
        const c = withAi(vi.fn(), vi.fn(() => Promise.reject(new Error('x'))));
        c.aiMeter = '<i>قدیمی</i>';

        c.openAiPanel();
        await Promise.resolve();
        await Promise.resolve();

        expect(c.aiMeter).toBe('');
    });

    test('askAi sends the mode and the question and stores the answer, note and remaining count', async () => {
        const askAi = vi.fn(() => Promise.resolve(reply({ note: 'ناقص' })));
        const c = withAi(askAi);
        c.aiQuestion = 'کی؟';

        await c.askAi('ask');

        expect(askAi).toHaveBeenCalledWith('ask', 'کی؟');
        expect(c).toMatchObject({ aiAnswer: 'خلاصه', aiNote: 'ناقص', aiMeter: '<i>۱ / ۵</i>', aiMessage: '', aiBusy: false });
    });

    test('a non-busy error replaces the previous answer and shows the server notice', async () => {
        const c = withAi(vi.fn(() => Promise.resolve(reply({ answer: '', error: 'quota', message: 'سهمیه تمام شد', soft: true }))));
        c.aiAnswer = 'قبلی';
        c.aiNote = 'ناقص';

        await c.askAi('day');

        expect(c).toMatchObject({ aiAnswer: '', aiNote: '', aiMessage: 'سهمیه تمام شد', aiSoft: true, aiBusy: false });
    });

    test('a busy reply keeps the previous answer and shows a soft notice', async () => {
        const c = withAi(vi.fn(() => Promise.resolve(reply({ answer: '', error: 'busy', message: 'صبر کنید', soft: true }))));
        c.aiAnswer = 'قبلی';

        await c.askAi('day');

        expect(c.aiAnswer).toBe('قبلی');
        expect(c).toMatchObject({ aiMessage: 'صبر کنید', aiSoft: true, aiBusy: false });
    });

    test('a second click while one ask is running is ignored', async () => {
        const askAi = vi.fn(() => new Promise(() => {}));
        const c = withAi(askAi);

        c.askAi('day');
        c.askAi('week');

        expect(askAi).toHaveBeenCalledTimes(1);
        expect(c.aiBusy).toBe(true);
    });

    test('a failed call shows the generic error and frees the controls', async () => {
        const c = withAi(vi.fn(() => Promise.reject(new Error('x'))));

        await c.askAi('day');

        expect(c.aiMessage).not.toBe('');
        expect(c).toMatchObject({ aiSoft: false, aiBusy: false });
    });

    test('a response that lands after aiReset (group switch) is dropped', async () => {
        let resolve;
        const c = withAi(vi.fn(() => new Promise((r) => { resolve = r; })));

        const pending = c.askAi('day');
        c.aiReset();
        resolve(reply());
        await pending;

        expect(c).toMatchObject({ aiAnswer: '', aiMessage: '', aiMeter: '', aiBusy: false });
    });
});

describe('channel composer draft store wiring (send integrity, mention writers, channel rows)', () => {
    const KEY = 'chat-draft:3:channel:4';
    let c;

    function mount() {
        vi.useFakeTimers();
        document.documentElement.dataset.uid = '3';
        localStorage.clear();
        document.body.innerHTML = '<footer data-room="4" data-no-keep><textarea id="msg-ta"></textarea></footer><div id="msg-viewport"></div>';
        const ta = document.getElementById('msg-ta');
        ta.focus = vi.fn();
        const vp = document.getElementById('msg-viewport');
        vp.scrollTo = vi.fn();

        c = channel();
        c.$wire = createWireMock({ activeChannelId: null });
        c.$watch = vi.fn();
        c.initFancybox = vi.fn();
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

    test('init wires the draft store: the model watcher is registered and typing is saved under the channel key', () => {
        const { ta } = mount();

        expect(c.$watch).toHaveBeenCalledWith('$wire.composer.body', expect.any(Function));
        type(ta, 'hello');

        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hello');
    });

    test('openMentionPicker and pickMention update the draft and are not reverted by the watcher', () => {
        const { ta } = mount();
        const watch = c.$watch.mock.calls.find(([expr]) => expr === '$wire.composer.body')[1];
        Object.defineProperty(c, 'mentionMatches', { get: () => ['Alireza'] });
        type(ta, 'hi');
        ta.selectionStart = ta.selectionEnd = 2;

        c.openMentionPicker();
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hi @');
        c.$wire.set.mockClear();
        watch('hi @');
        expect(c.$wire.set).not.toHaveBeenCalled();

        ta.selectionStart = ta.selectionEnd = 4;
        c.pickMention(0);
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hi @Alireza ');
        c.$wire.set.mockClear();
        watch('hi @Alireza ');
        expect(c.$wire.set).not.toHaveBeenCalled();

        watch('hi');
        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', 'hi @Alireza ', false);
    });

    test('Enter sends (trimmed body, room, rev), the box is read-only until it settles, and only the matching message-sent clears the draft', async () => {
        const { ta, vp, handler } = mount();
        vp.insertAdjacentHTML('beforeend', '<div data-rf="channel-message-9"></div>');
        type(ta, 'hello ');
        const rev = JSON.parse(localStorage.getItem(KEY)).rev;
        let finish;
        const send = vi.fn(() => new Promise((resolve) => { finish = resolve; }));
        c.$wire.$island = vi.fn(() => ({ send, refreshActive: vi.fn() }));

        const pending = c.sendMessage();
        expect(send).toHaveBeenCalledWith('hello', '4', rev);
        expect(ta.readOnly).toBe(true);

        handler({ id: 9, rev: 'another-rev' });
        expect(localStorage.getItem(KEY)).not.toBeNull();

        handler({ id: 9, rev });
        finish(9);
        await pending;

        expect(ta.readOnly).toBe(false);
        expect(localStorage.getItem(KEY)).toBeNull();
        expect(c.toast).not.toHaveBeenCalled();
    });

    test('a failed send keeps the draft; a null result toasts the undelivered notice', async () => {
        const { ta } = mount();
        type(ta, 'hello');
        c.$wire.$island = vi.fn(() => ({ send: vi.fn(() => Promise.reject(new Error('boom'))) }));

        await c.sendMessage();
        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.toast).toHaveBeenCalledWith('وضعیت ارسال پیام مشخص نیست. پیش از ارسال دوباره، اتصال اینترنت را بررسی کنید. اگر VPN روشن است، آن را خاموش کنید.', 'error');
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hello');

        await vi.advanceTimersByTimeAsync(500);
        c.toast.mockClear();
        c.$wire.$island = vi.fn(() => ({ send: vi.fn(() => Promise.resolve(null)) }));
        await c.sendMessage();

        expect(c.toast).toHaveBeenCalledWith('وضعیت ارسال پیام مشخص نیست', 'error');
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hello');
    });

    test('a stored id without its channel-message row refreshes the thread and keeps the ghost meanwhile', async () => {
        const { ta, vp, handler } = mount();
        type(ta, 'hello');
        let ghostSeen = null;
        const refreshActive = vi.fn(() => {
            ghostSeen = !!vp.querySelector('[data-ghost]');
            vp.insertAdjacentHTML('beforeend', '<div data-rf="channel-message-9"></div>');
            return Promise.resolve();
        });
        const send = vi.fn((body, room, rev) => {
            handler({ id: 9, rev });
            return Promise.resolve(9);
        });
        c.$wire.$island = vi.fn(() => ({ send, refreshActive }));

        await c.sendMessage();

        expect(refreshActive).toHaveBeenCalledTimes(1);
        expect(ghostSeen).toBe(true);
        expect(vp.querySelector('[data-ghost]')).toBeNull();
    });

    test('the 30s watchdog cancels, releases the box and keeps the draft', async () => {
        const { ta } = mount();
        type(ta, 'hello');
        const hung = new Promise(() => {});
        hung._livewireAction = { cancel: vi.fn() };
        c.$wire.$island = vi.fn(() => ({ send: vi.fn(() => hung) }));

        const pending = c.sendMessage();
        await vi.advanceTimersByTimeAsync(30000);
        await pending;
        await vi.advanceTimersByTimeAsync(500);

        expect(hung._livewireAction.cancel).toHaveBeenCalledOnce();
        expect(ta.readOnly).toBe(false);
        expect(c.sending).toBe(false);
        expect(c.toast).toHaveBeenCalledWith('وضعیت ارسال پیام مشخص نیست. پیش از ارسال دوباره، اتصال اینترنت را بررسی کنید. اگر VPN روشن است، آن را خاموش کنید.', 'error');
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('hello');
    });

    test('the mention writers are ignored while a send is in flight', () => {
        const { ta } = mount();
        Object.defineProperty(c, 'mentionMatches', { get: () => ['Alireza'] });
        type(ta, 'sent @');
        ta.readOnly = true;
        ta.selectionStart = ta.selectionEnd = 6;
        c.$wire.set.mockClear();

        c.openMentionPicker();
        c.pickMention(0);

        expect(ta.value).toBe('sent @');
        expect(JSON.parse(localStorage.getItem(KEY)).body).toBe('sent @');
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('selectChannel restores the stored draft of the opened channel after the island resolves', async () => {
        const { ta } = mount();
        localStorage.setItem(KEY, JSON.stringify({ body: 'saved', rev: 'r1', at: Date.now() }));
        c.$wire.$island = vi.fn(() => ({ selectChannel: vi.fn(() => Promise.resolve()) }));
        c.resetAutoResize = vi.fn();
        c.scrollToBottom = vi.fn();
        c._persistLastOpen = vi.fn();
        c._repollNow = vi.fn();
        c._bindViewport = vi.fn();
        c._sidebar = vi.fn(() => Promise.resolve());
        c.scheduleChipsFade = vi.fn();

        await c.selectChannel(4);

        expect(ta.value).toBe('saved');
    });
});
