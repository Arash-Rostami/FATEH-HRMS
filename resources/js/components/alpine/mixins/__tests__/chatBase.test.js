import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import chatBase from '../chatBase.js'
import { createWireMock, stubResizeObserver } from './_wireMock.js'

stubResizeObserver();
// Force-override rather than "if missing": jsdom ships its own rAF whose timing is not
// guaranteed to fire within a short test-level await, which made other suites flaky.
global.requestAnimationFrame = (cb) => setTimeout(cb, 0);
global.cancelAnimationFrame = (id) => clearTimeout(id);

beforeEach(() => {
    localStorage.clear();
    document.body.innerHTML = '';
});

describe('chatBase pure-logic helpers (resources/js/scriptPattern.md: no JS test runner existed before this file)', () => {
    const base = chatBase('contact');

    test('isEmojiOnly accepts emoji-only text, rejects mixed or plain text', () => {
        expect(base.isEmojiOnly('😀')).toBe(true);
        expect(base.isEmojiOnly('😀 😀')).toBe(true);
        expect(base.isEmojiOnly('')).toBe(false);
        expect(base.isEmojiOnly('hi')).toBe(false);
        expect(base.isEmojiOnly('😀 hi')).toBe(false);
    });

    test('passesTypeFilter matches whitespace-separated type tokens', () => {
        expect(base.passesTypeFilter('image file')).toBe(true);
        base.typeFilter = 'image';
        expect(base.passesTypeFilter('image file')).toBe(true);
        expect(base.passesTypeFilter('file')).toBe(false);
        expect(base.passesTypeFilter('')).toBe(false);
        expect(base.passesTypeFilter(undefined)).toBe(false);
    });

    test('toggleTypeFilter adds then removes a token', () => {
        const c = chatBase('contact');
        c.typeFilter = '';
        c.toggleTypeFilter('i');
        expect(c.typeFilter).toBe('i');
        c.toggleTypeFilter('f');
        expect(c.typeFilter).toBe('if');
        c.toggleTypeFilter('i');
        expect(c.typeFilter).toBe('f');
    });

    test('clearAllFilters resets typeFilter and clears an active sender filter if present', () => {
        const c = chatBase('channel');
        c.typeFilter = 'if';
        c.activeSender = 'Ali';
        c.clearSenderFilter = vi.fn();
        c.clearAllFilters();
        expect(c.typeFilter).toBe('');
        expect(c.clearSenderFilter).toHaveBeenCalledOnce();
    });

    test('_applyPollResult resets to the base interval on change, backs off on no-change, caps at the ceiling', () => {
        base._pollIntervalMs = 20000;
        base._applyPollResult(true, 30000);
        expect(base._pollIntervalMs).toBe(10000);

        base._pollIntervalMs = 10000;
        base._applyPollResult(false, 30000);
        expect(base._pollIntervalMs).toBe(20000);

        base._pollIntervalMs = 25000;
        base._applyPollResult(false, 30000);
        expect(base._pollIntervalMs).toBe(30000);
    });

    test('autoDirection picks ltr when a Latin letter precedes any Persian/Arabic letter, rtl otherwise', () => {
        const el = document.createElement('textarea');
        el.value = 'hello سلام';
        base.autoDirection(el);
        expect(el.dir).toBe('ltr');

        el.value = 'سلام';
        base.autoDirection(el);
        expect(el.dir).toBe('rtl');

        el.value = '';
        el.dir = 'ltr';
        base.autoDirection(el);
        expect(el.dir).toBe('rtl');
    });

    test('message downloads wait for each response, ignore repeat clicks and stop on chat switch', async () => {
        const c = chatBase('channel');
        let next;
        const downloadAttachment = vi.fn(() => new Promise(resolve => { next = resolve; }));
        c.$wire = { activeChannelId: 7, $el: document.body, $island: () => ({ downloadAttachment }) };
        const pending = c.downloadMessageFiles(42, [0, 3, 4]);
        await c.downloadMessageFiles(42, [0, 3, 4]);
        expect(downloadAttachment.mock.calls).toEqual([[42, 0]]);
        next();
        await Promise.resolve();
        expect(downloadAttachment.mock.calls).toEqual([[42, 0], [42, 3]]);
        c.$wire.activeChannelId = 8;
        next();
        await pending;
        expect(downloadAttachment).toHaveBeenCalledTimes(2);
        expect(c.downloadingAttachments).toBe(false);
    });

    test('autoDirection no-ops on a null element', () => {
        expect(() => base.autoDirection(null)).not.toThrow();
    });
});

describe('chatBase conversation-wide font size — one shared step per module, driven by the header control in text mode', () => {
    test('with no saved step every message has the default size and no inline style', () => {
        const c = chatBase('contact');
        expect(c.fontStep(5)).toBe(0);
        expect(c.fontStyle(5)).toBe('');
    });

    test('bumpFont moves one step at a time and every message follows the shared step', () => {
        const c = chatBase('contact');
        c.bumpFont(5, 1);
        expect(c.fontStyle(5)).toBe('font-size:0.9625rem');
        expect(c.fontStyle(6)).toBe('font-size:0.9625rem');
        c.bumpFont(7, 1);
        expect(c.fontStyle(5)).toBe('font-size:1.05rem');
        c.bumpFont(5, -2);
        expect(c.fontStyle(5)).toBe('');
        c.bumpFont(5, -1);
        expect(c.fontStyle(5)).toBe('font-size:0.7875rem');
    });

    test('steps are clamped and fontAtMin and fontAtMax report the limits', () => {
        const c = chatBase('channel');
        for (let i = 0; i < 10; i++) c.bumpFont(1, 1);
        expect(c.fontAtMax(1)).toBe(true);
        expect(c.fontStyle(1)).toBe('font-size:1.1375rem');
        for (let i = 0; i < 10; i++) c.bumpFont(1, -1);
        expect(c.fontAtMin(1)).toBe(true);
        expect(c.fontStyle(1)).toBe('font-size:0.7875rem');
    });

    test('only a non-default shared step is saved under the module key, restored on load, and a return to default clears it', async () => {
        const c = chatBase('contact');
        c.bumpFont(3, 1);
        await Promise.resolve();
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).fontSteps).toEqual({ all: 1 });

        const again = chatBase('contact');
        again._loadChatSettings();
        expect(again.fontStep(3)).toBe(1);

        again.bumpFont(3, -1);
        await Promise.resolve();
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).fontSteps).toEqual({});
    });

    test('a field persist from an open chat keeps a newer settings-written size instead of overwriting it', () => {
        const c = chatBase('contact');
        c._loadChatSettings();

        localStorage.setItem('chat-settings:contact', JSON.stringify({ fontSteps: { all: 2 }, messageFont: 'vazirmatn', mineOpacity: 55 }));

        c._persistChatFields({ isHighlighted: true });

        const saved = JSON.parse(localStorage.getItem('chat-settings:contact'));
        expect(saved.fontSteps).toEqual({ all: 2 });
        expect(saved.messageFont).toBe('vazirmatn');
        expect(saved.mineOpacity).toBe(55);
        expect(saved.isHighlighted).toBe(true);
    });

    test('the chat-text-size-changed event syncs an open chat instance and ignores other scopes', () => {
        const c = chatBase('contact');
        const controller = new AbortController();
        c._loadChatSettings(controller.signal);

        window.dispatchEvent(new CustomEvent('chat-text-size-changed', { detail: { scope: 'contact', steps: { all: 2 } } }));
        expect(c.fontStyle(1)).toBe('font-size:1.05rem');

        window.dispatchEvent(new CustomEvent('chat-text-size-changed', { detail: { scope: 'channel', steps: { all: 3 } } }));
        expect(c.fontStyle(1)).toBe('font-size:1.05rem');
        controller.abort();
    });

    test('saving chat settings keeps the settings-card mineOpacity, load and steps apply it live, and a module without a saved value resets to 100', async () => {
        localStorage.setItem('chat-settings:contact', JSON.stringify({ mineOpacity: 55 }));
        const c = chatBase('contact');
        c._loadChatSettings();
        expect(document.documentElement.style.getPropertyValue('--chat-mine')).toBe('55%');
        c.setMessageFont('vazirmatn');
        await Promise.resolve();
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).mineOpacity).toBe(55);

        c.stepMine(1);
        await Promise.resolve();
        expect(document.documentElement.style.getPropertyValue('--chat-mine')).toBe('70%');
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).mineOpacity).toBe(70);

        c.stepMine(9);
        c.stepMine(-9);
        expect(c.mineOpacity).toBe(70);
        c.stepMine(1);
        c.stepMine(1);
        expect(c.mineAtMax()).toBe(true);
        c.stepMine(-9);
        c.stepMine(-1);
        c.stepMine(-1);
        c.stepMine(-1);
        c.stepMine(-1);
        expect(c.mineAtMin()).toBe(true);

        localStorage.removeItem('chat-settings:channel');
        const ch = chatBase('channel');
        ch._loadChatSettings();
        expect(document.documentElement.style.getPropertyValue('--chat-mine')).toBe('100%');
    });

    test('a stale in-memory opacity never overwrites a newer saved one when a font change is saved', async () => {
        localStorage.setItem('chat-settings:contact', JSON.stringify({ mineOpacity: 55 }));
        const c = chatBase('contact');
        c._loadChatSettings();
        localStorage.setItem('chat-settings:contact', JSON.stringify({ mineOpacity: 85 }));

        c.setMessageFont('vazirmatn');
        await Promise.resolve();

        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).mineOpacity).toBe(85);
    });

    test('the contact and channel modules keep separate shared sizes', async () => {
        const dm = chatBase('contact');
        dm.bumpFont(7, 1);
        await Promise.resolve();
        const ch = chatBase('channel');
        ch._loadChatSettings();
        expect(dm.fontStep(7)).toBe(1);
        expect(ch.fontStep(7)).toBe(0);
    });

    test('corrupt or out-of-range saved values are ignored and legacy per-message entries are dropped', () => {
        localStorage.setItem('chat-settings:contact', JSON.stringify({ fontSteps: { 1: 99, 2: 'x', all: 2, 3: 1 } }));
        const c = chatBase('contact');
        c._loadChatSettings();
        expect(c.fontStep(1)).toBe(2);
        expect(Object.keys(c.fontSteps)).toEqual(['all']);
    });
});

describe('chatBase message font family — one module-wide choice from the correspondence font registry', () => {
    test('the default adds no font-family and a chosen font joins the size style', () => {
        const c = chatBase('contact');
        expect(c.messageFont).toBe('default');
        expect(c.fontFamilyStyle()).toBe('');
        c.setMessageFont('vazirmatn');
        expect(c.fontFamilyStyle()).toBe('font-family:"vazirmatn",Yekan,IranYekan,sans-serif');
        c.bumpFont(9, 1);
        expect(c.fontStyle(9)).toBe('font-size:0.9625rem;font-family:"vazirmatn",Yekan,IranYekan,sans-serif');
        expect(c.fontStyle(10)).toBe('font-size:0.9625rem;font-family:"vazirmatn",Yekan,IranYekan,sans-serif');
    });

    test('an invalid key falls back to the default instead of reaching a style string', () => {
        const c = chatBase('contact');
        c.setMessageFont('x";color:red');
        expect(c.messageFont).toBe('default');
        c.setMessageFont(undefined);
        expect(c.messageFont).toBe('default');
    });

    test('the choice is saved with the module chat settings, restored, and kept per module', async () => {
        const dm = chatBase('contact');
        dm.setMessageFont('parastoo');
        await Promise.resolve();
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).messageFont).toBe('parastoo');

        const again = chatBase('contact');
        again._loadChatSettings();
        expect(again.messageFont).toBe('parastoo');

        const ch = chatBase('channel');
        ch._loadChatSettings();
        expect(ch.messageFont).toBe('default');
    });

    test('a corrupt saved value is ignored on load', () => {
        localStorage.setItem('chat-settings:contact', JSON.stringify({ messageFont: '<script>' }));
        const c = chatBase('contact');
        c._loadChatSettings();
        expect(c.messageFont).toBe('default');
    });
});

describe('chatBase fitEdit — the inline edit box is sized to its content, capped at 320px', () => {
    const ta = (scrollHeight) => {
        const el = document.createElement('textarea');
        Object.defineProperty(el, 'scrollHeight', { value: scrollHeight, configurable: true });
        return el;
    };

    test('sizes the box to its scroll height at once', () => {
        const el = ta(180);
        chatBase('contact').fitEdit(el);
        expect(el.style.height).toBe('180px');
    });

    test('on open it also scrolls the box back to the top, while typing it leaves the scroll alone', () => {
        const el = ta(500);
        el.scrollTop = 120;
        const c = chatBase('contact');
        c.fitEdit(el);
        expect(el.scrollTop).toBe(120);
        c.fitEdit(el, true);
        expect(el.scrollTop).toBe(0);
    });

    test('on open it also scrolls the whole box into view so it never sits under the composer', async () => {
        const wrap = document.createElement('div');
        wrap.scrollIntoView = vi.fn();
        const el = ta(200);
        wrap.appendChild(el);
        chatBase('channel').fitEdit(el, true);
        await new Promise((r) => setTimeout(r, 5));
        expect(wrap.scrollIntoView).toHaveBeenCalledWith({ block: 'nearest' });

        const typing = document.createElement('div');
        typing.scrollIntoView = vi.fn();
        const el2 = ta(200);
        typing.appendChild(el2);
        chatBase('channel').fitEdit(el2);
        await new Promise((r) => setTimeout(r, 5));
        expect(typing.scrollIntoView).toHaveBeenCalledWith({ block: 'nearest' });
    });

    test('regrowing the box keeps the viewport scroll and flags it programmatic', () => {
        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        document.body.appendChild(vp);
        let top = 300;
        Object.defineProperty(vp, 'scrollTop', { get: () => top, set: (v) => { top = v; }, configurable: true });
        const el = ta(200);
        Object.defineProperty(el.style, 'height', {
            get: () => '',
            set: (v) => { if (v === 'auto') top = 0; },
            configurable: true,
        });
        const c = chatBase('contact');
        c.fitEdit(el);
        expect(top).toBe(300);
        expect(c._programmaticScroll).toBe(true);
        vp.remove();
    });

    test('openEdit focuses with the caret at the end and fits once visible, retrying while hidden', async () => {
        const el = ta(150);
        el.value = 'hello';
        document.body.appendChild(el);
        const c = chatBase('contact');
        const focus = vi.spyOn(el, 'focus');
        const fit = vi.spyOn(c, 'fitEdit');
        let visible = 0;
        el.getClientRects = () => (visible ? [1] : []);
        c.openEdit(el);
        await new Promise((r) => setTimeout(r, 40));
        expect(focus).not.toHaveBeenCalled();
        visible = 1;
        c.openEdit(el);
        await new Promise((r) => setTimeout(r, 40));
        expect(focus).toHaveBeenCalledWith({ preventScroll: true });
        expect(el.selectionStart).toBe(5);
        expect(fit).toHaveBeenCalledWith(el, true);
        el.remove();
    });

    test('caps tall content at 320px and ignores a missing element', () => {
        const el = ta(900);
        const c = chatBase('channel');
        c.fitEdit(el);
        expect(el.style.height).toBe('320px');
        expect(() => c.fitEdit(null)).not.toThrow();
    });
});

