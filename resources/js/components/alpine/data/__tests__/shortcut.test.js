import { describe, expect, test, vi, beforeEach } from 'vitest'
import shortcut, { OLD_PINS_KEY, PIN_LIMIT, PINS_EVENT, PINS_KEY, eligiblePinCount, readPins, writePins } from '../shortcut.js'

const USAGE_KEY = 'qa.usage'
const PINNED_KEY = 'qa.pinned'

beforeEach(() => {
    localStorage.clear()
})

describe('shortcut.score — usage-recency weighting', () => {
    test('an untracked key scores 0', () => {
        const c = shortcut()
        expect(c.score('x', Date.now())).toBe(0)
    })

    test('weights count by 2 and adds a recency boost that decays linearly over 5 days', () => {
        const c = shortcut()
        const now = Date.now()
        c.usage = { a: { count: 3, last: now } }
        expect(c.score('a', now)).toBe(11)
    })

    test('the recency boost floors at 0 once more than 5 days old', () => {
        const c = shortcut()
        const now = Date.now()
        c.usage = { a: { count: 1, last: now - 10 * 86400000 } }
        expect(c.score('a', now)).toBe(2)
    })
})

describe('shortcut.track', () => {
    test('increments count and bumps last for a new key', () => {
        const c = shortcut()
        c.track('a')
        expect(c.usage.a.count).toBe(1)
        expect(c.usage.a.last).toBeGreaterThan(0)
    })

    test('is a no-op for a falsy key', () => {
        const c = shortcut()
        c.track(null)
        expect(c.usage).toEqual({})
    })

    test('debounces repeat tracking of the same key within DEBOUNCE_MS (800ms)', () => {
        vi.useFakeTimers()
        vi.setSystemTime(0)
        const c = shortcut()
        c.track('a')
        vi.setSystemTime(500)
        c.track('a')
        expect(c.usage.a.count).toBe(1)

        vi.setSystemTime(900)
        c.track('a')
        expect(c.usage.a.count).toBe(2)
        vi.useRealTimers()
    })

    test('persists usage to localStorage', () => {
        const c = shortcut()
        c.track('a')
        expect(JSON.parse(localStorage.getItem(USAGE_KEY)).a.count).toBe(1)
    })
})

describe('shortcut.shortcuts / manual / showEmpty', () => {
    const catalog = [
        { key: 'a', type: 'tab', target: 'a' },
        { key: 'b', type: 'tab', target: 'b' },
        { key: 'c', type: 'tab', target: 'c' },
    ]

    test('manual is true only when a saved pin is in the catalog', () => {
        const c = shortcut(catalog)
        expect(c.manual).toBe(false)
        c.pinned = ['ghost']
        expect(c.manual).toBe(false)
        expect(c.showEmpty).toBe(true)
        c.pinned = ['ghost', 'a']
        expect(c.manual).toBe(true)
    })

    test('with pins present, shortcuts returns the pinned items in pinned order, ignoring usage scores', () => {
        const c = shortcut(catalog)
        c.pinned = ['c', 'a']
        expect(c.shortcuts.map(i => i.key)).toEqual(['c', 'a'])
    })

    test('an unresolvable pinned key (no longer in catalog) is silently dropped', () => {
        const c = shortcut(catalog)
        c.pinned = ['ghost', 'a']
        expect(c.shortcuts.map(i => i.key)).toEqual(['a'])
    })

    test('without pins, shortcuts ranks by score descending and excludes zero-score items', () => {
        const c = shortcut(catalog)
        const now = Date.now()
        c.usage = {
            a: { count: 1, last: now },
            b: { count: 5, last: now },
        }
        expect(c.shortcuts.map(i => i.key)).toEqual(['b', 'a'])
    })

    test('shortcuts is capped at MAX_SHORTCUTS (8) entries', () => {
        const big = Array.from({ length: 10 }, (_, i) => ({ key: `k${i}`, type: 'tab', target: `k${i}` }))
        const c = shortcut(big)
        const now = Date.now()
        c.usage = Object.fromEntries(big.map((i, idx) => [i.key, { count: idx + 1, last: now }]))
        expect(c.shortcuts).toHaveLength(8)
    })

    test('showEmpty is true only when unmanual and there are no scored shortcuts', () => {
        const c = shortcut(catalog)
        expect(c.showEmpty).toBe(true)
        c.usage = { a: { count: 1, last: Date.now() } }
        expect(c.showEmpty).toBe(false)
    })
})

