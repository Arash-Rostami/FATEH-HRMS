const PARK_TTL_MS = 2 * 60 * 1000
const LATE_MOUNT_MS = 5000
const KEEP_PREFIX = 'keep:'
const DRAFT_PREFIX = 'chat-draft:'
const OUTBOX_PREFIX = 'chat-outbox:'
const DRAFT_TTL_MS = 24 * 60 * 60 * 1000
const KEEP_OFF = 'keepoff'
const KEEP_OFF_MS = 10000
const FRESH_TOKEN_MS = 5000
const FIELD_SELECTOR = 'textarea, input:not([type=password],[type=file],[type=hidden],[type=checkbox],[type=radio],[type=submit],[type=button],[type=range],[type=color])'
const SENSITIVE_TYPE = /^(search|tel|number|email)$/
const SENSITIVE_AUTOCOMPLETE = /one-time-code|^cc-/
const SENSITIVE_NAME = /(^|[^a-z])(otp|token|card|cvv|cvc|pin|code|secret|pass|passwd|password)([^a-z]|$)/i

const pool = new Map()
const touched = new Set()
let parkEl = null
let ttlTimer = null
let restoring = false
let lastWrite
let parkBooted = false
let refreshing = null
let refreshedAt = 0

function move(el, to) {
    if (el.parentNode === to) return
    if (to.moveBefore && el.isConnected) {
        try {
            to.moveBefore(el, null)
            return
        } catch {}
    }
    if (el.isConnected) el._ready = false
    to.appendChild(el)
}

function parkRoot() {
    if (!parkEl?.isConnected) {
        parkEl = document.createElement('div')
        parkEl.id = 'frame-park'
        parkEl.hidden = true
        document.documentElement.appendChild(parkEl)
    }
    return parkEl
}

function notify(f, state) {
    try {
        f.contentWindow?.postMessage({ ws: state }, location.origin)
    } catch {}
}

function hasParked() {
    for (const f of pool.values()) if (f.parentNode === parkEl) return true
    return false
}

function holdsFrame(el) {
    for (const f of pool.values()) if (el.contains(f)) return true
    return false
}

export function initParkedHidden() {
    let parked = false
    const hidden = Object.getOwnPropertyDescriptor(Document.prototype, 'hidden').get
    const visibility = Object.getOwnPropertyDescriptor(Document.prototype, 'visibilityState').get
    Object.defineProperty(document, 'hidden', {
        configurable: true,
        get: () => parked || hidden.call(document),
    })
    Object.defineProperty(document, 'visibilityState', {
        configurable: true,
        get: () => (parked ? 'hidden' : visibility.call(document)),
    })
    window.addEventListener('message', (e) => {
        if (e.origin !== location.origin || e.source !== window.parent) return
        const state = e.data?.ws
        if (state !== 'parked' && state !== 'active') return
        parked = state === 'parked'
        document.dispatchEvent(new Event('visibilitychange'))
    })
}

function armTtl() {
    clearTimeout(ttlTimer)
    ttlTimer = setTimeout(() => {
        for (const [pane, f] of pool) {
            if (f.parentNode !== parkEl) continue
            f.remove()
            pool.delete(pane)
        }
    }, PARK_TTL_MS)
}

export function mountFrame(pane, slot, mod, onLoad) {
    clearTimeout(ttlTimer)
    let f = pool.get(pane)
    if (f && !f.isConnected) {
        pool.delete(pane)
        f = null
    }
    if (!f) {
        f = document.createElement('iframe')
        f.className = 'w-full h-full border-0'
        f.title = 'ماژول پین‌شده'
        f.addEventListener('load', () => {
            f._ready = true
            f._onLoad?.()
            if (f.parentNode === parkEl) notify(f, 'parked')
        })
        f.src = mod.src
        pool.set(pane, f)
    }
    f._onLoad = onLoad
    if (f.getAttribute('src') !== mod.src) {
        f._ready = false
        f.src = mod.src
    }
    if (f.parentNode !== slot) {
        move(f, slot)
        if (f._ready) notify(f, 'active')
    }
    if (hasParked()) armTtl()
    if (f._ready) onLoad?.()
}

export function drop(pane) {
    pool.get(pane)?.remove()
    pool.delete(pane)
}

export function park() {
    if (!pool.size) return
    if (!('moveBefore' in Element.prototype)) {
        for (const f of pool.values()) f.remove()
        pool.clear()
        return
    }
    const root = parkRoot()
    for (const f of pool.values()) {
        move(f, root)
        notify(f, 'parked')
    }
    armTtl()
}

function initPark() {
    if (parkBooted || !window.Livewire) return
    parkBooted = true
    window.Livewire.hook('morph.removing', ({ el }) => {
        if (pool.size && holdsFrame(el)) park()
    })
}