describe('chatBase react — shared by channel and contact, island-routed, bursts only when the give lands', () => {
    const chipEl = (mine) => {
        const chip = document.createElement('button');
        chip.className = mine ? 'reaction-burst reaction-mine' : 'reaction-burst';
        chip.dataset.reactionChip = '7';
        chip.dataset.emoji = 'x';
        document.body.appendChild(chip);
        return chip;
    };

    test.each(['contact', 'channel'])('%s: bursts the chip once the island call lands and it is now mine', async (scope) => {
        const c = chatBase(scope);
        const chip = chipEl(true);
        const toggleReaction = vi.fn().mockResolvedValue(undefined);
        c.$wire = { $island: vi.fn(() => ({ toggleReaction })) };

        await c.react(7, 'x');

        expect(c.$wire.$island).toHaveBeenCalledWith('messages');
        expect(toggleReaction).toHaveBeenCalledWith(7, 'x');
        expect(chip.classList.contains('burst-now')).toBe(true);
    });

    test('never bursts a chip that is not mine', async () => {
        const c = chatBase('contact');
        const chip = chipEl(false);
        c.$wire = { $island: () => ({ toggleReaction: vi.fn().mockResolvedValue(undefined) }) };

        await c.react(7, 'x');

        expect(chip.classList.contains('burst-now')).toBe(false);
    });
});

describe('chatBase pingTyping — leading-edge throttle', () => {
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    test('fires immediately, then suppresses calls within 3s, then fires again after 3s', () => {
        vi.setSystemTime(10000);
        const c = chatBase('contact');
        c._sendTypingPing = vi.fn(() => Promise.resolve());

        c.pingTyping();
        expect(c._sendTypingPing).toHaveBeenCalledTimes(1);

        vi.setSystemTime(12999);
        c.pingTyping();
        expect(c._sendTypingPing).toHaveBeenCalledTimes(1);

        vi.setSystemTime(13000);
        c.pingTyping();
        expect(c._sendTypingPing).toHaveBeenCalledTimes(2);
    });
});

describe('chatBase shared poll digest', () => {
    const make = (scope = 'channel') => {
        const c = chatBase(scope);
        c.$wire = { pollDigest: vi.fn().mockResolvedValue('fresh') };
        c._pollBc = { postMessage: vi.fn(), close: vi.fn() };
        return c;
    };

    test('a leader asks the server and broadcasts the digest', async () => {
        const c = make();
        c._pollLeader = true;

        expect(await c._pollDigest()).toBe('fresh');
        expect(c.$wire.pollDigest).toHaveBeenCalledTimes(1);
        expect(c._pollBc.postMessage).toHaveBeenCalledWith({ digest: 'fresh', key: c._pollKey() });
    });

    test('a follower reuses a fresh shared digest and never calls the server', async () => {
        const c = make();
        c._sharedDigest = 'shared';
        c._sharedAt = Date.now();

        expect(await c._pollDigest()).toBe('shared');
        expect(c.$wire.pollDigest).not.toHaveBeenCalled();
        expect(c._pollBc.postMessage).not.toHaveBeenCalled();
    });

    test('a follower asks the server itself when the shared digest is stale or the poll is forced', async () => {
        const c = make();
        c._sharedDigest = 'shared';
        c._sharedAt = Date.now() - c._pollIntervalMs * 2;

        expect(await c._pollDigest()).toBe('fresh');
        c._sharedAt = Date.now();
        expect(await c._pollDigest(true)).toBe('fresh');
        expect(c.$wire.pollDigest).toHaveBeenCalledTimes(2);
        expect(c._pollBc.postMessage).toHaveBeenCalledTimes(2);
    });

    test('without the shared channel it simply asks the server', async () => {
        const c = make();
        c._pollBc = null;

        expect(await c._pollDigest()).toBe('fresh');
        expect(c.$wire.pollDigest).toHaveBeenCalledTimes(1);
    });

    test('the visible tab becomes the leader, a hidden tab lets go, and the group closes on abort', async () => {
        const closes = [];
        class FakeChannel {
            constructor(name) { this.name = name; }
            postMessage() {}
            close() { closes.push(this.name); }
        }
        const released = [];
        const locks = { request: vi.fn((name, cb) => cb().then(() => released.push(name))) };
        let hidden = false;
        const visibility = vi.spyOn(document, 'hidden', 'get').mockImplementation(() => hidden);
        vi.stubGlobal('BroadcastChannel', FakeChannel);
        vi.stubGlobal('navigator', { locks });
        const controller = new AbortController();
        const c = chatBase('channel');
        try {
            c._joinPollGroup(controller.signal);
            expect(locks.request).toHaveBeenCalledWith('chat-poll-channel', expect.any(Function));
            expect(c._pollLeader).toBe(true);

            c._pollBc.onmessage({ data: { digest: 'other-account', key: 'another-session-token' } });
            expect(c._sharedDigest).toBeNull();
            c._pollBc.onmessage({ data: { digest: 'mine', key: c._pollKey() } });
            expect(c._sharedDigest).toBe('mine');
            expect(c._pollKey()).toMatch(/^-?\d+$/);

            hidden = true;
            document.dispatchEvent(new Event('visibilitychange'));
            await Promise.resolve();
            await Promise.resolve();
            expect(c._pollLeader).toBe(false);
            expect(released).toEqual(['chat-poll-channel']);

            hidden = false;
            document.dispatchEvent(new Event('visibilitychange'));
            expect(c._pollLeader).toBe(true);

            controller.abort();
            expect(c._pollLeader).toBe(false);
            expect(closes).toEqual(['chat-poll-channel']);
            expect(c._pollBc).toBeNull();
        } finally {
            controller.abort();
            visibility.mockRestore();
            vi.unstubAllGlobals();
        }
    });

    test('a browser without Web Locks or BroadcastChannel keeps polling on its own', () => {
        vi.stubGlobal('navigator', {});
        const c = chatBase('contact');
        try {
            c._joinPollGroup(new AbortController().signal);
            expect(c._pollBc).toBeNull();
            expect(c._pollLeader).toBe(false);
        } finally {
            vi.unstubAllGlobals();
        }
    });
});

describe('chatBase polling lifecycle', () => {
    const pollable = (scope) => Object.assign(chatBase(scope), { $wire: createWireMock({ activeUserId: null, activeChannelId: null }) });

    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    test.each(['contact', 'channel'])('%s: visible matching pushes wake polling and coalesce mid-poll into one follow-up', async (scope) => {
        const worker = new EventTarget();
        const controller = new AbortController();
        const c = pollable(scope);
        const poll = c._pollTick = vi.fn().mockResolvedValue(undefined);
        const send = (type, target) => worker.dispatchEvent(new MessageEvent('message', { data: { type, scope: target } }));
        let hidden = false;
        const visibility = vi.spyOn(document, 'hidden', 'get').mockImplementation(() => hidden);
        const random = vi.spyOn(Math, 'random').mockReturnValue(0);
        vi.stubGlobal('navigator', { serviceWorker: worker });
        try {
            c.startPolling(controller.signal);
            send('push-confirmed', scope);
            send('chat-push', scope === 'contact' ? 'channel' : 'contact');
            hidden = true;
            send('chat-push', scope);
            hidden = false;
            c._navigating = true;
            send('chat-push', scope);
            c._navigating = false;
            expect(poll).not.toHaveBeenCalled();
            let finishPoll;
            poll.mockImplementationOnce(() => new Promise(resolve => { finishPoll = resolve; }));
            const running = c._runPollTick();
            send('chat-push', scope);
            send('chat-push', scope);
            expect(poll).toHaveBeenCalledExactlyOnceWith(false);
            expect(c._repollQueued).toBe(true);
            finishPoll();
            await running;
            expect(poll.mock.calls).toEqual([[false], [true]]);
            send('chat-push', scope);
            expect(poll.mock.calls).toEqual([[false], [true], [true]]);
            controller.abort();
            send('chat-push', scope);
            await vi.advanceTimersByTimeAsync(0);
            expect(poll).toHaveBeenCalledTimes(3);
        } finally {
            controller.abort();
            c.stopPolling();
            visibility.mockRestore();
            random.mockRestore();
            vi.unstubAllGlobals();
        }
    });

    test.each([['contact', 0], ['channel', 1]])('%s: a push wakes polling %s after a random delay and coalesces bursts into one timer', async (scope, delayed) => {
        const worker = new EventTarget();
        const controller = new AbortController();
        const c = pollable(scope);
        const poll = c._pollTick = vi.fn().mockResolvedValue(undefined);
        const random = vi.spyOn(Math, 'random').mockReturnValue(0.5);
        vi.stubGlobal('navigator', { serviceWorker: worker });
        try {
            c.startPolling(controller.signal);
            worker.dispatchEvent(new MessageEvent('message', { data: { type: 'chat-push', scope } }));
            if (delayed) worker.dispatchEvent(new MessageEvent('message', { data: { type: 'chat-push', scope } }));
            expect(poll).toHaveBeenCalledTimes(delayed ? 0 : 1);
            await vi.advanceTimersByTimeAsync(399);
            expect(poll).toHaveBeenCalledTimes(delayed ? 0 : 1);
            await vi.advanceTimersByTimeAsync(2);
            expect(poll).toHaveBeenCalledTimes(1);
            expect(c._pushRepollTimer).toBeNull();
        } finally {
            controller.abort();
            c.stopPolling();
            random.mockRestore();
            vi.unstubAllGlobals();
        }
    });

    test('startPolling schedules a timer; stopPolling clears it; a second startPolling is a no-op', () => {
        const c = pollable('contact');
        expect(c._timer).toBeNull();

        c.startPolling();
        expect(c._timer).not.toBeNull();
        const firstTimer = c._timer;

        c.startPolling();
        expect(c._timer).toBe(firstTimer);

        c.stopPolling();
        expect(c._timer).toBeNull();
    });

    test('a wire:navigate click stops polling and no tick or restart happens during the page swap', async () => {
        const c = pollable('contact');
        c._pollTick = vi.fn();
        c.startPolling();
        expect(c._timer).not.toBeNull();

        document.dispatchEvent(new Event('livewire:navigate'));

        expect(c._timer).toBeNull();
        c.startPolling();
        expect(c._timer).toBeNull();
        await c._runPollTick(true);
        expect(c._pollTick).not.toHaveBeenCalled();
    });

    test('polling resumes when a started navigation fails or is aborted', () => {
        const c = pollable('contact');
        c._pollTick = vi.fn();
        c.startPolling();

        document.dispatchEvent(new Event('livewire:navigate'));
        expect(c._timer).toBeNull();

        document.dispatchEvent(new Event('livewire:navigate-failed'));
        expect(c._timer).not.toBeNull();
        c.stopPolling();
    });

    test('resetPollInterval restores the base interval', () => {
        const c = pollable('contact');
        c._pollIntervalMs = 30000;
        c.resetPollInterval();
        expect(c._pollIntervalMs).toBe(10000);
    });

    test('_runPollTick guards re-entrancy: a concurrent force call queues a repoll instead of running in parallel', async () => {
        const c = pollable('contact');
        let resolveFirst;
        c._pollTick = vi.fn(() => new Promise((r) => { resolveFirst = r; }));
        c._repollNow = vi.fn();

        const firstCall = c._runPollTick(false);
        expect(c._pollInFlight).toBe(true);

        await c._runPollTick(true);
        expect(c._repollQueued).toBe(true);
        expect(c._pollTick).toHaveBeenCalledTimes(1);

        resolveFirst();
        await firstCall;

        expect(c._pollInFlight).toBe(false);
        expect(c._repollQueued).toBe(false);
        expect(c._repollNow).toHaveBeenCalledOnce();
    });

    test('_runPollTick stops a hidden tab whose bell is off, and leaves a tab without the push store alone', async () => {
        const hidden = (value) => Object.defineProperty(document, 'hidden', { configurable: true, value });
        const c = pollable('contact');
        c._pollTick = vi.fn(async () => {});
        c.startPolling();
        c.$store = { push: { pollsHidden: vi.fn(() => false) } };
        hidden(true);

        await c._runPollTick(false);
        expect(c._pollTick).not.toHaveBeenCalled();
        expect(c._timer).toBeNull();

        c.$store = { push: { pollsHidden: vi.fn(() => true) } };
        await c._runPollTick(false);
        expect(c._pollTick).toHaveBeenCalledTimes(1);

        c.$store = {};
        await c._runPollTick(false);
        expect(c._pollTick).toHaveBeenCalledTimes(2);

        hidden(false);
        c.stopPolling();
    });

    test('a hidden tab with live Web Push keeps only a slow five-minute safety poll', () => {
        vi.useFakeTimers();
        const hidden = (value) => Object.defineProperty(document, 'hidden', { configurable: true, value });
        const c = pollable('contact');
        c._pollTick = vi.fn(async () => {});
        c.$store = { push: { live: true, pollsHidden: () => true } };
        hidden(true);

        c._schedulePollTick();
        vi.advanceTimersByTime(200000);
        expect(c._pollTick).not.toHaveBeenCalled();
        vi.advanceTimersByTime(180000);
        expect(c._pollTick).toHaveBeenCalledTimes(1);

        hidden(false);
        c.stopPolling();
    });

    test('_badgeDue asks for the switcher recount on forced ticks, ticks without a pulse, a changed or missing badge version, and once a minute otherwise', () => {
        vi.useFakeTimers();

        try {
            const c = pollable('contact');
            c._badgeAt = Date.now();

            expect(c._badgeDue({ bv: 'a' }, true, 'a')).toBe(true);
            expect(c._badgeDue(null, false, 'a')).toBe(true);
            expect(c._badgeDue({ bv: null }, false, 'a')).toBe(true);
            expect(c._badgeDue({}, false, undefined)).toBe(true);
            expect(c._badgeDue({ bv: 'b' }, false, 'a')).toBe(true);
            expect(c._badgeDue({ bv: 'a' }, false, undefined)).toBe(true);
            expect(c._badgeDue({ bv: 'a' }, false, 'a')).toBe(false);

            vi.advanceTimersByTime(60000);
            expect(c._badgeDue({ bv: 'a' }, false, 'a')).toBe(true);
        } finally {
            vi.useRealTimers();
        }
    });

    test('_runPollTick no longer announces messaging-poll itself (the tick decides), stays silent while a tick is in flight, and tolerates a missing Livewire', async () => {
        const c = pollable('contact');
        const dispatch = vi.fn();
        window.Livewire = { dispatch };
        let resolveFirst;
        c._pollTick = vi.fn(() => new Promise((r) => { resolveFirst = r; }));

        try {
            const firstCall = c._runPollTick(false);
            await c._runPollTick(false);
            expect(c._pollTick).toHaveBeenCalledOnce();
            expect(dispatch).not.toHaveBeenCalled();

            resolveFirst();
            await firstCall;
        } finally {
            delete window.Livewire;
        }

        c._pollTick = vi.fn(() => Promise.resolve());
        await expect(c._runPollTick(false)).resolves.toBeUndefined();
    });

    test('_repollNow resets the interval and restarts the timer chain', () => {
        const c = pollable('contact');
        c._runPollTick = vi.fn(() => Promise.resolve());
        c.startPolling();
        const oldTimer = c._timer;
        c._pollIntervalMs = 25000;

        c._repollNow(false);

        expect(c._pollIntervalMs).toBe(10000);
        expect(c._timer).not.toBeNull();
        expect(c._runPollTick).not.toHaveBeenCalled();
    });

    test('_repollNow(true) also forces an immediate tick', () => {
        const c = pollable('contact');
        c._runPollTick = vi.fn(() => Promise.resolve());
        c._repollNow(true);
        expect(c._runPollTick).toHaveBeenCalledWith(true);
    });

    test('_repollNow is a no-op once destroyed', () => {
        const c = pollable('contact');
        c._runPollTick = vi.fn(() => Promise.resolve());
        c._destroyed = true;
        c._repollNow(true);
        expect(c._runPollTick).not.toHaveBeenCalled();
    });

    test('_syncSidebarAfterOwnAction resets the timer without a forced tick and refreshes the sidebar via the given wire', () => {
        const c = chatBase('contact');
        c._repollNow = vi.fn();
        const wire = createWireMock();

        c._syncSidebarAfterOwnAction(wire);

        expect(c._repollNow).toHaveBeenCalledWith(false);
        expect(wire._islands.sidebar.refreshUnread).toHaveBeenCalledOnce();
    });

    test('destroy stops polling and clears any pending undo timeout', () => {
        const c = pollable('contact');
        c.startPolling();
        c.undoTimeout = setTimeout(() => {}, 5000);

        c.destroy();

        expect(c._timer).toBeNull();
    });
});

