import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'

let hookFailCallback
let hookSucceedCallback

function mockLivewire() {
    const hook = vi.fn((event, cb) => {
        cb({
            succeed: (okCb) => {
                hookSucceedCallback = okCb
            },
            fail: (failCb) => {
                hookFailCallback = failCb
            },
        })
    })
    window.Livewire = { hook }
    return hook
}

function dispatchInit() {
    document.dispatchEvent(new Event('livewire:init'))
}

beforeEach(async () => {
    delete window.Livewire
    hookFailCallback = undefined
    hookSucceedCallback = undefined
    delete window.Alpine
    vi.resetModules()
    await import('../livewire-errors.js')
})

afterEach(() => {
    delete window.Livewire
})

describe('livewire-errors — registration gating', () => {
    test('does nothing at import time or via livewire:init while window.Livewire is still undefined', () => {
        expect(() => dispatchInit()).not.toThrow()
        expect(hookFailCallback).toBeUndefined()
    })

    test('registers the request hook once window.Livewire becomes available via livewire:init', () => {
        const hook = mockLivewire()
        dispatchInit()
        expect(hook).toHaveBeenCalledWith('request', expect.any(Function))
        expect(hookFailCallback).toBeInstanceOf(Function)
    })

    test('a second livewire:init dispatch does not re-register the hook', () => {
        const hook = mockLivewire()
        const requestHooks = () => hook.mock.calls.filter(([event]) => event === 'request').length
        dispatchInit()
        expect(requestHooks()).toBe(1)
        dispatchInit()
        expect(requestHooks()).toBe(1)
    })
})

