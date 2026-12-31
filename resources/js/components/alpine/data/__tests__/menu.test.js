import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import menuFactory from '../menu.js'

const created = []

const menu = (options) => {
    const m = menuFactory(options)
    created.push(m)
    return m
}

afterEach(() => {
    created.splice(0).forEach((m) => { try { m.destroy() } catch {} })
})

function item(id, overrides = {}) {
    return { id, title: id, sub: '', group: overrides.group ?? 'g', hasNotification: false, _searchKey: id.toLowerCase(), ...overrides }
}

function withPins(ids = []) {
    return { sets: { menu: new Set(ids) }, isPinned: vi.fn((id) => ids.includes(id)), togglePin: vi.fn() }
}

describe('menu.sortedItems', () => {
    test('returns items unchanged (same reference) when not sorting alpha and no pins exist', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('b'), item('a')]
        expect(m.sortedItems).toBe(m.items)
    })

    test('pinned items float to the front, preserving original order among the rest', () => {
        const m = menu()
        m.pins = ['tasks']
        m.items = [item('a'), item('b'), item('c', { pin: 'tasks' })]
        expect(m.sortedItems.map((i) => i.id)).toEqual(['c', 'a', 'b'])
    })

    test('sortAlpha sorts non-pinned items by Persian locale title, pins still win first', () => {
        const m = menu()
        m.pins = ['zz']
        m.sortAlpha = true
        m.items = [item('b', { title: 'ب' }), item('a', { title: 'آ' }), item('z', { title: 'ز', pin: 'zz' })]
        expect(m.sortedItems.map((i) => i.id)).toEqual(['z', 'a', 'b'])
    })

    test('the sorted result is cached until sortAlpha or the pins version changes', () => {
        const m = menu()
        m.pins = ['x']
        m.items = [item('a', { pin: 'x' }), item('b')]
        const first = m.sortedItems
        expect(m.sortedItems).toBe(first)

        m._pinsVersion++
        expect(m.sortedItems).not.toBe(first)
    })
})

describe('menu.groupedItems', () => {
    test('groups visible items by their group label, defaulting ungrouped items to "سایر"', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a', { group: 'G1' }), item('b', { group: 'G1' }), item('c', { group: null })]

        const groups = m.groupedItems

        expect(groups.map((g) => g.label)).toEqual(['G1', 'سایر'])
        expect(groups[0].items.map((i) => i.id)).toEqual(['a', 'b'])
        expect(groups[1].items.map((i) => i.id)).toEqual(['c'])
    })

    test('is cached by source-array reference and recomputes only when allVisibleItems changes', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a')]
        const first = m.groupedItems
        expect(m.groupedItems).toBe(first)

        m.items = [item('a')]
        expect(m.groupedItems).not.toBe(first)
    })
})

describe('menu.paginatedData', () => {
    test('chunks sortedItems into pages of perPage size', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b'), item('c')]
        m.perPage = 2
        expect(m.paginatedData.map((p) => p.map((i) => i.id))).toEqual([['a', 'b'], ['c']])
    })

    test('is cached until the source items or perPage changes', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b')]
        m.perPage = 1
        const first = m.paginatedData
        expect(m.paginatedData).toBe(first)

        m.perPage = 2
        expect(m.paginatedData).not.toBe(first)
    })
})

describe('menu._filteredItems / allVisibleItems / activePages', () => {
    test('recent-only mode maps recentIds through the item map, silently skipping unknown ids', () => {
        const m = menu()
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        m.init()
        m.$store = { pinned: withPins([]) }
        m.showRecentOnly = true
        m.recentIds = ['channels', 'missing', 'tasks-controller']

        expect(m.allVisibleItems.map((i) => i.id)).toEqual(['channels', 'tasks-controller'])
        expect(m.activePages).toEqual([m.allVisibleItems])
    })

    test('a non-empty search filters sortedItems by the precomputed _searchKey', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('alpha'), item('beta')]
        m.search = 'AL'
        expect(m.allVisibleItems.map((i) => i.id)).toEqual(['alpha'])
    })

    test('a home-tab query also names the rail next to its own menu item', () => {
        const m = menu()
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        m.init()
        m.$store = { pinned: withPins([]) }

        m.search = 'link'
        expect(m.allVisibleItems.map((i) => i.id)).toContain('links-tab')
        expect(m.tabHints.map((t) => t.label)).toEqual(['لینک‌ها'])
        expect(m.tabHintText).toContain('نوار سمت راست')

        m.search = 'لینکها'
        expect(m.tabHints.map((t) => t.id)).toEqual(['links'])

        m.destroy()
        vi.unstubAllGlobals()
    })

    test('a turned-off home tab is not hinted', () => {
        const m = menu({ off: ['links'] })
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        m.init()

        m.search = 'link'
        expect(m.tabHints).toEqual([])

        m.destroy()
        vi.unstubAllGlobals()
    })

    test('an item with a requires gate is dropped unless the option is exactly true (2026-11-07 — ai-assistant menu entry)', () => {
        const boot = (opts) => {
            const m = menu(opts)
            m.$watch = vi.fn()
            m.initFancybox = vi.fn()
            vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
            m.init()
            return m
        }
        const ids = (m) => m.items.map((i) => i.id)

        expect(ids(boot({ aiAssistant: true }))).toContain('ai-assistant')
        expect(ids(boot({ aiAssistant: false }))).not.toContain('ai-assistant')
        expect(ids(boot({ aiAssistant: 'https://ai.example.com' }))).not.toContain('ai-assistant')
        expect(ids(boot({}))).not.toContain('ai-assistant')
        expect(ids(boot({ aiAssistant: true, off: ['ai-assistant'] }))).not.toContain('ai-assistant')
        expect(ids(boot({ aiAssistant: true }))).toContain('ai-report-controller')

        boot({}).destroy()
        vi.unstubAllGlobals()
    })

    test('no search and not recent-only falls back to the full sortedItems/paginatedData', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b')]
        expect(m.allVisibleItems).toBe(m.sortedItems)
        expect(m.activePages).toBe(m.paginatedData)
    })
})

describe('menu.activeIndex / currentFocusableItems', () => {
    test('activeIndex is forced to 0 while searching or showing recents, otherwise it is the current page', () => {
        const m = menu()
        m.current = 3
        expect(m.activeIndex).toBe(3)
        m.search = 'x'
        expect(m.activeIndex).toBe(0)
        m.search = ''
        m.showRecentOnly = true
        expect(m.activeIndex).toBe(0)
    })

    test('grid mode reads the active page; list/grouped modes use the full visible list', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b'), item('c')]
        m.perPage = 2
        m.viewMode = 'grid'
        expect(m.currentFocusableItems.map((i) => i.id)).toEqual(['a', 'b'])

        m.viewMode = 'list'
        expect(m.currentFocusableItems.map((i) => i.id)).toEqual(['a', 'b', 'c'])
    })
})