function fieldKey(el) {
    for (const a of el.attributes) {
        if (a.name.startsWith('wire:model')) return `m:${a.value}`
    }
    const k = el.getAttribute('x-model') || el.name || el.id
    return k ? `f:${k}` : null
}

function eligible(el, key) {
    return !SENSITIVE_TYPE.test(el.type)
        && !SENSITIVE_AUTOCOMPLETE.test(el.autocomplete || '')
        && !SENSITIVE_NAME.test(key)
        && !el.closest('[data-no-keep]')
}

function keyOf(el) {
    const key = fieldKey(el)
    return key && eligible(el, key) ? key : null
}

const currentPath = () => location.pathname + location.search

function storeKey(path = currentPath()) {
    return `${KEEP_PREFIX}${document.documentElement.dataset.uid}:${path}`
}

export function saveFields(path = currentPath()) {
    try {
        if (Date.now() - Number(sessionStorage.getItem(KEEP_OFF) || 0) < KEEP_OFF_MS) return
    } catch {}
    const sk = storeKey(path)
    let map = {}
    try {
        map = JSON.parse(sessionStorage.getItem(sk) || '{}') || {}
    } catch {}
    for (const el of document.querySelectorAll(FIELD_SELECTOR)) {
        const key = keyOf(el)
        if (!key) continue
        const tk = `${sk}|${key}`
        if (el.value) {
            map[key] = el.value
            touched.add(tk)
        } else if (touched.has(tk)) {
            delete map[key]
        }
    }
    const json = Object.keys(map).length ? JSON.stringify(map) : null
    const sig = `${sk}\n${json}`
    if (sig === lastWrite) return
    try {
        if (json) sessionStorage.setItem(sk, json)
        else sessionStorage.removeItem(sk)
        lastWrite = sig
    } catch {}
}

function readMap(sk) {
    try {
        return JSON.parse(sessionStorage.getItem(sk) || 'null')
    } catch {}
}

function restoreEl(map, sk, el) {
    if (el.value || el === document.activeElement) return
    const key = keyOf(el)
    if (!key) return
    const v = map[key]
    if (v === undefined) return
    el.value = v
    touched.add(`${sk}|${key}`)
    el.dispatchEvent(new Event('input', { bubbles: true }))
    el.dispatchEvent(new Event('change', { bubbles: true }))
}

function restoreRoot(map, sk, root) {
    const self = root.matches?.(FIELD_SELECTOR) ? root : null
    const found = root.querySelectorAll?.(FIELD_SELECTOR)
    if (self) restoreEl(map, sk, self)
    if (found) for (const el of found) restoreEl(map, sk, el)
}

export function restoreFields(root = document) {
    const sk = storeKey()
    const map = readMap(sk)
    if (!map) return
    restoring = true
    try {
        restoreRoot(map, sk, root)
    } finally {
        restoring = false
    }
}

function sweepKeep() {
    lastWrite = undefined
    try {
        sessionStorage.setItem(KEEP_OFF, String(Date.now()))
        for (const k of Object.keys(sessionStorage)) {
            if (k.startsWith(KEEP_PREFIX)) sessionStorage.removeItem(k)
        }
    } catch {}
    try {
        const uid = document.documentElement.dataset.uid ?? ''
        const drafts = `${DRAFT_PREFIX}${uid}:`
        const outbox = `${OUTBOX_PREFIX}${uid}:`
        for (const k of Object.keys(localStorage)) {
            if (k.startsWith(drafts) || k.startsWith(outbox)) localStorage.removeItem(k)
        }
    } catch {}
}