describe('chatBase localStorage persistence', () => {
    test('toggleHighlight flips isHighlighted/backgroundPattern together and persists', () => {
        const c = chatBase('contact');
        expect(c.isHighlighted).toBe(false);

        c.toggleHighlight();
        expect(c.isHighlighted).toBe(true);
        expect(c.backgroundPattern).toBe('on');

        c.toggleHighlight();
        expect(c.isHighlighted).toBe(false);
        expect(c.backgroundPattern).toBe('off');
    });

    test('setPatternType updates backgroundPatternType', () => {
        const c = chatBase('contact');
        c.setPatternType('doodle');
        expect(c.backgroundPatternType).toBe('doodle');
    });

    test('_persistChatFields writes only the given fields beside stored ones and never throws if storage is unavailable', () => {
        const c = chatBase('contact');
        c.isHighlighted = true;
        c.backgroundPattern = 'on';

        c._persistChatFields({ isHighlighted: true, backgroundPattern: 'on' });

        const saved = JSON.parse(localStorage.getItem('chat-settings:contact'));
        expect(saved).toEqual({ isHighlighted: true, backgroundPattern: 'on' });
    });

    test('_persistChatSettings writes only the headerDeclutter field', () => {
        const c = chatBase('contact');
        c.headerDeclutter = true;

        c._persistChatSettings();

        const saved = JSON.parse(localStorage.getItem('chat-settings:contact'));
        expect(saved).toEqual({ headerDeclutter: true });
    });

    test('_loadChatSettings restores every persisted key including headerDeclutter, and tolerates a corrupt payload', () => {
        localStorage.setItem('chat-settings:contact', JSON.stringify({ isHighlighted: true, backgroundPattern: 'on', backgroundPatternType: 'doodle', headerDeclutter: true }));

        const fresh = chatBase('contact');
        fresh._loadChatSettings();
        expect(fresh.isHighlighted).toBe(true);
        expect(fresh.backgroundPattern).toBe('on');
        expect(fresh.backgroundPatternType).toBe('doodle');
        expect(fresh.headerDeclutter).toBe(true);

        localStorage.setItem('chat-settings:contact', '{broken');
        const safe = chatBase('contact');
        expect(() => safe._loadChatSettings()).not.toThrow();
        expect(safe.isHighlighted).toBe(false);
        expect(safe.headerDeclutter).toBe(false);
    });
});

describe('chatBase header declutter', () => {
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    test('collapse plays the exit slide-out, then hides and persists; expand is a plain flip (buttons re-emerge with the header, no separate slide)', async () => {
        const c = chatBase('contact');
        c.toggleHeaderDeclutter();
        expect(c.headerDeclutter).toBe(false);
        expect(c.headerDeclutterExit).toBe(true);
        vi.advanceTimersByTime(400);
        expect(c.headerDeclutter).toBe(true);
        expect(c.headerDeclutterExit).toBe(false);
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).headerDeclutter).toBe(true);

        c.toggleHeaderDeclutter();
        expect(c.headerDeclutter).toBe(false);
        expect(c.headerDeclutterExit).toBe(false);
        await Promise.resolve();
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).headerDeclutter).toBe(false);
    });

    test('clicking the toggle mid-collapse cancels the collapse', () => {
        const c = chatBase('contact');
        c.toggleHeaderDeclutter();
        expect(c.headerDeclutterExit).toBe(true);
        c.toggleHeaderDeclutter();
        expect(c.headerDeclutterExit).toBe(false);
        expect(c.headerDeclutter).toBe(false);
        vi.advanceTimersByTime(400);
        expect(c.headerDeclutter).toBe(false);
    });

    test('headerBtnClass mirrors the responsive contract: exit animates (desktop-only), open wins, declutter hides, default has no enter slide', () => {
        const c = chatBase('contact');
        expect(c.headerBtnClass(false)).toBe('hidden md:flex');
        expect(c.headerBtnClass(false, 'block')).toBe('hidden md:block');
        expect(c.headerBtnClass(true)).toBe('flex');

        c.headerDeclutterExit = true;
        expect(c.headerBtnClass(false)).toBe('md:flex animate-slide-fade-to-left');
        expect(c.headerBtnClass(false, 'block')).toBe('md:block animate-slide-fade-to-left');
        expect(c.headerBtnClass(true)).toBe('md:flex animate-slide-fade-to-left');
        c.headerDeclutterExit = false;

        c.headerDeclutter = true;
        expect(c.headerBtnClass(false)).toBe('!hidden');
        expect(c.headerBtnClass(false, 'block')).toBe('!hidden');
        expect(c.headerBtnClass(true)).toBe('!hidden');
        c.headerDeclutter = false;
    });

    test('aborting the bridge signal stops an old room from reacting to the menu declutter switch', () => {
        localStorage.removeItem('menu-declutter');
        const ac = new AbortController();
        const c = chatBase('contact');
        c.headerDeclutterMenuBridge(ac.signal);

        window.dispatchEvent(new CustomEvent('declutter', { detail: { on: true } }));
        expect(c.headerDeclutter).toBe(true);

        ac.abort();
        window.dispatchEvent(new CustomEvent('declutter', { detail: { on: false } }));
        expect(c.headerDeclutter).toBe(true);
    });

    test('the hamburger-menu declutter bridge is unconditional both ways and persists, cancelling a mid-exit timer', async () => {
        localStorage.removeItem('menu-declutter');
        const c = chatBase('contact');
        c.headerDeclutterMenuBridge();
        const on = () => window.dispatchEvent(new CustomEvent('declutter', { detail: { on: true } }));
        const off = () => window.dispatchEvent(new CustomEvent('declutter', { detail: { on: false } }));

        c.headerDeclutter = true;
        on();
        expect(c.headerDeclutter).toBe(true);
        off();
        expect(c.headerDeclutter).toBe(false);
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).headerDeclutter).toBe(false);
        on();
        expect(c.headerDeclutter).toBe(true);
        c.setPatternType('mesh');
        vi.advanceTimersByTime(0);
        await Promise.resolve();
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).headerDeclutter).toBe(false);

        c.headerDeclutter = false;
        c.toggleHeaderDeclutter();
        expect(c.headerDeclutterExit).toBe(true);
        off();
        expect(c.headerDeclutterExit).toBe(false);
        expect(c.headerDeclutter).toBe(false);
        vi.advanceTimersByTime(400);
        expect(c.headerDeclutter).toBe(false);
    });

    test('on boot it syncs collapsed from the persisted menu-declutter pref; a remounted instance stays consistent', () => {
        localStorage.setItem('menu-declutter', 'true');
        const off = () => window.dispatchEvent(new CustomEvent('declutter', { detail: { on: false } }));

        const a = chatBase('contact');
        a.headerDeclutterMenuBridge();
        expect(a.headerDeclutter).toBe(true);

        const b = chatBase('contact');
        b._loadChatSettings();
        b.headerDeclutterMenuBridge();
        expect(b.headerDeclutter).toBe(true);

        off();
        expect(b.headerDeclutter).toBe(false);
        expect(JSON.parse(localStorage.getItem('chat-settings:contact')).headerDeclutter).toBe(false);
        localStorage.removeItem('menu-declutter');
    });
});

describe('chatBase toast + scroll', () => {
    test('toast dispatches a window CustomEvent carrying message/type, and no-ops on an empty message', () => {
        const c = chatBase('contact');
        const handler = vi.fn();
        window.addEventListener('toast', handler, { once: true });

        c.toast('hello', 'warning');
        expect(handler).toHaveBeenCalledOnce();
        expect(handler.mock.calls[0][0].detail).toEqual({ message: 'hello', type: 'warning' });

        const handler2 = vi.fn();
        window.addEventListener('toast', handler2, { once: true });
        c.toast('');
        expect(handler2).not.toHaveBeenCalled();
    });

    test('scrollToBottom no-ops when #msg-viewport is absent, scrolls it when present', () => {
        const c = chatBase('contact');
        expect(() => c.scrollToBottom()).not.toThrow();

        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        vp.scrollTo = vi.fn();
        document.body.appendChild(vp);

        c.scrollToBottom(true);
        expect(vp.scrollTo).toHaveBeenCalledWith({ top: 999999, behavior: 'smooth' });
    });

    test('loadOlderKeepingPlace keeps the reader on the same message and lets a few lines of the new page peek in above when loading from the very top', async () => {
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c.$wire = { activeUserId: 5 };

        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        let height = 1000;
        Object.defineProperty(vp, 'scrollHeight', { get: () => height });
        vp.scrollTop = 0;
        document.body.appendChild(vp);

        await c.loadOlderKeepingPlace(async () => { height = 1700; });

        expect(vp.scrollTop).toBe(700 - 96);
        expect(c._loadingOlder).toBe(false);
    });

    test('loadOlderKeepingPlace adds no peek nudge when the load started mid-scroll (prefetch)', async () => {
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c.$wire = { activeUserId: 5 };

        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        let height = 1000;
        Object.defineProperty(vp, 'scrollHeight', { get: () => height });
        vp.scrollTop = 300;
        document.body.appendChild(vp);

        await c.loadOlderKeepingPlace(async () => { height = 1700; });

        expect(vp.scrollTop).toBe(300 + 700);
        expect(document.documentElement.classList.contains('no-enter')).toBe(true);
    });

    test('loadOlderKeepingPlace skips the restore when the active conversation changed during load', async () => {
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c.$wire = { activeUserId: 5 };

        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        let height = 1000;
        Object.defineProperty(vp, 'scrollHeight', { get: () => height });
        vp.scrollTop = 30;
        document.body.appendChild(vp);

        await c.loadOlderKeepingPlace(async () => { height = 1700; c.$wire.activeUserId = 6; });

        expect(vp.scrollTop).toBe(30);
        expect(c._loadingOlder).toBe(false);
    });

    test('loadOlderKeepingPlace restore is programmatic', async () => {
        vi.useFakeTimers();
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c.$wire = { activeChannelId: 3 };

        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        let height = 1000;
        Object.defineProperty(vp, 'scrollHeight', { get: () => height });
        document.body.appendChild(vp);

        await c.loadOlderKeepingPlace(async () => { height = 1700; });

        expect(c._programmaticScroll).toBe(true);
        vi.advanceTimersByTime(150);
        expect(c._programmaticScroll).toBe(false);
        vi.useRealTimers();
    });

    test('newBelow defaults to 0', () => {
        expect(chatBase('contact').newBelow).toBe(0);
    });

    test('scrollToBottom marks the scroll programmatic and clears it after the settle window', () => {
        vi.useFakeTimers();
        const c = chatBase('contact');
        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        vp.scrollTo = vi.fn();
        document.body.appendChild(vp);

        c.scrollToBottom();
        expect(c._programmaticScroll).toBe(true);

        vi.advanceTimersByTime(149);
        expect(c._programmaticScroll).toBe(true);
        vi.advanceTimersByTime(1);
        expect(c._programmaticScroll).toBe(false);
        vi.useRealTimers();
    });

    test('_armScrollSettle re-arms while scroll events keep arriving', () => {
        vi.useFakeTimers();
        const c = chatBase('contact');
        c.markProgrammaticScroll();

        vi.advanceTimersByTime(100);
        c._armScrollSettle();
        vi.advanceTimersByTime(100);
        expect(c._programmaticScroll).toBe(true);

        vi.advanceTimersByTime(50);
        expect(c._programmaticScroll).toBe(false);
        vi.useRealTimers();
    });

    test('_rowsNewerThan counts message rows with an id above the marker', () => {
        const c = chatBase('contact');
        const vp = document.createElement('div');
        vp.innerHTML = '<div data-rf="message-1"></div><div data-rf="message-2"></div><div data-rf="message-3"></div>';
        c._msgViewportEl = vp;

        expect(c._rowsNewerThan('message-1')).toBe(2);
        expect(c._rowsNewerThan('message-3')).toBe(0);
    });

    test('loadOlderKeepingPlace ignores a second call while one is running and no-ops without a viewport', async () => {
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c.$wire = {};
        const load = vi.fn(async () => {});

        await c.loadOlderKeepingPlace(load);
        expect(load).not.toHaveBeenCalled();

        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        document.body.appendChild(vp);
        c._loadingOlder = true;

        await c.loadOlderKeepingPlace(load);
        expect(load).not.toHaveBeenCalled();
    });

    test('loadNewer runs the load, then records the last-message marker as _selfMarker and clears its flag', async () => {
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c._readLastMessageMarker = vi.fn(() => 'message-9');
        const load = vi.fn(async () => { expect(c._loadingNewer).toBe(true); });

        await c.loadNewer(load);

        expect(load).toHaveBeenCalledOnce();
        expect(c._selfMarker).toBe('message-9');
        expect(c._loadingNewer).toBe(false);
    });

    test('loadNewer ignores a second call while one is running', async () => {
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c._readLastMessageMarker = vi.fn(() => 'message-9');
        const load = vi.fn(async () => {});
        c._loadingNewer = true;

        await c.loadNewer(load);

        expect(load).not.toHaveBeenCalled();
        expect(c._selfMarker).toBeNull();
    });

    test('loadNewer swallows a failing load, leaves _selfMarker untouched and releases the flag', async () => {
        const c = chatBase('contact');
        c.$nextTick = () => Promise.resolve();
        c._readLastMessageMarker = vi.fn(() => 'message-9');

        await expect(c.loadNewer(async () => { throw new Error('boom'); })).resolves.toBeUndefined();

        expect(c._selfMarker).toBeNull();
        expect(c._loadingNewer).toBe(false);
    });
});