describe('menu._pageForItem / listCols / pageHasNotification / notifiedCount', () => {
    test('_pageForItem finds the page containing a given id, defaulting to 0 for null/unknown', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b'), item('c')]
        m.perPage = 2
        expect(m._pageForItem('c')).toBe(1)
        expect(m._pageForItem('a')).toBe(0)
        expect(m._pageForItem(null)).toBe(0)
        expect(m._pageForItem('unknown')).toBe(0)
    })

    test('listCols steps 1/2/3 at the 4 and 12 item thresholds', () => {
        const m = menu()
        expect(m.listCols(3)).toBe(1)
        expect(m.listCols(4)).toBe(1)
        expect(m.listCols(5)).toBe(2)
        expect(m.listCols(12)).toBe(2)
        expect(m.listCols(13)).toBe(3)
    })

    test('pageHasNotification/notifiedCount reflect each item\'s hasNotification flag', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a', { hasNotification: true }), item('b')]
        m.perPage = 2
        expect(m.pageHasNotification(0)).toBe(true)
        expect(m.pageHasNotification(5)).toBe(false)
        expect(m.notifiedCount).toBe(1)
    })
})

describe('menu.recordRecent', () => {
    test('moves a re-clicked id to the front without duplicating it', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.recentIds = ['a', 'b', 'c']
        m.recordRecent(item('b'))
        expect(m.recentIds).toEqual(['b', 'a', 'c'])
    })

    test('caps the list at RECENT_MAX (8) entries', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.recentIds = ['1', '2', '3', '4', '5', '6', '7', '8']
        m.recordRecent(item('9'))
        expect(m.recentIds).toHaveLength(8)
        expect(m.recentIds[0]).toBe('9')
        expect(m.recentIds).not.toContain('8')
    })

    test('ignores an item without an id', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.recentIds = ['a']
        m.recordRecent({})
        expect(m.recentIds).toEqual(['a'])
    })
})

describe('menu.togglePin', () => {
    const stored = () => JSON.parse(localStorage.getItem('qa.pinned'))

    beforeEach(() => localStorage.clear())

    test('writes the pin key into qa.pinned and fires the qa-pinned event', () => {
        const m = menu()
        const seen = vi.fn()
        window.addEventListener('qa-pinned', seen)

        m.togglePin(item('a', { pin: 'tasks' }))

        window.removeEventListener('qa-pinned', seen)
        expect(stored()).toEqual(['tasks'])
        expect(seen).toHaveBeenCalledTimes(1)
    })

    test('removes the key when the item is already pinned', () => {
        const m = menu()
        m.pins = ['tasks', 'post']
        localStorage.setItem('qa.pinned', JSON.stringify(['tasks', 'post']))
        m.togglePin(item('a', { pin: 'tasks' }))
        expect(stored()).toEqual(['post'])
    })

    test('the ninth pin shows the full-list toast and adds nothing', () => {
        const full = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h']
        const m = menu({ shortcutKeys: full })
        localStorage.setItem('qa.pinned', JSON.stringify(full))
        m.$dispatch = vi.fn()
        m.togglePin(item('z', { pin: 'zz' }))
        expect(m.$dispatch).toHaveBeenCalledWith('toast', { message: 'لیست پر است', type: 'warning' })
        expect(stored()).toEqual(full)
    })

    test('stored pins outside the shortcut list do not use a slot', () => {
        const keys = ['a', 'b', 'c', 'd', 'e', 'f', 'g']
        const m = menu({ shortcutKeys: keys })
        localStorage.setItem('qa.pinned', JSON.stringify(['ghost', ...keys]))
        m.$dispatch = vi.fn()
        m.togglePin(item('z', { pin: 'zz' }))
        expect(m.$dispatch).not.toHaveBeenCalled()
        expect(stored()).toEqual(['ghost', ...keys, 'zz'])
    })

    test('an item without a pin key never writes', () => {
        const m = menu()
        m.togglePin(item('a'))
        expect(localStorage.getItem('qa.pinned')).toBeNull()
    })

    test('resets to the first page when newly pinning while not searching/recent-only', () => {
        const m = menu()
        m.current = 2
        m.togglePin(item('a', { pin: 'tasks' }))
        expect(m.current).toBe(0)
    })

    test('does not reset the page when unpinning, or while a search/recent filter is active', () => {
        const m = menu()
        m.pins = ['tasks']
        localStorage.setItem('qa.pinned', JSON.stringify(['tasks']))
        m.current = 2
        m.togglePin(item('a', { pin: 'tasks' }))
        expect(m.current).toBe(2)

        m.search = 'x'
        m.togglePin(item('b', { pin: 'post' }))
        expect(m.current).toBe(2)
    })

    test('prevents the default/bubbling click behavior when an event is given, and is a no-op without an id', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        const evt = { preventDefault: vi.fn(), stopPropagation: vi.fn() }
        m.togglePin(item('a'), evt)
        expect(evt.preventDefault).toHaveBeenCalled()
        expect(evt.stopPropagation).toHaveBeenCalled()
        expect(() => m.togglePin(null)).not.toThrow()
    })
})

function withBootedMenu(options, run) {
    const m = menu(options)
    m.$watch = vi.fn()
    m.initFancybox = vi.fn()
    vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
    m.init()
    try {
        run(m)
    } finally {
        m.destroy()
        vi.unstubAllGlobals()
    }
}

describe('menu AI assistant entry — tenancy gate, accent flag and click action', () => {
    test('is listed only when the server passes aiAssistant: true', () => {
        withBootedMenu({}, (m) => expect(m.items.map((i) => i.id)).not.toContain('ai-assistant'))
        withBootedMenu({ aiAssistant: false }, (m) => expect(m.items.map((i) => i.id)).not.toContain('ai-assistant'))
        withBootedMenu({ aiAssistant: true }, (m) => expect(m.items.map((i) => i.id)).toContain('ai-assistant'))
    })

    test('a tenant that switches the module off hides it even when the option is on', () => {
        withBootedMenu({ aiAssistant: true, off: ['ai-assistant'] }, (m) => expect(m.items.map((i) => i.id)).not.toContain('ai-assistant'))
    })

    test('both AI entries carry the ai accent flag, and the assistant is an action item', () => {
        withBootedMenu({ aiAssistant: true }, (m) => {
            const assistant = m.items.find((i) => i.id === 'ai-assistant')
            expect(assistant).toMatchObject({ ai: true, href: '-', action: 'ai-assistant' })
            expect(m.items.find((i) => i.id === 'ai-report-controller').ai).toBe(true)
            expect(m.items.filter((i) => i.ai).map((i) => i.id).sort()).toEqual(['ai-assistant', 'ai-report-controller', 'launchpad-controller'])
        })
    })

    test('knowledge shows as a library entry and a media entry, grouped with dms and faq, each findable by either name', () => {
        withBootedMenu({}, (m) => {
            m.$store = { pinned: withPins([]) }
            const byId = (id) => m.items.find((i) => i.id === id)
            expect(byId('library-controller').title).toBe('کتابخانه (گزارشات)')
            expect(byId('library-controller').href).toBe('/knowledge?tab=reports')
            expect(byId('media-controller').href).toBe('/knowledge?tab=media')
            expect(byId('faq-tab').href).toBe('/dashboard?tab=faqs')
            const group = m.groupedItems.find((g) => g.label === 'دانش سازمانی')
            expect(group.items.map((i) => i.id).sort()).toEqual(['dms-controller', 'faq-tab', 'library-controller', 'media-controller'])
            m.search = 'کتابخانه'
            expect(m.allVisibleItems.map((i) => i.id)).toContain('library-controller')
            m.search = 'گزارشات'
            expect(m.allVisibleItems.map((i) => i.id)).toContain('library-controller')
        })
    })

    test('only the media entry disappears when knowledge:media is off; the whole module off hides library and media', () => {
        withBootedMenu({ off: ['knowledge:media'] }, (m) => {
            const ids = m.items.map((i) => i.id)
            expect(ids).toContain('library-controller')
            expect(ids).not.toContain('media-controller')
        })
        withBootedMenu({ off: ['knowledge'] }, (m) => {
            const ids = m.items.map((i) => i.id)
            expect(ids).not.toContain('library-controller')
            expect(ids).not.toContain('media-controller')
        })
        withBootedMenu({ off: ['faq'] }, (m) => expect(m.items.map((i) => i.id)).not.toContain('faq-tab'))
    })

    test('every Home tab is a last-page menu item that hides with its own tenant key', () => {
        const tabs = ['post-tab', 'feed-tab', 'calendar-tab', 'status-tab', 'gallery-tab', 'links-tab', 'faq-tab']
        withBootedMenu({}, (m) => {
            const ids = m.items.map((i) => i.id)
            expect(ids.slice(-tabs.length)).toEqual(tabs)
            expect(m.items.find((i) => i.id === 'post-tab').href).toBe('/dashboard?tab=post')
        })
        withBootedMenu({ off: ['announce', 'gallery'] }, (m) => {
            const ids = m.items.map((i) => i.id)
            expect(ids).not.toContain('post-tab')
            expect(ids).not.toContain('gallery-tab')
            expect(ids).toContain('feed-tab')
        })
    })

    test('the AI report entry follows its own tenant key', () => {
        withBootedMenu({ off: ['ai-report'] }, (m) => expect(m.items.map((i) => i.id)).not.toContain('ai-report-controller'))
    })

    test('the forms entry carries the badge id and follows its own tenant key', () => {
        withBootedMenu({}, (m) => expect(m.items.find((i) => i.id === 'forms-controller')).toMatchObject({ href: '/forms', module: 'form', pin: 'forms' }))
        withBootedMenu({ off: ['forms'] }, (m) => expect(m.items.map((i) => i.id)).not.toContain('forms-controller'))
    })

    test('clicking the assistant dispatches ai-assistant and closes the menu', () => {
        withBootedMenu({ aiAssistant: true }, (m) => {
            m._saveState = vi.fn()
            m.closeMenu = vi.fn()
            m.$dispatch = vi.fn()
            const evt = { preventDefault: vi.fn() }
            m.handleItemClick(m.items.find((i) => i.id === 'ai-assistant'), evt)
            expect(evt.preventDefault).toHaveBeenCalled()
            expect(m.$dispatch).toHaveBeenCalledWith('ai-assistant')
            expect(m.closeMenu).toHaveBeenCalled()
        })
    })
})

