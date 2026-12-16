const PHONE = '(max-width: 767.98px)'

const layers = []
let armed = false
let silent = 0
let base = null
let restore = null
let recover = false
let leaving = false

const active = () => !navigator.userActivation || navigator.userActivation.isActive

function arm() {
    if (armed || silent || !layers.length) return
    if (!active()) return
    armed = true
    base = history.state
    history.pushState({ ...base, layer: 1 }, '')
}

function disarm() {
    if (!armed) return
    armed = false
    silent++
    const { layer, ...state } = history.state ?? {}
    restore = { state, url: location.href }
    history.back()
}

function rearm() {
    if (armed || !layers.length) return
    armed = true
    silent++
    history.forward()
}

export function addLayer(close) {
    const layer = { close }
    layers.push(layer)
    arm()
    const release = () => {
        const index = layers.indexOf(layer)
        if (index < 0) return
        layers.splice(index, 1)
        if (!layers.length) setTimeout(() => { if (!layers.length && !leaving) disarm() }, 0)
    }
    release.alive = () => layers.includes(layer)
    return release
}

export function layerDirective(el, { expression, modifiers }, { effect, evaluateLater, evaluate, cleanup }) {
    const read = evaluateLater(expression)
    const custom = el.getAttribute('x-layer-close')
    const closeOwn = custom ? null : evaluateLater(`${expression} = false`)
    let release = null

    const close = () => custom ? evaluate(custom) : closeOwn()

    effect(() => read((open) => {
        if (open && !release?.alive() && (!modifiers.includes('mobile') || matchMedia(PHONE).matches)) release = addLayer(close)
        else if (!open && release) {
            release()
            release = null
        }
    }))

    cleanup(() => {
        release?.()
        release = null
    })
}

if (typeof window !== 'undefined' && !window.__layersBound) {
    window.__layersBound = true

    window.addEventListener('popstate', (event) => {
        if (silent) {
            silent--
            event.stopImmediatePropagation()
            if (recover) {
                recover = false
                silent++
                history.forward()
                return
            }
            if (restore) {
                history.replaceState(restore.state, '', restore.url)
                restore = null
            }
            if (armed && !history.state?.layer) armed = false
            if (!silent) arm()
            return
        }
        if (armed) {
            armed = false
            event.stopImmediatePropagation()
            if (!layers.length) return history.back()
            layers[layers.length - 1].close()
            setTimeout(rearm, 0)
            return
        }
        if (event.state?.layer) {
            event.stopImmediatePropagation()
            silent++
            history.back()
        }
    }, true)

    if (history.state?.layer) {
        const { layer, ...state } = history.state
        history.replaceState(state, '')
    }

    document.addEventListener('livewire:navigating', () => {
        if (armed || history.state?.layer) {
            const { layer, ...state } = history.state ?? {}
            history.replaceState(state, '')
        }
        if (restore) {
            restore = null
            recover = true
        }
        layers.length = 0
        armed = false
    })

    window.addEventListener('beforeunload', () => {
        leaving = true
        setTimeout(() => { leaving = false }, 3000)
    })

    for (const type of ['pointerup', 'keydown']) window.addEventListener(type, arm, { capture: true, passive: true })
}
