import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import toolStack from '../toolStack.js'

function freshStore() {
    let def = null
    toolStack({ store: (name, d) => { def = d }, nextTick: (fn) => fn() })
    return def
}

beforeEach(() => {
    document.body.innerHTML = '<button id="launcher">go</button><div id="a"></div><div id="b"></div>'
})

afterEach(() => {
    vi.restoreAllMocks()
})

describe('toolStack', () => {
    test('top follows the most recently opened dialog and falls back when it closes', () => {
        const s = freshStore()
        const a = document.getElementById('a')
        const b = document.getElementById('b')
        s.open(a)
        s.open(b)
        expect(s.top).toBe(b)
        s.close(b)
        expect(s.top).toBe(a)
    })

    test('closing the last dialog returns focus to the element that opened it', () => {
        const s = freshStore()
        const launcher = document.getElementById('launcher')
        vi.spyOn(launcher, 'getClientRects').mockReturnValue([{}])
        const focus = vi.spyOn(launcher, 'focus')
        launcher.focus()
        focus.mockClear()
        const a = document.getElementById('a')
        s.open(a)
        s.close(a)
        expect(s.top).toBeNull()
        expect(focus).toHaveBeenCalled()
    })

    test('closing a dialog that is not on top does not steal focus', () => {
        const s = freshStore()
        const launcher = document.getElementById('launcher')
        vi.spyOn(launcher, 'getClientRects').mockReturnValue([{}])
        const a = document.getElementById('a')
        const b = document.getElementById('b')
        s.open(a)
        s.open(b)
        const focus = vi.spyOn(launcher, 'focus')
        s.close(a)
        expect(focus).not.toHaveBeenCalled()
        expect(s.top).toBe(b)
    })
})
