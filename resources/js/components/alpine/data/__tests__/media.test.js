import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const mixin = vi.hoisted(() => ({ real: false }));

vi.mock('../../mixins/player.js', async importOriginal => {
    const actual = await importOriginal();
    return {
        default: () => mixin.real ? actual.default() : ({
            library: { items: [], progress: {}, notes: {} },
            cur: { sid: null, idx: 0 }, t: 0, playing: false,
            loadLibrary: vi.fn(), playEpisode: vi.fn(),
            toggle: vi.fn(), seek: vi.fn(), destroyPlayer: vi.fn(), toast: vi.fn(),
            _k: key => key,
            faTime: value => String(value),
            fa: value => String(value).replace(/\d/g, digit => '۰۱۲۳۴۵۶۷۸۹'[digit]),
            progressOf: () => 0, episodeState: () => 'new', resumeAt: () => 0,
        }),
    };
});

import media from '../media.js';

const episode = (id, values = {}) => ({ id, title: 'جلسه', topic: '', duration: 300, file_url: '/storage/example.mp3', unlock_at: null, ...values });
const item = (id, values = {}) => ({ id, title: `رسانه ${id}`, kind: 'audio', type: 'single', department: 'فناوری', episodes: [episode(id)], materials: [], total_duration: 300, ...values });

function component(items, factory = media, userId = '', select = true) {
    const root = factory();
    root.$el = document.createElement('div');
    root.$el.dataset.userId = userId;
    root.$el.dataset.library = JSON.stringify({ serverNow: Date.now() / 1000, items, notes: {}, progress: {} });
    root.$store = { pinned: { isPinned: () => false } };
    root.$dispatch = vi.fn();
    root.$nextTick = callback => callback();
    root.$watch = vi.fn();
    root.$wire = { $refresh: vi.fn().mockResolvedValue() };
    root.readLibrary();
    if (select && !root.selectedId && items.length) root.choose(items[0].id, false);
    return root;
}