describe('chatBase recovery from a request that never settles', () => {
    beforeEach(() => vi.useFakeTimers());
    afterEach(() => vi.useRealTimers());

    const stuck = () => {
        const c = Object.assign(chatBase('contact'), { toast: vi.fn(), _repollNow: vi.fn(), roomSwap: vi.fn() });
        c.$wire = { cancelUpload: vi.fn() };
        return c;
    };

    test('a room switch that never answers is cancelled and unlocks the composer', async () => {
        const c = stuck();
        const call = new Promise(() => {});
        call._livewireAction = { cancel: vi.fn() };
        c._switching = 3;

        const done = c._switchCall(3, call).finally(() => c._switchEnd(3)).catch(() => 'gave up');
        await vi.advanceTimersByTimeAsync(15000);

        expect(await done).toBe('gave up');
        expect(call._livewireAction.cancel).toHaveBeenCalled();
        expect(c._switching).toBe(null);
        expect(c.toast).toHaveBeenCalledTimes(1);
        expect(c._repollNow).toHaveBeenCalledWith(false);
    });

    test('a room switch that answers in time does nothing extra', async () => {
        const c = stuck();
        await c._switchCall(1, Promise.resolve('ok'));
        await vi.advanceTimersByTimeAsync(15000);

        expect(c.toast).not.toHaveBeenCalled();
    });

    test('an upload with no progress for a minute is cancelled and frees the buttons', async () => {
        const c = stuck();
        c.uploading = 1;
        c.watchUpload(true);
        await vi.advanceTimersByTimeAsync(59000);
        c.watchUpload(true);
        await vi.advanceTimersByTimeAsync(59000);
        expect(c.$wire.cancelUpload).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(1000);
        expect(c.$wire.cancelUpload).toHaveBeenCalledWith('composer.attachments');
        expect(c.uploading).toBe(0);
    });

    test('each chat keeps its own upload timer, and destroying one stops only its own', async () => {
        const first = stuck();
        const second = stuck();
        first.uploading = 1;
        second.uploading = 1;
        first.watchUpload(true);
        second.watchUpload(true);
        second.destroy();
        await vi.advanceTimersByTimeAsync(60000);

        expect(first.$wire.cancelUpload).toHaveBeenCalledTimes(1);
        expect(second.$wire.cancelUpload).not.toHaveBeenCalled();
    });

    test('a stalled upload cancels every queued file, and nothing when none is left', async () => {
        const c = stuck();
        c.uploading = 2;
        c.watchUpload(true);
        await vi.advanceTimersByTimeAsync(60000);
        expect(c.$wire.cancelUpload).toHaveBeenCalledTimes(2);

        c.watchUpload(true);
        await vi.advanceTimersByTimeAsync(60000);
        expect(c.$wire.cancelUpload).toHaveBeenCalledTimes(2);
        expect(c.toast).toHaveBeenCalledTimes(1);
    });

    test('a switch waiting behind another request can no longer run after giving up', async () => {
        const c = stuck();
        const call = new Promise(() => {});
        call._livewireAction = { cancel: vi.fn(), _fire: vi.fn() };
        c._switching = 1;

        const done = c._switchCall(1, call).catch(() => 'gave up');
        await vi.advanceTimersByTimeAsync(15000);

        expect(await done).toBe('gave up');
        expect(call._livewireAction._fire).toBe(null);
    });

    test('a finished upload stops the watch', async () => {
        const c = stuck();
        c.watchUpload(true);
        c.watchUpload(false);
        await vi.advanceTimersByTimeAsync(120000);

        expect(c.$wire.cancelUpload).not.toHaveBeenCalled();
    });
});

describe('chatBase search/filter panel toggles', () => {
    test('openMessageSearch toggles searchMessages and closes the type-filter panel when opening', () => {
        const c = chatBase('contact');
        c.$nextTick = (cb) => cb();
        c.typeFilterOpen = true;
        c.openMessageSearch();
        expect(c.searchMessages).toBe(true);
        expect(c.typeFilterOpen).toBe(false);

        c.openMessageSearch();
        expect(c.searchMessages).toBe(false);
    });

    test('toggleFilterPanel toggles typeFilterOpen and closes search when opening', () => {
        const c = chatBase('contact');
        c.searchMessages = true;
        c.toggleFilterPanel();
        expect(c.typeFilterOpen).toBe(true);
        expect(c.searchMessages).toBe(false);
    });

    test('focusSearchResult guards a falsy id and otherwise closes search + focuses the message via the messages island', () => {
        const c = chatBase('contact');
        c.$wire = createWireMock();
        c.searchMessages = true;

        c.focusSearchResult(0);
        expect(c.searchMessages).toBe(true);

        c.focusSearchResult(42);
        expect(c.searchMessages).toBe(false);
        expect(c.$wire._islands.messages.focusMessage).toHaveBeenCalledWith(42);
    });
});

describe('chatBase backToLatest', () => {
    test('in a jumped-to (anchor) window it reloads the newest messages via clearFocus before scrolling down', async () => {
        const c = chatBase('contact');
        c.$wire = createWireMock({ focusAnchorId: 42 });
        c.$nextTick = (cb) => cb();
        c.scrollToBottom = vi.fn();

        c.backToLatest();
        await Promise.resolve();
        await Promise.resolve();

        expect(c.$wire._islands.messages.clearFocus).toHaveBeenCalledOnce();
        expect(c.scrollToBottom).toHaveBeenCalledOnce();
    });

    test('outside an anchor window it only scrolls smoothly, with no server call', () => {
        const c = chatBase('contact');
        c.$wire = createWireMock({ focusAnchorId: null });
        c.scrollToBottom = vi.fn();

        c.backToLatest();

        expect(c.$wire.$island).not.toHaveBeenCalled();
        expect(c.scrollToBottom).toHaveBeenCalledWith(true);
    });
});

describe('chatBase day list', () => {
    const setup = (hasOlder) => {
        const c = chatBase('contact');
        c.$wire = createWireMock({ hasOlder });
        document.body.innerHTML = '<div id="msg-viewport">'
            + '<div data-day="2026-10-10"></div><div data-rf="message-5"></div>'
            + '<div data-day="2026-10-11"></div><div data-rf="new-x"></div><div data-rf="message-9"></div></div>';
        return c;
    };

    test('lists loaded days from the DOM newest-first with no server call when nothing older exists', () => {
        const c = setup(false);

        c.toggleDays();

        expect(c.dayList).toEqual([{ day: '2026-10-11', id: 9 }, { day: '2026-10-10', id: 5 }]);
        expect(c.$wire.$island).not.toHaveBeenCalled();
    });

    test('with older history it asks the server, merges unseen days and keeps each day\'s true first message id', async () => {
        const c = setup(true);
        c.$wire.$island('messages').days.mockResolvedValue([{ day: '2026-10-10', id: 2 }, { day: '2026-10-01', id: 1 }]);

        c.toggleDays();
        await Promise.resolve();
        await Promise.resolve();

        expect(c.$wire._islands.messages.days).toHaveBeenCalledWith();
        expect(c.dayList.map(d => d.day)).toEqual(['2026-10-11', '2026-10-10', '2026-10-01']);
        expect(c.dayList.find(d => d.day === '2026-10-10').id).toBe(2);
        expect(c.dayRows.filter(r => r.header).length).toBe(1);
    });

    test('reopening within the TTL reuses the in-browser copy instead of calling the server again', async () => {
        const c = setup(true);
        c.$wire.$island('messages').days.mockResolvedValue([{ day: '2026-10-01', id: 1 }]);

        c.toggleDays();
        await Promise.resolve();
        await Promise.resolve();
        c.toggleDays();
        c.toggleDays();

        expect(c.$wire._islands.messages.days).toHaveBeenCalledTimes(1);
        expect(c.dayList.map(d => d.day)).toContain('2026-10-01');
    });

    test('in a jumped-to (anchor) window it also asks the server, since newer days are not loaded either', () => {
        const c = setup(false);
        c.$wire.focusAnchorId = 5;

        c.toggleDays();

        expect(c.$wire._islands.messages.days).toHaveBeenCalledOnce();
    });

    test('jumpToDay closes the panel and scrolls to that day\'s first message', () => {
        const c = setup(false);
        c.scrollToMessage = vi.fn();
        c.daysOpen = true;

        c.jumpToDay({ day: '2026-10-10', id: 5 });

        expect(c.daysOpen).toBe(false);
        expect(c.scrollToMessage).toHaveBeenCalledWith(5);
    });
});

describe('chatBase toggleFiles (shared attachment gallery)', () => {
    const setup = () => {
        const c = chatBase('contact');
        c.$wire = createWireMock();
        return c;
    };

    test('a fresh open fetches once and caches; re-opening within the TTL never calls the server again', async () => {
        const c = setup();
        c.$wire.$island('messages').files.mockResolvedValue([
            { key: '9:0', msg_id: 9, index: 0, kind: 'doc', url: '/a.pdf', name: 'a.pdf', size_label: '4 KB', time: '' },
            { key: '7:0', msg_id: 7, index: 0, kind: 'image', url: '/b.png', name: 'b.png', size_label: '2 KB', time: '' },
        ]);

        c.toggleFiles();
        await Promise.resolve();
        await Promise.resolve();
        await Promise.resolve();
        expect(c.filesList).toHaveLength(2);
        expect(c.filesLoading).toBe(false);

        c.toggleFiles(); // closes
        c.toggleFiles(); // reopens → cache branch, zero refetch

        expect(c.$wire._islands.messages.files).toHaveBeenCalledTimes(1);
        expect(c.filesList).toHaveLength(2);
    });

    test('switching conversation empties the list immediately and refetches (conv-keyed cache)', async () => {
        const c = setup();
        c.$wire.$island('messages').files.mockResolvedValue([
            { key: '9:0', msg_id: 9, index: 0, kind: 'doc', url: '/a.pdf', name: 'a.pdf', size_label: '4 KB', time: '' },
        ]);

        c.toggleFiles();
        await Promise.resolve();
        await Promise.resolve();
        await Promise.resolve();

        c.$wire.activeUserId = 42;
        c.toggleFiles(); // closes (was open)
        c.toggleFiles(); // reopens → conv switch detected

        expect(c.filesList).toEqual([]);
        expect(c.filesLoading).toBe(true);
    });
});

describe('chatBase toggleBookmarks', () => {
    const setup = (pinned) => {
        const c = chatBase('contact');
        c.$wire = createWireMock();
        c.$store = { pinned: { getPinned: () => pinned, isPinned: (id) => pinned.includes(id) } };
        document.body.innerHTML = '<div data-rf="message-7"><button data-sender="Ali" data-body="hello"></button></div>';
        return c;
    };

    test('resolves loaded messages from the DOM and never calls the server', () => {
        const c = setup([7]);
        c.searchMessages = true;

        c.toggleBookmarks();

        expect(c.bookmarksOpen).toBe(true);
        expect(c.searchMessages).toBe(false);
        expect(c.bookmarkList).toEqual([{ id: 7, body: 'hello', sender_name: 'Ali', time: '' }]);
        expect(c.$wire.$island).not.toHaveBeenCalled();
    });

    test('asks the server only for ids missing from the DOM and merges newest-first', async () => {
        const c = setup([7, 3]);
        const row = { id: 3, body: 'old', sender_name: 'Sara', time: '1d', is_mine: false };
        c.$wire.$island('messages').bookmarks.mockResolvedValue([row]);
        c.$wire.$island.mockClear();

        c.toggleBookmarks();
        await Promise.resolve();
        await Promise.resolve();

        expect(c.$wire._islands.messages.bookmarks).toHaveBeenCalledWith([3]);
        expect(c.bookmarkList.map(b => b.id)).toEqual([7, 3]);
    });
});

describe('chatBase insertEmoji', () => {
    test('splices the emoji at the cursor, sets composer.body on $wire, and moves the caret past it', () => {
        const c = chatBase('contact');
        c.$wire = createWireMock();
        c.emojiOpen = true;
        c.$nextTick = (cb) => cb();

        const ta = document.createElement('textarea');
        ta.id = 'msg-ta';
        ta.value = 'hi !';
        ta.focus = vi.fn();
        document.body.appendChild(ta);
        ta.selectionStart = ta.selectionEnd = 3;

        c.insertEmoji('😀');

        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', 'hi 😀!', false);
        expect(ta.value).toBe('hi 😀!');
        expect(c.emojiOpen).toBe(true);
        expect(ta.focus).toHaveBeenCalledOnce();
    });

    test('no-ops when the textarea is missing or the value is not a string', () => {
        const c = chatBase('contact');
        c.$wire = createWireMock();
        expect(() => c.insertEmoji('😀')).not.toThrow();
        expect(c.$wire.set).not.toHaveBeenCalled();
        expect(() => c.insertEmoji(123)).not.toThrow();
    });
});

describe('chatBase reply/delete state + wire sync', () => {
    test('cancelReply clears local state and calls $wire.cancelReply when a wire is present', () => {
        const c = chatBase('contact');
        c.replyingTo = { id: 1 };
        c.$wire = createWireMock();

        c.cancelReply();

        expect(c.replyingTo).toBeNull();
        expect(c.$wire.cancelReply).toHaveBeenCalledOnce();
    });

    test('cancelDelete clears deletingId', () => {
        const c = chatBase('contact');
        c.deletingId = 7;
        c.cancelDelete();
        expect(c.deletingId).toBeNull();
    });

    test('useQuoteChip starts a reply only when the chip is visible and has an id', () => {
        const c = chatBase('contact');
        c.startReply = vi.fn();

        c.quoteChip = { visible: false, id: 5, sender: 'Ali', snippet: 'hi' };
        c.useQuoteChip();
        expect(c.startReply).not.toHaveBeenCalled();

        c.quoteChip = { visible: true, id: 0, sender: 'Ali', snippet: 'hi' };
        c.useQuoteChip();
        expect(c.startReply).not.toHaveBeenCalled();

        c.quoteChip = { visible: true, id: 5, sender: 'Ali', snippet: 'hi' };
        c.useQuoteChip();
        expect(c.startReply).toHaveBeenCalledWith(5, 'Ali', 'hi');
    });

    test('deleteMessage guards a null deletingId, then on success clears state and syncs the sidebar with the SAME captured wire', async () => {
        const c = chatBase('contact');
        c.$wire = createWireMock();
        c._syncSidebarAfterOwnAction = vi.fn();

        c.deletingId = null;
        await c.deleteMessage();
        expect(c.$wire.$island).not.toHaveBeenCalled();

        c.deletingId = 9;
        c.openActionsId = 9;
        const wireAtCallTime = c.$wire;
        await c.deleteMessage();

        expect(wireAtCallTime._islands.messages.deleteMessage).toHaveBeenCalledWith(9);
        expect(c.deletingId).toBeNull();
        expect(c.openActionsId).toBeNull();
        expect(c._syncSidebarAfterOwnAction).toHaveBeenCalledWith(wireAtCallTime);
    });

    test('deleteMessage toasts an error and leaves state untouched if the island call rejects', async () => {
        const c = chatBase('contact');
        c.$wire = createWireMock();
        c.$wire._islands.messages = { deleteMessage: vi.fn(() => Promise.reject(new Error('boom'))) };
        c.toast = vi.fn();
        c.deletingId = 3;

        await c.deleteMessage();

        expect(c.toast).toHaveBeenCalledWith('خطا در حذف پیام.', 'error');
        expect(c.deletingId).toBe(3);
    });
});

describe('chatBase auto-resize helpers', () => {
    test('initAutoResize marks the element and defines _setAutoHeight exactly once per element', () => {
        const c = chatBase('contact');
        const el = document.createElement('textarea');

        c.initAutoResize(el);
        expect(el._autoResizeInit).toBe(true);
        expect(typeof el._setAutoHeight).toBe('function');

        const firstHeightFn = el._setAutoHeight;
        c.initAutoResize(el);
        expect(el._setAutoHeight).toBe(firstHeightFn);
    });

    test('initAutoResize no-ops on a null element', () => {
        const c = chatBase('contact');
        expect(() => c.initAutoResize(null)).not.toThrow();
    });

    test('resetAutoResize clears the manual-resize marker and inline height', () => {
        const c = chatBase('contact');
        const el = document.createElement('textarea');
        el.setAttribute('data-manual-resize', '1');
        el.style.height = '80px';

        c.resetAutoResize(el);

        expect(el.hasAttribute('data-manual-resize')).toBe(false);
        expect(el.style.height).toBe('');
    });

    test('resetAutoResize writes the height through the programmatic setter when the box is initialised', () => {
        const c = chatBase('contact');
        const el = document.createElement('textarea');
        el._setAutoHeight = vi.fn();
        el.style.height = '80px';

        c.resetAutoResize(el);

        expect(el._setAutoHeight).toHaveBeenCalledWith('');
    });

    test('refitComposer resets the manual size only when the box is empty, then re-fits', () => {
        const c = chatBase('contact');
        const el = document.createElement('textarea');
        el.id = 'msg-ta';
        document.body.appendChild(el);
        el.setAttribute('data-manual-resize', '1');
        el.style.height = '200px';
        const reset = vi.spyOn(c, 'resetAutoResize');
        const grow = vi.spyOn(c, 'autoGrow').mockImplementation(() => {});

        el.value = 'draft';
        c.refitComposer();
        expect(reset).not.toHaveBeenCalled();
        expect(grow).toHaveBeenCalledWith(el, 160);

        el.value = '';
        c.refitComposer();
        expect(reset).toHaveBeenCalledWith(el);
        expect(el.hasAttribute('data-manual-resize')).toBe(false);
        el.remove();
    });
});

