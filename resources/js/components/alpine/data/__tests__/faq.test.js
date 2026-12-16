import { describe, expect, test } from 'vitest'
import faq from '../faq.js'

const mount = (view) => {
    const f = faq()
    f.$wire = { get: (key) => (key === 'view' ? view : null) }
    f.init()
    return f
}

describe('faq', () => {
    test('init reads the wire view and defaults to list', () => {
        expect(mount('card').view).toBe('card')
        expect(mount(null).view).toBe('list')
    })

    test('toggle sets and clears the active row', () => {
        const f = mount(null)
        f.toggle(5)
        expect(f.active).toBe(5)
        f.toggle(5)
        expect(f.active).toBeNull()
    })
})
