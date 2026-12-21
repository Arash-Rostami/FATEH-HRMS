import { currentCsrf, refreshCsrf } from './workspace.js'

const NETWORK_FAILURES = [408, 502, 503, 504]
const FAST_MS = 5000
const SLOW_MS = 15000
const COMPACT_QUERY = '(max-width: 767.98px)'
const RELOAD_DELAY_MS = 1200

const HINT = { ms: 4000, streak: 3, key: 'slow-link-hint', quietMs: 5000, gapMs: 3 * 60 * 60 * 1000, toastMs: 8000 }
const NET = { cookie: 'net-slow', slowMs: 2000, maxMs: 60000, pairMs: 2 * 60 * 1000, lifeS: 10 * 60 }

const MSG = {
    slow: 'پاسخ‌گویی سامانه کند شده است؛ اتصال اینترنت را بررسی کنید و در صورت استفاده از VPN، آن را خاموش کنید',
    retry: 'دوباره تلاش کنید',
    expired: 'اعتبار ورود شما به پایان رسیده است؛ در حال بارگذاری مجدد…',
    expiredBusy: 'اعتبار ورود شما به پایان رسیده است؛ پس از پایان بارگذاری، صفحه را دوباره باز کنید.',
    failed: 'خطایی رخ داد؛ دوباره تلاش کنید',
}

let booted = false
let reloading419 = false
let hinting = false
let netFirstAt = 0
let netStampAt = 0
let slowRun = 0
let lastToastAt = 0

const app = () => window.Alpine?.store('app')

const toast = (message, type, extra) => {
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type, ...extra } }))
}

const shaky = (on) => {
    const store = app()
    if (store && store.shaky !== on) store.shaky = on
}

const parse = (content) => {
    if (typeof content !== 'string') return content
    try {
        return JSON.parse(content)
    } catch {
        return null
    }
}

function stampNet() {
    try {
        netStampAt = Date.now()
        document.cookie = `${NET.cookie}=1; Max-Age=${NET.lifeS}; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`
    } catch {}
}

function seedNet() {
    const c = navigator.connection
    if (c && (c.saveData || /^(slow-2g|2g|3g)$/.test(c.effectiveType || ''))) stampNet()
}

function flagNet(took, seen) {
    if (!seen || took < NET.slowMs || took > NET.maxMs) return
    const now = Date.now()
    const age = now - netStampAt
    const live = age < NET.lifeS * 1000
    if (live && age < NET.lifeS * 500) return
    if (!live && (!netFirstAt || now - netFirstAt > NET.pairMs)) {
        netFirstAt = now
        return
    }
    stampNet()
}

function hintSlow(took, seen) {
    if (took < HINT.ms) {
        slowRun = 0
        return
    }
    if (!seen || ++slowRun < HINT.streak) return
    if (app()?.shaky || Date.now() - lastToastAt < HINT.quietMs) return
    slowRun = 0
    try {
        if (Date.now() - Number(localStorage.getItem(HINT.key) || 0) < HINT.gapMs) return
        localStorage.setItem(HINT.key, String(Date.now()))
    } catch {
        return
    }
    hinting = true
    toast(MSG.slow, 'warning', { timeout: HINT.toastMs })
    hinting = false
}

function recover419(sent) {
    if (reloading419) return
    if (sent && currentCsrf() !== sent) {
        toast(MSG.retry, 'error')
        return
    }
    refreshCsrf().then((ok) => {
        if (ok || ok === null) {
            toast(MSG.retry, 'error')
            return
        }
        if (reloading419) return
        if (window.attachBusy) {
            toast(MSG.expiredBusy, 'error')
            return
        }
        reloading419 = true
        toast(MSG.expired, 'error')
        setTimeout(() => {
            if (window.attachBusy) reloading419 = false
            else location.reload()
        }, RELOAD_DELAY_MS)
    })
}

function register() {
    if (booted || !window.Livewire) return
    booted = true
    seedNet()
    const compact = window.matchMedia?.(COMPACT_QUERY)

    window.Livewire.hook('request', ({ options, succeed, fail }) => {
        if (options?.headers) options.headers['X-Compact'] = compact?.matches ? '1' : '0'
        const sent = currentCsrf()
        const started = performance.now()
        const visible = !document.hidden

        succeed(() => {
            const took = performance.now() - started
            const seen = visible && !document.hidden
            hintSlow(took, seen)
            flagNet(took, seen)
            if (took < FAST_MS) shaky(false)
            else if (took >= SLOW_MS && seen) shaky(true)
        })

        fail(({ status, content, preventDefault }) => {
            if (content === null || NETWORK_FAILURES.includes(status)) shaky(true)
            if (status === 419) {
                preventDefault()
                recover419(sent)
                return
            }
            if (status === 422) return

            preventDefault()
            const message = parse(content)?.message || MSG.failed
            console.error('Livewire request failed:', message)
            toast(message, 'error')
        })
    })
}

window.addEventListener('toast', () => {
    if (!hinting) lastToastAt = Date.now()
})

window.addEventListener('offline', () => shaky(true))

window.addEventListener('form-invalid', ({ detail }) => {
    const field = detail?.field
    if (!field) return
    setTimeout(() => {
        const el = document.getElementById(field) ?? document.getElementById(field.replace(/\.\d+$/, ''))
        if (!el) return
        el.scrollIntoView({ behavior: 'smooth', block: 'center' })
        el.focus({ preventScroll: true })
    }, 0)
})

export default function initLivewireErrors() {
    register()
    document.addEventListener('livewire:init', register)
}

initLivewireErrors()
