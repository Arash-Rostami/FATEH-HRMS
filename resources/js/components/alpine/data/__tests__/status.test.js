import { afterEach, beforeEach, describe, expect, test, vi } from 'vitest'
import status from '../status.js'

function makeStatus() {
    const s = status('levels');
    s.$root = document.createElement('div');
    s.$refs = {
        depts: {
            scrollLeft: 0,
            scrollWidth: 300,
            clientWidth: 100,
            scrollBy: vi.fn(),
        },
    };
    s.vBox = { scrollTop: 0, scrollBy: vi.fn() };
    return s;
}

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('status init', () => {
    test('picks the nearest scrollable ancestor as the vertical scroll box', () => {
        const scrollable = document.createElement('div');
        Object.defineProperty(scrollable, 'scrollHeight', { configurable: true, value: 300 });
        Object.defineProperty(scrollable, 'clientHeight', { configurable: true, value: 100 });
        const plain = document.createElement('div');

        const s = status('levels');
        s.$watch = vi.fn();
        s.$root = document.createElement('div');
        plain.appendChild(s.$root);
        scrollable.appendChild(plain);
        document.body.appendChild(scrollable);

        s.init();
        expect(s.vBox).toBe(scrollable);

        document.body.removeChild(scrollable);
    });

    test('falls back to the document scrolling element when no ancestor scrolls', () => {
        const s = status('levels');
        s.$watch = vi.fn();
        s.$root = document.createElement('div');
        document.body.appendChild(s.$root);

        s.init();
        expect(s.vBox).toBe(document.scrollingElement || document.documentElement);

        document.body.removeChild(s.$root);
    });
});