describe('menu agent marker — follows the agentModules option and never touches the AI state', () => {
    const item = (m, id) => m.items.find((i) => i.id === id)

    test('flags exactly the listed agent modules, including every item of a module that has several', () => {
        withBootedMenu({ agentModules: ['ths', 'contact', 'reservation'] }, (m) => {
            expect(item(m, 'ths-controller').agent).toBe(true)
            expect(item(m, 'contacts-controller').agent).toBe(true)
            expect(item(m, 'reservation-seat').agent).toBe(true)
            expect(item(m, 'reservation-car').agent).toBe(true)
            expect(item(m, 'dms-controller').agent).toBe(false)
            expect(item(m, 'channels').agent).toBe(false)
        })
    })

    test('no option, or an empty one, flags nothing', () => {
        withBootedMenu({}, (m) => expect(m.items.some((i) => i.agent)).toBe(false))
        withBootedMenu({ agentModules: [] }, (m) => expect(m.items.some((i) => i.agent)).toBe(false))
    })

    test('the footer legend getters follow the markers that are actually on the menu', () => {
        withBootedMenu({}, (m) => {
            expect(m.hasAiItems).toBe(true)
            expect(m.hasAgentItems).toBe(false)
        })
        withBootedMenu({ agentModules: ['ths'] }, (m) => expect(m.hasAgentItems).toBe(true))
        withBootedMenu({}, (m) => {
            m.items = [{ ai: false, agent: false }]
            expect(m.hasAiItems).toBe(false)
            expect(m.hasAgentItems).toBe(false)
            m.items = [{ ai: true, agent: false }, { ai: false, agent: true }]
            expect(m.hasAiItems).toBe(true)
            expect(m.hasAgentItems).toBe(true)
        })
    })

    test('the agent marker is independent of the AI state: both, one or none', () => {
        withBootedMenu({ aiViews: { ths: true }, agentModules: ['ths', 'channel'] }, (m) => {
            expect(item(m, 'ths-controller')).toMatchObject({ ai: true, agent: true })
            expect(!!item(m, 'channels').ai).toBe(false)
            expect(item(m, 'channels').agent).toBe(true)
            expect(!!item(m, 'dms-controller').ai).toBe(false)
            expect(item(m, 'dms-controller').agent).toBe(false)
        })
        withBootedMenu({ aiViews: { ths: true } }, (m) => expect(item(m, 'ths-controller')).toMatchObject({ ai: true, agent: false }))
    })
})

describe('menu ticketing AI pulse — follows the ths:ai tenant key and the per-view availability', () => {
    const ths = (m) => m.items.find((i) => i.id === 'ths-controller')

    test('pulses when the view is available and ths:ai is not switched off', () => {
        withBootedMenu({ aiViews: { ths: true } }, (m) => {
            expect(ths(m).ai).toBe(true)
            expect(ths(m).aiIcon).toBe(true)
            expect(m.items.find((i) => i.id === 'ai-report-controller').aiIcon).toBe(true)
        })
    })

    test('does not pulse when ths:ai is switched off', () => {
        withBootedMenu({ aiViews: { ths: true }, off: ['ths:ai'] }, (m) => expect(ths(m).ai).toBe(false))
    })

    test('does not pulse when the view is unavailable, absent or another view is on', () => {
        withBootedMenu({}, (m) => expect(ths(m).ai).toBe(false))
        withBootedMenu({ aiViews: { ths: false } }, (m) => expect(ths(m).ai).toBe(false))
        withBootedMenu({ aiViews: { contact: true } }, (m) => expect(ths(m).ai).toBe(false))
    })

    test('items with a static ai flag are untouched by the per-view availability', () => {
        withBootedMenu({ aiAssistant: true }, (m) => {
            expect(m.items.find((i) => i.id === 'ai-report-controller').ai).toBe(true)
            expect(m.items.find((i) => i.id === 'ai-assistant').ai).toBe(true)
            expect(m.items.find((i) => i.id === 'dms-controller').ai).toBeUndefined()
        })
    })
})

describe('menu correspondence entry', () => {
    test('uses the correspondence route, services group and separate AI tenant key', () => {
        withBootedMenu({ aiViews: { correspondence: true } }, (m) => {
            const entry = m.items.find((i) => i.id === 'correspondence-controller')
            expect(entry).toMatchObject({ module: 'correspondence', href: '/correspondence', icon: 'mail', group: 'خدمات', aiView: 'correspondence:ai', ai: true })
        })

        withBootedMenu({ aiViews: { correspondence: true }, off: ['correspondence:ai'] }, (m) => {
            const entry = m.items.find((i) => i.id === 'correspondence-controller')
            expect(entry).toBeDefined()
            expect(entry.ai).toBe(false)
        })

        withBootedMenu({ off: ['correspondence'] }, (m) => {
            expect(m.items.map((i) => i.id)).not.toContain('correspondence-controller')
        })
    })
})