describe('shortcut.isPinned / itemByKey', () => {
    test('isPinned reflects membership in pinned', () => {
        const c = shortcut([{ key: 'a' }])
        expect(c.isPinned('a')).toBe(false)
        c.pinned = ['a']
        expect(c.isPinned('a')).toBe(true)
    })

    test('itemByKey finds a catalog entry by key or returns undefined', () => {
        const c = shortcut([{ key: 'a', label: 'A' }])
        expect(c.itemByKey('a')).toEqual({ key: 'a', label: 'A' })
        expect(c.itemByKey('missing')).toBeUndefined()
    })
})

describe('shortcut.open', () => {
    test('a tab-type item dispatches a switch-tab event instead of navigating', () => {
        window.history.pushState({}, '', '/dashboard')
        const c = shortcut()
        c.$dispatch = vi.fn()
        c.open({ type: 'tab', target: 'reports' })
        expect(c.$dispatch).toHaveBeenCalledWith('switch-tab', { tab: 'reports' })
    })

    test('a non-tab item tracks usage and navigates via Livewire.navigate when available', () => {
        const c = shortcut()
        window.Livewire = { navigate: vi.fn() }
        c.open({ type: 'link', key: 'docs', url: '/docs' })
        expect(c.usage.docs.count).toBe(1)
        expect(window.Livewire.navigate).toHaveBeenCalledWith('/docs')
        delete window.Livewire
    })

    test('is a no-op for a null item', () => {
        const c = shortcut()
        c.$dispatch = vi.fn()
        expect(() => c.open(null)).not.toThrow()
        expect(c.$dispatch).not.toHaveBeenCalled()
    })
})

describe('shortcut pin/unpin/move', () => {
    test('pin adds a key once (no duplicates) and persists', () => {
        const c = shortcut()
        c.pin('a')
        c.pin('a')
        expect(c.pinned).toEqual(['a'])
        expect(JSON.parse(localStorage.getItem(PINNED_KEY))).toEqual(['a'])
    })

    test('the ninth pin shows the full-list toast and adds nothing', () => {
        const keys = Array.from({ length: 9 }, (_, i) => `k${i}`)
        const c = shortcut(keys.map(key => ({ key, type: 'tab', target: key })))
        c.$dispatch = vi.fn()
        keys.slice(0, 8).forEach(k => c.pin(k))
        expect(c.$dispatch).not.toHaveBeenCalled()
        c.pin('k8')
        expect(c.pinned).toEqual(keys.slice(0, 8))
        expect(c.$dispatch).toHaveBeenCalledWith('toast', { message: 'لیست پر است', type: 'warning' })
    })

    test('a stale pinned key outside the catalog does not use a slot', () => {
        const keys = Array.from({ length: 8 }, (_, i) => `k${i}`)
        const c = shortcut(keys.map(key => ({ key, type: 'tab', target: key })))
        c.$dispatch = vi.fn()
        c.pinned = ['ghost', ...keys.slice(0, 7)]
        c.pin('k7')
        expect(c.pinned).toHaveLength(9)
        expect(c.$dispatch).not.toHaveBeenCalled()
    })

    test('unpin removes a key and persists only when it was actually present', () => {
        const c = shortcut()
        c.pinned = ['a', 'b']
        c.unpin('a')
        expect(c.pinned).toEqual(['b'])

        const save = vi.spyOn(Storage.prototype, 'setItem')
        c.unpin('ghost')
        expect(save).not.toHaveBeenCalled()
        save.mockRestore()
    })

    test('move swaps a pinned key with its neighbor in the given direction', () => {
        const c = shortcut()
        c.pinned = ['a', 'b', 'c']
        c.move('a', 1)
        expect(c.pinned).toEqual(['b', 'a', 'c'])
    })

    test('move is a no-op at either boundary or for an unknown key', () => {
        const c = shortcut()
        c.pinned = ['a', 'b']
        c.move('a', -1)
        expect(c.pinned).toEqual(['a', 'b'])
        c.move('b', 1)
        expect(c.pinned).toEqual(['a', 'b'])
        c.move('ghost', 1)
        expect(c.pinned).toEqual(['a', 'b'])
    })

    test('resetToSmart clears pinned, persists the empty list and removes the legacy key', () => {
        localStorage.setItem(OLD_PINS_KEY, JSON.stringify(['old']))
        const c = shortcut()
        c.pinned = ['a']
        c.resetToSmart()
        expect(c.pinned).toEqual([])
        expect(JSON.parse(localStorage.getItem(PINNED_KEY))).toEqual([])
        expect(localStorage.getItem(OLD_PINS_KEY)).toBeNull()
    })

    test('resetToSmart keeps the legacy key when the empty list could not be saved', () => {
        localStorage.setItem(OLD_PINS_KEY, JSON.stringify(['old']))
        const c = shortcut()
        c.pinned = ['a']
        const save = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('quota') })
        c.resetToSmart()
        save.mockRestore()
        expect(c.pinned).toEqual([])
        expect(JSON.parse(localStorage.getItem(OLD_PINS_KEY))).toEqual(['old'])
    })
})

