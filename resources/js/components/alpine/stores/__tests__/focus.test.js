import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import focusStore from '../focus.js'

function freshStore() {
    let def = null
    focusStore({ store: (name, d) => { def = d } })
    return def
}

beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2026-01-01T00:00:00.000Z'))
})

afterEach(() => {
    vi.useRealTimers()
})

describe('focus.schedule', () => {
    test('a falsy endsAt clears any pending timer and sets _timerId to null without dispatching', () => {
        const s = freshStore()
        const handler = vi.fn()
        window.addEventListener('focus-mode-expired', handler)

        s.schedule(Date.now() + 1000)
        s.schedule(null)

        expect(s._timerId).toBeNull()
        vi.advanceTimersByTime(5000)
        expect(handler).not.toHaveBeenCalled()
        window.removeEventListener('focus-mode-expired', handler)
    })

    test('a future endsAt dispatches focus-mode-expired after exactly the remaining delay', () => {
        const s = freshStore()
        const handler = vi.fn()
        window.addEventListener('focus-mode-expired', handler)

        s.schedule(Date.now() + 5000)

        vi.advanceTimersByTime(4999)
        expect(handler).not.toHaveBeenCalled()

        vi.advanceTimersByTime(1)
        expect(handler).toHaveBeenCalledTimes(1)
        expect(s._timerId).toBeNull()
        window.removeEventListener('focus-mode-expired', handler)
    })

    test('an endsAt already in the past fires immediately (delay clamped to 0)', () => {
        const s = freshStore()
        const handler = vi.fn()
        window.addEventListener('focus-mode-expired', handler)

        s.schedule(Date.now() - 1000)

        vi.advanceTimersByTime(0)
        expect(handler).toHaveBeenCalledTimes(1)
        window.removeEventListener('focus-mode-expired', handler)
    })

    test('calling schedule again cancels the previously pending timer, preventing a double-fire', () => {
        const s = freshStore()
        const handler = vi.fn()
        window.addEventListener('focus-mode-expired', handler)

        s.schedule(Date.now() + 1000)
        s.schedule(Date.now() + 3000)

        vi.advanceTimersByTime(1000)
        expect(handler).not.toHaveBeenCalled()

        vi.advanceTimersByTime(2000)
        expect(handler).toHaveBeenCalledTimes(1)
        window.removeEventListener('focus-mode-expired', handler)
    })
})

describe('focus.clear', () => {
    test('cancels a pending schedule, no event ever fires', () => {
        const s = freshStore()
        const handler = vi.fn()
        window.addEventListener('focus-mode-expired', handler)

        s.schedule(Date.now() + 1000)
        s.clear()

        expect(s._timerId).toBeNull()
        vi.advanceTimersByTime(5000)
        expect(handler).not.toHaveBeenCalled()
        window.removeEventListener('focus-mode-expired', handler)
    })

    test('is a no-op when there is no pending timer', () => {
        const s = freshStore()
        expect(() => s.clear()).not.toThrow()
        expect(s._timerId).toBeNull()
    })
})

describe('focus declutter single source', () => {
    beforeEach(() => {
        localStorage.clear()
        document.documentElement.classList.remove('declutter')
    })

    test('setDeclutter writes the storage key, the html class and the declutter event, and only that', () => {
        const s = freshStore()
        const handler = vi.fn()
        window.addEventListener('declutter', handler)

        s.setDeclutter(true)
        expect(localStorage.getItem('menu-declutter')).toBe('true')
        expect(document.documentElement.classList.contains('declutter')).toBe(true)
        expect(handler.mock.calls[0][0].detail.on).toBe(true)

        s.setDeclutter(false)
        window.removeEventListener('declutter', handler)
        expect(localStorage.getItem('menu-declutter')).toBe('false')
        expect(document.documentElement.classList.contains('declutter')).toBe(false)
        expect(handler.mock.calls[1][0].detail.on).toBe(false)
    })

    test('syncDeclutter re-reads storage and never writes or dispatches', () => {
        const s = freshStore()
        const handler = vi.fn()
        window.addEventListener('declutter', handler)

        localStorage.setItem('menu-declutter', 'true')
        s.syncDeclutter()
        expect(document.documentElement.classList.contains('declutter')).toBe(true)

        localStorage.removeItem('menu-declutter')
        s.syncDeclutter()
        window.removeEventListener('declutter', handler)
        expect(document.documentElement.classList.contains('declutter')).toBe(false)
        expect(localStorage.getItem('menu-declutter')).toBeNull()
        expect(handler).not.toHaveBeenCalled()
    })

    test('init applies the stored preference and the effect keeps the store flag in step with the html class', async () => {
        let def = null
        focusStore({ store: (name, d) => { if (d) def = d }, effect: (fn) => fn() })
        localStorage.setItem('menu-declutter', 'true')

        def.init()
        expect(document.documentElement.classList.contains('declutter')).toBe(true)

        vi.useRealTimers()
        await vi.waitFor(() => expect(def.declutter).toBe(true))
        document.documentElement.classList.remove('declutter')
        await vi.waitFor(() => expect(def.declutter).toBe(false))
    })

    test('a failing localStorage never throws', () => {
        const s = freshStore()
        const get = vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('blocked') })
        const set = vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => { throw new Error('blocked') })
        expect(() => { s.syncDeclutter(); s.setDeclutter(true) }).not.toThrow()
        get.mockRestore()
        set.mockRestore()
    })
})

describe('focus.hideTools', () => {
    test('is true when either declutter or focus is on, false only when both are off', () => {
        const s = freshStore()
        expect(s.hideTools).toBe(false)

        s.declutter = true
        expect(s.hideTools).toBe(true)

        s.declutter = false
        s.active = true
        expect(s.hideTools).toBe(true)

        s.declutter = true
        expect(s.hideTools).toBe(true)

        s.declutter = false
        s.active = false
        expect(s.hideTools).toBe(false)
    })
})

describe('focus.init', () => {
    test('mirrors active onto html.focus-on and the title prefix, and restores both when off', () => {
        let def = null
        let effect = null
        focusStore({ store: (name, d) => { if (d) def = d }, effect: (fn) => { effect = fn } })
        document.title = 'خانه'
        def.init()

        def.active = true
        effect()
        expect(document.documentElement.classList.contains('focus-on')).toBe(true)
        expect(document.title).toBe('تمرکز · خانه')

        effect()
        expect(document.title).toBe('تمرکز · خانه')

        def.active = false
        effect()
        expect(document.documentElement.classList.contains('focus-on')).toBe(false)
        expect(document.title).toBe('خانه')
    })

    test('render builds one title from the focus prefix and the unread push text', () => {
        const stores = {}
        const Alpine = { store: (name, d) => (d ? (stores[name] = d) : stores[name]), effect: () => {} }
        focusStore(Alpine)
        stores.push = { _count: 2, _baseTitle: 'خانه', badgeText: () => '(۲) پیام جدید' }
        document.title = 'خانه'

        stores.focus.active = true
        stores.focus.render()
        expect(document.title).toBe('تمرکز · (۲) پیام جدید')

        stores.push._count = 0
        stores.focus.render()
        expect(document.title).toBe('تمرکز · خانه')
    })
})