describe('menu launchpad entry', () => {
    test('uses the launchpad route, services group and its own tenant key', () => {
        withBootedMenu({}, (m) => {
            const entry = m.items.find((i) => i.id === 'launchpad-controller')
            expect(entry).toMatchObject({ module: 'launchpad', href: '/launchpad', icon: 'rocket_launch', title: 'پیشخوان برنامه‌ها', group: 'خدمات', ai: true })
        })

        withBootedMenu({ off: ['launchpad'] }, (m) => {
            expect(m.items.map((i) => i.id)).not.toContain('launchpad-controller')
        })
    })
})

describe('menu secondary tiles and the old pin migration', () => {
    beforeEach(() => localStorage.clear())

    test('secondary tiles carry no pin key while the main tiles keep the shared one', () => {
        withBootedMenu({ reservationDefault: 'seat' }, (m) => {
            const pinOf = (id) => m.items.find((i) => i.id === id)?.pin
            const secondary = ['onboarding-controller', 'documents-controller', 'credentials-controller', 'reservation-spot', 'reservation-car', 'reservation-appointment', 'media-controller']
            secondary.forEach((id) => expect(pinOf(id) ?? null).toBeNull())
            expect(pinOf('profile-controller')).toBe('profile')
            expect(pinOf('reservation-seat')).toBe('reservation')
            expect(pinOf('library-controller')).toBe('knowledge')
        })
    })

    test('only the row matching the default owns the pin, and none does when the default is not an enabled row', () => {
        const owner = (options) => {
            let id = null
            const merged = { reservationDefault: 'seat', ...options }
            withBootedMenu(merged, (m) => {
                const rows = m.items.filter((i) => i.module === 'reservation')
                expect(rows.filter((i) => i.pin === 'reservation').length).toBeLessThanOrEqual(1)
                id = rows.find((i) => i.pin === 'reservation')?.id ?? null
            })
            return id
        }

        expect(owner({})).toBe('reservation-seat')
        expect(owner({ disabledReservationTypes: ['seat'] })).toBeNull()
        expect(owner({ disabledReservationTypes: ['spot'] })).toBe('reservation-seat')
        expect(owner({ reservationDefault: 'bogus' })).toBeNull()
        expect(owner({ disabledReservationTypes: ['seat', 'spot', 'car', 'meeting'] })).toBeNull()
        expect(owner({ off: ['reservation'] })).toBeNull()
        expect(owner({ reservationDefault: null })).toBeNull()
        expect(owner({ reservationDefault: '' })).toBeNull()
    })

    test('a failed write keeps the old pinned-menu-items key for the next boot', () => {
        localStorage.setItem('pinned-menu-items', JSON.stringify(['tasks-controller']))
        const save = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('quota') })
        withBootedMenu({}, () => {})
        save.mockRestore()
        expect(localStorage.getItem('pinned-menu-items')).not.toBeNull()
    })

    test('migrating the old pinned ids moves the main ones and keeps only the unmigrated legacy ids', () => {
        localStorage.setItem('pinned-menu-items', JSON.stringify(['onboarding-controller', 'profile-controller', 'media-controller', 'tasks-controller']))
        withBootedMenu({ shortcutKeys: ['profile', 'tasks'] }, (m) => {
            expect(JSON.parse(localStorage.getItem('qa.pinned'))).toEqual(['profile', 'tasks'])
            expect(JSON.parse(localStorage.getItem('pinned-menu-items'))).toEqual(['onboarding-controller', 'media-controller'])
            expect(m.pins).toEqual(['profile', 'tasks'])
        })
    })

    test('legacy ids whose key is not in shortcutKeys are skipped and stay in the old key', () => {
        localStorage.setItem('pinned-menu-items', JSON.stringify(['profile-controller', 'tasks-controller']))
        withBootedMenu({ shortcutKeys: ['tasks'] }, (m) => {
            expect(m.pins).toEqual(['tasks'])
            expect(JSON.parse(localStorage.getItem('qa.pinned'))).toEqual(['tasks'])
            expect(JSON.parse(localStorage.getItem('pinned-menu-items'))).toEqual(['profile-controller'])
        })
    })

    test('without shortcutKeys nothing is imported and the whole legacy list is kept', () => {
        localStorage.setItem('pinned-menu-items', JSON.stringify(['profile-controller', 'tasks-controller']))
        withBootedMenu({}, (m) => {
            expect(m.pins).toEqual([])
            expect(JSON.parse(localStorage.getItem('pinned-menu-items'))).toEqual(['profile-controller', 'tasks-controller'])
        })
    })

    test('the old key is deleted once every legacy id migrated', () => {
        localStorage.setItem('pinned-menu-items', JSON.stringify(['profile-controller', 'tasks-controller']))
        withBootedMenu({ shortcutKeys: ['profile', 'tasks'] }, (m) => {
            expect(localStorage.getItem('pinned-menu-items')).toBeNull()
            expect(m.pins).toEqual(['profile', 'tasks'])
        })
    })

    test('legacy ids beyond the pin limit stay in the old key and saved pins are never truncated', () => {
        const stored = ['p1', 'p2', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8', 'p9', 'p10']
        localStorage.setItem('qa.pinned', JSON.stringify(stored))
        localStorage.setItem('pinned-menu-items', JSON.stringify(['tasks-controller']))
        withBootedMenu({ shortcutKeys: [...stored, 'tasks'] }, (m) => {
            expect(m.pins).toEqual(stored)
            expect(JSON.parse(localStorage.getItem('qa.pinned'))).toEqual(stored)
            expect(JSON.parse(localStorage.getItem('pinned-menu-items'))).toEqual(['tasks-controller'])
        })
    })

    test('saved pins that no shortcut shows do not block a legacy import', () => {
        const ghosts = ['g1', 'g2', 'g3', 'g4', 'g5', 'g6', 'g7', 'g8']
        localStorage.setItem('qa.pinned', JSON.stringify(ghosts))
        localStorage.setItem('pinned-menu-items', JSON.stringify(['tasks-controller']))
        withBootedMenu({ shortcutKeys: ['tasks'] }, (m) => {
            expect(m.pins).toEqual([...ghosts, 'tasks'])
            expect(localStorage.getItem('pinned-menu-items')).toBeNull()
        })
    })

    test('the reservationDefault type owns the reservation pin row and no row is pinned otherwise', () => {
        const owner = (options) => {
            let id = null
            withBootedMenu(options, (m) => { id = m.items.find((i) => i.pin === 'reservation')?.id ?? null })
            return id
        }
        expect(owner({ reservationDefault: 'car' })).toBe('reservation-car')
        expect(owner({ reservationDefault: 'meeting' })).toBe('reservation-appointment')
        expect(owner({ reservationDefault: 'car', disabledReservationTypes: ['car'] })).toBeNull()
        expect(owner({ reservationDefault: 'bogus' })).toBeNull()
    })

    test('the desktop sheet skips the home tile and phones keep it', () => {
        const ids = () => { let list = []; withBootedMenu({}, (m) => { list = m.items.map((i) => i.id) }); return list }
        window.innerWidth = 1400
        expect(ids()).not.toContain('dashboard-controller')
        window.innerWidth = 500
        expect(ids()).toContain('dashboard-controller')
        window.innerWidth = 1024
    })

    test('the home tile follows the width: restored after a wide-to-narrow resize, dropped again when wide', () => {
        const listeners = {}
        const m = menu()
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', (query) => ({ matches: true, addEventListener: (_, fn) => { listeners[query] = fn }, removeEventListener: vi.fn() }))
        window.innerWidth = 1400
        m.init()
        const has = () => m.items.some((i) => i.id === 'dashboard-controller')
        expect(has()).toBe(false)

        listeners['(min-width: 1024px)']({ matches: false })
        expect(has()).toBe(true)
        expect(m.allVisibleItems.map((i) => i.id)).toContain('dashboard-controller')

        listeners['(min-width: 1024px)']({ matches: true })
        expect(has()).toBe(false)
        expect(m.allVisibleItems.map((i) => i.id)).not.toContain('dashboard-controller')

        m.destroy()
        vi.unstubAllGlobals()
        window.innerWidth = 1024
    })
})

