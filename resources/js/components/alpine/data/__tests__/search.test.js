import { beforeEach, describe, expect, test, vi } from 'vitest'
import search from '../search.js'

const mount = (query = '') => {
    const s = search()
    s.$wire = { query, results: [], on: () => {}, selectResult: vi.fn() }
    s.$watch = () => {}
    s.$nextTick = () => {}
    s.init()
    return s
}

describe('search', () => {
    beforeEach(() => {
        localStorage.clear()
        document.body.innerHTML = ''
        document.documentElement.dataset.uid = '7'
    })

    test('recent searches are stored per user and the old shared key is removed', () => {
        localStorage.setItem('cmd_history', JSON.stringify([{ action: 'url:/a' }]))
        const s = mount()
        s.addToHistory({ action: 'url:/b' })

        expect(localStorage.getItem('cmd_history')).toBeNull()
        expect(localStorage.getItem('command-history:7')).toContain('url:/b')
        document.documentElement.dataset.uid = '8'
        expect(mount().recentSearches).toEqual([])
    })

    test('picking logout presses the real logout button', () => {
        const click = vi.fn()
        const query = vi.spyOn(document, 'querySelector').mockReturnValue({ click })
        const s = mount()
        s.pick('event:logout')
        expect(query).toHaveBeenCalledWith('[wire\\:click=logout]')
        query.mockRestore()
        expect(click).toHaveBeenCalledOnce()
        expect(s.$wire.selectResult).not.toHaveBeenCalled()
    })

    test('results are current only when drawn for the typed query', () => {
        document.body.innerHTML = '<div id="command-palette-results" data-q="ab"></div>'
        expect(mount('ab').resultsCurrent()).toBe(true)
        expect(mount('abc').resultsCurrent()).toBe(false)
    })

    test('the shortcut follows the physical key, whatever the keyboard language', () => {
        const s = mount()
        s.shortcut({ ctrlKey: true, code: 'KeyK', key: 'ن', preventDefault: () => {} })
        expect(s.open).toBe(true)
        s.shortcut({ code: 'KeyK', preventDefault: () => {} })
        expect(s.open).toBe(true)
    })
})
