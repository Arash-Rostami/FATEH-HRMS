import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import registerBackground from '../background.js'

function fresh(storeModule = { default: registerBackground }) {
    let captured
    storeModule.default({ store: (name, def) => { captured = def } })
    return captured
}

beforeEach(() => {
    localStorage.clear()
})

describe('background store — localStorage round-trips (resolved at call time, not import time)', () => {
    test('enabled/patternEnabled default to false and activePattern defaults to "shapes" when nothing is stored', () => {
        const s = fresh()
        expect(s.enabled).toBe(false)
        expect(s.patternEnabled).toBe(false)
        expect(s.activePattern).toBe('shapes')
    })

    test('restores enabled/patternEnabled/activePattern from localStorage', () => {
        localStorage.setItem('background-enabled', 'true')
        localStorage.setItem('pattern-enabled', 'true')
        localStorage.setItem('active-pattern', 'rain')
        const s = fresh()
        expect(s.enabled).toBe(true)
        expect(s.patternEnabled).toBe(true)
        expect(s.activePattern).toBe('rain')
    })
})

describe('background.setTone — four page-colour tones, dark derived in CSS', () => {
    afterEach(() => {
        delete document.documentElement.dataset.bgTone
    })

    test('defaults to no tone, restores a valid stored tone and ignores an unknown stored value', () => {
        expect(fresh().tone).toBe('')
        localStorage.setItem('bg-tone', 'mist')
        expect(fresh().tone).toBe('mist')
        localStorage.setItem('bg-tone', 'neon')
        expect(fresh().tone).toBe('')
    })

    test('setTone persists, sets html[data-bg-tone], toggles off on the same id, and ignores unknown ids', () => {
        const s = fresh()

        s.setTone('pearl')
        expect(s.tone).toBe('pearl')
        expect(localStorage.getItem('bg-tone')).toBe('pearl')
        expect(document.documentElement.dataset.bgTone).toBe('pearl')

        s.setTone('pearl')
        expect(s.tone).toBe('')
        expect(document.documentElement.dataset.bgTone).toBeUndefined()

        s.setTone('neon')
        expect(s.tone).toBe('')
        expect(s.tones.map((t) => t.id)).toEqual(['snow', 'pearl', 'mist', 'ash'])
        expect(s.tones.every((t) => /^#[0-9A-F]{6}$/.test(t.light) && t.k.endsWith('%') && Number(t.dl) > 0 && Number(t.dl) < 0.4)).toBe(true)
    })

    test('setHue clamps to 0-359, persists "hue:N", sets data-bg-tone=hue + --tone-h, and restores from storage', () => {
        const s = fresh()

        s.setHue(210)
        expect(s.tone).toBe('hue:210')
        expect(s.hue).toBe(210)
        expect(localStorage.getItem('bg-tone')).toBe('hue:210')
        expect(document.documentElement.dataset.bgTone).toBe('hue')
        expect(document.documentElement.style.getPropertyValue('--tone-h')).toBe('210')

        s.setHue(999)
        expect(s.hue).toBe(359)

        s.setHue('abc')
        expect(s.hue).toBe(359)

        localStorage.setItem('bg-tone', 'hue:120')
        const r = fresh()
        expect(r.tone).toBe('hue:120')
        expect(r.hue).toBe(120)

        localStorage.setItem('bg-tone', 'hue:999')
        expect(fresh().tone).toBe('')
    })

    test('toggleTone turns the first neutral tone (snow) on by default, and off again (clearing the html hooks)', () => {
        const s = fresh()

        s.toggleTone()
        expect(s.tone).toBe('snow')
        expect(document.documentElement.dataset.bgTone).toBe('snow')

        s.toggleTone()
        expect(s.tone).toBe('')
        expect(document.documentElement.dataset.bgTone).toBeUndefined()
        expect(document.documentElement.style.getPropertyValue('--tone-h')).toBe('')
    })
})

describe('background.toggleBackground', () => {
    test('enabling turns the background on, forces patternEnabled off, and persists both flags', () => {
        const s = fresh()
        s.patternEnabled = true

        s.toggleBackground(true)

        expect(s.enabled).toBe(true)
        expect(s.patternEnabled).toBe(false)
        expect(localStorage.getItem('background-enabled')).toBe('true')
        expect(localStorage.getItem('pattern-enabled')).toBe('false')
    })

    test('disabling only persists the enabled flag, leaving patternEnabled untouched', () => {
        const s = fresh()
        s.patternEnabled = true

        s.toggleBackground(false)

        expect(s.enabled).toBe(false)
        expect(s.patternEnabled).toBe(true)
        expect(localStorage.getItem('background-enabled')).toBe('false')
        expect(localStorage.getItem('pattern-enabled')).toBeNull()
    })
})

describe('background.togglePattern', () => {
    test('enabling turns the pattern on, forces the background off, and persists the active pattern (falling back to the default if unset)', () => {
        const s = fresh()
        s.enabled = true
        s.activePattern = ''

        s.togglePattern(true)

        expect(s.patternEnabled).toBe(true)
        expect(s.enabled).toBe(false)
        expect(localStorage.getItem('background-enabled')).toBe('false')
        expect(localStorage.getItem('active-pattern')).toBe('shapes')
        expect(localStorage.getItem('pattern-enabled')).toBe('true')
    })

    test('disabling only persists the patternEnabled flag', () => {
        const s = fresh()
        s.enabled = true

        s.togglePattern(false)

        expect(s.patternEnabled).toBe(false)
        expect(s.enabled).toBe(true)
        expect(localStorage.getItem('background-enabled')).toBeNull()
        expect(localStorage.getItem('pattern-enabled')).toBe('false')
    })
})

describe('background.setPattern', () => {
    test('sets activePattern and persists it', () => {
        const s = fresh()
        s.setPattern('cyber')
        expect(s.activePattern).toBe('cyber')
        expect(localStorage.getItem('active-pattern')).toBe('cyber')
    })
})

describe('background store — tenant backdrop config (frozen at module import time from window.__tenantBackdrop)', () => {
    beforeEach(() => {
        vi.resetModules()
    })

    afterEach(() => {
        delete window.__tenantBackdrop
    })

    async function freshWithTenant(tenant) {
        if (tenant === undefined) {
            delete window.__tenantBackdrop
        } else {
            window.__tenantBackdrop = tenant
        }
        const mod = await import('../background.js')
        let captured
        mod.default({ store: (name, def) => { captured = def } })
        return captured
    }

    test('with no window.__tenantBackdrop at all, every backdrop field falls back to its hardcoded default', async () => {
        const s = await freshWithTenant(undefined)
        expect(s.images).toEqual([])
        expect(s.backdropMode).toBe('time')
        expect(s.opacity).toBe(0.85)
        expect(s.blur).toBe(0)
        expect(s.brightness).toBe(1)
        expect(s.contrast).toBe(1)
        expect(s.grayscale).toBe(0)
        expect(s.width).toBe('100%')
        expect(s.fit).toBe('cover')
    })

    test('opacity/blur/brightness/contrast/grayscale use ?? — an explicit 0 override is preserved, not treated as unset', async () => {
        const s = await freshWithTenant({ opacity: 0, blur: 0, brightness: 0, contrast: 0, grayscale: 1 })
        expect(s.opacity).toBe(0)
        expect(s.blur).toBe(0)
        expect(s.brightness).toBe(0)
        expect(s.contrast).toBe(0)
        expect(s.grayscale).toBe(1)
    })

    test('width/fit use || instead of ?? — an explicit empty string falls back to the default (asymmetric with the ?? fields above)', async () => {
        const s = await freshWithTenant({ width: '', fit: '' })
        expect(s.width).toBe('100%')
        expect(s.fit).toBe('cover')
    })

    test('custom images/mode/width/fit are carried through as given', async () => {
        const s = await freshWithTenant({ images: ['/a.jpg', '/b.jpg'], mode: 'tabs', width: '80%', fit: 'contain' })
        expect(s.images).toEqual(['/a.jpg', '/b.jpg'])
        expect(s.backdropMode).toBe('tabs')
        expect(s.width).toBe('80%')
        expect(s.fit).toBe('contain')
    })
})