describe('media library', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        localStorage.clear();
        history.replaceState({}, '', '/knowledge?tab=media');
    });
    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it('reuses Persian normalization for search without requesting the server', () => {
        const root = component([item(1, { title: 'فناوری كاربردي' }), item(2, { title: 'دیگر' })]);
        root.query = 'کاربردی';
        expect(root.visibleItems.map(row => row.id)).toEqual([1]);
        expect(root.$wire.$refresh).not.toHaveBeenCalled();
    });

    it('filters and sorts pinned first while preserving personal bookmarks', () => {
        const root = component([item(1), item(2, { pinned: true }), item(3, { kind: 'video' })]);
        root.$store.pinned.isPinned = id => id === 3;
        expect(root.visibleItems.map(row => row.id)).toEqual([2, 3, 1]);
        root.onlySaved = true;
        expect(root.visibleItems.map(row => row.id)).toEqual([3]);
        root.onlySaved = false;
        root.filter = 'audio';
        expect(root.visibleItems.map(row => row.id)).toEqual([2, 1]);
    });

    it('retries a failed transcript when its tab is clicked again', () => {
        const root = component([item(1, { episodes: [episode(1, { transcript_url: '/t.vtt' })] })]);
        root.$refs = { mediaTracks: document.createElement('div') };
        root._track = vi.fn(() => Object.assign(document.createElement('track'), { track: {} }));
        root.showTranscript();
        root.$refs.mediaTracks.querySelector('track').dispatchEvent(new Event('error'));
        expect(root.tracksError).not.toBe('');

        root.showTranscript();
        expect(root._track).toHaveBeenCalledTimes(2);
        expect(root.tracksError).toBe('');
        root.clearTracks();
    });

    it('opens on the master list without auto-selecting an item', () => {
        const root = component([item(1), item(2)], media, '', false);
        expect(root.selectedId).toBeNull();
        expect(root.mobileDetail).toBe(false);
    });

    it('keeps player descriptors intact and selects locally', () => {
        const root = component([item(1), item(2)]);
        root.choose(2);
        expect(root.selectedId).toBe(2);
        expect(root.$wire.$refresh).not.toHaveBeenCalled();
    });

    it('opens an episode moment without autoplay', () => {
        history.replaceState({}, '', '/knowledge?tab=media&open=12&t=45');
        const root = component([item(1, { type: 'series', episodes: [episode(11), episode(12)] })]);
        expect(root.selectedId).toBe(1);
        expect(root.pendingMoment).toEqual({ sid: 1, idx: 1, seconds: 45 });
        expect(root.contextEpisode.id).toBe(12);
        expect(root.playEpisode).not.toHaveBeenCalled();
    });

    it('shows the cover description until an episode is picked, except a lone episode with no cover text', () => {
        const root = component([
            item(1, { type: 'series', description_html: '<p>cover</p>', episodes: [episode(11), episode(12)] }),
            item(2, { type: 'series', description_html: '', episodes: [episode(21)] }),
        ]);
        root.choose(1);
        expect(root.aboutEpisode).toBeNull();
        root.viewedEpisodeIndex = 1;
        root.episodePicked = true;
        expect(root.aboutEpisode.id).toBe(12);
        root.choose(1);
        expect(root.aboutEpisode).toBeNull();
        root.choose(2);
        expect(root.aboutEpisode.id).toBe(21);
    });

    it('keeps the cover for a lone episode when the series has cover text, and follows the playing episode', () => {
        const root = component([item(1, { type: 'series', description_html: '<p>cover</p>', episodes: [episode(11)] }), item(3, { type: 'single' })]);
        root.choose(1);
        expect(root.aboutEpisode).toBeNull();
        root.cur = { sid: 1, idx: 0 };
        expect(root.aboutEpisode.id).toBe(11);
        root.choose(3);
        expect(root.aboutEpisode).toBeNull();
    });

    it('does not play locked files or invent URLs at unlock', async () => {
        const unlock = Math.floor(Date.now() / 1000) + 10;
        const root = component([item(1, { episodes: [episode(1, { file_url: null, unlock_at: unlock })] })]);
        root.startEpisode(0);
        expect(root.playEpisode).not.toHaveBeenCalled();
        await vi.advanceTimersByTimeAsync(10001);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(1);
        root.scheduleUnlock();
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(1);
        expect(root.isLocked(root.items[0].episodes[0])).toBe(true);
    });

    it('continues partially watched items only', () => {
        const root = component([item(1), item(2), item(3)]);
        root.progressOf = id => ({ 1: 0, 2: 0.5, 3: 1 })[id];
        root.filter = 'continue';
        expect(root.visibleItems.map(row => row.id)).toEqual([2]);
    });

    it('computes progress only for the continue filter', () => {
        const root = component([item(1), item(2)]);
        root.progressOf = vi.fn(() => 0.5);
        expect(root.visibleItems.map(row => row.id)).toEqual([1, 2]);
        expect(root.progressOf).not.toHaveBeenCalled();
        root.filter = 'continue';
        expect(root.visibleItems).toHaveLength(2);
        expect(root.progressOf).toHaveBeenCalledTimes(2);
    });

    it('prunes local progress of episodes that are no longer in the catalog', () => {
        const stamp = { position: 10, last_position: 10, updatedAt: 1 };
        localStorage.setItem('media_progress', JSON.stringify({ 1: stamp, 999: stamp }));
        const root = component([item(1)]);
        expect(Object.keys(JSON.parse(localStorage.getItem('media_progress')))).toEqual(['1']);
        root.$el.dataset.library = JSON.stringify({ serverNow: Date.now() / 1000, items: [], notes: {}, progress: {} });
        root.readLibrary();
        expect(Object.keys(JSON.parse(localStorage.getItem('media_progress')))).toEqual(['1']);
    });

    it('counts total, learning, new and finished items for the empty-pane stats', () => {
        const root = component([item(1, { is_new: true }), item(2), item(3, { is_new: true })]);
        root.library.progress = { 2: { position: 60, completed: false } };
        root.progressOf = id => (id === 2 ? 0.2 : 0);
        expect(root.stat('total')).toBe('۳');
        expect(root.stat('fresh')).toBe('۲');
        expect(root.stat('learning')).toBe('۱');
        expect(root.stat('done')).toBe('۰');
        expect(root.stat('unknown')).toBe('۰');
        expect(component([]).stat('total')).toBe('۰');
    });

    it('asks the shared confirmation before a note is deleted', () => {
        const root = component([item(1)]);
        root.deleteNote = vi.fn();
        root.askDeleteNote(7);
        expect(root.$dispatch).toHaveBeenCalledWith('open-confirmation', expect.objectContaining({ method: 'deleteNote', params: 7, type: 'dispatch', tone: 'danger' }));
        expect(root.deleteNote).not.toHaveBeenCalled();
    });

    it('copies a real episode moment using the clipboard mixin', () => {
        const root = component([item(1)]);
        root.cur = { sid: 1, idx: 0 };
        root.t = 42.9;
        root.copyText = vi.fn();
        root.copyMoment();
        expect(root.copyText.mock.calls[0][0]).toContain('tab=media&open=1&t=42');
    });

    it('copies the lesson notes as timed Persian lines and does nothing without notes', () => {
        const root = component([item(1)]);
        root.copyText = vi.fn();
        root.faTime = value => `t${value}`;
        root.copyNotes();
        expect(root.copyText).not.toHaveBeenCalled();
        root.libraryNotes = { 1: [{ id: 1, position: 5, body: 'اول' }, { id: 2, position: 65, body: 'دوم' }] };
        root.copyNotes();
        expect(root.copyText).toHaveBeenCalledWith('t5 — اول\nt65 — دوم', 'یادداشت‌ها کپی شد.');
    });

    it('captures note ownership context across selection changes', async () => {
        const root = component([item(1), item(2)]);
        let finish;
        root.noteRequest = vi.fn(() => new Promise(resolve => { finish = resolve; }));
        root.noteBody = 'یادداشت جلسهٔ اول';
        const pending = root.addNote();
        root.choose(2);
        root.noteBody = 'متن جلسهٔ دوم';
        finish({ id: 7, position: 0, body: 'یادداشت جلسهٔ اول' });
        await pending;
        expect(root.libraryNotes[1][0].id).toBe(7);
        expect(root.libraryNotes[2]).toBeUndefined();
        expect(root.noteBody).toBe('متن جلسهٔ دوم');
    });

    it('reuses the player resume hook for a moment link on first play', () => {
        history.replaceState({}, '', '/knowledge?tab=media&open=1&t=45');
        const root = component([item(1)]);
        root.playEpisode = vi.fn((sid, index) => {
            expect(root.resumeAt(sid, index)).toBe(45);
        });
        root.heroPlay();
        expect(root.playEpisode).toHaveBeenCalledWith(1, 0);
        expect(root.pendingSeek).toBeNull();
    });

    it('releases observers, timers and the player on teardown', () => {
        const root = component([item(1)]);
        root.initMaximize = vi.fn();
        root.bindPlayerKeys = vi.fn();
        root.init();
        root.destroy();
        expect(root.destroyPlayer).toHaveBeenCalledOnce();
    });

    it('applies the shared UI scale on init like the messaging modules', () => {
        const root = component([item(1)]);
        root.initMaximize = vi.fn();
        root.bindPlayerKeys = vi.fn();
        root.init();
        expect(document.documentElement.style.getPropertyValue('--chat-scale')).toBe('1');
        expect(root.isDefaultScale()).toBe(true);
    });

    it('collapses the hero header through the shared declutter mixin and persists it per module', () => {
        const root = component([item(1)]);
        root.initMaximize = vi.fn();
        root.bindPlayerKeys = vi.fn();
        root.init();
        expect(root.headerDeclutter).toBe(false);
        root.toggleHeaderDeclutter();
        expect(root.headerDeclutterExit).toBe(true);
        vi.advanceTimersByTime(400);
        expect(root.headerDeclutter).toBe(true);
        expect(JSON.parse(localStorage.getItem('table-tools:media'))).toBe(true);
        root.destroy();
        const again = component([item(1)]);
        again.initMaximize = vi.fn();
        again.bindPlayerKeys = vi.fn();
        again.init();
        expect(again.headerDeclutter).toBe(true);
        again.destroy();
    });

    it('lists up to five recently touched items from the local store, newest first, one per item and never locked ones', () => {
        const unlock = Math.floor(Date.now() / 1000) + 100;
        const series = item(10, { type: 'series', episodes: [episode(101), episode(102)] });
        const locked = item(20, { episodes: [episode(20, { file_url: null, unlock_at: unlock })] });
        const root = component([item(1), item(2), item(3), item(4), item(5), item(6), series, locked]);
        const stamp = (updatedAt) => ({ position: 10, last_position: 10, updatedAt });
        localStorage.setItem('media_progress', JSON.stringify({ 1: stamp(10), 2: stamp(70), 3: stamp(30), 4: stamp(40), 5: stamp(50), 6: stamp(60), 101: stamp(80), 102: stamp(90), 20: stamp(100), 999: stamp(110) }));
        root.library = { progress: Object.fromEntries([1, 2, 3, 4, 5, 6, 101, 102, 20, 999].map(id => [id, {}])) };
        expect(root.recentItems.map(row => row.id)).toEqual([10, 2, 6, 5, 4]);
        root.library = { progress: {} };
        expect(root.recentItems).toEqual([]);
    });

    it('formats digits through the player digit helper', () => {
        const root = component([item(1)]);
        expect(root.number(12)).toBe('۱۲');
        expect(root.number(1234)).toBe('۱۲۳۴');
        expect(root.number(null)).toBe('۰');
    });

    it('toasts the unlock date for a locked lesson instead of failing silently', () => {
        const unlock = Math.floor(Date.now() / 1000) + 100;
        const root = component([item(1, { episodes: [episode(1, { file_url: null, unlock_at: unlock, unlock_label: '۷ آذر ۱۴۰۵' })] })]);
        root.startEpisode(0);
        expect(root.toast).toHaveBeenCalledWith('این جلسه در ۷ آذر ۱۴۰۵ منتشر می‌شود');
        expect(root.playEpisode).not.toHaveBeenCalled();
    });

    it('shows distinct note failures for 401, 419 and 422', async () => {
        const root = component([item(1)]);
        root.noteBody = 'متن';
        const messages = [];
        for (const [status, reason] of [['401'], ['419'], ['422'], ['422', 'cap'], ['500']]) {
            root.noteRequest = vi.fn().mockRejectedValue(Object.assign(new Error(status), { reason }));
            await root.addNote();
            messages.push(root.toast.mock.calls.at(-1)[0]);
        }
        expect(new Set(messages).size).toBe(5);
        expect(messages[3]).toBe('تعداد یادداشت‌های این جلسه به حد مجاز رسیده است.');
        expect(root.toast).toHaveBeenLastCalledWith(expect.any(String), 'error');
    });

    it('reads live progress only from the reactive library and keeps the higher local value on refresh', () => {
        const root = component([item(1)]);
        root.library.progress = { 1: { position: 150, last_position: 150, completed: false } };
        expect(root.episodeProgress(1, 0)).toBe(0.5);
        const payload = { serverNow: Date.now() / 1000, items: [item(1)], notes: {}, progress: { 1: { position: 60, last_position: 60, completed: false } } };
        root.$el.dataset.library = JSON.stringify(payload);
        root.readLibrary();
        expect(root.loadLibrary.mock.calls.at(-1)[0].progress[1].position).toBe(150);
    });

    it('derives row order and lesson glyphs from state', () => {
        const root = component([item(1), item(2, { pinned: true })]);
        root.rankRows();
        expect(root.ranks).toEqual({ 2: 0, 1: 1 });
        root.query = 'رسانه 1';
        root.rankRows();
        expect(root.ranks).toEqual({ 1: 0 });
        root.cur = { sid: 1, idx: 0 };
        root.playing = true;
        expect(root.glyph(1, 0)).toBe('eq');
        root.playing = false;
        root.episodeState = () => 'done';
        expect(root.glyph(1, 0)).toBe('done');
    });

    it('marks the cue under the playhead of the open item only', () => {
        const root = component([item(1)]);
        root.cur = { sid: 1, idx: 0 };
        root.t = 12;
        expect(root.activeCue({ start: 10, end: 15 })).toBe(true);
        expect(root.activeCue({ start: 15, end: 20 })).toBe(false);
        root.cur = { sid: 2, idx: 0 };
        expect(root.activeCue({ start: 10, end: 15 })).toBe(false);
    });

    it('includes the resume time in the continue label', () => {
        const root = component([item(1, { type: 'series', episodes: [episode(11), episode(12)] })]);
        root.progressOf = () => 0.4;
        root.resumeAt = () => 75;
        expect(root.heroLabel()).toBe('ادامه از جلسهٔ ۱ · 75');
    });

    it('rejects empty and oversized notes without a request', async () => {
        const root = component([item(1)]);
        root.noteRequest = vi.fn();
        root.noteBody = '   ';
        await root.addNote();
        root.noteBody = 'الف'.repeat(501);
        await root.addNote();
        expect(root.noteRequest).not.toHaveBeenCalled();
    });

    it('marks an unlock handled only after a successful refresh and backs off failed ones', async () => {
        const unlock = Math.floor(Date.now() / 1000) + 10;
        const root = component([item(1, { episodes: [episode(1, { file_url: null, unlock_at: unlock })] })]);
        root.$wire.$refresh.mockRejectedValueOnce(new Error('offline')).mockRejectedValueOnce(new Error('offline'));
        await vi.advanceTimersByTimeAsync(10001);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(28000);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(1);
        await vi.advanceTimersByTimeAsync(3000);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(2);
        await vi.advanceTimersByTimeAsync(57000);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(2);
        await vi.advanceTimersByTimeAsync(3000);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(3);
        await vi.advanceTimersByTimeAsync(600000);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(3);
    });

    it('stops retrying failed unlocks after teardown', async () => {
        const unlock = Math.floor(Date.now() / 1000) + 10;
        const root = component([item(1, { episodes: [episode(1, { file_url: null, unlock_at: unlock })] })]);
        root.$wire.$refresh.mockRejectedValue(new Error('offline'));
        await vi.advanceTimersByTimeAsync(10001);
        root.destroy();
        await vi.advanceTimersByTimeAsync(600000);
        expect(root.$wire.$refresh).toHaveBeenCalledTimes(1);
    });

    it('maximizes through the shared mixin without touching the focus store', () => {
        const root = component([item(1)]);
        let writes = 0;
        root.$store.focus = new Proxy({ active: false }, { set(target, key, value) { writes++; target[key] = value; return true; } });
        root.toggleMaximize();
        expect(root.max).toBe(true);
        root.toggleMaximize();
        root.destroy();
        expect(writes).toBe(0);
        expect(root.toggleTheatre).toBeUndefined();
    });

    it('shows the matching episode under a series only when the series title itself did not match, and focuses it on click', () => {
        const series = item(1, { type: 'series', title: 'دوره', episodes: [episode(11, { title: 'مقدمه' }), episode(12, { title: 'امنیت شبکه', topic: 'فایروال' })] });
        const root = component([series, item(2, { title: 'فایروال تکی' })]);
        root.query = 'فایروال';
        expect(root.episodeHit(1)).toEqual({ index: 1, title: 'امنیت شبکه' });
        expect(root.episodeHit(2)).toBeNull();
        root.chooseEpisode(1);
        expect(root.selectedId).toBe(1);
        expect(root.viewedEpisodeIndex).toBe(1);
        root.query = 'دوره';
        expect(root.episodeHit(1)).toBeNull();
        root.query = '';
        expect(root.episodeHit(1)).toBeNull();
    });
});