describe('shared pin list — readPins / writePins / qa-pinned', () => {
    test('exports the key, the event name, the limit of eight and the legacy key', () => {
        expect([PINS_KEY, PINS_EVENT, PIN_LIMIT, OLD_PINS_KEY]).toEqual(['qa.pinned', 'qa-pinned', 8, 'pinned-menu-items'])
    })

    test('writePins stores the list and fires qa-pinned once; readPins returns it', () => {
        const seen = vi.fn()
        window.addEventListener(PINS_EVENT, seen)
        writePins(['tasks', 'post'])
        window.removeEventListener(PINS_EVENT, seen)
        expect(seen).toHaveBeenCalledTimes(1)
        expect(JSON.parse(localStorage.getItem(PINNED_KEY))).toEqual(['tasks', 'post'])
        expect(readPins()).toEqual(['tasks', 'post'])
    })

    test('writePins returns true on success and false when storage throws, still firing the event', () => {
        const seen = vi.fn()
        window.addEventListener(PINS_EVENT, seen)
        expect(writePins(['a'])).toBe(true)
        const save = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('quota') })
        expect(writePins(['b'])).toBe(false)
        save.mockRestore()
        window.removeEventListener(PINS_EVENT, seen)
        expect(seen).toHaveBeenCalledTimes(2)
    })

    test('eligiblePinCount counts only the keys the predicate knows', () => {
        const known = new Set(['a', 'b'])
        expect(eligiblePinCount(['a', 'ghost', 'b', 'gone'], (k) => known.has(k))).toBe(2)
        expect(eligiblePinCount([], () => true)).toBe(0)
    })

    test('readPins falls back to an empty list for missing, corrupt or non-array values', () => {
        expect(readPins()).toEqual([])
        localStorage.setItem(PINNED_KEY, '{bad')
        expect(readPins()).toEqual([])
        localStorage.setItem(PINNED_KEY, '"x"')
        expect(readPins()).toEqual([])
    })

    test('pin, unpin and move through the component each fire qa-pinned', () => {
        const c = shortcut()
        const seen = vi.fn()
        window.addEventListener(PINS_EVENT, seen)
        c.pin('a')
        c.pin('b')
        c.move('a', 1)
        c.unpin('a')
        window.removeEventListener(PINS_EVENT, seen)
        expect(seen).toHaveBeenCalledTimes(4)
    })

    test('an open component follows a menu write through the event', () => {
        const c = shortcut()
        c.init()
        writePins(['tasks'])
        expect(c.pinned).toEqual(['tasks'])
        c.destroy()
    })
})

describe('shortcut.toggleEdit', () => {
    test('flips the editing flag', () => {
        const c = shortcut()
        c.toggleEdit()
        expect(c.editing).toBe(true)
        c.toggleEdit()
        expect(c.editing).toBe(false)
    })
})

describe('shortcut.init / destroy — switch-tab tracking', () => {
    test('listens for switch-tab window events and tracks the matching catalog entry', () => {
        const catalog = [{ key: 'reports', type: 'tab', target: 'reports' }]
        const c = shortcut(catalog)
        c.init()

        window.dispatchEvent(new CustomEvent('switch-tab', { detail: { tab: 'reports' } }))

        expect(c.usage.reports.count).toBe(1)
        c.destroy()
    })

    test('an event for an unmapped tab is ignored', () => {
        const c = shortcut([{ key: 'reports', type: 'tab', target: 'reports' }])
        c.init()
        window.dispatchEvent(new CustomEvent('switch-tab', { detail: { tab: 'unknown' } }))
        expect(c.usage).toEqual({})
        c.destroy()
    })

    test('destroy removes the listener so further events are not tracked', () => {
        const c = shortcut([{ key: 'reports', type: 'tab', target: 'reports' }])
        c.init()
        c.destroy()
        window.dispatchEvent(new CustomEvent('switch-tab', { detail: { tab: 'reports' } }))
        expect(c.usage).toEqual({})
    })
})