describe('chatBase _ringIncoming while the tab is hidden (background pop-up polling keeps running)', () => {
    let hidden;

    beforeEach(() => {
        hidden = true;
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });
    });

    afterEach(() => {
        delete document.hidden;
    });

    test.each(['contact', 'channel'])('a destroyed %s stays silent for late arrivals and previously queued rings', (scope) => {
        const c = chatBase(scope);
        c.$store = { sound: { playIncoming: vi.fn() } };
        c._ringIncoming(null);
        expect(c._ringPending).toEqual({ id: null });

        c._destroyed = true;
        hidden = false;
        c._ringIncoming(5);
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
        c._flushPendingRing();
        expect(c._ringPending).toBeNull();
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });

    test('a hidden ring is deferred silently and plays exactly once when the tab becomes visible', () => {
        const c = chatBase('contact');
        c.$store = { sound: { playIncoming: vi.fn() } };

        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();

        c._flushPendingRing();
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();

        hidden = false;
        c._flushPendingRing();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledExactlyOnceWith(null, 'contact');

        c._flushPendingRing();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
    });

    test('after the return ding, the catch-up tick\'s ring for the same event is suppressed for 8s, then dings resume', () => {
        const c = chatBase('contact');
        c.$store = { sound: { playIncoming: vi.fn() } };
        const now = vi.spyOn(Date, 'now');
        now.mockReturnValue(100_000);

        c._ringIncoming(null);
        hidden = false;
        c._flushPendingRing();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();

        now.mockReturnValue(105_000);
        c._ringIncoming(5);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();

        now.mockReturnValue(109_000);
        c._ringIncoming(5);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledTimes(2);

        now.mockRestore();
    });

    test('the next poll delay is jittered ±25% while hidden but only ±10% while visible', () => {
        const delays = [];
        const spy = vi.spyOn(global, 'setTimeout').mockImplementation((_fn, ms) => { delays.push(ms); return 1; });
        const rand = vi.spyOn(Math, 'random');
        const c = chatBase('contact');
        c.$wire = createWireMock({ activeUserId: null });
        c._pollIntervalMs = 30000;
        const range = (r) => { rand.mockReturnValue(r); c._schedulePollTick(); return delays.at(-1); };

        expect([range(0), range(1)]).toEqual([22500, 37500]);

        hidden = false;
        expect([range(0), range(1)]).toEqual([27000, 33000]);

        spy.mockRestore();
        rand.mockRestore();
    });

    test('with a healthy socket and no room open the poll waits 60 s, otherwise it keeps the backed-off interval', () => {
        const delays = [];
        const spy = vi.spyOn(global, 'setTimeout').mockImplementation((_fn, ms) => { delays.push(ms); return 1; });
        const rand = vi.spyOn(Math, 'random');
        hidden = false;
        const c = chatBase('contact');
        c.$wire = createWireMock({ activeUserId: null });
        c._pollIntervalMs = 10000;
        const range = (r) => { rand.mockReturnValue(r); c._schedulePollTick(); return delays.at(-1); };

        expect([range(0), range(1)]).toEqual([9000, 11000]);

        c._signalHealthy = () => true;
        expect([range(0), range(1)]).toEqual([54000, 66000]);

        hidden = true;
        expect([range(0), range(1)]).toEqual([7500, 12500]);

        spy.mockRestore();
        rand.mockRestore();
    });
});

describe('chatBase ring memory — one ding per newest incoming message across pages (chat-unread:{uid}:{scope})', () => {
    let hidden;

    const newest = (value) => {
        document.querySelectorAll('[data-newest-unread]').forEach((el) => el.remove());
        if (value === null) return;
        const el = document.createElement('aside');
        el.setAttribute('data-newest-unread', String(value));
        document.body.appendChild(el);
    };

    const page = (scope = 'contact', muted = false) => {
        const c = chatBase(scope);
        c.$store = { sound: { playIncoming: vi.fn(), isMuted: vi.fn(() => muted) } };
        return c;
    };

    beforeEach(() => {
        hidden = false;
        document.documentElement.dataset.uid = '3';
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });
    });

    afterEach(() => {
        delete document.hidden;
        delete document.documentElement.dataset.uid;
        newest(null);
    });

    test('the same newest message rings once across two pages and a higher id rings again', () => {
        const a = page();
        const b = page();

        newest(10);
        a._ringIncoming(null);
        b._ringIncoming(null);
        expect(a.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(b.$store.sound.playIncoming).not.toHaveBeenCalled();
        expect(localStorage.getItem('chat-unread:3:contact')).toBe('10');

        newest(11);
        b._lastIncomingAt = 0;
        b._ringIncoming(null);
        expect(b.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(localStorage.getItem('chat-unread:3:contact')).toBe('11');
    });

    test('a parked ring is dropped at flush when another page already rang, and it starts no deaf window', () => {
        const a = page();
        const b = page();

        hidden = true;
        newest(10);
        b._ringIncoming(null);
        expect(b._ringPending).toEqual({ id: null, marker: undefined });
        expect(localStorage.getItem('chat-unread:3:contact')).toBeNull();

        hidden = false;
        a._ringIncoming(null);
        b._flushPendingRing();

        expect(a.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(b.$store.sound.playIncoming).not.toHaveBeenCalled();
        expect(b._lastIncomingAt).toBe(0);
    });

    test('a parked ring nobody else handled still rings once on return and saves the mark', () => {
        const b = page();

        hidden = true;
        newest(10);
        b._ringIncoming(null);
        expect(localStorage.getItem('chat-unread:3:contact')).toBeNull();

        hidden = false;
        b._flushPendingRing();
        expect(b.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(localStorage.getItem('chat-unread:3:contact')).toBe('10');
    });

    test('the mark is kept per scope and per user', () => {
        newest(10);
        page('contact')._ringIncoming(null);
        const channel = page('channel');
        channel._ringIncoming(null);
        expect(channel.$store.sound.playIncoming).toHaveBeenCalledOnce();

        document.documentElement.dataset.uid = '4';
        const other = page('contact');
        other._ringIncoming(null);
        expect(other.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(['chat-unread:3:contact', 'chat-unread:3:channel', 'chat-unread:4:contact'].map((k) => localStorage.getItem(k))).toEqual(['10', '10', '10']);
    });

    test('an open thread uses its own last-message marker, and a muted thread never advances the mark', () => {
        const c = page();
        c._ringIncoming(7, 'message-42');
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(localStorage.getItem('chat-unread:3:contact')).toBe('42');

        const again = page();
        again._ringIncoming(7, 'message-42');
        expect(again.$store.sound.playIncoming).not.toHaveBeenCalled();

        localStorage.clear();
        const muted = page('contact', true);
        muted._ringIncoming(7, 'message-50');
        expect(muted.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(localStorage.getItem('chat-unread:3:contact')).toBeNull();
    });

    test('an unparseable marker, a missing attribute and a throwing storage all fail open', () => {
        const noAttr = page();
        noAttr._ringIncoming(null);
        expect(noAttr.$store.sound.playIncoming).toHaveBeenCalledOnce();

        const badMarker = page();
        badMarker._ringIncoming(7, 'message-x');
        expect(badMarker.$store.sound.playIncoming).toHaveBeenCalledOnce();

        newest(10);
        const spy = vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('blocked'); });
        const blocked = page();
        blocked._ringIncoming(null);
        expect(blocked.$store.sound.playIncoming).toHaveBeenCalledOnce();
        spy.mockRestore();
    });

    test('a message skipped by the 1.5 s cooldown is not saved as heard, so another page still rings it', () => {
        const a = page();
        const b = page();

        newest(10);
        a._ringIncoming(null);
        newest(11);
        a._ringIncoming(null);
        expect(a.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(localStorage.getItem('chat-unread:3:contact')).toBe('10');

        b._ringIncoming(null);
        expect(b.$store.sound.playIncoming).toHaveBeenCalledOnce();
        expect(localStorage.getItem('chat-unread:3:contact')).toBe('11');
    });

    test('global hush saves nothing as heard', () => {
        const c = page();
        c.$store.sound.globalHush = true;
        newest(10);
        c._ringIncoming(null);
        expect(localStorage.getItem('chat-unread:3:contact')).toBeNull();
    });

    test('a muted-only rise stays silent and saves nothing, so an unheard earlier message can still ring', () => {
        const a = page();
        a._riseOnlyMuted = () => true;

        newest(101);
        a._ringIncoming(null);
        expect(a.$store.sound.playIncoming).not.toHaveBeenCalled();
        expect(localStorage.getItem('chat-unread:3:contact')).toBeNull();

        const thread = page();
        thread._ringIncoming(7, 'message-100');
        expect(thread.$store.sound.playIncoming).toHaveBeenCalledOnce();
    });

    test('an attribute of 0 (nothing unread any more) drops a stale ring', () => {
        const c = page();
        newest(0);
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    });
});

describe('chatBase.loadOlderKeepingPlace — anchor-row restore (added 2026-11-02)', () => {
    let docTop
    let vp
    let row
    let c

    const setup = (rowDocTop = 0) => {
        vi.useFakeTimers()
        vi.stubGlobal('requestAnimationFrame', (cb) => setTimeout(cb, 16))
        docTop = rowDocTop
        vp = document.createElement('div')
        vp.id = 'msg-viewport'
        vp.scrollTop = 0
        vp.getBoundingClientRect = () => ({ top: 0 })
        row = document.createElement('div')
        row.dataset.rf = 'message-7'
        row.getBoundingClientRect = () => ({ top: docTop - vp.scrollTop })
        vp.appendChild(row)
        document.body.appendChild(vp)
        c = chatBase('contact')
        c.$nextTick = () => Promise.resolve()
        c.$wire = { activeUserId: 5 }
    }

    afterEach(() => {
        document.body.innerHTML = ''
        vi.useRealTimers()
        vi.unstubAllGlobals()
    })

    test('keeps the same message on screen with a 96px peek of the new page above it', async () => {
        setup()
        await c.loadOlderKeepingPlace(async () => { docTop += 700 })
        expect(docTop - vp.scrollTop).toBe(96)
    })

    test('keeps correcting for height that changes above the message right after the load', async () => {
        setup()
        await c.loadOlderKeepingPlace(async () => { docTop += 700 })
        docTop += 40
        vi.advanceTimersByTime(40)
        expect(docTop - vp.scrollTop).toBe(96)
    })

    test('stops correcting once the reader scrolls', async () => {
        setup()
        await c.loadOlderKeepingPlace(async () => { docTop += 700 })
        vp.dispatchEvent(new Event('wheel'))
        const stopped = vp.scrollTop
        docTop += 40
        vi.advanceTimersByTime(100)
        expect(vp.scrollTop).toBe(stopped)
    })

    test('stops correcting after the settle window', async () => {
        setup()
        await c.loadOlderKeepingPlace(async () => { docTop += 700 })
        vi.advanceTimersByTime(600)
        const settled = vp.scrollTop
        docTop += 40
        vi.advanceTimersByTime(100)
        expect(vp.scrollTop).toBe(settled)
    })

    test('does not scroll when nothing was added above', async () => {
        setup()
        await c.loadOlderKeepingPlace(async () => {})
        expect(vp.scrollTop).toBe(0)
    })

    test('falls back to the height difference when the reference message disappears', async () => {
        setup()
        let height = 1000
        Object.defineProperty(vp, 'scrollHeight', { get: () => height })
        await c.loadOlderKeepingPlace(async () => { height = 1700; vp.removeChild(row) })
        expect(vp.scrollTop).toBe(700 - 96)
    })

    test('does not snap the reader back when they scrolled during the load round trip', async () => {
        setup()
        let height = 1000
        Object.defineProperty(vp, 'scrollHeight', { get: () => height })
        await c.loadOlderKeepingPlace(async () => { docTop += 700; height = 1700; vp.scrollTop += 500 })
        expect(vp.scrollTop).toBe(500 + 700)
        const settled = vp.scrollTop
        vi.advanceTimersByTime(100)
        expect(vp.scrollTop).toBe(settled)
    })

    test('a clamped short pane no longer lands inside the new block', async () => {
        setup(0)
        vp.scrollTop = 0
        let height = 300
        Object.defineProperty(vp, 'scrollHeight', { get: () => height })
        await c.loadOlderKeepingPlace(async () => { docTop += 900; height = 1200 })
        expect(docTop - vp.scrollTop).toBe(96)
    })
})

describe('chatBase refactor guards — edge cases that must stay identical', () => {
    test('_conv prefers a valid channel id over a valid user id, and treats non-integers as absent', () => {
        const c = chatBase('channel')

        c.$wire = { activeChannelId: 3, activeUserId: 8 }
        expect(c._conv()).toBe(3)

        c.$wire = { activeChannelId: 0, activeUserId: 8 }
        expect(c._conv()).toBe(0)

        for (const bad of ['4', 1.5, NaN, null, undefined, () => {}]) {
            c.$wire = { activeChannelId: bad, activeUserId: 8 }
            expect(c._conv()).toBe(8)
            c.$wire = { activeChannelId: bad, activeUserId: bad }
            expect(c._conv()).toBeNull()
        }
    })

    test('_conv reads $wire exactly once', () => {
        const c = chatBase('channel')
        let reads = 0
        Object.defineProperty(c, '$wire', { configurable: true, get() { reads++; return { activeChannelId: 2 } } })

        c._conv()

        expect(reads).toBe(1)
    })

    test('_rowsNewerThan returns 0 without a viewport, ignores rows without a numeric tail, and treats a missing marker as 0', () => {
        const c = chatBase('contact')
        expect(c._rowsNewerThan('message-1')).toBe(0)

        const vp = document.createElement('div')
        vp.innerHTML = '<div data-rf="message-4"></div><div data-rf="message-x"></div><div data-rf="channel-message-9"></div><div data-rf="message-2"></div>'
        document.body.appendChild(vp)
        c._msgViewportEl = vp

        expect(c._rowsNewerThan('message-3')).toBe(2)
        expect(c._rowsNewerThan(null)).toBe(3)
        expect(c._rowsNewerThan('zzz')).toBe(3)
    })

    test('_riseOnlyMuted: first call is never "muted", an unchanged total reuses the previous verdict, a muted-only rise is muted, any unmuted rise is not', () => {
        const c = chatBase('contact')
        const muted = new Set([1])
        c.$store = { sound: { isMuted: (id) => muted.has(id) } }
        let total = 0
        c._readUnread = () => total
        const rows = (map) => {
            document.body.innerHTML = ''
            for (const [id, n] of Object.entries(map)) {
                const el = document.createElement('div')
                el.dataset.unreadId = id
                el.dataset.unread = n
                document.body.appendChild(el)
            }
        }

        rows({ 1: 1, 2: 1 }); total = 2
        expect(c._riseOnlyMuted()).toBe(false)

        rows({ 1: 2, 2: 1 }); total = 3
        expect(c._riseOnlyMuted()).toBe(true)

        rows({ 1: 2, 2: 1 })
        expect(c._riseOnlyMuted()).toBe(true)

        rows({ 1: 2, 2: 2 }); total = 4
        expect(c._riseOnlyMuted()).toBe(false)
    })

    test('_pushMessage shows an identifiable incoming preview and falls back for ambiguous changes', () => {
        const c = chatBase('channel')
        document.body.innerHTML = '<div data-unread-id="1" data-unread="0" data-notify-name="گروه" data-notify-sender="علی" data-notify-body="سلام"></div><div data-unread-id="2" data-unread="0" data-notify-name="دیگر"></div>'
        const [first, second] = document.querySelectorAll('[data-unread-id]')
        expect(c._pushMessage(0, 'عمومی')).toEqual(['پیام جدید', 'عمومی'])
        first.dataset.unread = '1'
        expect(c._pushMessage(1, 'عمومی')).toEqual(['گروه', 'علی: سلام'])
        first.dataset.unread = '2'
        second.dataset.unread = '1'
        expect(c._pushMessage(3, 'عمومی')).toEqual(['پیام جدید', 'عمومی'])
        first.dataset.unread = '3'
        first.dataset.notifyMine = '1'
        expect(c._pushMessage(4, 'عمومی')).toEqual(['پیام جدید', 'عمومی'])
        first.dataset.notifyMine = '0'
        first.dataset.notifySender = ''
        first.dataset.notifyBody = 'پیوست'
        first.dataset.unread = '4'
        expect(c._pushMessage(5, 'عمومی')).toEqual(['گروه', 'پیوست'])
        first.dataset.unread = '5'
        expect(c._pushMessage(7, 'عمومی')).toEqual(['پیام جدید', 'عمومی'])
    })

    test('_settlePin stops on wheel/touchstart/pointerdown/keydown only', () => {
        vi.useFakeTimers()
        try {
            for (const type of ['wheel', 'touchstart', 'pointerdown', 'keydown', 'click', 'scroll']) {
                const c = chatBase('contact')
                const vp = document.createElement('div')
                document.body.appendChild(vp)
                const pin = vi.fn(() => true)
                c._settlePin(vp, pin)
                vi.advanceTimersByTime(5)
                vp.dispatchEvent(new Event(type))
                const before = pin.mock.calls.length
                vi.advanceTimersByTime(60)
                expect(pin.mock.calls.length === before).toBe(['wheel', 'touchstart', 'pointerdown', 'keydown'].includes(type))
            }
        } finally {
            vi.useRealTimers()
        }
    })
})

describe('chatBase _conv — the open conversation id survives Livewire\'s function fallback for foreign properties (added 2026-11-02)', () => {
    const livewireWire = (state) => new Proxy(state, { get: (t, p) => (p in t ? t[p] : () => {}) })

    test('returns whichever of the two ids is a real integer, and null when none is', () => {
        const c = chatBase('channel')

        c.$wire = livewireWire({ activeChannelId: 3 })
        expect(c._conv()).toBe(3)

        c.$wire = livewireWire({ activeUserId: 8 })
        expect(c._conv()).toBe(8)

        c.$wire = livewireWire({ activeChannelId: null })
        expect(c._conv()).toBeNull()
    })

    test('loadOlderKeepingPlace still restores the scroll position inside a channel, where activeUserId is not a property', async () => {
        const c = chatBase('channel')
        c.$nextTick = () => Promise.resolve()
        c.$wire = livewireWire({ activeChannelId: 3 })

        const vp = document.createElement('div')
        vp.id = 'msg-viewport'
        let height = 1000
        Object.defineProperty(vp, 'scrollHeight', { get: () => height })
        vp.scrollTop = 0
        document.body.appendChild(vp)

        await c.loadOlderKeepingPlace(async () => { height = 1700 })

        expect(vp.scrollTop).toBe(700 - 96)
    })
})

describe('chatBase general (id = null) ding respects per-room mute using the unread counts already in the sidebar rows', () => {
    beforeEach(() => {
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => false });
    });

    afterEach(() => {
        delete document.hidden;
    });

    function setup(muted = []) {
        const c = chatBase('contact');
        let total = 0;
        c._readUnread = () => total;
        c.$store = { sound: { isMuted: (id) => muted.includes(id), playIncoming: vi.fn() } };
        const rows = (counts) => {
            document.body.innerHTML = Object.entries(counts)
                .map(([id, n]) => `<div data-unread-id="${id}" data-unread="${n}"></div>`)
                .join('');
            total = Object.values(counts).reduce((a, b) => a + b, 0);
        };
        return { c, rows };
    }

    test('a rise only in muted rooms stays silent', () => {
        const { c, rows } = setup([2]);
        rows({ 1: 0, 2: 0 });
        c._ringIncoming(null);
        c.$store.sound.playIncoming.mockClear();
        c._lastIncomingAt = 0;

        rows({ 1: 0, 2: 1 });
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    })

    test('a rise in an unmuted room rings even if a muted room also rose; all-muted stays silent', () => {
        const { c, rows } = setup([2, 3]);
        rows({ 1: 0, 2: 0, 3: 0 });
        c._ringIncoming(null);
        c.$store.sound.playIncoming.mockClear();
        c._lastIncomingAt = 0;

        rows({ 1: 0, 2: 1, 3: 1 });
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();

        c._lastIncomingAt = 0;
        rows({ 1: 1, 2: 2, 3: 1 });
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
    })

    test('a rise the visible rows cannot explain (e.g. a room outside the loaded list) fails open and rings', () => {
        const { c, rows } = setup([2]);
        rows({ 2: 0 });
        c._ringIncoming(null);
        c.$store.sound.playIncoming.mockClear();
        c._lastIncomingAt = 0;

        rows({ 2: 1 });
        c._readUnread = () => 3;
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
    })

    test('hidden tab: an unmuted rise parked first still dings on return even if a muted-only rise follows before the user returns', () => {
        const { c, rows } = setup([2]);
        rows({ 1: 0, 2: 0 });
        c._ringIncoming(null);
        c.$store.sound.playIncoming.mockClear();
        c._lastIncomingAt = 0;

        Object.defineProperty(document, 'hidden', { configurable: true, get: () => true });
        rows({ 1: 1, 2: 0 });
        c._ringIncoming(null);
        rows({ 1: 1, 2: 1 });
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();

        Object.defineProperty(document, 'hidden', { configurable: true, get: () => false });
        c._flushPendingRing();
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
    })

    test('a same-total change in the rows (one room read, a muted room up) does not leave a stale baseline that silences the next unmuted rise', () => {
        const { c, rows } = setup([2]);
        rows({ 1: 2, 2: 0 });
        c._ringIncoming(null);
        c.$store.sound.playIncoming.mockClear();
        c._lastIncomingAt = 0;

        rows({ 1: 0, 2: 2 });
        c._riseOnlyMuted();
        c._lastIncomingAt = 0;

        rows({ 1: 1, 2: 2 });
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).toHaveBeenCalledOnce();
    })

    test('repeated null rings for the same total reuse one decision, and a muted decision is not overturned by the second call', () => {
        const { c, rows } = setup([2]);
        rows({ 2: 0 });
        c._ringIncoming(null);
        c.$store.sound.playIncoming.mockClear();
        c._lastIncomingAt = 0;

        rows({ 2: 1 });
        c._ringIncoming(null);
        c._ringIncoming(null);
        expect(c.$store.sound.playIncoming).not.toHaveBeenCalled();
    })
});

