import { describe, expect, test } from 'vitest'
import faq from '../faq.js'

const mount = (view) => {
    const f = faq()
    f.$wire = { get: (key) => (key === 'view' ? view : null) }
    f.$watch = (key, callback) => { f.watched = { key, callback } }
    f.init()
    return f
}

describe('faq', () => {
    test('init reads the wire view and defaults to list', () => {
        expect(mount('card').view).toBe('card')
        expect(mount(null).view).toBe('list')
    })

    test('a view saved on the server is applied when it arrives after init', () => {
        const f = mount(null)
        f.watched.callback('card')
        expect(f.watched.key).toBe('$wire.view')
        expect(f.view).toBe('card')
    })

    test('toggle sets and clears the active row', () => {
        const f = mount(null)
        f.toggle(5)
        expect(f.active).toBe(5)
        f.toggle(5)
        expect(f.active).toBeNull()
    })
})