describe('menu.handleItemClick', () => {
    test('a disabled item prevents default and records nothing', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.closeMenu = vi.fn()
        const evt = { preventDefault: vi.fn() }
        m.handleItemClick(item('a', { disabled: true }), evt)
        expect(evt.preventDefault).toHaveBeenCalled()
        expect(m.closeMenu).not.toHaveBeenCalled()
    })

    test('an action item (href "-") prevents navigation and dispatches its action', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.closeMenu = vi.fn()
        m.$dispatch = vi.fn()
        const evt = { preventDefault: vi.fn() }
        m.handleItemClick(item('a', { href: '-', action: 'stopwatch' }), evt)
        expect(evt.preventDefault).toHaveBeenCalled()
        expect(m.$dispatch).toHaveBeenCalledWith('stopwatch')
    })

    test('a ctrl/meta click records the item but leaves the menu open', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.closeMenu = vi.fn()
        m.handleItemClick(item('a'), { preventDefault() {}, ctrlKey: true })
        expect(m.closeMenu).not.toHaveBeenCalled()
    })

    test('a ctrl click records the item only after the click finished, so the link is never re-rendered mid-click', () => {
        vi.useFakeTimers()
        const m = menu()
        m._saveState = vi.fn()
        m.handleItemClick(item('a'), { preventDefault() {}, ctrlKey: true })
        expect(m.recentIds).toEqual([])
        vi.runAllTimers()
        expect(m.recentIds).toEqual(['a'])
        vi.useRealTimers()
    })

    test('a held ctrl+enter (key repeat) opens one tab, not a stream of them', () => {
        const m = menu()
        m._saveState = vi.fn()
        const open = vi.fn()
        vi.stubGlobal('open', open)
        m.activate(item('a', { href: '/a' }), { ctrlKey: true })
        m.activate(item('a', { href: '/a' }), { ctrlKey: true, repeat: true })
        expect(open).toHaveBeenCalledTimes(1)
        vi.unstubAllGlobals()
    })

    test('a shift click records the item but leaves the menu open', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.closeMenu = vi.fn()
        m.handleItemClick(item('a'), { preventDefault() {}, shiftKey: true })
        expect(m.closeMenu).not.toHaveBeenCalled()
    })

    test('a plain click records the item and closes the menu', () => {
        const m = menu()
        m._saveState = vi.fn()
        m.closeMenu = vi.fn()
        m.handleItemClick(item('a'), { preventDefault() {}, ctrlKey: false, metaKey: false })
        expect(m.closeMenu).toHaveBeenCalledTimes(1)
    })
})

describe('menu.moveFocus', () => {
    beforeEach(() => {
        vi.stubGlobal('setTimeout', setTimeout)
    })

    test('with no current focus, a forward delta focuses the first item and a backward delta focuses the last', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b'), item('c')]
        m.viewMode = 'list'
        m.moveFocus(1)
        expect(m.focusIndex).toBe('a')

        m.focusIndex = null
        m.moveFocus(-1)
        expect(m.focusIndex).toBe('c')
    })

    test('moves focus within the current page bounds', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b'), item('c')]
        m.viewMode = 'list'
        m.focusIndex = 'a'
        m.moveFocus(1)
        expect(m.focusIndex).toBe('b')
    })

    test('is a no-op when there are no focusable items', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = []
        m.viewMode = 'list'
        m.focusIndex = 'ghost'
        m.moveFocus(1)
        expect(m.focusIndex).toBe('ghost')
    })

    test('clamps at the last item in grid mode when no further page exists', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b')]
        m.perPage = 2
        m.viewMode = 'grid'
        m.focusIndex = 'b'
        m.next = vi.fn()
        m.moveFocus(1)
        expect(m.next).not.toHaveBeenCalled()
        expect(m.focusIndex).toBe('b')
    })

    test('crosses to the next page in grid mode when the current page is exhausted', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b'), item('c')]
        m.perPage = 2
        m.viewMode = 'grid'
        m.current = 0
        m.focusIndex = 'b'
        m.$nextTick = (cb) => cb()

        m.moveFocus(1)

        expect(m.current).toBe(1)
        expect(m.focusIndex).toBe('c')
    })
})

describe('menu.openFocused / openTopResult', () => {
    test('openFocused clicks the item matching focusIndex', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b')]
        m.viewMode = 'list'
        m.focusIndex = 'b'
        m.handleItemClick = vi.fn()

        m.openFocused()

        expect(m.handleItemClick).toHaveBeenCalledWith(m.items[1], expect.any(Object))
    })

    test('below 1024px openTopResult prefers the first matching rail tab shown above the modules', () => {
        const m = menu()
        m.railTabs = [{ key: 'home', label: 'خانه' }]
        m.search = 'خانه'
        m.openRailTab = vi.fn()
        window.innerWidth = 500
        m.openTopResult()
        window.innerWidth = 1024
        expect(m.openRailTab).toHaveBeenCalledWith('home')
    })

    test('openTopResult clicks the first focusable item regardless of focusIndex', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b')]
        m.viewMode = 'list'
        m.handleItemClick = vi.fn()

        m.openTopResult()

        expect(m.handleItemClick).toHaveBeenCalledWith(m.items[0], expect.any(Object))
    })
})

describe('menu.handleSwipe', () => {
    test('below the 50px threshold nothing happens', () => {
        const m = menu()
        m.next = vi.fn()
        m.prev = vi.fn()
        m.touchStartX = 100
        m.touchEndX = 60
        m.handleSwipe()
        expect(m.next).not.toHaveBeenCalled()
        expect(m.prev).not.toHaveBeenCalled()
    })

    test('a rightward swipe (end > start) pulls in the next page, which sits on the left (RTL)', () => {
        const m = menu()
        m.next = vi.fn()
        m.prev = vi.fn()
        m.touchStartX = 100
        m.touchEndX = 200
        m.handleSwipe()
        expect(m.next).toHaveBeenCalled()
    })

    test('a mostly-vertical swipe, or one while searching or in list view, never flips a page', () => {
        const m = menu()
        m.next = vi.fn()
        m.prev = vi.fn()
        m.touchStartX = 100
        m.touchEndX = 170
        m.touchStartY = 0
        m.touchEndY = 200
        m.handleSwipe()
        m.touchEndY = 0
        m.search = 'abc'
        m.handleSwipe()
        m.search = ''
        m.viewMode = 'list'
        m.handleSwipe()
        expect(m.next).not.toHaveBeenCalled()
        expect(m.prev).not.toHaveBeenCalled()
    })

    test('a leftward swipe (end < start) goes back to the previous page', () => {
        const m = menu()
        m.next = vi.fn()
        m.prev = vi.fn()
        m.touchStartX = 200
        m.touchEndX = 100
        m.handleSwipe()
        expect(m.prev).toHaveBeenCalled()
    })
})

