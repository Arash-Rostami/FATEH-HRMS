import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, test, beforeEach, afterEach } from 'vitest'

const source = readFileSync(resolve(process.cwd(), 'public/js/prefs-manager.js'), 'utf8')

const root = document.documentElement
const run = () => new Function(source)()

beforeEach(() => {
    localStorage.clear()
    ;['data-modal-fx', 'data-dialog-fx', 'data-modal-simple'].forEach(attr => root.removeAttribute(attr))
})

afterEach(() => {
    localStorage.clear()
    ;['data-modal-fx', 'data-dialog-fx', 'data-modal-simple'].forEach(attr => root.removeAttribute(attr))
})

describe('prefs-manager modal animation attributes', () => {
    test('saved styles become the html attributes and unknown values are ignored', () => {
        localStorage.setItem('modal-style', 'iris')
        localStorage.setItem('dialog-style', 'zoom')
        run()
        expect(root.getAttribute('data-modal-fx')).toBe('iris')
        expect(root.getAttribute('data-dialog-fx')).toBe('zoom')
        expect(root.hasAttribute('data-modal-simple')).toBe(false)

        localStorage.setItem('modal-style', 'curtain')
        localStorage.setItem('dialog-style', 'curtain')
        document.dispatchEvent(new CustomEvent('prefs:modal-style'))
        expect(root.hasAttribute('data-modal-fx')).toBe(false)
        expect(root.hasAttribute('data-dialog-fx')).toBe(false)
    })

    test('the simple switch wins over both saved styles and is lifted again when turned off', () => {
        localStorage.setItem('modal-style', 'blinds')
        localStorage.setItem('dialog-style', 'unfold')
        localStorage.setItem('modal-simple', 'true')
        run()
        expect(root.hasAttribute('data-modal-simple')).toBe(true)
        expect(root.hasAttribute('data-modal-fx')).toBe(false)
        expect(root.hasAttribute('data-dialog-fx')).toBe(false)

        localStorage.removeItem('modal-simple')
        document.dispatchEvent(new CustomEvent('prefs:modal-style'))
        expect(root.hasAttribute('data-modal-simple')).toBe(false)
        expect(root.getAttribute('data-modal-fx')).toBe('blinds')
        expect(root.getAttribute('data-dialog-fx')).toBe('unfold')
    })

    test('any value other than true leaves the simple switch off', () => {
        localStorage.setItem('modal-simple', 'false')
        run()
        expect(root.hasAttribute('data-modal-simple')).toBe(false)
    })
})