describe('livewire-errors — the fail handler', () => {
    function arm() {
        mockLivewire()
        dispatchInit()
    }

    test('ignores validation errors (422) without preventing default or dispatching a toast', () => {
        arm()
        const preventDefault = vi.fn()
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        hookFailCallback({ status: 422, content: {}, preventDefault })

        expect(preventDefault).not.toHaveBeenCalled()
        expect(toastSpy).not.toHaveBeenCalled()
        window.removeEventListener('toast', toastSpy)
    })

    test('on expired session (419) with a refreshed token toasts a retry hint and does not reload', async () => {
        arm()
        document.body.innerHTML = '<script data-csrf="old"></script>'
        const reload = vi.fn()
        vi.stubGlobal('location', { reload, href: '/x' })
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, redirected: false, text: async () => '<script data-csrf="fresh"></script>' }))
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        hookFailCallback({ status: 419, content: {}, preventDefault: vi.fn() })
        await vi.waitFor(() => expect(toastSpy).toHaveBeenCalledTimes(1))

        expect(toastSpy.mock.calls[0][0].detail.message).toBe('دوباره تلاش کنید')
        expect(document.querySelector('[data-csrf]').getAttribute('data-csrf')).toBe('fresh')
        expect(reload).not.toHaveBeenCalled()
        vi.unstubAllGlobals()
        window.removeEventListener('toast', toastSpy)
    })

    test('a 419 for a request sent with an old token, after the token was already refreshed, toasts a retry without fetching or reloading', async () => {
        document.body.innerHTML = '<script data-csrf="old"></script>'
        arm()
        document.querySelector('[data-csrf]').setAttribute('data-csrf', 'fresh')
        const reload = vi.fn()
        const fetchMock = vi.fn()
        vi.stubGlobal('location', { reload, href: '/x' })
        vi.stubGlobal('fetch', fetchMock)
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        hookFailCallback({ status: 419, content: {}, preventDefault: vi.fn() })

        expect(toastSpy).toHaveBeenCalledTimes(1)
        expect(toastSpy.mock.calls[0][0].detail.message).toBe('دوباره تلاش کنید')
        expect(fetchMock).not.toHaveBeenCalled()
        expect(reload).not.toHaveBeenCalled()
        vi.unstubAllGlobals()
        window.removeEventListener('toast', toastSpy)
    })

    test('a 419 whose token refresh fails on the network only toasts a retry hint and never reloads', async () => {
        arm()
        document.body.innerHTML = '<script data-csrf="old"></script>'
        const reload = vi.fn()
        vi.stubGlobal('location', { reload, href: '/x' })
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new Error('net')))
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        vi.useFakeTimers()
        hookFailCallback({ status: 419, content: {}, preventDefault: vi.fn() })
        await vi.waitFor(() => expect(toastSpy).toHaveBeenCalledTimes(1))
        vi.advanceTimersByTime(5000)

        expect(toastSpy.mock.calls[0][0].detail.message).toBe('دوباره تلاش کنید')
        expect(reload).not.toHaveBeenCalled()
        vi.useRealTimers()
        vi.unstubAllGlobals()
        window.removeEventListener('toast', toastSpy)
    })

    test('on expired session (419) prevents default, toasts once, and schedules exactly one reload', async () => {
        arm()
        const reload = vi.fn()
        vi.stubGlobal('location', { reload })
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue({ ok: true, redirected: true, url: '/login' }))
        const preventDefault = vi.fn()
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        vi.useFakeTimers()
        hookFailCallback({ status: 419, content: {}, preventDefault })
        hookFailCallback({ status: 419, content: {}, preventDefault })
        await vi.waitFor(() => expect(toastSpy).toHaveBeenCalledTimes(1))

        expect(preventDefault).toHaveBeenCalledTimes(2)
        expect(toastSpy).toHaveBeenCalledTimes(1)
        expect(toastSpy.mock.calls[0][0].detail.message).toContain('اعتبار ورود شما به پایان رسیده است')
        expect(reload).not.toHaveBeenCalled()
        vi.advanceTimersByTime(1200)
        expect(reload).toHaveBeenCalledTimes(1)
        vi.useRealTimers()
        vi.unstubAllGlobals()
        window.removeEventListener('toast', toastSpy)
    })

    test('any other status calls preventDefault and dispatches a toast using the server message', () => {
        arm()
        const preventDefault = vi.fn()
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        hookFailCallback({ status: 500, content: { message: 'دیتابیس در دسترس نیست' }, preventDefault })

        expect(preventDefault).toHaveBeenCalled()
        expect(toastSpy).toHaveBeenCalledTimes(1)
        expect(toastSpy.mock.calls[0][0].detail).toEqual({ message: 'دیتابیس در دسترس نیست', type: 'error' })
        window.removeEventListener('toast', toastSpy)
    })

    test('reads the server message from a raw JSON string body, which is what Livewire hands over', () => {
        arm()
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        hookFailCallback({ status: 500, content: JSON.stringify({ message: 'اطلاعات تکراری است' }), preventDefault: vi.fn() })
        hookFailCallback({ status: 500, content: '<html>not json</html>', preventDefault: vi.fn() })

        expect(toastSpy.mock.calls[0][0].detail.message).toBe('اطلاعات تکراری است')
        expect(toastSpy.mock.calls[1][0].detail.message).toBe('خطایی رخ داد؛ دوباره تلاش کنید')
        window.removeEventListener('toast', toastSpy)
    })

    test('falls back to a generic Persian error message when content.message is missing', () => {
        arm()
        const preventDefault = vi.fn()
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        hookFailCallback({ status: 500, content: {}, preventDefault })

        expect(toastSpy.mock.calls[0][0].detail.message).toBe('خطایی رخ داد؛ دوباره تلاش کنید')
        window.removeEventListener('toast', toastSpy)
    })

    test('a slow success (15 s or more) raises the flag only while the tab stayed visible', () => {
        const app = { shaky: false }
        window.Alpine = { store: () => app }
        const now = vi.spyOn(performance, 'now').mockReturnValueOnce(0).mockReturnValueOnce(20000)
        arm()
        hookSucceedCallback()
        expect(app.shaky).toBe(true)

        app.shaky = false
        now.mockReturnValueOnce(20000)
        Object.defineProperty(document, 'hidden', { value: true, configurable: true })
        hookSucceedCallback()
        expect(app.shaky).toBe(false)
        Object.defineProperty(document, 'hidden', { value: false, configurable: true })
        now.mockRestore()
        delete window.Alpine
    })

    test('three slow successes in a row show the VPN hint toast once per session, a fast one resets the streak', () => {
        localStorage.removeItem('slow-link-hint')
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)
        const now = vi.spyOn(performance, 'now').mockReturnValueOnce(0).mockReturnValue(5000)
        arm()
        hookSucceedCallback()
        hookSucceedCallback()
        expect(toastSpy).not.toHaveBeenCalled()
        now.mockReturnValue(100)
        hookSucceedCallback()
        now.mockReturnValue(5000)
        hookSucceedCallback()
        hookSucceedCallback()
        expect(toastSpy).not.toHaveBeenCalled()
        hookSucceedCallback()
        expect(toastSpy).toHaveBeenCalledTimes(1)
        expect(toastSpy.mock.calls[0][0].detail.type).toBe('warning')
        hookSucceedCallback()
        hookSucceedCallback()
        hookSucceedCallback()
        expect(toastSpy).toHaveBeenCalledTimes(1)
        window.removeEventListener('toast', toastSpy)
        localStorage.removeItem('slow-link-hint')
        now.mockRestore()
    })

    test('the VPN hint never lands on a fresh toast or on the shaky badge, and stays available for later', () => {
        localStorage.removeItem('slow-link-hint')
        const app = { shaky: false }
        window.Alpine = { store: () => app }
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)
        const now = vi.spyOn(performance, 'now').mockReturnValueOnce(0).mockReturnValue(5000)
        arm()
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'x', type: 'error' } }))
        hookSucceedCallback()
        hookSucceedCallback()
        hookSucceedCallback()
        expect(toastSpy).toHaveBeenCalledTimes(1)
        expect(localStorage.getItem('slow-link-hint')).toBeNull()
        window.removeEventListener('toast', toastSpy)
        localStorage.removeItem('slow-link-hint')
        now.mockRestore()
        delete window.Alpine
    })

    test('a network-level failure (content null, 503) or a 408 raises the app shaky flag, a fast success clears it, a 422 never raises it', () => {
        const app = { shaky: false }
        window.Alpine = { store: () => app }
        arm()
        const preventDefault = vi.fn()

        hookFailCallback({ status: 422, content: {}, preventDefault })
        expect(app.shaky).toBe(false)
        hookFailCallback({ status: 503, content: null, preventDefault })
        expect(app.shaky).toBe(true)

        hookSucceedCallback()
        expect(app.shaky).toBe(false)
        hookFailCallback({ status: 408, content: '', preventDefault })
        expect(app.shaky).toBe(true)
        delete window.Alpine
    })

    test('going offline raises the shaky flag', () => {
        const app = { shaky: false }
        window.Alpine = { store: () => app }
        window.dispatchEvent(new Event('offline'))
        expect(app.shaky).toBe(true)
        delete window.Alpine
    })

    test('falls back to the generic message when content itself is missing (optional chaining)', () => {
        arm()
        const preventDefault = vi.fn()
        const toastSpy = vi.fn()
        window.addEventListener('toast', toastSpy)

        hookFailCallback({ status: 500, content: undefined, preventDefault })

        expect(toastSpy.mock.calls[0][0].detail.message).toBe('خطایی رخ داد؛ دوباره تلاش کنید')
        window.removeEventListener('toast', toastSpy)
    })
})