function initKeep() {
    let saveTimer = null
    let quietUntil = 0
    let pending = []
    let frame = 0
    let observer = null
    let observerTimer = null
    let loadedAt = Date.now()
    let pagePath = currentPath()

    const flush = () => {
        frame = 0
        const nodes = pending
        pending = []
        const now = Date.now()
        if (now < quietUntil) {
            pending = nodes
            frame = setTimeout(flush, quietUntil - now + 10)
            return
        }
        if (now - loadedAt >= LATE_MOUNT_MS) return
        const sk = storeKey()
        const map = readMap(sk)
        if (!map) return
        restoring = true
        try {
            for (const n of nodes) if (n.isConnected) restoreRoot(map, sk, n)
        } finally {
            restoring = false
        }
    }

    const onMutate = (records) => {
        for (const r of records) {
            for (const n of r.addedNodes) if (n.nodeType === 1) pending.push(n)
        }
        if (pending.length && !frame) frame = requestAnimationFrame(flush)
    }

    const observe = () => {
        loadedAt = Date.now()
        observer ??= new MutationObserver(onMutate)
        observer.disconnect()
        observer.observe(document.body, { childList: true, subtree: true })
        clearTimeout(observerTimer)
        observerTimer = setTimeout(() => observer.disconnect(), LATE_MOUNT_MS)
    }

    document.addEventListener('input', (e) => {
        if (restoring) return
        const el = e.target
        const key = el.matches?.(FIELD_SELECTOR) ? keyOf(el) : null
        if (key && el.value) touched.add(`${storeKey()}|${key}`)
        clearTimeout(saveTimer)
        saveTimer = setTimeout(() => saveFields(pagePath), 300)
    })
    window.addEventListener('pagehide', () => saveFields(pagePath))
    document.addEventListener('livewire:navigating', () => {
        clearTimeout(saveTimer)
        saveFields(pagePath)
    })
    document.addEventListener('livewire:navigated', () => {
        pagePath = currentPath()
        observe()
        restoreFields()
    })
    observe()
    document.addEventListener('livewire:initialized', () => {
        restoreFields()
        window.Livewire.hook('commit', ({ succeed }) => succeed(() => {
            quietUntil = Date.now() + 300
            clearTimeout(saveTimer)
            saveTimer = setTimeout(saveFields, 50)
        }))
    })
}

const readCsrf = (d = document) => d.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    ?? d.querySelector('[data-csrf]')?.getAttribute('data-csrf')

async function fetchCsrf() {
    try {
        const res = await fetch(location.href, { credentials: 'same-origin', cache: 'no-store' })
        if (res.status >= 500) return null
        if (!res.ok || res.redirected) return false
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html')
        if (doc.documentElement.dataset.uid !== document.documentElement.dataset.uid) return false
        const token = readCsrf(doc)
        const meta = document.querySelector('meta[name="csrf-token"]')
        const live = document.querySelector('[data-csrf]')
        if (!token || (!meta && !live)) return false
        if (token === (meta?.getAttribute('content') ?? live?.getAttribute('data-csrf'))) return false
        meta?.setAttribute('content', token)
        live?.setAttribute('data-csrf', token)
        refreshedAt = Date.now()
        return true
    } catch {
        return null
    }
}

export const currentCsrf = () => readCsrf()

export function refreshCsrf() {
    if (Date.now() - refreshedAt < FRESH_TOKEN_MS) return Promise.resolve(true)
    refreshing ??= fetchCsrf().finally(() => {
        refreshing = null
    })
    return refreshing
}

function logoutButton(target) {
    for (let el = target; el?.attributes; el = el.parentElement) {
        for (const a of el.attributes) {
            if (a.value === 'logout' && a.name.startsWith('wire:click')) return el
        }
    }
    return null
}

function hasUnsentChat() {
    try {
        const uid = document.documentElement.dataset.uid ?? ''
        const outbox = `${OUTBOX_PREFIX}${uid}:`
        const drafts = `${DRAFT_PREFIX}${uid}:`
        return Object.keys(localStorage).some((k) => {
            const isOutbox = k.startsWith(outbox)
            if (!isOutbox && !k.startsWith(drafts)) return false
            try {
                const item = JSON.parse(localStorage.getItem(k))
                if (isOutbox) return item.state !== 'sent'
                return typeof item.body === 'string' && item.body.trim() !== '' && Date.now() - item.at <= DRAFT_TTL_MS
            } catch {
                return false
            }
        })
    } catch {
        return false
    }
}

let logoutAsked = false
let logoutTarget = null

function initLogoutGuard() {
    document.addEventListener('click', (e) => {
        const btn = logoutButton(e.target)
        if (!btn) return
        if (!logoutAsked && hasUnsentChat()) {
            e.stopImmediatePropagation()
            e.preventDefault()
            logoutTarget = btn
            window.dispatchEvent(new CustomEvent('open-confirmation', {
                detail: {
                    title: 'پیام‌های ارسال‌نشده',
                    message: 'پیام‌های ارسال‌نشده‌ای روی این دستگاه هست و با خروج حذف می‌شوند. خارج می‌شوید؟',
                    method: 'logout-unsent',
                    type: 'dispatch',
                    tone: 'danger',
                },
            }))
            return
        }
        logoutAsked = false
        sweepKeep()
    }, true)
    window.addEventListener('confirmation-confirmed', (e) => {
        if (e.detail?.method !== 'logout-unsent' || !logoutTarget?.isConnected) return
        logoutAsked = true
        logoutTarget.click()
        logoutTarget = null
    })
}

export default function initWorkspace() {
    initPark()
    document.addEventListener('livewire:init', initPark)
    document.addEventListener('livewire:navigating', park)
    initLogoutGuard()
    if (window.self !== window.top) initParkedHidden()
    if (document.documentElement.dataset.uid && window.self !== window.top) initKeep()
}

initWorkspace()