describe('shortcut.recent — pick up where you left off', () => {
    const catalog = ['home', 'a', 'b', 'c', 'd'].map(key => ({ key, type: 'tab', target: key }))

    test('returns the 3 newest visits mapped to catalog items, never home or unknown ids', () => {
        localStorage.setItem('nav.visits', JSON.stringify(['tab:c', 'route:/nowhere', 'tab:a', 'tab:d', 'tab:b']))
        const c = shortcut(catalog)
        c.init()
        expect(c.recent.map(i => i.key)).toEqual(['c', 'a', 'd'])
        c.destroy()
    })

    test('maps route items through their url path', () => {
        const withRoute = [...catalog, { key: 'project', type: 'route', target: 'projects', url: 'http://localhost/projects' }]
        localStorage.setItem('nav.visits', JSON.stringify(['route:/projects']))
        const c = shortcut(withRoute)
        c.init()
        expect(c.recent.map(i => i.key)).toEqual(['project'])
        c.destroy()
    })

    test('clearRecent empties the row and the stored history, leaving the usage log alone', () => {
        localStorage.setItem('nav.visits', JSON.stringify(['tab:a']))
        localStorage.setItem('qa.usage', JSON.stringify({ a: { count: 2, last: 1 } }))
        const c = shortcut(catalog)
        c.init()
        expect(c.recent).toHaveLength(1)
        c.clearRecent()
        expect(c.recent).toEqual([])
        expect(localStorage.getItem('nav.visits')).toBeNull()
        expect(c.usage.a.count).toBe(2)
        c.destroy()
    })

    test('is empty when nothing has been visited yet', () => {
        const c = shortcut(catalog)
        c.init()
        expect(c.recent).toEqual([])
        c.destroy()
    })
})

describe('shortcut options for the declutter history popover', () => {
    const catalog = [
        { key: 'a', title: 'A', icon: 'x', type: 'tab', target: 'feed', url: null },
        { key: 'b', title: 'B', icon: 'y', type: 'route', target: 'b', url: 'http://localhost/b' },
    ]

    test('recent honours the custom limit and reload rereads visits, usage and pins', () => {
        const c = shortcut(catalog, { recent: 1 })
        localStorage.setItem('nav.visits', JSON.stringify(['tab:feed', 'route:/b']))
        localStorage.setItem('qa.pinned', JSON.stringify(['b']))
        c.reload()
        expect(c.recent.map((i) => i.key)).toEqual(['a'])
        expect(c.shortcuts.map((i) => i.key)).toEqual(['b'])
        expect(shortcut(catalog, { recent: 8 }).recent).toEqual([])
    })

    test('with track:false no usage is recorded and no switch-tab listener is added', () => {
        const c = shortcut(catalog, { track: false })
        c.$dispatch = vi.fn()
        c.init()
        c.track('a')
        expect(c.usage).toEqual({})
        window.dispatchEvent(new CustomEvent('switch-tab', { detail: { tab: 'feed' } }))
        expect(c.usage).toEqual({})
    })

    test('a tab item opened off the dashboard navigates to /dashboard?tab= instead of a dead event', () => {
        const c = shortcut(catalog)
        c.$dispatch = vi.fn()
        window.Livewire = { navigate: vi.fn() }
        window.history.pushState({}, '', '/profile')
        c.go(catalog[0])
        expect(c.$dispatch).not.toHaveBeenCalled()
        expect(window.Livewire.navigate).toHaveBeenCalledWith('/dashboard?tab=feed')
        c.go({ key: 'home', type: 'tab', target: 'home' })
        expect(window.Livewire.navigate).toHaveBeenLastCalledWith('/dashboard')
        delete window.Livewire
        window.history.pushState({}, '', '/dashboard')
    })

    test('go opens the item exactly like open and works when open is shadowed', () => {
        const c = shortcut(catalog)
        c.$dispatch = vi.fn()
        c.open = false
        c.go(catalog[0])
        expect(c.$dispatch).toHaveBeenCalledWith('switch-tab', { tab: 'feed' })
    })
})