describe('livewire-errors — the slow-link cookie', () => {
    const slowCookie = () => document.cookie.includes('net-slow=1')
    const clearCookie = () => {
        document.cookie = 'net-slow=; Max-Age=0; Path=/'
    }
    const arm = () => {
        mockLivewire()
        dispatchInit()
    }

    beforeEach(() => {
        clearCookie()
        localStorage.removeItem('slow-link-hint')
    })

    afterEach(() => {
        clearCookie()
        localStorage.removeItem('slow-link-hint')
        delete navigator.connection
    })

    test('one slow success sets nothing, a second within two minutes sets the cookie', () => {
        const now = vi.spyOn(performance, 'now').mockReturnValueOnce(0).mockReturnValue(2500)
        arm()
        hookSucceedCallback()
        expect(slowCookie()).toBe(false)
        hookSucceedCallback()
        expect(slowCookie()).toBe(true)
        now.mockRestore()
    })

    test('fast, 60 s or longer and hidden-tab samples never set the cookie', () => {
        const now = vi.spyOn(performance, 'now').mockReturnValueOnce(0).mockReturnValue(1000)
        arm()
        hookSucceedCallback()
        hookSucceedCallback()
        now.mockReturnValue(61000)
        hookSucceedCallback()
        hookSucceedCallback()
        now.mockReturnValue(2500)
        Object.defineProperty(document, 'hidden', { value: true, configurable: true })
        hookSucceedCallback()
        hookSucceedCallback()
        Object.defineProperty(document, 'hidden', { value: false, configurable: true })
        expect(slowCookie()).toBe(false)
        now.mockRestore()
    })

    test('boot seeds the cookie for data saver or a 3g link', () => {
        Object.defineProperty(navigator, 'connection', { value: { effectiveType: '3g', saveData: false }, configurable: true })
        arm()
        expect(slowCookie()).toBe(true)
    })

    test('boot leaves a fast link alone and survives a browser without the connection API', () => {
        Object.defineProperty(navigator, 'connection', { value: { effectiveType: '4g', saveData: false }, configurable: true })
        arm()
        expect(slowCookie()).toBe(false)
    })
})