describe('status phone view', () => {
    test('a phone viewport forces the grid through the toggleView action instead of setting the locked property', () => {
        window.matchMedia = vi.fn(() => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        const s = status('levels')
        s.$watch = vi.fn()
        s.$root = document.createElement('div')
        s.$wire = { toggleView: vi.fn(), set: vi.fn() }
        s.view = 'chart'

        s.init()

        expect(s.view).toBe('grid')
        expect(s.$wire.toggleView).toHaveBeenCalledWith('grid', false)
        expect(s.$wire.set).not.toHaveBeenCalled()
        delete window.matchMedia
    })

    test('widening the viewport restores the chart only when the phone forced it away', () => {
        let fire
        const mql = { matches: true, addEventListener: (_, fn) => { fire = fn }, removeEventListener: vi.fn() }
        window.matchMedia = vi.fn(() => mql)
        const s = status('levels')
        s.$watch = vi.fn()
        s.$root = document.createElement('div')
        s.$wire = { toggleView: vi.fn() }
        s.view = 'chart'

        s.init()
        expect(s.view).toBe('grid')

        mql.matches = false
        fire()
        expect(s.view).toBe('chart')
        expect(s.$wire.toggleView).toHaveBeenLastCalledWith('chart', false)

        const plain = status('levels')
        plain.$watch = vi.fn()
        plain.$root = document.createElement('div')
        plain.$wire = { toggleView: vi.fn() }
        plain.view = 'grid'
        plain.init()
        fire()
        expect(plain.view).toBe('grid')
        expect(plain.$wire.toggleView).not.toHaveBeenCalled()
        delete window.matchMedia
    })

    test('a manual view change on a non-phone viewport clears the remembered chart wish', () => {
        let fire
        let onView
        const mql = { matches: true, addEventListener: (_, fn) => { fire = fn }, removeEventListener: vi.fn() }
        window.matchMedia = vi.fn(() => mql)
        const s = status('levels')
        s.$watch = vi.fn((key, cb) => { if (key === 'view') onView = cb })
        s.$root = document.createElement('div')
        s.$wire = { toggleView: vi.fn() }
        s.view = 'chart'

        s.init()
        expect(s.view).toBe('grid')

        mql.matches = false
        onView()
        fire()
        expect(s.view).toBe('grid')
        expect(s.$wire.toggleView).toHaveBeenCalledTimes(1)
        delete window.matchMedia
    })
})

describe('status card/dept state', () => {
    test('toggleDept flips each code independently', () => {
        const s = makeStatus();
        s.toggleDept('HR');
        expect(s.collapsed['HR']).toBe(true);
        expect(s.collapsed['IT']).toBeUndefined();

        s.toggleDept('HR');
        expect(s.collapsed['HR']).toBe(false);
    });

    test('toggleCard opens a card and a second click closes it', () => {
        const s = makeStatus();
        s.toggleCard(7);
        expect(s.openId).toBe(7);

        s.toggleCard(7);
        expect(s.openId).toBeNull();
    });

    test('extraKeys drops the six core keys and falsy entries, keeping custom ones', () => {
        const s = makeStatus();
        s.aboutMe = {
            bio: 'رزومه',
            movies: '',
            custom_field: 'مقدار',
            another: 0,
            third: 'دیگری',
        };
        expect(s.extraKeys).toEqual(['custom_field', 'third']);
        expect(s.aboutFields.map(field => field.label)).toEqual(['custom field', 'third']);
    });

    test('shows the latest About Me avatar immediately and hides details from an earlier request', async () => {
        const s = makeStatus();
        const responses = new Map();
        s.$nextTick = () => Promise.resolve();
        s.$wire = {
            aboutMeUserId: null,
            showAboutModal: false,
            openAboutMe: vi.fn(id => new Promise(resolve => responses.set(id, resolve))),
        };

        const first = s.openAboutMe(JSON.stringify({ user: { id: 1, image: '/first.png' }, aboutMe: { bio: 'First' } }));
        await Promise.resolve();
        s.$wire.showAboutModal = false;
        const second = s.openAboutMe(JSON.stringify({ user: { id: 2, image: '/second.png' } }));

        expect(s.user.image).toBe('/second.png');
        expect(s.aboutMe).toEqual({});
        expect(s.$wire.showAboutModal).toBe(false);
        await Promise.resolve();
        expect(s.$wire.showAboutModal).toBe(true);

        s.$wire.aboutMeUserId = 1;
        responses.get(1)(true);
        await first;
        expect(s.aboutDetailsReady).toBe(false);
        expect(s.showAboutDetails).toBe(false);

        s.$wire.aboutMeUserId = 2;
        responses.get(2)(true);
        await second;
        expect(s.showAboutDetails).toBe(true);
    });
});

describe('status tools popover', () => {
    test('openTools clamps the popover origin into the padded viewport', () => {
        const s = makeStatus();

        s.openTools({ clientX: 10, clientY: 7000 });
        expect(s.toolsX).toBe(56);
        expect(s.toolsY).toBe(window.innerHeight - 56);

        s.openTools({ clientX: 5000, clientY: 20 });
        expect(s.toolsX).toBe(window.innerWidth - 56);
        expect(s.toolsY).toBe(56);

        expect(s.toolsOpen).toBe(true);
    });
});

describe('status drag-to-pan', () => {
    test('a move beyond the 5px threshold marks the gesture as dragged', () => {
        const s = makeStatus();
        const prevent = vi.fn();

        s.onMouseDown({ clientX: 100, clientY: 100 });
        s.onMouseMove({ clientX: 103, clientY: 102, preventDefault: prevent });
        expect(s.dragged).toBe(false);

        s.onMouseMove({ clientX: 110, clientY: 104, preventDefault: prevent });
        expect(s.dragged).toBe(true);
    });

    test('onMouseMove pans the depts rail horizontally and the page vertically by the drag delta', () => {
        const s = makeStatus();
        const prevent = vi.fn();
        s.$refs.depts.scrollLeft = 0;
        s.vBox.scrollTop = 500;

        s.onMouseDown({ clientX: 200, clientY: 300 });
        s.onMouseMove({ clientX: 160, clientY: 280, preventDefault: prevent });

        expect(s.$refs.depts.scrollLeft).toBe(40);
        expect(s.vBox.scrollTop).toBe(520);
    });

    test('onClickCapture swallows the click only after a real drag, then clears the flag', () => {
        const s = makeStatus();
        const stop = vi.fn();
        const prevent = vi.fn();

        s.onClickCapture({ stopPropagation: stop });
        expect(stop).not.toHaveBeenCalled();

        s.onMouseDown({ clientX: 0, clientY: 0 });
        s.onMouseMove({ clientX: 30, clientY: 0, preventDefault: prevent });
        s.onClickCapture({ stopPropagation: stop });

        expect(stop).toHaveBeenCalledTimes(1);
        expect(s.dragged).toBe(false);
    });

    test('onMouseLeave resets the drag and hover state', () => {
        const s = makeStatus();
        s.onMouseDown({ clientX: 0, clientY: 0 });
        s.hovering = true;

        s.onMouseLeave();
        expect(s.down).toBe(false);
        expect(s.hovering).toBe(false);
    });

    test('pan delegates horizontal delta to the rail and vertical delta to the page', () => {
        const s = makeStatus();

        s.pan(50, 20);
        expect(s.$refs.depts.scrollBy).toHaveBeenCalledWith({ left: 50, behavior: 'smooth' });
        expect(s.vBox.scrollBy).toHaveBeenCalledWith({ top: 20, behavior: 'smooth' });

        s.pan(50, 0);
        expect(s.vBox.scrollBy).toHaveBeenCalledTimes(1);

        const noRail = makeStatus();
        delete noRail.$refs.depts;
        expect(() => noRail.pan(10, 0)).not.toThrow();
    });

    test('onWheel converts vertical wheel to rail scroll only when the rail overflows', () => {
        const s = makeStatus();
        const prevent = vi.fn();

        s.onWheel({ deltaY: 40, preventDefault: prevent });
        expect(prevent).toHaveBeenCalled();
        expect(s.$refs.depts.scrollLeft).toBe(40);

        s.$refs.depts.scrollWidth = 100;
        s.onWheel({ deltaY: 40, preventDefault: prevent });
        expect(prevent).toHaveBeenCalledTimes(1);
        expect(s.$refs.depts.scrollLeft).toBe(40);
    });
});

describe('status resetData', () => {
    test('clears the loaded user after the 300ms close animation', () => {
        const s = makeStatus();
        s.user = { id: 1 };

        s.resetData();
        expect(s.user).toEqual({ id: 1 });

        vi.advanceTimersByTime(300);
        expect(s.user).toBeNull();
    });
});