describe('chatBase send ghost', () => {
    const seconds = new Intl.NumberFormat('fa-IR');

    function withViewport() {
        const vp = document.createElement('div');
        vp.id = 'msg-viewport';
        vp.scrollTo = vi.fn();
        document.body.appendChild(vp);
        return vp;
    }

    test('_ghostShow returns null and does nothing when the viewport is missing', () => {
        const c = chatBase('contact');
        expect(c._ghostShow('hello')).toBeNull();
        expect(c._ghost).toBeNull();
        expect(document.querySelector('[data-ghost]')).toBeNull();
    });

    test('_ghostShow appends one hidden ghost as the last child and escapes HTML into text', () => {
        const c = chatBase('contact');
        const vp = withViewport();
        vp.appendChild(document.createElement('div'));
        const raw = '<img src=x onerror=alert(1)>';

        const el = c._ghostShow(raw);

        expect(el).toBe(vp.lastElementChild);
        expect(vp.querySelectorAll('[data-ghost]')).toHaveLength(1);
        expect(el.getAttribute('aria-hidden')).toBe('true');
        expect(el.querySelector('img')).toBeNull();
        expect(el.querySelector('[dir="auto"]').textContent).toBe(raw);
        expect(el.dataset.rf).toBeUndefined();
        expect(el.dataset.day).toBeUndefined();
        c._ghostHide();
    });

    test('_ghostHide removes the node, clears the timer, and is a no-op when called twice', () => {
        vi.useFakeTimers();
        try {
            const c = chatBase('contact');
            withViewport();
            const el = c._ghostShow('hello');
            const time = el.querySelector('time');

            c._ghostHide(el);
            vi.advanceTimersByTime(5000);

            expect(time.textContent).toBe('');
            expect(document.querySelector('[data-ghost]')).toBeNull();
            expect(c._ghost).toBeNull();
            expect(() => c._ghostHide()).not.toThrow();
            expect(() => c._ghostHide(el)).not.toThrow();
        } finally {
            vi.useRealTimers();
        }
    });

    test('the timer stays blank until one second, then shows whole Persian seconds', () => {
        vi.useFakeTimers();
        try {
            const c = chatBase('contact');
            withViewport();
            const el = c._ghostShow('hello');
            const time = el.querySelector('time');

            vi.advanceTimersByTime(999);
            expect(time.textContent).toBe('');

            vi.advanceTimersByTime(1);
            expect(time.textContent).toBe(`${seconds.format(1)} ث`);

            vi.advanceTimersByTime(1000);
            expect(time.textContent).toBe(`${seconds.format(2)} ث`);
            c._ghostHide();
        } finally {
            vi.useRealTimers();
        }
    });
});

describe('poll marker and day-picker fixes (2026-11-24)', () => {
    test('chars counts Unicode code points like the server max rule, so an emoji is one character', () => {
        const c = chatBase('contact');
        expect(c.chars('🙂')).toBe(1);
        expect(c.chars('a'.repeat(1999) + '🙂')).toBe(2000);
        expect(c.chars(null)).toBe(0);
    });

    test('a deleted last message is not an advance: only a larger row id counts as new', () => {
        const c = chatBase('contact');
        expect(c._markerAdvanced('message-13', 'message-12')).toBe(true);
        expect(c._markerAdvanced('message-12', 'message-13')).toBe(false);
        expect(c._markerAdvanced('message-12', 'message-12')).toBe(false);
    });

    test('dropping the Files cache always voids a pending request; an open panel that was loading is replaced by one fresh request', () => {
        const c = chatBase('contact');
        c.retryFiles = vi.fn();
        c._filesCache = { conv: 1, at: Date.now(), list: [1] };
        c._filesToken = 4;
        c.filesLoading = false;
        c.filesOpen = false;
        c._dropFiles();
        expect(c._filesCache).toBeNull();
        expect(c._filesToken).toBe(5);
        expect(c.retryFiles).not.toHaveBeenCalled();

        c.filesLoading = true;
        c.filesOpen = true;
        c._dropFiles();
        expect(c._filesToken).toBe(6);
        expect(c.filesLoading).toBe(false);
        expect(c.retryFiles).toHaveBeenCalledOnce();
    });

    test('two Jalali month headings never share a key even inside one Gregorian month', () => {
        const rows = chatBase('contact')._dayRows([{ day: '2026-03-23', id: 2 }, { day: '2026-03-19', id: 1 }]);
        const keys = rows.filter(r => r.header).map(r => r.day);
        expect(keys.length).toBe(2);
        expect(new Set(keys).size).toBe(2);
    });
});

describe('swipe-to-reply (initSwipeReply — touch-only, direction-locked, chatBase shared by channel/contact)', () => {
    const fire = (target, type, props = {}) => {
        const e = new Event(type, { bubbles: true, cancelable: true });
        Object.assign(e, { pointerType: 'touch', clientX: 0, clientY: 0, button: 0, ...props });
        target.dispatchEvent(e);
    };

    const instances = [];

    const start = () => {
        const c = chatBase('contact');
        c.startReply = vi.fn();
        c.initSwipeReply();
        instances.push(c);
        return c;
    };

    const fixture = (insideViewport = true) => {
        document.body.innerHTML = insideViewport
            ? `<div id="msg-viewport"><div data-rf="message-12"><div class="msg-bubble"></div><button data-body="plain text" data-sender="Ali"></button></div></div>`
            : `<div><div data-rf="message-12"><div class="msg-bubble"></div></div></div>`;
        return document.querySelector('.msg-bubble');
    };

    afterEach(() => {
        for (const c of instances.splice(0)) c._swipeAc?.abort();
    });

    test('a horizontal touch drag past the commit threshold replies with the row id, sender and body', () => {
        const bubble = fixture();
        const c = start();

        fire(bubble, 'pointerdown', { clientX: 100, clientY: 100 });
        fire(bubble, 'pointermove', { clientX: 150, clientY: 102 });
        expect(bubble.style.transform).toContain('translateX(50px)');

        fire(bubble, 'pointerup', { clientX: 150, clientY: 102 });
        expect(c.startReply).toHaveBeenCalledWith(12, 'Ali', 'plain text');
        expect(bubble.style.transform).toBe('');
    });

    test('a read-only bubble (no Reply button) never moves during the drag and never replies', () => {
        document.body.innerHTML = `<div id="msg-viewport"><div data-rf="message-12"><div class="msg-bubble"></div></div></div>`;
        const bubble = document.querySelector('.msg-bubble');
        const c = start();

        fire(bubble, 'pointerdown', { clientX: 100, clientY: 100 });
        fire(bubble, 'pointermove', { clientX: 160, clientY: 102 });
        expect(bubble.style.transform).toBe('');

        fire(bubble, 'pointerup', { clientX: 160, clientY: 102 });
        expect(c.startReply).not.toHaveBeenCalled();
    });

    test('a second finger cannot move or finish the first finger drag', () => {
        const bubble = fixture();
        const c = start();

        fire(bubble, 'pointerdown', { clientX: 100, clientY: 100, pointerId: 1 });
        fire(bubble, 'pointermove', { clientX: 400, clientY: 100, pointerId: 2 });
        expect(bubble.style.transform).toBe('');

        fire(bubble, 'pointerup', { clientX: 400, clientY: 100, pointerId: 2 });
        expect(c.startReply).not.toHaveBeenCalled();

        fire(bubble, 'pointermove', { clientX: 150, clientY: 102, pointerId: 1 });
        fire(bubble, 'pointerup', { clientX: 150, clientY: 102, pointerId: 1 });
        expect(c.startReply).toHaveBeenCalledWith(12, 'Ali', 'plain text');
    });

    test('a vertical drag never engages and never replies', () => {
        const bubble = fixture();
        const c = start();

        fire(bubble, 'pointerdown', { clientX: 100, clientY: 100 });
        fire(bubble, 'pointermove', { clientX: 104, clientY: 150 });
        expect(bubble.style.transform).toBe('');

        fire(bubble, 'pointerup', { clientX: 104, clientY: 150 });
        expect(c.startReply).not.toHaveBeenCalled();
    });

    test('an engaged drag under the commit threshold snaps back without replying', () => {
        const bubble = fixture();
        const c = start();

        fire(bubble, 'pointerdown', { clientX: 100, clientY: 100 });
        fire(bubble, 'pointermove', { clientX: 130, clientY: 100 });
        expect(bubble.style.transform).toContain('translateX(30px)');

        fire(bubble, 'pointerup', { clientX: 130, clientY: 100 });
        expect(c.startReply).not.toHaveBeenCalled();
        expect(bubble.style.transform).toBe('');
    });

    test('a mouse pointer, a row outside the viewport and an interactive target are all ignored', () => {
        const bubble = fixture();
        const c = start();

        fire(bubble, 'pointerdown', { pointerType: 'mouse', clientX: 100, clientY: 100 });
        fire(bubble, 'pointermove', { pointerType: 'mouse', clientX: 150, clientY: 100 });
        fire(bubble, 'pointerup', { pointerType: 'mouse', clientX: 150, clientY: 100 });

        const orphan = fixture(false);
        fire(orphan, 'pointerdown', { clientX: 100, clientY: 100 });
        fire(orphan, 'pointermove', { clientX: 150, clientY: 100 });
        fire(orphan, 'pointerup', { clientX: 150, clientY: 100 });

        fixture();
        const button = document.querySelector('button[data-body]');
        fire(button, 'pointerdown', { clientX: 100, clientY: 100 });
        fire(button, 'pointermove', { clientX: 150, clientY: 100 });
        fire(button, 'pointerup', { clientX: 150, clientY: 100 });

        expect(c.startReply).not.toHaveBeenCalled();
    });

    test('pointercancel releases the drag and the bubble returns without replying', () => {
        const bubble = fixture();
        const c = start();

        fire(bubble, 'pointerdown', { clientX: 100, clientY: 100 });
        fire(bubble, 'pointermove', { clientX: 160, clientY: 100 });
        fire(bubble, 'pointercancel', { clientX: 160, clientY: 100 });

        expect(bubble.style.transform).toBe('');
        expect(c.startReply).not.toHaveBeenCalled();

        fire(bubble, 'pointerup', { clientX: 160, clientY: 100 });
        expect(c.startReply).not.toHaveBeenCalled();
    });
});

