import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'
import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'

const source = readFileSync(resolve(process.cwd(), 'public/js/mode-manager.js'), 'utf8')

const run = () => new Function(source)()

beforeEach(() => {
    localStorage.clear()
    document.documentElement.className = ''
    document.documentElement.removeAttribute('data-theme')
    vi.stubGlobal('matchMedia', () => ({ matches: false }))
})

afterEach(() => {
    vi.restoreAllMocks()
    vi.unstubAllGlobals()
})

describe('mode-manager storage key fallback', () => {
    test('copies an old key to its kebab-case name once and removes the old one', () => {
        localStorage.setItem('fontSizeLevel', '3')
        localStorage.setItem('menu_declutter', 'true')
        localStorage.setItem('calculator_state', '{"a":1}')

        run()

        expect(localStorage.getItem('font-size-level')).toBe('3')
        expect(localStorage.getItem('menu-declutter')).toBe('true')
        expect(localStorage.getItem('calculator-state')).toBe('{"a":1}')
        expect(localStorage.getItem('fontSizeLevel')).toBeNull()
        expect(localStorage.getItem('menu_declutter')).toBeNull()
        expect(localStorage.getItem('calculator_state')).toBeNull()
    })

    test('never overwrites a value already saved under the new name', () => {
        localStorage.setItem('bg-tone', 'mist')
        localStorage.setItem('bgTone', 'pearl')

        run()

        expect(localStorage.getItem('bg-tone')).toBe('mist')
        expect(localStorage.getItem('bgTone')).toBeNull()
    })

    test('does nothing when no old key exists and a second run changes nothing', () => {
        localStorage.setItem('font-size-level', '2')

        run()
        run()

        expect(localStorage.getItem('font-size-level')).toBe('2')
        expect(localStorage.length).toBe(1)
    })

    test('a blocked storage never throws out of the script', () => {
        vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => { throw new Error('blocked') })

        expect(run).not.toThrow()
    })
})

describe('mode-manager pre-paint classes', () => {
    test('restores declutter and scene-off from the renamed keys, in the same load', () => {
        localStorage.setItem('menu_declutter', 'true')
        localStorage.setItem('header-scene', 'false')

        run()

        expect(document.documentElement.classList.contains('declutter')).toBe(true)
        expect(document.documentElement.classList.contains('scene-off')).toBe(true)
    })

    test('a missing header-scene key leaves the scene on', () => {
        run()

        expect(document.documentElement.classList.contains('scene-off')).toBe(false)
    })

    test('applies the stored dark mode and theme', () => {
        localStorage.setItem('user-mode', 'dark')
        localStorage.setItem('user-theme', 'obsidian')

        run()

        expect(document.documentElement.classList.contains('dark')).toBe(true)
        expect(document.documentElement.getAttribute('data-theme')).toBe('obsidian')
    })
})