describe('media composed with the real player mixin', () => {
    let build, playing;

    beforeEach(async () => {
        mixin.real = true;
        vi.resetModules();
        ({ default: build } = await import('../media.js'));
        playing = false;
        localStorage.clear();
        history.replaceState({}, '', '/knowledge?tab=media');
        document.head.innerHTML = '<meta name="csrf-token" content="token-1">';
        vi.spyOn(HTMLMediaElement.prototype, 'paused', 'get').mockImplementation(() => !playing);
        vi.spyOn(HTMLMediaElement.prototype, 'canPlayType').mockReturnValue('maybe');
        vi.spyOn(HTMLMediaElement.prototype, 'load').mockImplementation(() => {});
        vi.spyOn(HTMLMediaElement.prototype, 'play').mockImplementation(() => { playing = true; return Promise.resolve(); });
        vi.spyOn(HTMLMediaElement.prototype, 'pause').mockImplementation(() => { playing = false; });
    });
    afterEach(() => {
        mixin.real = false;
        vi.restoreAllMocks();
        document.head.innerHTML = '';
    });

    const start = async items => {
        const old = component(items, build);
        old.playEpisode(1, 0);
        await Promise.resolve();
        return old;
    };

    it('keeps the mixin getters live after composition', () => {
        const root = component([item(1)], build);
        expect(typeof Object.getOwnPropertyDescriptor(root, 'progressRatio').get).toBe('function');
        root.t = 30;
        root.duration = 60;
        expect(root.progressRatio).toBe(0.5);
    });

    it('reads the csrf token at send time, not at composition time', () => {
        const root = component([item(1)], build);
        const fetchMock = vi.fn().mockResolvedValue({ ok: true });
        vi.stubGlobal('fetch', fetchMock);
        document.head.innerHTML = '<meta name="csrf-token" content="token-2">';
        root._sendProgress('/media/progress', { items: [{ id: 1, position: 10, last_position: 10 }] }, false);
        expect(JSON.parse(fetchMock.mock.calls[0][1].body)._token).toBe('token-2');
        vi.unstubAllGlobals();
    });

    it('updates the ring, the done count and the continue filter from the patched library progress', () => {
        const root = component([item(1)], build);
        expect(root.progressOf(1)).toBe(0);
        root._markProgress(1, 150, 150, false);
        expect(root.progressOf(1)).toBe(0.5);
        expect(root.episodeProgress(1, 0)).toBe(0.5);
        root.filter = 'continue';
        expect(root.visibleItems.map(row => row.id)).toEqual([1]);
        root._markProgress(1, 300, 300, true);
        expect(root.doneCount()).toBe(1);
        expect(root.episodeState(1, 0)).toBe('done');
        expect(root.visibleItems).toEqual([]);
    });

    it('re-adopts audio that is still playing when a new component mounts', async () => {
        await start([item(1)]);
        const fresh = component([item(1)], build);
        expect(fresh.cur).toEqual({ sid: 1, idx: 0 });
        expect(fresh.playing).toBe(true);
        expect(fresh.selectedId).toBe(1);
        fresh.toggle();
        expect(playing).toBe(false);
    });

    it('reads the user id from the root and refuses to adopt another user\'s playback', async () => {
        const old = component([item(1)], build, '5');
        expect(old.userId).toBe('5');
        old.playEpisode(1, 0);
        await Promise.resolve();
        const same = component([item(1)], build, '5');
        expect(same.playing).toBe(true);
        same.destroy();
        const other = component([item(1)], build, '6');
        expect(other.userId).toBe('6');
        expect(other.cur.sid).toBeNull();
        expect(other.playing).toBe(false);
        expect(playing).toBe(false);
    });

    it('stops a playing episode that a library refresh makes inaccessible', async () => {
        await start([item(1)]);
        const fresh = component([item(1)], build);
        expect(fresh.playing).toBe(true);
        fresh.$el.dataset.library = JSON.stringify({ serverNow: Date.now() / 1000, items: [item(2)], notes: {}, progress: {} });
        fresh.readLibrary();
        expect(fresh.cur.sid).toBeNull();
        expect(playing).toBe(false);
    });

    it('does not restore a locked episode', async () => {
        await start([item(1)]);
        const locked = item(1, { episodes: [episode(1, { file_url: null, unlock_at: Math.floor(Date.now() / 1000) + 3600 })] });
        const fresh = component([locked], build);
        expect(fresh.cur.sid).toBeNull();
        expect(fresh.playing).toBe(false);
        expect(playing).toBe(false);
    });

    it('does not restore an episode that is no longer visible', async () => {
        await start([item(1)]);
        const fresh = component([item(2)], build);
        expect(fresh.cur.sid).toBeNull();
        expect(fresh.playing).toBe(false);
        expect(playing).toBe(false);
    });

    it('follows the current episode, not the series kind, for the stage and the element', () => {
        const series = item(1, { type: 'series', kind: 'video', episodes: [episode(11, { mime: 'video/mp4' }), episode(12, { mime: 'audio/mpeg' })] });
        const root = component([series], build);
        root.cur = { sid: 1, idx: 0 };
        expect(root.isVideo).toBe(true);
        root.cur = { sid: 1, idx: 1 };
        expect(root.isVideo).toBe(false);
        series.kind = 'audio';
        root.library = { ...root.library, items: [series] };
        root.cur = { sid: 1, idx: 0 };
        expect(root.isVideo).toBe(true);
    });

    const series = () => item(1, { type: 'series', cover_url: '/cover.jpg', episodes: [episode(11), episode(12), episode(13)] });

    it('remembers speed and volume per user, never stop-after, and ignores unknown stored values', () => {
        const first = component([item(1)], build, '5');
        first.setSpeed(1.5);
        first.setVolume(0.3);
        first.toggleStopAfter();
        const again = component([item(1)], build, '5');
        expect([again.speed, again.vol, again.stopAfter]).toEqual([1.5, 0.3, false]);
        expect(component([item(1)], build, '6').speed).toBe(1);
        localStorage.setItem('media_prefs:7', JSON.stringify({ speed: 3, vol: 9 }));
        const bad = component([item(1)], build, '7');
        expect([bad.speed, bad.vol]).toEqual([1, 1]);
    });

    it('resumes a few seconds back but never inside the first rewind-length seconds', () => {
        const root = component([item(1)], build);
        const at = position => {
            root.library.progress = { 1: { position, last_position: position, updated_at: 0 } };
            return root.resumeAt(1, 0);
        };
        expect(at(100)).toBe(90);
        expect(at(12)).toBe(2);
        expect(at(8)).toBe(8);
        expect(at(3)).toBe(0);
    });

    it('stops once after the lesson when stop-after is on and then advances normally', () => {
        const root = component([series()], build);
        root.playEpisode = vi.fn();
        root.cur = { sid: 1, idx: 0 };
        root.stopAfter = true;
        root.next(true);
        expect(root.playEpisode).not.toHaveBeenCalled();
        expect(root.stopAfter).toBe(false);
        root.next(true);
        expect(root.playEpisode).toHaveBeenCalledWith(1, 1);
    });

    it('adds the cover to the lock-screen metadata only when the item has one', () => {
        vi.stubGlobal('MediaMetadata', class { constructor(values) { Object.assign(this, values); } });
        Object.defineProperty(navigator, 'mediaSession', { value: { setActionHandler() {} }, configurable: true });
        const root = component([series(), item(2)], build);
        root.cur = { sid: 1, idx: 0 };
        root.initMediaSession();
        expect(navigator.mediaSession.metadata.artwork).toEqual([{ src: '/cover.jpg' }]);
        root.cur = { sid: 2, idx: 0 };
        root.initMediaSession();
        expect(navigator.mediaSession.metadata.artwork).toBeUndefined();
        delete navigator.mediaSession;
        vi.unstubAllGlobals();
    });

    it('names the next open lesson only inside a series and hides it when locked or last', () => {
        const locked = episode(23, { file_url: null, unlock_at: Math.floor(Date.now() / 1000) + 3600 });
        const root = component([series(), item(2), item(3, { type: 'series', episodes: [episode(21), episode(22), locked] })], build);
        root.cur = { sid: 1, idx: 0 };
        expect(root.upNext.id).toBe(12);
        root.cur = { sid: 1, idx: 2 };
        expect(root.upNext).toBeNull();
        root.cur = { sid: 2, idx: 0 };
        expect(root.upNext).toBeNull();
        root.cur = { sid: 3, idx: 1 };
        expect(root.upNext).toBeNull();
    });

    it('takes the screen wake lock only while a video plays and releases it on pause', async () => {
        const lock = { release: vi.fn().mockResolvedValue(), addEventListener: vi.fn() };
        const request = vi.fn().mockResolvedValue(lock);
        Object.defineProperty(navigator, 'wakeLock', { value: { request }, configurable: true });
        const host = document.createElement('div');
        const root = component([item(1, { kind: 'video', episodes: [episode(1, { mime: 'video/mp4' })] }), item(2)], build);
        root.mountVideo(host);
        root.playEpisode(1, 0);
        await Promise.resolve();
        host.querySelector('video').dispatchEvent(new Event('playing'));
        await Promise.resolve();
        await Promise.resolve();
        expect(request).toHaveBeenCalledWith('screen');
        playing = false;
        host.querySelector('video').dispatchEvent(new Event('pause'));
        expect(lock.release).toHaveBeenCalledTimes(1);
        root.playEpisode(2, 0);
        await Promise.resolve();
        expect(request).toHaveBeenCalledTimes(1);
        delete navigator.wakeLock;
    });

    it('offers a timed way back to the previous lesson and restores its position', async () => {
        vi.useFakeTimers();
        const root = component([series()], build);
        root.playEpisode(1, 0);
        await Promise.resolve();
        root.t = 42;
        root.playEpisode(1, 1);
        expect(root.undo).toEqual({ sid: 1, idx: 0, position: 42 });
        vi.advanceTimersByTime(8000);
        expect(root.undo).toBeNull();
        await Promise.resolve();
        root.t = 7;
        root.playEpisode(1, 2);
        expect(root.undo).toEqual({ sid: 1, idx: 1, position: 7 });
        root.undoSwitch();
        expect(root.cur).toEqual({ sid: 1, idx: 1 });
        expect(root.undo).toBeNull();
        root.destroy();
        vi.useRealTimers();
    });
});