describe('menu.handleWheel', () => {
    const wheel = (deltaX, deltaY = 0) => ({ deltaX, deltaY, preventDefault: vi.fn() })

    test('a horizontal gesture flips one page and a second one inside the cooldown is ignored', () => {
        const m = menu()
        m.next = vi.fn()
        m.prev = vi.fn()
        m.handleWheel(wheel(-60))
        m.handleWheel(wheel(-60))
        expect(m.next).toHaveBeenCalledTimes(1)
        m.wheelAt = 0
        m.handleWheel(wheel(60))
        expect(m.prev).toHaveBeenCalledTimes(1)
    })

    test('vertical or tiny movement is left alone and never prevented', () => {
        const m = menu()
        m.next = vi.fn()
        m.prev = vi.fn()
        const vertical = wheel(30, 90)
        const tiny = wheel(5)
        m.handleWheel(vertical)
        m.handleWheel(tiny)
        expect(m.next).not.toHaveBeenCalled()
        expect(m.prev).not.toHaveBeenCalled()
        expect(vertical.preventDefault).not.toHaveBeenCalled()
        expect(tiny.preventDefault).not.toHaveBeenCalled()
    })
})

describe('menu closes when a page navigation starts', () => {
    test('an open menu closes on livewire:navigating and stops listening after destroy', () => {
        const m = menu()
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        m.init()
        m.closeMenu = vi.fn()

        m.menuOpen = true
        document.dispatchEvent(new Event('livewire:navigating'))
        expect(m.closeMenu).toHaveBeenCalledTimes(1)

        m.menuOpen = false
        document.dispatchEvent(new Event('livewire:navigating'))
        expect(m.closeMenu).toHaveBeenCalledTimes(1)

        m.destroy()
        m.menuOpen = true
        document.dispatchEvent(new Event('livewire:navigating'))
        expect(m.closeMenu).toHaveBeenCalledTimes(1)
    })
})

describe('menu.handleGlobalKeydown', () => {
    test('on a wide screen Enter is left to the focused Retry button while the menu body failed to load', () => {
        const m = menu()
        m.menuOpen = true
        m.openTopResult = vi.fn()
        m.openFocused = vi.fn()
        m.$refs = {}
        m.$store = { chrome: { menu: { html: '', failed: true } } }
        window.innerWidth = 1280
        const prevent = vi.fn()

        m.handleGlobalKeydown({ key: 'Enter', preventDefault: prevent })

        expect(prevent).not.toHaveBeenCalled()
        expect(m.openFocused).not.toHaveBeenCalled()
        expect(m.openTopResult).not.toHaveBeenCalled()
    })

    test('below 1024px it leaves native Enter and arrows alone and only submits from the sheet search', () => {
        const m = menu()
        m.menuOpen = true
        m.openTopResult = vi.fn()
        m.openFocused = vi.fn()
        m.$refs = {}
        window.innerWidth = 500
        const search = document.createElement('input')
        search.id = 'sheet_search'
        document.body.appendChild(search)
        const button = vi.fn()
        m.handleGlobalKeydown({ key: 'Enter', preventDefault: button })
        expect(button).not.toHaveBeenCalled()
        expect(m.openFocused).not.toHaveBeenCalled()
        search.focus()
        const submit = vi.fn()
        m.handleGlobalKeydown({ key: 'Enter', preventDefault: submit })
        expect(submit).toHaveBeenCalled()
        expect(m.openTopResult).toHaveBeenCalled()
        search.remove()
        window.innerWidth = 1024
    })

    test('is a no-op while the menu is closed', () => {
        const m = menu()
        m.closeMenu = vi.fn()
        m.handleGlobalKeydown({ key: 'Escape' })
        expect(m.closeMenu).not.toHaveBeenCalled()
    })

    test('Escape closes the menu', () => {
        const m = menu()
        m.menuOpen = true
        m.$refs = {}
        m.closeMenu = vi.fn()
        const event = { key: 'Escape', preventDefault: vi.fn() }
        m.handleGlobalKeydown(event)
        expect(m.closeMenu).toHaveBeenCalledTimes(1)
        expect(event.preventDefault).toHaveBeenCalledOnce()
    })

    test('"/" focuses the search input when not already focused there', () => {
        const m = menu()
        m.menuOpen = true
        const input = { focus: vi.fn() }
        Object.defineProperty(m, 'searchEl', { get: () => input })
        m.handleGlobalKeydown({ key: '/', preventDefault: vi.fn() })
        expect(input.focus).toHaveBeenCalled()
    })

    test('Enter inside the search box opens the top result', () => {
        const m = menu()
        m.menuOpen = true
        m.openTopResult = vi.fn()
        m.openFocused = vi.fn()
        Object.defineProperty(m, 'searchEl', { get: () => document.activeElement })

        m.handleGlobalKeydown({ key: 'Enter', preventDefault: vi.fn() })

        expect(m.openTopResult).toHaveBeenCalledTimes(1)
        expect(m.openFocused).not.toHaveBeenCalled()
    })

    test('Enter outside the search box opens the focused item', () => {
        const m = menu()
        m.menuOpen = true
        m.openTopResult = vi.fn()
        m.openFocused = vi.fn()
        Object.defineProperty(m, 'searchEl', { get: () => document.createElement('input') })

        m.handleGlobalKeydown({ key: 'Enter', preventDefault: vi.fn() })

        expect(m.openFocused).toHaveBeenCalledTimes(1)
        expect(m.openTopResult).not.toHaveBeenCalled()
    })

    test('Enter and Space on a focused button are left to the button', () => {
        const m = menu()
        m.menuOpen = true
        m.openFocused = vi.fn()
        Object.defineProperty(m, 'searchEl', { get: () => document.createElement('input') })
        const button = document.createElement('button')
        const preventDefault = vi.fn()

        m.handleGlobalKeydown({ key: 'Enter', target: button, preventDefault })
        m.handleGlobalKeydown({ key: ' ', target: button, preventDefault })

        expect(preventDefault).not.toHaveBeenCalled()
        expect(m.openFocused).not.toHaveBeenCalled()
        expect(m.search).toBe('')
    })

    test('music left playing fetches the menu body on load so the player comes back', () => {
        localStorage.setItem('audio_player_visible', '1')
        const m = menu()
        m._loadState = (key, fallback) => (key === 'audio-player-state' ? { playing: true } : fallback)
        m.warmMenu = vi.fn()
        m.$watch = vi.fn()

        m.init()
        m.destroy()
        localStorage.removeItem('audio_player_visible')

        expect(m.warmMenu).toHaveBeenCalledOnce()
    })

    test('typing a single printable key outside the search box starts a new search and focuses it', () => {
        const m = menu()
        m.menuOpen = true
        m.search = ''
        Object.defineProperty(m, 'searchEl', { get: () => null })
        m.$nextTick = (cb) => cb()

        m.handleGlobalKeydown({ key: 'p', preventDefault: vi.fn(), ctrlKey: false, metaKey: false, altKey: false })

        expect(m.search).toBe('p')
    })

    test('ArrowLeft/ArrowRight call moveFocus with RTL-reversed directions, and stop the keystroke from also reaching other global window listeners (fixed 2026-10-05 — was leaking through to the bottom navbar\'s tab-switcher underneath)', () => {
        const m = menu()
        m.menuOpen = true
        m.search = ''
        Object.defineProperty(m, 'searchEl', { get: () => null })
        m.moveFocus = vi.fn()

        const left = { key: 'ArrowLeft', stopImmediatePropagation: vi.fn() }
        m.handleGlobalKeydown(left)
        expect(m.moveFocus).toHaveBeenCalledWith(1)
        expect(left.stopImmediatePropagation).toHaveBeenCalled()

        const right = { key: 'ArrowRight', stopImmediatePropagation: vi.fn() }
        m.handleGlobalKeydown(right)
        expect(m.moveFocus).toHaveBeenCalledWith(-1)
        expect(right.stopImmediatePropagation).toHaveBeenCalled()
    })

    test('below 1024px an arrow key is stopped from reaching the tab switcher but never moves focus', () => {
        const m = menu()
        m.menuOpen = true
        Object.defineProperty(m, 'searchEl', { get: () => null })
        m.moveFocus = vi.fn()
        window.innerWidth = 500
        const arrow = { key: 'ArrowLeft', stopImmediatePropagation: vi.fn() }
        m.handleGlobalKeydown(arrow)
        expect(arrow.stopImmediatePropagation).toHaveBeenCalled()
        expect(m.moveFocus).not.toHaveBeenCalled()
    })
})

