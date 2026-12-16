import { describe, expect, test, vi, afterEach } from 'vitest'
import newTabMixin from '../newTab.js'

afterEach(() => vi.unstubAllGlobals())

describe('newTabMixin', () => {
    test('only ctrl or meta ask for a new tab', () => {
        const m = newTabMixin()
        expect(m.wantsNewTab({ ctrlKey: true })).toBe(true)
        expect(m.wantsNewTab({ metaKey: true })).toBe(true)
        expect(m.wantsNewTab({ shiftKey: true })).toBe(false)
        expect(m.wantsNewTab(null)).toBe(false)
    })

    test('opens one noopener tab for a real href', () => {
        const open = vi.fn()
        vi.stubGlobal('open', open)
        expect(newTabMixin().openNewTab('/tasks')).toBe(true)
        expect(open).toHaveBeenCalledWith('/tasks', '_blank', 'noopener')
    })

    test('does nothing for a missing href, an action-only item or a key repeat', () => {
        const open = vi.fn()
        vi.stubGlobal('open', open)
        const m = newTabMixin()
        expect(m.openNewTab(null)).toBe(false)
        expect(m.openNewTab('-')).toBe(false)
        expect(m.openNewTab('/tasks', { repeat: true })).toBe(false)
        expect(open).not.toHaveBeenCalled()
    })
})