describe('chatBase composer draft store (chat-draft:{uid}:{scope}:{room}, race guard, send integrity)', () => {
    const UNDELIVERED = 'وضعیت ارسال پیام مشخص نیست';
    const CONNECTION = 'وضعیت ارسال پیام مشخص نیست. پیش از ارسال دوباره، اتصال اینترنت را بررسی کنید. اگر VPN روشن است، آن را خاموش کنید.';
    const acs = [];

    afterEach(() => {
        acs.splice(0).forEach((ac) => ac.abort());
        vi.useRealTimers();
    });

    function setup({ room = '7', scope = 'contact', body = '', stored = null } = {}) {
        document.documentElement.dataset.uid = '3';
        document.body.innerHTML = `<footer data-room="${room}" data-no-keep><textarea id="msg-ta"></textarea></footer>`;
        const el = document.getElementById('msg-ta');
        el.value = body;
        const key = `chat-draft:3:${scope}:${room}`;
        if (stored) localStorage.setItem(key, JSON.stringify(stored));

        const c = chatBase(scope);
        c.$wire = createWireMock();
        c.$nextTick = (cb) => (cb ? cb() : Promise.resolve());
        c.autoGrow = vi.fn();
        c.autoDirection = vi.fn();
        c.toast = vi.fn();
        let watcher;
        c.$watch = vi.fn((expr, cb) => { watcher = cb; });
        const ac = new AbortController();
        acs.push(ac);
        c._draftInit(ac.signal);

        return { c, el, key, watch: (v) => watcher(v), saved: () => JSON.parse(localStorage.getItem(key)) };
    }

    const type = (el, value) => {
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
    };

    test('typing writes the draft synchronously and every edit gets a fresh rev', () => {
        const { c, el, saved } = setup();
        expect(c.$watch).toHaveBeenCalledWith('$wire.composer.body', expect.any(Function));

        type(el, 'a');
        const first = saved();
        type(el, 'ab');

        expect(first).toMatchObject({ body: 'a' });
        expect(saved().body).toBe('ab');
        expect(saved().rev).not.toBe(first.rev);
        expect(typeof saved().at).toBe('number');
    });

    test('the capture-phase listener saves before the textarea own listener runs', () => {
        const { el, saved } = setup();
        let seen = null;
        el.addEventListener('input', () => { seen = saved()?.body; });

        type(el, 'abc');

        expect(seen).toBe('abc');
    });

    test('a late stale response that empties or shortens composer.body is undone without a request', () => {
        const { c, el, watch } = setup();
        type(el, 'hello');
        c.$wire.set.mockClear();

        watch('hello');
        expect(c.$wire.set).not.toHaveBeenCalled();

        el.value = '';
        watch('');
        expect(c.$wire.set).toHaveBeenLastCalledWith('composer.body', 'hello', false);
        expect(el.value).toBe('hello');

        el.value = 'hel';
        watch('hel');
        expect(c.$wire.set).toHaveBeenLastCalledWith('composer.body', 'hello', false);
        expect(el.value).toBe('hello');
        expect(c.$wire.$island).not.toHaveBeenCalled();
    });

    test('an empty draft is a confirmed clear: late stale text is wiped from the box and never saved again', () => {
        const { c, el, watch, saved } = setup();
        type(el, 'hello');
        type(el, '');
        c.$wire.set.mockClear();

        el.value = 'hello';
        watch('hello');

        expect(saved()).toBeNull();
        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', '', false);
        expect(el.value).toBe('');
    });

    test('text arriving in a room where this view never saw a clear or a confirmed send is left alone', () => {
        const { c, el, watch } = setup();
        c.$wire.set.mockClear();

        el.value = 'from somewhere else';
        watch('from somewhere else');

        expect(c.$wire.set).not.toHaveBeenCalled();
        expect(el.value).toBe('from somewhere else');
    });

    test('typing again after a clear makes the room a normal editing room, so late text is not wiped any more', () => {
        const { c, el, watch } = setup();
        type(el, 'hello');
        type(el, '');
        type(el, 'again');
        c.$wire.set.mockClear();

        watch('again');

        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('whitespace-only incoming text with no draft is left alone', () => {
        const { c, el, watch } = setup();
        c.$wire.set.mockClear();

        el.value = '  ';
        watch('  ');

        expect(c.$wire.set).not.toHaveBeenCalled();
        expect(el.value).toBe('  ');
    });

    test('insertEmoji updates the draft and the watcher does not revert it', () => {
        const { c, el, watch, saved } = setup({ body: 'hi !' });
        el.focus = vi.fn();
        el.selectionStart = el.selectionEnd = 3;

        c.insertEmoji('😀');
        c.$wire.set.mockClear();
        watch('hi 😀!');

        expect(saved().body).toBe('hi 😀!');
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('_deliver sends (body, room, rev) captured at Enter and keeps the box read-only until it settles', async () => {
        const { c, el, saved } = setup();
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        let finish;
        const send = vi.fn(() => new Promise((resolve) => { finish = resolve; }));
        c._isl = () => ({ send, refreshActive: vi.fn(() => Promise.resolve()) });
        type(el, 'hello');
        const rev = saved().rev;

        const pending = c._deliver('hello');

        expect(send).toHaveBeenCalledWith('hello', '7', rev);
        expect(el.readOnly).toBe(true);

        c._draftSent({ id: 5, rev });
        finish(5);

        expect(await pending).toBe(5);
        expect(el.readOnly).toBe(false);
        expect(c.toast).not.toHaveBeenCalled();
    });

    test('the draft is kept when send rejects', async () => {
        const { c, el, saved } = setup();
        c._isl = () => ({ send: vi.fn(() => Promise.reject(new Error('net'))) });
        type(el, 'hello');

        await expect(c._deliver('hello')).resolves.toBeNull();

        expect(saved().body).toBe('hello');
        expect(el.readOnly).toBe(false);
        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.toast).toHaveBeenCalledWith(CONNECTION, 'error');
    });

    test.each([[null], [undefined]])('send resolving %s without message-sent keeps the draft and toasts', async (value) => {
        const { c, el, saved } = setup();
        c._isl = () => ({ send: vi.fn(() => Promise.resolve(value)) });
        type(el, 'hello');

        await c._deliver('hello');

        expect(saved().body).toBe('hello');
        expect(c.toast).toHaveBeenCalledWith(UNDELIVERED, 'error');
    });

    test('newer typing after Enter bumps the rev, so the matching message-sent no longer clears', async () => {
        const { c, el, saved } = setup();
        let finish;
        c._isl = () => ({ send: vi.fn(() => new Promise((resolve) => { finish = resolve; })), refreshActive: vi.fn(() => Promise.resolve()) });
        type(el, 'hello');
        const oldRev = saved().rev;

        const pending = c._deliver('hello');
        type(el, 'hello again');
        c._draftSent({ id: 5, rev: oldRev });
        finish(5);
        await pending;

        expect(saved().body).toBe('hello again');
        expect(saved().rev).not.toBe(oldRev);
    });

    test('message-sent clears only on the pending rev; another rev or another view entry survives', async () => {
        const { c, el, key, watch, saved } = setup();
        c._isl = () => ({ send: vi.fn(() => new Promise(() => {})) });
        type(el, 'hello');
        const rev = saved().rev;
        c._deliver('hello').catch(() => {});

        c._draftSent({ id: 9, rev: 'someone-else' });
        c._draftSent(undefined);
        expect(saved().body).toBe('hello');

        localStorage.setItem(key, JSON.stringify({ body: 'other view', rev: 'view-2', at: 1 }));
        c._draftSent({ id: 9, rev });
        expect(saved().rev).toBe('view-2');

        c.$wire.set.mockClear();
        watch('');
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('a matching message-sent removes memory and storage so the empty server body is accepted', async () => {
        const { c, el, watch, saved } = setup();
        c._isl = () => ({ send: vi.fn(() => new Promise(() => {})) });
        type(el, 'hello');
        const rev = saved().rev;
        c._deliver('hello').catch(() => {});

        c._draftSent({ id: 9, rev });
        c.$wire.set.mockClear();
        watch('');

        expect(saved()).toBeNull();
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('init restores the stored draft into an empty box without bumping its rev or pinging typing', () => {
        const { c, el, saved } = setup({ stored: { body: 'saved text', rev: 'r1', at: Date.now() } });

        expect(el.value).toBe('saved text');
        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', 'saved text', false);
        expect(saved().rev).toBe('r1');
        expect(c.autoGrow).toHaveBeenCalledWith(el, 160);
        expect(c.autoDirection).toHaveBeenCalledWith(el);
        expect(c._lastTypingPing).toBeGreaterThan(0);
    });

    test('restore never overwrites text that is already present', () => {
        const { c, el } = setup({ body: 'typed', stored: { body: 'saved text', rev: 'r1', at: 1 } });

        expect(el.value).toBe('typed');
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('restore is per room: after a room switch the new room draft is restored, and an emptied box is refilled from memory rather than re-read from storage', () => {
        const { c, el } = setup({ room: '7' });
        document.querySelector('footer').dataset.room = '9';
        localStorage.setItem('chat-draft:3:contact:9', JSON.stringify({ body: 'nine', rev: 'n1', at: Date.now() }));

        c._draftRestore();
        expect(el.value).toBe('nine');

        el.value = '';
        localStorage.setItem('chat-draft:3:contact:9', JSON.stringify({ body: 'changed', rev: 'n2', at: Date.now() }));
        c._draftRestore();
        expect(el.value).toBe('nine');
    });

    test('restore ignores corrupt storage and does nothing without a room', () => {
        const { c, el, key } = setup();
        localStorage.setItem(key, '{bad');
        expect(() => c._draftRestore()).not.toThrow();
        expect(el.value).toBe('');

        document.body.innerHTML = '<textarea id="msg-ta"></textarea>';
        expect(() => c._draftRestore()).not.toThrow();
    });

    test('leaving a room with only saved text does not warn and keeps the draft for the way back', () => {
        const { c, el, saved } = setup();
        type(el, 'hello');

        expect(c.holdDraft('9', el)).toBe(false);
        expect(c.toast).not.toHaveBeenCalled();
        expect(saved().body).toBe('hello');
    });

    test('staged attachments still arm the leave guard, and the confirmed second press keeps the text draft', () => {
        const { c, el, saved } = setup();
        type(el, 'hello');
        c.$wire.composer = { attachments: [{ name: 'a.pdf' }] };

        expect(c.holdDraft('9', el)).toBe(true);
        expect(c.toast).toHaveBeenCalledOnce();
        expect(saved().body).toBe('hello');

        expect(c.holdDraft('9', el)).toBe(false);
        expect(saved().body).toBe('hello');
    });

    test('a confirmed id with no matching row refreshes and re-checks, at most three times', async () => {
        const { c, el } = setup();
        const refreshActive = vi.fn(() => Promise.resolve());
        c._isl = () => ({ send: vi.fn(() => Promise.resolve(5)), refreshActive });
        type(el, 'hello');

        await c._deliver('hello');

        expect(refreshActive).toHaveBeenCalledTimes(3);
    });

    test('the re-check stops as soon as the row is drawn', async () => {
        const { c, el } = setup();
        const refreshActive = vi.fn(() => {
            document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
            return Promise.resolve();
        });
        c._isl = () => ({ send: vi.fn(() => Promise.resolve(5)), refreshActive });
        type(el, 'hello');

        await c._deliver('hello');

        expect(refreshActive).toHaveBeenCalledTimes(1);
    });

    test('a row already in the DOM triggers no extra request; channel scope looks for channel-message rows', async () => {
        const first = setup();
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        const refreshActive = vi.fn(() => Promise.resolve());
        first.c._isl = () => ({ send: vi.fn(() => Promise.resolve(5)), refreshActive });
        await first.c._deliver('x');
        expect(refreshActive).not.toHaveBeenCalled();

        const second = setup({ scope: 'channel' });
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="channel-message-5"></div>');
        second.c._isl = () => ({ send: vi.fn(() => Promise.resolve(5)), refreshActive });
        await second.c._deliver('x');
        expect(refreshActive).not.toHaveBeenCalled();
    });

    test('the 30s watchdog cancels the action, releases the box, toasts and keeps the draft', async () => {
        vi.useFakeTimers();
        const { c, el, saved } = setup();
        const hung = new Promise(() => {});
        hung._livewireAction = { cancel: vi.fn() };
        c._isl = () => ({ send: vi.fn(() => hung) });
        type(el, 'hello');

        const pending = c._deliver('hello');
        expect(el.readOnly).toBe(true);
        await vi.advanceTimersByTimeAsync(29999);
        expect(hung._livewireAction.cancel).not.toHaveBeenCalled();

        await vi.advanceTimersByTimeAsync(1);
        await pending;

        expect(hung._livewireAction.cancel).toHaveBeenCalledOnce();
        expect(el.readOnly).toBe(false);
        expect(c.toast).toHaveBeenCalledWith(CONNECTION, 'error');
        expect(saved().body).toBe('hello');
    });

    test('the watchdog works when the promise carries no cancel surface', async () => {
        vi.useFakeTimers();
        const { c, el } = setup();
        c._isl = () => ({ send: vi.fn(() => new Promise(() => {})) });
        type(el, 'hello');

        const pending = c._deliver('hello');
        await vi.advanceTimersByTimeAsync(30000);

        await expect(pending).resolves.toBeNull();
        expect(el.readOnly).toBe(false);
    });

    test('a late success of a cancelled send still clears on the matching rev', async () => {
        vi.useFakeTimers();
        const { c, el, saved } = setup();
        c._isl = () => ({ send: vi.fn(() => new Promise(() => {})) });
        type(el, 'hello');
        const rev = saved().rev;

        const pending = c._deliver('hello');
        await vi.advanceTimersByTimeAsync(30000);
        await pending;
        c._draftSent({ id: 4, rev });

        expect(saved()).toBeNull();
    });

    test('the guard stands down while an in-flight send owns the empty-body transition', () => {
        const { c, el, watch, saved } = setup();
        c._isl = () => ({ send: vi.fn(() => new Promise(() => {})) });
        type(el, 'hello');
        c._deliver('hello').catch(() => {});
        el.value = '';
        c.$wire.set.mockClear();

        watch('');

        expect(el.value).toBe('');
        expect(c.$wire.set).not.toHaveBeenCalled();
        expect(saved().body).toBe('hello');
    });

    test('an integer id confirms the send even if message-sent never fired: draft cleared, no undelivered toast', async () => {
        const { c, el, watch, saved } = setup();
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        c._isl = () => ({ send: vi.fn(() => Promise.resolve(5)), refreshActive: vi.fn(() => Promise.resolve()) });
        type(el, 'hello');

        await c._deliver('hello');
        c.$wire.set.mockClear();
        watch('');

        expect(saved()).toBeNull();
        expect(c.toast).not.toHaveBeenCalled();
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('a send cancelled by the watchdog (promise rejects) toasts exactly once, releases the box and keeps the draft', async () => {
        vi.useFakeTimers();
        const { c, el, saved } = setup();
        let rejectCall;
        const call = new Promise((resolve, reject) => { rejectCall = reject; });
        call._livewireAction = { cancel: vi.fn(() => rejectCall(new Error('cancelled'))) };
        c._isl = () => ({ send: vi.fn(() => call) });
        type(el, 'hello');

        const pending = c._deliver('hello');
        await vi.advanceTimersByTimeAsync(30000);

        await expect(pending).resolves.toBeNull();
        expect(call._livewireAction.cancel).toHaveBeenCalledOnce();
        expect(el.readOnly).toBe(false);
        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.toast).toHaveBeenCalledWith(CONNECTION, 'error');
        expect(saved().body).toBe('hello');
    });

    test('after an unconfirmed settle the emptied box is restored from the draft, and the guard is live again', async () => {
        const { c, el, watch } = setup();
        c._isl = () => ({
            send: vi.fn(() => {
                el.value = '';
                return Promise.resolve(null);
            }),
        });
        type(el, 'hello');
        c.$wire.set.mockClear();

        await c._deliver('hello');

        expect(el.value).toBe('hello');
        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', 'hello', false);

        c.$wire.set.mockClear();
        el.value = '';
        watch('');
        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', 'hello', false);
    });

    test('newer typing after Enter is never cleared by the late confirmation', async () => {
        const { c, el, saved } = setup();
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        let finish;
        c._isl = () => ({ send: vi.fn(() => new Promise((resolve) => { finish = resolve; })), refreshActive: vi.fn(() => Promise.resolve()) });
        type(el, 'hello');

        const pending = c._deliver('hello');
        type(el, 'hello again');
        finish(5);
        await pending;

        expect(saved().body).toBe('hello again');
        expect(c.toast).not.toHaveBeenCalled();
    });

    test('a repair for room A never writes into a composer that now belongs to room B', () => {
        const { c, el } = setup({ room: '7' });
        type(el, 'hello');
        document.querySelector('footer').dataset.room = '9';
        el.value = '';
        c.$wire.set.mockClear();

        c._draftRepair('7');

        expect(el.value).toBe('');
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('emoji insertion is ignored while a send is in flight, so the sent text is never written back', () => {
        const { c, el, saved, watch } = setup();
        type(el, 'sent');
        el.readOnly = true;
        el.focus = vi.fn();
        el.selectionStart = el.selectionEnd = 4;
        const before = saved();
        c.$wire.set.mockClear();

        c.insertEmoji('😀');

        expect(el.value).toBe('sent');
        expect(saved()).toEqual(before);
        expect(c.$wire.set).not.toHaveBeenCalled();
        watch('sent');
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('text typed during a room switch is not left in the new room box and the old room keeps its draft', () => {
        const { c, el } = setup({ room: '7' });
        type(el, 'typed during the switch');
        document.querySelector('footer').dataset.room = '9';

        c._draftRestore();

        expect(el.value).toBe('');
        expect(c.$wire.set).toHaveBeenLastCalledWith('composer.body', '', false);
        expect(JSON.parse(localStorage.getItem('chat-draft:3:contact:7')).body).toBe('typed during the switch');
    });

    test('after a room switch the new room own stored draft replaces the old text in the box', () => {
        const { c, el } = setup({ room: '7' });
        type(el, 'old room text');
        document.querySelector('footer').dataset.room = '9';
        localStorage.setItem('chat-draft:3:contact:9', JSON.stringify({ body: 'nine', rev: 'n1', at: Date.now() }));

        c._draftRestore();

        expect(el.value).toBe('nine');
        expect(c.$wire.set).toHaveBeenLastCalledWith('composer.body', 'nine', false);
        expect(JSON.parse(localStorage.getItem('chat-draft:3:contact:7')).body).toBe('old room text');
    });

    test('a leave in one view never deletes another view newer stored draft, but deletes its own', () => {
        const { c, el, key, saved } = setup();
        type(el, 'hello');
        localStorage.setItem(key, JSON.stringify({ body: 'other view', rev: 'view-2', at: Date.now() }));

        c._draftDrop('7');
        expect(saved().rev).toBe('view-2');

        type(el, 'mine');
        c._draftDrop('7');
        expect(saved()).toBeNull();
    });

    test('clearing the box in one view leaves another view newer stored entry alone', () => {
        const { el, key, saved } = setup();
        type(el, 'hello');
        localStorage.setItem(key, JSON.stringify({ body: 'other view', rev: 'view-2', at: Date.now() }));

        type(el, '');

        expect(saved().rev).toBe('view-2');
    });

    test('a stored draft older than 24 hours is ignored and deleted', () => {
        const { el, key } = setup({ stored: { body: 'stale', rev: 'r1', at: Date.now() - 25 * 60 * 60 * 1000 } });

        expect(el.value).toBe('');
        expect(localStorage.getItem(key)).toBeNull();
    });

    test('a blank draft is neither stored nor kept in memory', () => {
        const { c, el, key, watch } = setup();

        type(el, '   ');
        c.$wire.set.mockClear();
        watch('');

        expect(localStorage.getItem(key)).toBeNull();
        expect(c.$wire.set).not.toHaveBeenCalled();
    });

    test('a stored blank draft is dropped on restore', () => {
        const { el, key } = setup({ stored: { body: '   ', rev: 'r1', at: Date.now() } });

        expect(el.value).toBe('');
        expect(localStorage.getItem(key)).toBeNull();
    });

    test('an older send settling releases neither its own element nor the current box while a newer send is pending', async () => {
        const { c, el } = setup();
        let finish;
        c._isl = () => ({ send: vi.fn(() => new Promise((resolve) => { finish = resolve; })) });
        type(el, 'one');
        const first = c._deliver('one');
        document.body.innerHTML = '<footer data-room="7" data-no-keep><textarea id="msg-ta"></textarea></footer>';
        const fresh = document.getElementById('msg-ta');
        fresh.readOnly = true;
        c._pendingSend = { room: '7', rev: 'newer', n: 9999, confirmed: false };

        finish(null);
        await first;

        expect(el.readOnly).toBe(true);
        expect(fresh.readOnly).toBe(true);
    });

    test('an older send completing on the same textarea does not unlock a newer pending send', async () => {
        const { c, el } = setup();
        let finish;
        c._isl = () => ({ send: vi.fn(() => new Promise((resolve) => { finish = resolve; })) });
        type(el, 'one');
        const first = c._deliver('one');
        c._pendingSend = { room: '7', rev: 'newer', n: 9999, confirmed: false };

        finish(null);
        await first;

        expect(el.readOnly).toBe(true);
    });

    test('an attachments-only retry after an unconfirmed send reuses the rev; a confirmed send resets it; another room does not reuse it', async () => {
        const { c, el } = setup();
        const revs = [];
        const results = [null, null, 5];
        const send = vi.fn((body, room, rev) => {
            revs.push([room, rev]);
            return Promise.resolve(results.shift());
        });
        c._isl = () => ({ send, refreshActive: vi.fn(() => Promise.resolve()) });
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');

        await c._deliver('');
        await c._deliver('');
        expect(revs[1]).toEqual(revs[0]);

        document.querySelector('footer').dataset.room = '9';
        results.unshift(null);
        await c._deliver('');
        expect(revs[2][0]).toBe('9');
        expect(revs[2][1]).not.toBe(revs[0][1]);

        document.querySelector('footer').dataset.room = '7';
        await c._deliver('');
        expect(revs[3][1]).toBe(revs[0][1]);

        await c._deliver('');
        expect(revs[4][1]).not.toBe(revs[3][1]);
    });

    test('retry revs are kept per room: A fails, B fails, the A retry reuses the original A rev, and a confirmed A send drops only the A entry', async () => {
        const { c } = setup();
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        const footer = document.querySelector('footer');
        const calls = [];
        const results = [null, null, null, 5, null];
        c._isl = () => ({
            send: vi.fn((body, room, rev) => {
                calls.push([room, rev]);
                return Promise.resolve(results.shift());
            }),
            refreshActive: vi.fn(() => Promise.resolve()),
        });

        await c._deliver('');
        footer.dataset.room = '9';
        await c._deliver('');
        footer.dataset.room = '7';
        await c._deliver('');

        expect(calls[2][1]).toBe(calls[0][1]);
        expect(calls[2][1]).not.toBe(calls[1][1]);

        await c._deliver('');
        expect(calls[3][1]).toBe(calls[0][1]);
        expect(c._lastFailed['7']).toBeUndefined();
        expect(c._lastFailed['9']).toBe(calls[1][1]);

        footer.dataset.room = '9';
        await c._deliver('');
        expect(calls[4][1]).toBe(calls[1][1]);
    });

    test('returning to a room whose draft lives only in memory refills the emptied box', () => {
        const { c, el } = setup({ room: '7' });
        type(el, 'typed in A during the switch');
        const footer = document.querySelector('footer');

        footer.dataset.room = '9';
        c._draftRestore();
        expect(el.value).toBe('');

        footer.dataset.room = '7';
        c._draftRestore();

        expect(el.value).toBe('typed in A during the switch');
        expect(c.$wire.set).toHaveBeenLastCalledWith('composer.body', 'typed in A during the switch', false);
    });

    test('an id whose row is still missing after the redraws shows the not-shown info toast exactly once and nothing else', async () => {
        const { c, el, saved } = setup();
        const refreshActive = vi.fn(() => Promise.resolve());
        c._isl = () => ({ send: vi.fn(() => Promise.resolve(5)), refreshActive });
        type(el, 'hello');

        await c._deliver('hello');

        expect(refreshActive).toHaveBeenCalledTimes(3);
        expect(c.toast).toHaveBeenCalledOnce();
        expect(c.toast).toHaveBeenCalledWith('پیام ارسال شد. ممکن است کمی دیرتر نمایش داده شود.', 'info');
        expect(saved()).toBeNull();
    });

    test('an id whose row is present shows no toast at all', async () => {
        const { c, el } = setup();
        document.body.insertAdjacentHTML('beforeend', '<div data-rf="message-5"></div>');
        c._isl = () => ({ send: vi.fn(() => Promise.resolve(5)), refreshActive: vi.fn(() => Promise.resolve()) });
        type(el, 'hello');

        await c._deliver('hello');

        expect(c.toast).not.toHaveBeenCalled();
    });

    test('a synchronous throw from send re-arms the guard and releases the box', async () => {
        const { c, el, watch } = setup();
        c._isl = () => ({ send: vi.fn(() => { throw new Error('sync'); }) });
        type(el, 'hello');

        await expect(c._deliver('hello')).rejects.toThrow('sync');

        expect(el.readOnly).toBe(false);
        c.$wire.set.mockClear();
        el.value = '';
        watch('');
        expect(c.$wire.set).toHaveBeenCalledWith('composer.body', 'hello', false);
    });

    test('the composer footer carries data-no-keep next to data-room so workspace keep-fields skips it', () => {
        setup();
        const footer = document.querySelector('[data-room]');
        expect(footer.hasAttribute('data-no-keep')).toBe(true);
        expect(footer.contains(document.getElementById('msg-ta'))).toBe(true);
    });
});

describe('chatBase _refreshThread — idle polls only render the island when the stamp moved', () => {
    const make = (stamps) => {
        const c = chatBase('contact');
        let last = null;
        const refreshActive = vi.fn(() => { c.$wire.pollStamp = last; return Promise.resolve(); });
        c.$wire = { activeUserId: 5, pollStamp: null, messagesStamp: vi.fn(() => Promise.resolve(last = stamps.shift())) };
        c._isl = () => ({ refreshActive });
        return { c, refreshActive };
    };

    test('renders the first time and skips a stamp equal to the one the server last rendered', async () => {
        const { c, refreshActive } = make(['a', 'a']);
        await c._refreshThread();
        await c._refreshThread();
        expect(refreshActive).toHaveBeenCalledTimes(1);
    });

    test('a failed refresh does not hide the change: the next poll renders again', async () => {
        const { c, refreshActive } = make(['a', 'a']);
        refreshActive.mockImplementationOnce(() => Promise.reject(new Error('net')));
        await expect(c._refreshThread()).rejects.toThrow('net');
        await c._refreshThread();
        expect(refreshActive).toHaveBeenCalledTimes(2);
    });

    test('a probe answered after the room changed is discarded', async () => {
        const { c, refreshActive } = make(['a']);
        c.$wire.messagesStamp = vi.fn(() => { c.$wire.activeUserId = 9; return Promise.resolve('a'); });
        await c._refreshThread();
        expect(refreshActive).not.toHaveBeenCalled();
    });

    test('renders again when the stamp changes', async () => {
        const { c, refreshActive } = make(['a', 'b']);
        await c._refreshThread();
        await c._refreshThread();
        expect(refreshActive).toHaveBeenCalledTimes(2);
    });

    test('always renders in anchor mode (null stamp) and when the wire has no stamp call', async () => {
        const anchor = make([null, null]);
        await anchor.c._refreshThread();
        await anchor.c._refreshThread();
        expect(anchor.refreshActive).toHaveBeenCalledTimes(2);

        const c = chatBase('contact');
        const refreshActive = vi.fn(() => Promise.resolve());
        c.$wire = { activeUserId: 5 };
        c._isl = () => ({ refreshActive });
        await c._refreshThread();
        expect(refreshActive).toHaveBeenCalledTimes(1);
    });
});

describe('chatBase _staleGuard — a late poll reply cannot flip the sidebar filter back', () => {
    function reply(actionNames, snapshotFilter, liveFilter) {
        const c = chatBase('contact');
        c.$wire = createWireMock({ activeUserId: 5, filter: liveFilter });
        c._staleGuard();
        const handler = c.$wire.$interceptMessage.mock.calls[0][0];
        const cancel = vi.fn();
        let success;
        handler({ message: { getActions: () => actionNames.map((name) => ({ name })) }, cancel, onSuccess: (cb) => { success = cb; } });
        success({ payload: { snapshot: { data: { filter: snapshotFilter, activeUserId: 5 } } } });
        return cancel;
    }

    test('a poll-only reply carrying the old filter is cancelled', () => {
        expect(reply(['refreshUnread'], 'all', 'online')).toHaveBeenCalledTimes(1);
    });

    test('a poll-only reply with the same filter is kept', () => {
        expect(reply(['refreshUnread'], 'online', 'online')).not.toHaveBeenCalled();
    });

    test('setFilter itself and other real actions are never cancelled', () => {
        expect(reply(['setFilter'], 'online', 'all')).not.toHaveBeenCalled();
        expect(reply(['sendMessage'], 'all', 'online')).not.toHaveBeenCalled();
    });

    test('the abort disposer that throws (Livewire 4.2.1 WeakBag.delete) is caught, so page teardown survives', () => {
        const c = chatBase('contact');
        const off = vi.fn(() => { throw new TypeError('messageInterceptorCallbacksByComponent.delete is not a function'); });
        c.$wire = createWireMock({ activeUserId: 5 });
        c.$wire.$interceptMessage.mockReturnValueOnce(off);
        const listeners = {};
        const signal = { addEventListener: vi.fn((type, cb) => { listeners[type] = cb; }), removeEventListener: vi.fn() };

        c._staleGuard(signal);

        expect(signal.addEventListener).toHaveBeenCalledWith('abort', expect.any(Function), { once: true });
        expect(() => listeners.abort()).not.toThrow();
        expect(off).toHaveBeenCalledTimes(1);
    });
});