describe('menu.toggleRecentOnly / toggleMenu / prev / next / updatePerPage', () => {
    test('toggleRecentOnly flips the flag and resets search/page/focus', () => {
        const m = menu()
        m.search = 'x'
        m.current = 3
        m.focusIndex = 'a'
        m.toggleRecentOnly()
        expect(m.showRecentOnly).toBe(true)
        expect(m.search).toBe('')
        expect(m.current).toBe(0)
        expect(m.focusIndex).toBeNull()
    })

    test('prev decrements but never below 0', () => {
        const m = menu()
        m.current = 0
        m.prev()
        expect(m.current).toBe(0)
        m.current = 2
        m.prev()
        expect(m.current).toBe(1)
    })

    test('next advances but never past the last page', () => {
        const m = menu()
        m.$store = { pinned: withPins([]) }
        m.items = [item('a'), item('b'), item('c')]
        m.perPage = 2
        m.current = 1
        m.next()
        expect(m.current).toBe(1)
        m.current = 0
        m.next()
        expect(m.current).toBe(1)
    })

    test('updatePerPage switches perPage on the given breakpoint match and resets to page 0 only on an actual change', () => {
        const m = menu()
        m.perPage = 8
        m.current = 2
        m.updatePerPage({ matches: false })
        expect(m.perPage).toBe(8)
        expect(m.current).toBe(2)

        m.updatePerPage({ matches: true })
        expect(m.perPage).toBe(12)
        expect(m.current).toBe(0)
    })

    test('toggleMenu opening recalculates perPage from the cached media query and restores the last-viewed page', () => {
        const m = menu()
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        m.init()
        m.$store = { chrome: { load: vi.fn(() => Promise.resolve()) } }
        m.$nextTick = vi.fn()
        m.perPage = 8
        m._pageForItem = vi.fn(() => 2)
        m._loadState = vi.fn(() => 'last-id')
        m.toggleMenu()
        expect(m.menuOpen).toBe(true)
        expect(m.perPage).toBe(12)
        expect(m.current).toBe(2)
    })
})

describe('menu.openMenu / warmMenu — the desktop modal body loads before focus', () => {
    function boot(width = 1280) {
        vi.stubGlobal('innerWidth', width)
        const m = menu()
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        m.init()
        m.$store = { chrome: { load: vi.fn(() => Promise.resolve()) } }
        m.$nextTick = vi.fn()
        return m
    }

    afterEach(() => {
        vi.unstubAllGlobals()
    })

    test('openMenu awaits the menu fragment load and focuses the search box only after it lands', async () => {
        let release
        const gate = new Promise((resolve) => { release = resolve })
        const m = boot()
        m.$store.chrome.load = vi.fn(() => gate)
        const searchInput = { focus: vi.fn() }
        m.$refs = { searchInput }
        m.$nextTick = vi.fn((cb) => cb())

        const opening = m.openMenu()
        expect(m.menuOpen).toBe(true)
        expect(m.$store.chrome.load).toHaveBeenCalledWith('menu')
        expect(searchInput.focus).not.toHaveBeenCalled()

        release()
        await opening
        expect(searchInput.focus).toHaveBeenCalledTimes(1)
    })

    test('a close while the body is still loading cancels the focus step', async () => {
        let release
        const gate = new Promise((resolve) => { release = resolve })
        const m = boot()
        m.$store.chrome.load = vi.fn(() => gate)
        const searchInput = { focus: vi.fn() }
        m.$refs = { searchInput }
        m.$nextTick = vi.fn((cb) => cb())

        const opening = m.openMenu()
        m.closeMenu()
        release()
        await opening
        expect(searchInput.focus).not.toHaveBeenCalled()
    })

    test('below the lg breakpoint openMenu skips the fragment load entirely (the phone sheet has its own body)', async () => {
        const m = boot(800)
        await m.openMenu()
        expect(m.menuOpen).toBe(true)
        expect(m.$store.chrome.load).not.toHaveBeenCalled()
    })

    test('warmMenu preloads the body on wide screens only', () => {
        const m = boot()
        m.warmMenu()
        expect(m.$store.chrome.load).toHaveBeenCalledWith('menu')

        vi.stubGlobal('innerWidth', 800)
        m.$store.chrome.load.mockClear()
        m.warmMenu()
        expect(m.$store.chrome.load).not.toHaveBeenCalled()
    })

    test('toggleMenu routes an open through openMenu and closes on the second call', async () => {
        const m = boot()
        await m.toggleMenu()
        expect(m.menuOpen).toBe(true)
        m.toggleMenu()
        expect(m.menuOpen).toBe(false)
        expect(m.search).toBe('')
    })

    test('updatePerPage loads the deferred body when the menu is open on a wide window (tablet rotation), and never on a closed menu', () => {
        const m = boot()
        m.updatePerPage({ matches: true })
        expect(m.$store.chrome.load).not.toHaveBeenCalled()

        m.menuOpen = true
        m.updatePerPage({ matches: true })
        expect(m.$store.chrome.load).toHaveBeenCalledWith('menu')

        const closed = boot(800)
        closed.menuOpen = true
        closed.updatePerPage({ matches: false })
        expect(closed.$store.chrome.load).not.toHaveBeenCalled()
    })
})

describe('menu.isPinned', () => {
    test('checks the item pin key against the pins list, and is false for one without a key', () => {
        const m = menu()
        m.pins = ['tasks']
        expect(m.isPinned(item('a', { pin: 'tasks' }))).toBe(true)
        expect(m.isPinned(item('b', { pin: 'post' }))).toBe(false)
        expect(m.isPinned(item('c'))).toBe(false)
        expect(m.isPinned(null)).toBe(false)
        expect(m.isPinned({})).toBe(false)
    })
})

describe('menu.toggleDeclutter', () => {
    test('flips the focus store declutter flag through setDeclutter, the only writer', () => {
        const m = menu()
        const focus = { declutter: false, setDeclutter: vi.fn() }
        m.$store = { focus }
        m.toggleDeclutter()
        expect(focus.setDeclutter).toHaveBeenLastCalledWith(true)
        focus.declutter = true
        m.toggleDeclutter()
        expect(focus.setDeclutter).toHaveBeenLastCalledWith(false)
    })
})

