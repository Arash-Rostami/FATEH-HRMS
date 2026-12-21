import { describe, expect, test, vi, afterEach } from 'vitest'
import registerChromeStore from '../chrome.js'

function freshStore() {
    let def = null
    registerChromeStore({ store: (name, d) => (d ? (def = d, undefined) : def) })
    return def
}

afterEach(() => {
    vi.unstubAllGlobals()
})

describe('chrome store', () => {
    test('registers forceHidden=false and the two deferred-fragment slots under the "chrome" key', () => {
        const s = freshStore()

        expect(s.forceHidden).toBe(false)
        expect(s.release).toEqual({ html: '', loading: false, failed: false })
        expect(s.menu).toEqual({ html: '', loading: false, failed: false })
        expect(typeof s.load).toBe('function')
    })

    test('load fetches the named fragment once and shares one in-flight request', async () => {
        const fetchMock = vi.fn(() => Promise.resolve({ ok: true, text: () => Promise.resolve('<p>notes</p>') }))
        vi.stubGlobal('fetch', fetchMock)
        const s = freshStore()

        const first = s.load('release')
        const second = s.load('release')
        await first

        expect(fetchMock).toHaveBeenCalledTimes(1)
        expect(fetchMock).toHaveBeenCalledWith('/lazy/release', expect.anything())
        expect(second).toBe(first)
        expect(s.release.html).toBe('<p>notes</p>')
        expect(s.release.loading).toBe(false)
        expect(s.release.failed).toBe(false)
    })

    test('a loaded body is never fetched again', async () => {
        const fetchMock = vi.fn(() => Promise.resolve({ ok: true, text: () => Promise.resolve('x') }))
        vi.stubGlobal('fetch', fetchMock)
        const s = freshStore()

        await s.load('release')
        await s.load('release')

        expect(fetchMock).toHaveBeenCalledTimes(1)
    })

    test('a failed fetch flags failure, leaves the body empty and allows a retry', async () => {
        const fetchMock = vi.fn()
            .mockResolvedValueOnce({ ok: false, text: () => Promise.resolve('') })
            .mockResolvedValueOnce({ ok: true, text: () => Promise.resolve('ok') })
        vi.stubGlobal('fetch', fetchMock)
        const s = freshStore()

        await s.load('menu')
        expect(s.menu.failed).toBe(true)
        expect(s.menu.html).toBe('')
        expect(s.menu.loading).toBe(false)

        await s.load('menu')
        expect(s.menu.failed).toBe(false)
        expect(s.menu.html).toBe('ok')
        expect(fetchMock).toHaveBeenCalledTimes(2)
    })

    test('each key loads in isolation — loading the release never touches the menu body', async () => {
        const fetchMock = vi.fn(() => Promise.resolve({ ok: true, text: () => Promise.resolve('notes') }))
        vi.stubGlobal('fetch', fetchMock)
        const s = freshStore()

        await s.load('release')

        expect(s.menu.html).toBe('')
        expect(s.menu.loading).toBe(false)
        expect(fetchMock).toHaveBeenCalledTimes(1)

        await s.load('menu')
        expect(fetchMock).toHaveBeenCalledTimes(2)
        expect(fetchMock).toHaveBeenLastCalledWith('/lazy/menu', expect.anything())
        expect(s.menu.html).toBe('notes')
    })

    test('a page navigation keeps the saved menu, so the next open does not fetch again', () => {
        const s = freshStore()
        s.menu.html = 'menu-body'
        s.release.html = 'notes'

        document.dispatchEvent(new Event('livewire:navigating'))

        expect(s.menu.html).toBe('menu-body')
        expect(s.release.html).toBe('notes')
    })

    test('a menu fetch started before a navigation still fills the cache, so the next open does not fetch again', async () => {
        let resolveText
        const fetchMock = vi.fn(() => Promise.resolve({ ok: true, text: () => new Promise((resolve) => { resolveText = resolve }) }))
        vi.stubGlobal('fetch', fetchMock)
        const s = freshStore()

        const loading = s.load('menu')
        await new Promise((resolve) => setTimeout(resolve))
        document.dispatchEvent(new Event('livewire:navigating'))
        resolveText('menu-body')
        await loading

        expect(s.menu.html).toBe('menu-body')

        await s.load('menu')
        expect(fetchMock).toHaveBeenCalledTimes(1)
    })

    test('an unknown key fetches nothing and resolves', async () => {
        const fetchMock = vi.fn()
        vi.stubGlobal('fetch', fetchMock)
        const s = freshStore()

        await expect(s.load('nope')).resolves.toBeUndefined()
        expect(fetchMock).not.toHaveBeenCalled()
    })
})
