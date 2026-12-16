import { afterEach, describe, expect, test, vi, beforeAll } from 'vitest'

let addLayer
let layerDirective

const wait = (ms = 150) => new Promise((resolve) => setTimeout(resolve, ms))

afterEach(async () => {
    await wait()
    await vi.waitFor(() => expect(history.state?.layer).toBeUndefined(), { timeout: 2000 }).catch(() => {})
})

beforeAll(async () => {
    delete window.__layersBound
    ;({ addLayer, layerDirective } = await import('../layers.js'))
})

describe('layer stack', () => {
    test('two open layers share one history marker', async () => {
        const start = history.length
        const a = addLayer(vi.fn())
        const b = addLayer(vi.fn())

        expect(history.length).toBe(start + 1)
        expect(history.state).toMatchObject({ layer: 1 })

        b()
        a()
        await wait()
        expect(history.state?.layer).toBeUndefined()
    })

    test('Back closes only the top layer and leaves the page alone', async () => {
        const closeBottom = vi.fn()
        const closeTop = vi.fn()
        const bottom = addLayer(closeBottom)
        const top = addLayer(closeTop)

        history.back()
        await wait()

        expect(closeTop).toHaveBeenCalledTimes(1)
        expect(closeBottom).not.toHaveBeenCalled()

        top()
        bottom()
        await wait()
        expect(history.state?.layer).toBeUndefined()
    })

    test('a layer that declines to close stays on the stack and Back is re-armed', async () => {
        const close = vi.fn()
        const release = addLayer(close)

        history.back()
        await wait(200)
        expect(close).toHaveBeenCalledTimes(1)
        expect(release.alive()).toBe(true)
        expect(history.state).toMatchObject({ layer: 1 })

        history.back()
        await wait(200)
        expect(close).toHaveBeenCalledTimes(2)

        release()
        await wait()
    })

    test('closing a layer by hand pops the marker without calling close', async () => {
        const close = vi.fn()
        const release = addLayer(close)

        release()
        await wait()

        expect(close).not.toHaveBeenCalled()
        expect(release.alive()).toBe(false)
        expect(history.state?.layer).toBeUndefined()
    })

    test('a release followed by a new layer in the same tick keeps the marker', async () => {
        const first = addLayer(vi.fn())
        const armedLength = history.length
        first()
        const second = addLayer(vi.fn())
        await wait()

        expect(history.length).toBe(armedLength)
        expect(history.state).toMatchObject({ layer: 1 })

        second()
        await wait()
    })
})

describe('x-layer directive', () => {
    const mount = ({ expression = 'open', modifiers = [], close = null } = {}) => {
        const scope = { open: false }
        const el = document.createElement('div')
        if (close) el.setAttribute('x-layer-close', close)
        const effects = []
        const evaluated = []
        const cleanups = []
        const utilities = {
            effect: (run) => { effects.push(run); run() },
            evaluateLater: (code) => (done) => {
                if (code.endsWith('= false')) scope.open = false
                else done(scope.open)
            },
            evaluate: (code) => evaluated.push(code),
            cleanup: (run) => cleanups.push(run),
        }
        layerDirective(el, { expression, modifiers }, utilities)
        const set = (value) => {
            scope.open = value
            effects.forEach((run) => run())
        }
        return { scope, set, evaluated, cleanups }
    }

    test('registers when the expression turns true and releases when it turns false', async () => {
        const view = mount()
        view.set(true)
        expect(history.state).toMatchObject({ layer: 1 })

        view.set(false)
        await wait()
        expect(history.state?.layer).toBeUndefined()
    })

    test('Back runs the x-layer-close call instead of assigning false', async () => {
        const view = mount({ close: 'backToList()' })
        view.set(true)

        history.back()
        await wait(200)
        expect(view.evaluated).toEqual(['backToList()'])

        view.set(false)
        await wait()
    })

    test('Back assigns false when there is no custom close', async () => {
        const view = mount()
        view.set(true)

        history.back()
        await wait(200)
        expect(view.scope.open).toBe(false)

        view.set(false)
        await wait()
    })

    test('the mobile modifier ignores wide screens', async () => {
        const original = window.matchMedia
        window.matchMedia = () => ({ matches: false })
        const view = mount({ modifiers: ['mobile'] })

        view.set(true)
        expect(history.state?.layer).toBeUndefined()

        window.matchMedia = original
    })

    test('directive cleanup releases the layer', async () => {
        const view = mount()
        view.set(true)
        expect(history.state).toMatchObject({ layer: 1 })

        view.cleanups.forEach((run) => run())
        await wait()
        expect(history.state?.layer).toBeUndefined()
    })
})