describe('menu declutter event sync', () => {
    function booted() {
        const m = menu()
        m.$watch = vi.fn()
        m.initFancybox = vi.fn()
        vi.stubGlobal('matchMedia', () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }))
        m.init()
        return m
    }

    test('a declutter-toggle event from another page flips the state until destroyed', () => {
        const m = booted()
        m.toggleDeclutter = vi.fn()
        window.dispatchEvent(new CustomEvent('declutter-toggle'))
        expect(m.toggleDeclutter).toHaveBeenCalledTimes(1)
        m.destroy()
        window.dispatchEvent(new CustomEvent('declutter-toggle'))
        expect(m.toggleDeclutter).toHaveBeenCalledTimes(1)
        vi.unstubAllGlobals()
    })
})

describe('menu rail tabs for the mobile sheet', () => {
    afterEach(() => {
        document.body.innerHTML = ''
    })

    function railAside(tabs, active = 'home') {
        const el = document.createElement('aside')
        el.dataset.railTabs = JSON.stringify(tabs)
        el.dataset.railActive = active
        document.body.appendChild(el)
    }

    test('loadRailTabs reads the tab list and the active tab from the rail data attributes', () => {
        railAside([{ key: 'home', label: 'خانه', icon: 'home', badge: false }], 'feed')
        const m = menu()
        m.loadRailTabs()
        expect(m.railTabs).toHaveLength(1)
        expect(m.railActive).toBe('feed')
    })

    test('loadRailTabs falls back to an empty list when the rail is absent or its data is invalid', () => {
        const m = menu()
        m.loadRailTabs()
        expect(m.railTabs).toEqual([])
        const el = document.createElement('aside')
        el.dataset.railTabs = '{bad'
        document.body.appendChild(el)
        m.loadRailTabs()
        expect(m.railTabs).toEqual([])
    })

    test('railMatches filters tabs by the shared search text', () => {
        const m = menu()
        m.search = ''
        expect(m.railMatches({ label: 'تقویم' })).toBe(true)
        m.search = 'تق'
        expect(m.railMatches({ label: 'تقویم' })).toBe(true)
        expect(m.railMatches({ label: 'گالری' })).toBe(false)
    })

    test('openRailTab closes the menu and fires the switch-tab window event with the key', () => {
        const m = menu()
        m.menuOpen = true
        const seen = vi.fn()
        window.addEventListener('switch-tab', seen)
        m.openRailTab('calendar')
        window.removeEventListener('switch-tab', seen)
        expect(m.menuOpen).toBe(false)
        expect(seen.mock.calls[0][0].detail).toEqual({ tab: 'calendar' })
    })
})

describe('menu.openInPlace — modules open in the same page from the sheet', () => {
    const base = { id: 'm', title: 'M', href: '/m', _searchKey: 'm' }

    function setup() {
        const m = menu()
        m.handleItemClick = vi.fn()
        return m
    }

    test('navigates with Livewire for a same-origin href and cancels the anchor default', () => {
        const m = setup()
        window.Livewire = { navigate: vi.fn() }
        const event = { defaultPrevented: false, preventDefault: vi.fn() }
        m.openInPlace(base, event)
        expect(event.preventDefault).toHaveBeenCalled()
        expect(window.Livewire.navigate).toHaveBeenCalledWith('/m')
        delete window.Livewire
    })

    test('ctrl/meta + keyboard activation opens a new tab and keeps the menu', () => {
        const m = setup()
        const open = vi.spyOn(window, 'open').mockImplementation(() => null)
        m.activate(base, { ctrlKey: true })
        expect(open).toHaveBeenCalledWith(base.href, '_blank', 'noopener')
        m.activate(base, { metaKey: true })
        expect(open).toHaveBeenCalledTimes(2)
        open.mockRestore()
    })

    test('leaves a ctrl/meta click or an already-prevented click to the browser', () => {
        const m = setup()
        window.Livewire = { navigate: vi.fn() }
        m.openInPlace(base, { ctrlKey: true, defaultPrevented: false, preventDefault: vi.fn() })
        m.openInPlace(base, { defaultPrevented: true, preventDefault: vi.fn() })
        expect(window.Livewire.navigate).not.toHaveBeenCalled()
        delete window.Livewire
    })
})

describe('menu.openInPlace external links', () => {
    test('another-origin http(s) links open in a new tab without navigating this page', () => {
        const m = menu()
        m.handleItemClick = vi.fn()
        window.Livewire = { navigate: vi.fn() }
        window.open = vi.fn()
        const event = { defaultPrevented: false, preventDefault: vi.fn() }
        m.openInPlace({ id: 'x', href: 'https://example.org/page' }, event)
        expect(window.open).toHaveBeenCalledWith('https://example.org/page', '_blank', 'noopener')
        expect(window.Livewire.navigate).not.toHaveBeenCalled()
        expect(event.preventDefault).toHaveBeenCalled()
        delete window.Livewire
    })
})

describe('menu.openInPlace routing and keyboard activation', () => {
    const run = (href, path = '/tasks', search = '') => {
        const m = menu()
        m.handleItemClick = vi.fn()
        window.Livewire = { navigate: vi.fn() }
        const seen = vi.fn()
        window.addEventListener('switch-tab', seen)
        window.history.pushState({}, '', path + search)
        m.openInPlace({ href }, { defaultPrevented: false, preventDefault: vi.fn() })
        window.removeEventListener('switch-tab', seen)
        const navigate = window.Livewire.navigate
        delete window.Livewire
        return { navigate, seen }
    }

    test('a same-path ?tab= link switches the tab instead of navigating', () => {
        const { navigate, seen } = run('/dashboard?tab=feed', '/dashboard')
        expect(navigate).not.toHaveBeenCalled()
        expect(seen.mock.calls[0][0].detail).toEqual({ tab: 'feed' })
    })

    test('a same-path ?tab= link outside the dashboard navigates instead of switching a tab nobody listens to', () => {
        const { navigate, seen } = run('/profile?tab=documents', '/profile')
        expect(seen).not.toHaveBeenCalled()
        expect(navigate).toHaveBeenCalledWith('/profile?tab=documents')
    })

    test('a normal same-origin path uses Livewire.navigate', () => {
        const { navigate } = run('/tasks')
        expect(navigate).toHaveBeenCalledWith('/tasks')
    })

    test('activate always navigates in place, on phones and on desktop', () => {
        const m = menu()
        m.openInPlace = vi.fn()
        window.innerWidth = 500
        m.activate({ href: '/a' })
        window.innerWidth = 1400
        m.activate({ href: '/a' })
        window.innerWidth = 1024
        expect(m.openInPlace).toHaveBeenCalledTimes(2)
    })

    test('a ctrl or middle-style click is left to the browser and never goes through Livewire', () => {
        const m = menu()
        m.handleItemClick = vi.fn()
        window.Livewire = { navigate: vi.fn() }
        const event = { metaKey: true, defaultPrevented: false, preventDefault: vi.fn() }
        m.openInPlace({ href: '/tasks' }, event)
        expect(event.preventDefault).not.toHaveBeenCalled()
        expect(window.Livewire.navigate).not.toHaveBeenCalled()
        delete window.Livewire
    })
})
