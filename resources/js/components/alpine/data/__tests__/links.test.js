import {beforeEach, describe, expect, test} from 'vitest'
import links from '../links.js'

function mount(wire = {}) {
    const c = links()
    c.$wire = {get: (key) => wire[key] ?? null}
    c.$nextTick = () => {}
    c.init()
    return c
}

describe('links mobile section', () => {
    beforeEach(() => localStorage.clear())

    test('the chosen section is remembered on the next visit', () => {
        mount().showSection('external')
        expect(mount().mobileSection).toBe('external')
    })

    test('a deep link wins over the remembered section', () => {
        mount().showSection('external')
        expect(mount({open: 5, mobileSection: 'internal'}).mobileSection).toBe('internal')
    })
})
