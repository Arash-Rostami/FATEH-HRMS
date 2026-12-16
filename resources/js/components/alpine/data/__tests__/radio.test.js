import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import radio, { usableStream } from '../radio.js'

class MockAudio {
    constructor() {
        this.src = ''
        this.preload = ''
        this._listeners = {}
    }
    addEventListener(type, fn) {
        (this._listeners[type] ??= []).push(fn)
    }
    _fire(type) {
        (this._listeners[type] || []).forEach((fn) => fn())
    }
    play() { return Promise.resolve() }
    pause() { this._fire('pause') }
    removeAttribute(name) { if (name === 'src') this.src = '' }
    load() {}
}

class HangingAudio extends MockAudio {
    constructor() {
        super()
        this._pendingReject = null
    }
    play() {
        return new Promise((_, reject) => { this._pendingReject = reject })
    }
    load() {
        if (this._pendingReject) {
            const reject = this._pendingReject
            this._pendingReject = null
            reject(Object.assign(new Error('interrupted'), { name: 'AbortError' }))
        }
    }
}

beforeEach(() => {
    localStorage.clear()
    global.Audio = MockAudio
})

afterEach(() => {
    vi.restoreAllMocks()
    delete global.fetch
})

function okResponse(data) {
    return Promise.resolve({ ok: true, json: () => Promise.resolve(data) })
}

test.each([[NaN, 1], [5, 1], [-1, 0]])('normalizes stored and synced volume %s to %s', (value, expected) => {
    localStorage.setItem('r_state', JSON.stringify({ volume: value }))
    const c = radio('r')
    c.$watch = vi.fn()
    c.init()
    expect(c.volume).toBe(expected)
    c.volume = 0.5
    c._syncApply({ volume: value })
    expect(c.volume).toBe(expected)
    c.destroy()
})

test('permits only HTTPS station URLs on an HTTPS page', () => {
    expect(usableStream('http://example.test/radio', 'https:')).toBe(false)
    expect(usableStream('https://example.test/radio', 'https:')).toBe(true)
    expect(usableStream('http://example.test/radio', 'http:')).toBe(true)
})

test('a queued audio pause can finish after destroy releases the component reference', () => {
    const c = radio('r')
    c.setupAudio()
    const audio = c.audio
    vi.spyOn(audio, 'pause').mockImplementation(() => {})
    c.destroy()
    expect(() => audio._fire('pause')).not.toThrow()
})

describe('radio getters — statusClass / currentStationName / currentGenreLabel', () => {
    test('statusClass maps a known status string and falls back to the "آماده" class for an unknown one', () => {
        const c = radio('r')
        c.status = 'در حال پخش'
        expect(c.statusClass).toBe('bg-green-100 text-green-800')
        c.status = 'nonsense'
        expect(c.statusClass).toBe('bg-gray-100 text-gray-800')
    })

    test('currentStationName reports a placeholder with no selection, resolves the matching station, or "unknown" if not found', () => {
        const c = radio('r')
        expect(c.currentStationName).toBe('یک ایستگاه انتخاب کنید')

        c.stations = [{ name: 'Jazz24', url_resolved: 'u1' }]
        c.currentStationUrl = 'u1'
        expect(c.currentStationName).toBe('Jazz24')

        c.currentStationUrl = 'missing'
        expect(c.currentStationName).toBe('ایستگاه ناشناس')
    })

    test('currentGenreLabel resolves the Persian label or falls back to "جاز"', () => {
        const c = radio('r')
        expect(c.currentGenreLabel).toBe('جاز')
        c.currentGenre = 'lofi'
        expect(c.currentGenreLabel).toBe('لو-فای')
        c.currentGenre = 'unknown'
        expect(c.currentGenreLabel).toBe('جاز')
    })

    test('a restored station missing from the fetched list keeps showing its persisted name instead of "unknown"', () => {
        const c = radio('r')
        c.stations = [{ name: 'Other', url_resolved: 'u1' }]
        c.currentStationUrl = 'u-gone'
        c.stationName = 'Jazz24'
        expect(c.currentStationName).toBe('Jazz24')
    })
})

describe('radio station-name persistence', () => {
    test('selecting a station records its name and persists it alongside the url', () => {
        const c = radio('r')
        c.stations = [{ name: 'Jazz24', url_resolved: 'u1' }]
        c.setupAudio()

        c.handleStationChange('u1')

        expect(c.stationName).toBe('Jazz24')
        const saved = JSON.parse(localStorage.getItem('r_state'))
        expect(saved.stationName).toBe('Jazz24')
    })

    test('init restores the persisted name so the minimized pill shows the right station before the list loads', () => {
        localStorage.setItem('r_state', JSON.stringify({ genre: 'jazz', stationUrl: 'u1', stationName: 'Jazz24', minimized: true }))
        const c = radio('r')
        c.$watch = vi.fn()

        c.init()

        expect(c.minimized).toBe(true)
        expect(c.stationName).toBe('Jazz24')
        expect(c.currentStationName).toBe('Jazz24')
        expect(c.formattedDisplay).toBe('Jazz24')

        c.destroy()
    })
})

describe('radio.updateDisplay', () => {
    test('shows the current station name when one is selected, otherwise the raw status', () => {
        const c = radio('r')
        c.status = 'آماده'
        c.updateDisplay()
        expect(c.formattedDisplay).toBe('آماده')

        c.stations = [{ name: 'X', url_resolved: 'u' }]
        c.currentStationUrl = 'u'
        c.updateDisplay()
        expect(c.formattedDisplay).toBe('X')
    })
})

describe('radio.setVolume', () => {
    test('clamps to 0-1 and applies to the live audio element', () => {
        const c = radio('r')
        c.setupAudio()

        c.setVolume(0.4)
        expect(c.volume).toBe(0.4)
        expect(c.audio.volume).toBe(0.4)

        c.setVolume(5)
        expect(c.volume).toBe(1)

        c.setVolume(-2)
        expect(c.volume).toBe(0)
    })

    test('persists the volume so init restores it later', () => {
        const a = radio('r')
        a.setVolume(0.3)

        const b = radio('r')
        b.$watch = vi.fn()
        b.init()

        expect(b.volume).toBe(0.3)
        b.destroy()
    })

    test('setupAudio applies the already-restored volume to a freshly created audio element', () => {
        const c = radio('r')
        c.volume = 0.6
        c.setupAudio()
        expect(c.audio.volume).toBe(0.6)
    })
})

describe('radio.toggleMute / setVolumeFromY', () => {
    test('toggleMute remembers the previous volume and restores it on unmute', () => {
        const c = radio('r')
        c.setVolume(0.7)

        c.toggleMute()
        expect(c.volume).toBe(0)

        c.toggleMute()
        expect(c.volume).toBe(0.7)

        c.toggleMute()
        c.toggleMute()
        expect(c.volume).toBe(0.7)
    })

    test('unmuting with no remembered volume falls back to full volume', () => {
        const c = radio('r')
        c.volume = 0
        c.toggleMute()
        expect(c.volume).toBe(1)
    })

    test('setVolumeFromY maps the pointer Y to volume 1 at the track top and 0 at the bottom', () => {
        const c = radio('r')
        c.$refs = { volTrack: { getBoundingClientRect: () => ({ top: 100, bottom: 200, height: 100 }) } }

        c.setVolumeFromY({ clientY: 100 })
        expect(c.volume).toBe(1)

        c.setVolumeFromY({ clientY: 200 })
        expect(c.volume).toBe(0)

        c.setVolumeFromY({ clientY: 150 })
        expect(c.volume).toBeCloseTo(0.5)

        c.setVolumeFromY({ clientY: 40 })
        expect(c.volume).toBe(1)

        c.setVolumeFromY({ clientY: 260 })
        expect(c.volume).toBe(0)
    })

    test('setVolumeFromY is a no-op when the track ref is absent', () => {
        const c = radio('r')
        c.$refs = {}
        expect(() => c.setVolumeFromY({ clientY: 0 })).not.toThrow()
        expect(c.volume).toBe(1)
    })

    test('faPercent renders the volume percentage in Persian digits', () => {
        const c = radio('r')
        c.setVolume(0.65)
        expect(c.faPercent).toBe('۶۵')

        c.setVolume(1)
        expect(c.faPercent).toBe('۱۰۰')

        c.setVolume(0)
        expect(c.faPercent).toBe('۰')
    })
})

describe('radio.autoSkipOnFailure', () => {
    test('advances to the next station in the list and plays it', () => {
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()

        c.autoSkipOnFailure()

        expect(c.currentStationUrl).toBe('u2')
        expect(c.stationName).toBe('B')
    })

    test('wraps around to the first station after the last one', () => {
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u2'
        c.setupAudio()

        c.autoSkipOnFailure()

        expect(c.currentStationUrl).toBe('u1')
    })

    test('a failing station cascades once per station via the error event, then reports that playback is unavailable', async () => {
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
            { name: 'C', url_resolved: 'u3' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c.audio.play = () => Promise.reject(Object.assign(new Error('interrupted'), { name: 'AbortError' }))

        c.autoSkipOnFailure()
        expect(c.currentStationUrl).toBe('u2')

        c.audio._fire('error')
        expect(c.currentStationUrl).toBe('u3')

        c.audio._fire('error')
        expect(c.status).toBe('هیچ ایستگاهی آمادهٔ پخش نیست')
        expect(c.currentStationUrl).toBe('u3')
        expect(c._autoSkipAttempts).toBe(0)
    })

    test('a play rejection alone no longer advances the skip chain (single failure funnel)', async () => {
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c.audio.play = () => Promise.reject(new Error('unreachable'))

        c.autoSkipOnFailure()
        expect(c.currentStationUrl).toBe('u2')

        await Promise.resolve(); await Promise.resolve()

        expect(c.currentStationUrl).toBe('u2')
        expect(c._autoSkipAttempts).toBe(1)
    })

    test('a latent error while paused does not start the next station', () => {
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c._playIntent = false

        c.audio._fire('error')

        expect(c.currentStationUrl).toBe('u1')
        expect(c.status).toBe('پخش انجام نشد')
    })

    test('a successful play on a skipped station resets the attempt counter', () => {
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c._autoSkipAttempts = 1

        c.audio._fire('playing')

        expect(c._autoSkipAttempts).toBe(0)
    })

    test('the audio element "error" event triggers the skip cascade when playback was intended', () => {
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c._playIntent = true

        c.audio._fire('error')

        expect(c.currentStationUrl).toBe('u2')
    })

    test('is a no-op with an empty station list', () => {
        const c = radio('r')
        expect(() => c.autoSkipOnFailure()).not.toThrow()
        expect(c.currentStationUrl).toBe('')
    })
})

describe('radio.fetchStations — filtering, dedup, truncation', () => {
    test('filters out non-mp3/low-bitrate/failed-check/url-less stations, dedups case-insensitively (last wins), and truncates long names', async () => {
        const longName = 'A'.repeat(45)
        global.fetch = vi.fn(() => okResponse([
            { name: 'Alpha', url_resolved: 'u1', codec: 'MP3', lastcheckok: 1, bitrate: 128 },
            { name: 'alpha', url_resolved: 'u1b', codec: 'mp3', lastcheckok: 1, bitrate: 192 },
            { name: 'Quiet', url_resolved: 'u2', codec: 'mp3', lastcheckok: 1, bitrate: 32 },
            { name: 'BadCodec', url_resolved: 'u3', codec: 'aac', lastcheckok: 1, bitrate: 128 },
            { name: 'Failed', url_resolved: 'u4', codec: 'mp3', lastcheckok: 0, bitrate: 128 },
            { name: 'NoUrl', url_resolved: '', codec: 'mp3', lastcheckok: 1, bitrate: 128 },
            { name: longName, url_resolved: 'u5', codec: 'mp3', lastcheckok: 1, bitrate: 128 },
        ]))

        const c = radio('r')
        c.$nextTick = (fn) => fn()

        await c.fetchStations()

        const names = c.stations.map(s => s.name)
        expect(names).toContain('alpha')
        expect(names).not.toContain('Alpha')
        expect(names).not.toContain('Quiet')
        expect(names).not.toContain('BadCodec')
        expect(names).not.toContain('Failed')
        expect(names).not.toContain('NoUrl')
        expect(names).toContain('A'.repeat(40) + '...')
        expect(c.status).toBe('آماده')
    })

    test('auto-selects the first station and sets up audio when nothing was previously selected', async () => {
        global.fetch = vi.fn(() => okResponse([
            { name: 'First', url_resolved: 'u1', codec: 'mp3', lastcheckok: 1, bitrate: 128 },
        ]))
        const c = radio('r')
        c.$nextTick = (fn) => fn()

        await c.fetchStations()

        expect(c.currentStationUrl).toBe('u1')
        expect(c.audio).toBeInstanceOf(MockAudio)
    })

    test('when every endpoint/server attempt fails, falls back to the hardcoded list for the current genre (every catalog genre has a fallback, so status still reads "آماده")', async () => {
        global.fetch = vi.fn(() => Promise.resolve({ ok: false }))
        const c = radio('r')
        c.$nextTick = (fn) => fn()

        await c.fetchStations()

        expect(c.stations.map(s => s.stationuuid)).toEqual(['fb-jazz'])
        expect(c.status).toBe('آماده')
    })

    test('skips fetching entirely when stations are already loaded and no forced refetch is requested', async () => {
        global.fetch = vi.fn()
        const c = radio('r')
        c.stations = [{ name: 'Cached', url_resolved: 'u' }]

        await c.fetchStations(false)

        expect(global.fetch).not.toHaveBeenCalled()
    })

    test('a forced refetch while playing swaps to the first new station and resumes playback (genre switch keeps music going)', async () => {
        global.fetch = vi.fn(() => okResponse([{ name: 'New', url_resolved: 'u-new', codec: 'mp3', lastcheckok: 1, bitrate: 128 }]))
        const c = radio('r')
        c.$nextTick = (fn) => fn()
        c.stations = [{ name: 'Old', url_resolved: 'u-old' }]
        c.currentStationUrl = 'u-old'
        c.playing = true
        c.setupAudio()
        const playSpy = vi.spyOn(c.audio, 'play')

        await c.fetchStations(true)

        expect(c.stations.map(s => s.name)).toEqual(['New'])
        expect(c.currentStationUrl).toBe('u-new')
        expect(c.audio.src).toBe('u-new')
        expect(playSpy).toHaveBeenCalled()

        c.audio._fire('playing')
        expect(c.playing).toBe(true)
    })

    test('a fetch started while another is in flight loses to the newer one (latest wins)', async () => {
        let resolveFirst
        global.fetch = vi.fn()
            .mockImplementationOnce(() => new Promise((resolve) => { resolveFirst = resolve }))
            .mockImplementation(() => okResponse([{ name: 'New', url_resolved: 'u2', codec: 'mp3', lastcheckok: 1, bitrate: 128 }]))
        const c = radio('r')
        c.$nextTick = (fn) => fn()

        const first = c.fetchStations(true)
        const second = c.fetchStations(true)
        await second

        resolveFirst({ ok: true, json: () => Promise.resolve([{ name: 'Old', url_resolved: 'u1', codec: 'mp3', lastcheckok: 1, bitrate: 128 }]) })
        await first

        expect(c.stations.map(s => s.name)).toEqual(['New'])
        expect(c.currentStationUrl).toBe('u2')
    })
})

describe('radio.setupAudio — event wiring updates status/display/persistence', () => {
    test('playing/pause/ended/waiting/error events drive status, and only persist when a station is selected', () => {
        const c = radio('r')
        c.saveState = vi.fn()
        c.setupAudio()

        c.audio._fire('playing')
        expect(c.playing).toBe(true)
        expect(c.status).toBe('در حال پخش')
        expect(c.saveState).not.toHaveBeenCalled()

        c.currentStationUrl = 'u1'
        c.audio._fire('pause')
        expect(c.playing).toBe(false)
        expect(c.status).toBe('متوقف')
        expect(c.saveState).toHaveBeenCalled()

        c.audio._fire('waiting')
        expect(c.status).toBe('در حال آماده‌سازی پخش…')

        c.audio._fire('error')
        expect(c.status).toBe('پخش انجام نشد')
        expect(c.playing).toBe(false)
    })

    test('calling setupAudio twice reuses the same audio instance', () => {
        const c = radio('r')
        c.setupAudio()
        const first = c.audio
        c.setupAudio()
        expect(c.audio).toBe(first)
    })
})

describe('radio.handleStationChange', () => {
    test('is a no-op for an empty url', () => {
        const c = radio('r')
        c.handleStationChange('')
        expect(c.audio).toBeNull()
    })

    test('when the audio element already points at the same url, skips reconfiguring but still persists', () => {
        const c = radio('r')
        c.saveState = vi.fn()
        c.setupAudio()
        c.audio.src = 'u1'
        c.handleStationChange('u1')
        expect(c.saveState).toHaveBeenCalled()
    })

    test('switching while playing pauses, reloads, and resumes playback on the new url', async () => {
        const c = radio('r')
        c.playing = true
        c.setupAudio()
        const pauseSpy = vi.spyOn(c.audio, 'pause')
        const loadSpy = vi.spyOn(c.audio, 'load')
        const playSpy = vi.spyOn(c.audio, 'play')

        c.handleStationChange('u2')
        await Promise.resolve()

        expect(pauseSpy).toHaveBeenCalled()
        expect(c.audio.src).toBe('u2')
        expect(loadSpy).toHaveBeenCalled()
        expect(playSpy).toHaveBeenCalled()
    })

    test('a rejected play() sets an error status and stops playback', async () => {
        const c = radio('r')
        c.playing = true
        c.setupAudio()
        c.audio.play = vi.fn(() => Promise.reject(new Error('x')))

        c.handleStationChange('u3')
        await new Promise((resolve) => setTimeout(resolve, 0))

        expect(c.status).toBe('پخش انجام نشد')
        expect(c.playing).toBe(false)
    })
})

describe('radio.nextStation', () => {
    test('is a no-op with no stations', () => {
        const c = radio('r')
        c.nextStation()
        expect(c.currentStationUrl).toBe('')
    })

    test('advances to the next station and wraps around at the end', () => {
        const c = radio('r')
        c.stations = [{ url_resolved: 'u1' }, { url_resolved: 'u2' }]
        c.currentStationUrl = 'u1'
        c.nextStation()
        expect(c.currentStationUrl).toBe('u2')
        c.nextStation()
        expect(c.currentStationUrl).toBe('u1')
    })

    test('starts at the first station when nothing was previously selected', () => {
        const c = radio('r')
        c.stations = [{ url_resolved: 'u1' }, { url_resolved: 'u2' }]
        c.nextStation()
        expect(c.currentStationUrl).toBe('u1')
    })
})

describe('radio.prevStation', () => {
    test('is a no-op with no stations', () => {
        const c = radio('r')
        c.prevStation()
        expect(c.currentStationUrl).toBe('')
    })

    test('goes back one station and wraps around at the start', () => {
        const c = radio('r')
        c.stations = [{ url_resolved: 'u1' }, { url_resolved: 'u2' }]
        c.currentStationUrl = 'u2'
        c.prevStation()
        expect(c.currentStationUrl).toBe('u1')
        c.prevStation()
        expect(c.currentStationUrl).toBe('u2')
    })

    test('starts at the first station when nothing was previously selected', () => {
        const c = radio('r')
        c.stations = [{ url_resolved: 'u1' }, { url_resolved: 'u2' }]
        c.prevStation()
        expect(c.currentStationUrl).toBe('u1')
    })
})

describe('radio.togglePlay', () => {
    test('is a no-op with no audio element or no selected station', () => {
        const c = radio('r')
        expect(() => c.togglePlay()).not.toThrow()
    })

    test('pauses when already playing', () => {
        const c = radio('r')
        c.currentStationUrl = 'u1'
        c.setupAudio()
        const pauseSpy = vi.spyOn(c.audio, 'pause')
        c.playing = true
        c.togglePlay()
        expect(pauseSpy).toHaveBeenCalled()
    })

    test('loads the current station into the audio element if not already set, then plays', () => {
        const c = radio('r')
        c.currentStationUrl = 'u1'
        c.setupAudio()
        const loadSpy = vi.spyOn(c.audio, 'load')
        const playSpy = vi.spyOn(c.audio, 'play')

        c.togglePlay()

        expect(c.audio.src).toBe('u1')
        expect(loadSpy).toHaveBeenCalled()
        expect(playSpy).toHaveBeenCalled()
    })

    test('a rejected play() sets an error status', async () => {
        const c = radio('r')
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c.audio.play = vi.fn(() => Promise.reject(new Error('x')))

        c.togglePlay()
        await new Promise((resolve) => setTimeout(resolve, 0))

        expect(c.status).toBe('پخش انجام نشد')
        expect(c.playing).toBe(false)
    })
})

describe('radio.copyCurrentStation', () => {
    test('copies the station url when selected, falling back to the formatted display, and is a no-op with neither', () => {
        const c = radio('r')
        c.copyText = vi.fn()
        c.copyCurrentStation()
        expect(c.copyText).not.toHaveBeenCalled()

        c.formattedDisplay = 'آماده'
        c.copyCurrentStation()
        expect(c.copyText).toHaveBeenCalledWith('آماده', 'با موفقیت کپی شد.')

        c.currentStationUrl = 'u1'
        c.copyCurrentStation()
        expect(c.copyText).toHaveBeenCalledWith('u1', 'با موفقیت کپی شد.')
    })
})

describe('radio.minimize / restore / closeModal', () => {
    test('minimize/restore flip open+minimized and persist', () => {
        const c = radio('r')
        c.saveState = vi.fn()
        c.minimize()
        expect(c.minimized).toBe(true)
        expect(c.open).toBe(false)
        c.restore()
        expect(c.minimized).toBe(false)
        expect(c.open).toBe(true)
        expect(c.saveState).toHaveBeenCalledTimes(2)
    })

    test('closeModal pauses playback if playing, resets selection, and clears persisted state', () => {
        const c = radio('r')
        c.setupAudio()
        const pauseSpy = vi.spyOn(c.audio, 'pause')
        c.playing = true
        c.currentStationUrl = 'u1'
        localStorage.setItem('r_state', JSON.stringify({ stationUrl: 'u1' }))

        c.closeModal()

        expect(pauseSpy).toHaveBeenCalled()
        expect(c.currentStationUrl).toBe('')
        expect(c.open).toBe(false)
        expect(localStorage.getItem('r_state')).toBeNull()
    })
})

describe('radio.init / destroy', () => {
    test('restores genre/stationUrl/minimized from persisted state and reacts to a global "radio" open event', async () => {
        localStorage.setItem('r_state', JSON.stringify({ genre: 'lofi', stationUrl: 'u1', minimized: true }))
        global.fetch = vi.fn(() => okResponse([]))

        const c = radio('r')
        c.$watch = vi.fn()
        c.init()

        expect(c.currentGenre).toBe('lofi')
        expect(c.currentStationUrl).toBe('u1')
        expect(c.minimized).toBe(true)

        window.dispatchEvent(new Event('radio'))
        expect(c.open).toBe(true)
        expect(c.minimized).toBe(false)

        c.destroy()
    })

    test('Escape closes the panel only while it is open', () => {
        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        c.minimize = vi.fn()

        c.open = false
        window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))
        expect(c.minimize).not.toHaveBeenCalled()

        c.open = true
        const esc = new KeyboardEvent('keydown', { key: 'Escape', cancelable: true })
        window.dispatchEvent(esc)
        expect(c.minimize).toHaveBeenCalled()
        expect(esc.defaultPrevented).toBe(true)

        c.destroy()
    })

    test('destroy removes window listeners and tears down the audio element', () => {
        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        c.setupAudio()
        const pauseSpy = vi.spyOn(c.audio, 'pause')

        c.destroy()

        expect(pauseSpy).toHaveBeenCalled()
        expect(c.audio).toBeNull()

        window.dispatchEvent(new Event('radio'))
        expect(c.open).toBe(false)
    })
})

describe('radio resume-on-load + stall-timeout skip (2026-12-10)', () => {
    test('a saved playing flag of false never resumes on init (no audio element created)', () => {
        localStorage.setItem('r_state', JSON.stringify({ genre: 'jazz', stationUrl: 'u1', playing: false }))
        const c = radio('r')
        c.$watch = vi.fn()

        c.init()

        expect(c.audio).toBeNull()
        expect(c._playIntent).toBe(false)
        c.destroy()
    })

    test('the playing flag persists in saveState', () => {
        const c = radio('r')
        c._isLeader = true
        c.currentStationUrl = 'u1'
        c.playing = true
        c.saveState()
        expect(JSON.parse(localStorage.getItem('r_state')).playing).toBe(true)

        c.playing = false
        c.saveState()
        expect(JSON.parse(localStorage.getItem('r_state')).playing).toBe(false)
    })

    test('a completing station fetch during a silent armed resume never wipes the persisted resume flag', async () => {
        localStorage.setItem('r_state', JSON.stringify({ genre: 'jazz', stationUrl: 'u1', stationName: 'A', resume: true }))
        global.fetch = vi.fn(() => okResponse([{ name: 'A', url_resolved: 'u1', stationuuid: 's1', codec: 'mp3', lastcheckok: 1, bitrate: 128 }]))
        const flush = () => new Promise((r) => setTimeout(r, 0))

        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        expect(c._resumeGesture).not.toBeNull()

        await flush(); await flush()
        expect(c.stations.length).toBe(1)
        const saved = JSON.parse(localStorage.getItem('r_state'))
        expect(saved.resume).toBe(true)
        expect(saved.playing).toBe(false)

        c.destroy()
    })

    test('a pre-snapshot follower state write preserves the persisted playing flag (never pauses the leader)', () => {
        localStorage.setItem('r_state', JSON.stringify({ playing: true, stationUrl: 'u1' }))
        const c = radio('r')
        c._isLeader = false
        c._channel = { postMessage: () => {}, close() {} }

        c.minimize()

        expect(c.minimized).toBe(true)
        expect(JSON.parse(localStorage.getItem('r_state')).playing).toBe(true)
    })

    test('a saved playing state stays silent on load and resumes the saved station on the first user click', () => {
        localStorage.setItem('r_state', JSON.stringify({ genre: 'jazz', stationUrl: 'u1', stationName: 'Jazz24', playing: true }))
        global.fetch = vi.fn(() => new Promise(() => {}))

        const c = radio('r')
        c.$watch = vi.fn()
        c.init()

        expect(c.minimized).toBe(true)
        expect(c.playing).toBe(false)
        expect(c._playIntent).toBe(false)
        expect(c.status).toBe('متوقف')
        expect(c._resumeGesture).not.toBeNull()

        window.dispatchEvent(new MouseEvent('pointerup'))
        expect(c._playIntent).toBe(true)
        expect(c.audio.src).toBe('u1')

        c.destroy()
    })

    test('an autoplay-blocked play stays paused and re-arms the one-shot gesture retry, with no listener left after destroy', async () => {
        class BlockedAudio extends MockAudio {
            play() { return Promise.reject(Object.assign(new Error('blocked'), { name: 'NotAllowedError' })) }
        }
        global.Audio = BlockedAudio
        const c = radio('r')
        c.currentStationUrl = 'u1'
        c.setupAudio()

        c.togglePlay()
        await Promise.resolve(); await Promise.resolve(); await Promise.resolve()

        expect(c.playing).toBe(false)
        expect(c._playIntent).toBe(false)
        expect(c.status).toBe('متوقف')
        expect(c._resumeGesture).not.toBeNull()

        window.dispatchEvent(new MouseEvent('pointerup'))
        await Promise.resolve(); await Promise.resolve(); await Promise.resolve()
        expect(c._playIntent).toBe(false)
        expect(c._resumeGesture).not.toBeNull()

        c.destroy()
        expect(c._resumeGesture).toBeNull()
    })

    test('closeModal disarms the armed resume gesture so a closed radio cannot come back on a stray click', () => {
        localStorage.setItem('r_state', JSON.stringify({ stationUrl: 'u1', playing: true }))
        global.fetch = vi.fn(() => new Promise(() => {}))

        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        expect(c._resumeGesture).not.toBeNull()

        c.closeModal()
        expect(c._resumeGesture).toBeNull()
        expect(c.currentStationUrl).toBe('')

        window.dispatchEvent(new MouseEvent('pointerup'))
        expect(c._playIntent).toBe(false)
        expect(c.playing).toBe(false)
    })

    test('a stalled stream (no error event, no playing) skips to the next station after the timeout, and success clears the timer', () => {
        vi.useFakeTimers()
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()

        c.togglePlay()
        expect(c.currentStationUrl).toBe('u1')

        vi.advanceTimersByTime(6000)
        expect(c.currentStationUrl).toBe('u2')
        expect(c.status).toBe('پخش انجام نشد')
        expect(c._playIntent).toBe(true)

        c.audio._fire('playing')
        expect(c.playing).toBe(true)
        expect(c._stallTimer).toBeNull()

        vi.advanceTimersByTime(60000)
        expect(c.currentStationUrl).toBe('u2')

        c.destroy()
        vi.useRealTimers()
    })

    test('the stall chain gives up after exactly one pass through the list', () => {
        vi.useFakeTimers()
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()

        c.togglePlay()
        vi.advanceTimersByTime(6000)
        expect(c.currentStationUrl).toBe('u2')
        vi.advanceTimersByTime(6000)
        expect(c.status).toBe('هیچ ایستگاهی آمادهٔ پخش نیست')
        expect(c.currentStationUrl).toBe('u2')
        expect(c._stallTimer).toBeNull()

        c.destroy()
        vi.useRealTimers()
    })

    test('closeModal clears a pending stall timer and the play intent so no skip fires afterwards', () => {
        vi.useFakeTimers()
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c.togglePlay()

        c.closeModal()
        expect(c._stallTimer).toBeNull()
        expect(c._playIntent).toBe(false)

        vi.advanceTimersByTime(60000)
        expect(c.currentStationUrl).toBe('')

        c.destroy()
        vi.useRealTimers()
    })

    test('a stale pending play() rejection (aborted by the next load) cannot clear the NEW station\'s stall timer', async () => {
        vi.useFakeTimers()
        global.Audio = HangingAudio
        const c = radio('r')
        c.stations = [
            { name: 'A', url_resolved: 'u1' },
            { name: 'B', url_resolved: 'u2' },
        ]
        c.currentStationUrl = 'u1'
        c.setupAudio()

        c.togglePlay()
        vi.advanceTimersByTime(6000)
        expect(c.currentStationUrl).toBe('u2')
        await Promise.resolve()

        vi.advanceTimersByTime(6000)
        expect(c.status).toBe('هیچ ایستگاهی آمادهٔ پخش نیست')
        expect(c._stallTimer).toBeNull()

        c.destroy()
        vi.useRealTimers()
    })

    test('destroy() pauses without wiping the persisted playing flag (teardown pause is not a user pause)', () => {
        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        c.currentStationUrl = 'u1'
        c.playing = true
        c.setupAudio()
        c.saveState()
        expect(JSON.parse(localStorage.getItem('r_state')).playing).toBe(true)

        c.destroy()
        expect(JSON.parse(localStorage.getItem('r_state')).playing).toBe(true)
    })
})

describe('radio cross-tab sync (2026-12-10)', () => {
    const pendingFetch = () => { global.fetch = vi.fn(() => new Promise(() => {})) }

    const fakeChannel = (sent = []) => ({ postMessage: (m) => sent.push(m), close() {} })

    test('a follower never creates an audio element: setupAudio is gated on leadership', () => {
        const c = radio('r')
        c._channel = fakeChannel()
        c._isLeader = false
        c.currentStationUrl = 'u1'
        c.setupAudio()
        expect(c.audio).toBeNull()

        c._isLeader = true
        c.setupAudio()
        expect(c.audio).toBeInstanceOf(MockAudio)
    })

    test('a follower togglePlay sends an explicit play/pause command and mirrors optimistically', () => {
        const sent = []
        const c = radio('r')
        c._isLeader = false
        c._channel = fakeChannel(sent)

        c.togglePlay()
        expect(sent).toEqual([{ t: 'cmd', c: 'play', p: null }])
        expect(c.playing).toBe(true)
        expect(c.status).toBe('در حال پخش')

        c.togglePlay()
        expect(sent[1]).toEqual({ t: 'cmd', c: 'pause', p: null })
        expect(c.playing).toBe(false)
    })

    test('follower next/prev become commands resolved by the leader, never locally', () => {
        const sent = []
        const c = radio('r')
        c._isLeader = false
        c._channel = fakeChannel(sent)
        c.nextStation()
        c.prevStation()
        expect(sent.map((m) => m.c)).toEqual(['next', 'prev'])
    })

    test('a leader snapshot mirrors fully onto a follower without creating audio', () => {
        const c = radio('r')
        c._isLeader = false
        c._channel = fakeChannel()

        c._onMessage({ t: 'snap', s: { stationUrl: 'u9', stationName: 'X', playing: true, minimized: true, volume: 0.4, genre: 'pop' } })

        expect(c._sawLeader).toBe(true)
        expect(c.currentStationUrl).toBe('u9')
        expect(c.stationName).toBe('X')
        expect(c.playing).toBe(true)
        expect(c.minimized).toBe(true)
        expect(c.volume).toBe(0.4)
        expect(c.currentGenre).toBe('pop')
        expect(c.stations).toEqual([])
        expect(c.audio).toBeNull()
    })

    test('the leader executes play/pause/next/genre commands', () => {
        const c = radio('r')
        c._isLeader = true
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c.stations = [{ name: 'A', url_resolved: 'u1' }, { name: 'B', url_resolved: 'u2' }]
        c.currentGenre = 'jazz'

        c._onMessage({ t: 'cmd', c: 'play' })
        expect(c._playIntent).toBe(true)

        c.audio._fire('playing')
        expect(c.playing).toBe(true)

        c._onMessage({ t: 'cmd', c: 'next' })
        expect(c.currentStationUrl).toBe('u2')

        c._onMessage({ t: 'cmd', c: 'genre', p: 'pop' })
        expect(c.currentGenre).toBe('pop')

        c._onMessage({ t: 'cmd', c: 'pause' })
        expect(c.playing).toBe(false)
    })

    test('only the leader broadcasts snapshots from saveState', () => {
        const sent = []
        const lead = radio('r')
        lead._isLeader = true
        lead._channel = fakeChannel(sent)
        lead.currentStationUrl = 'u1'
        lead.playing = true
        lead.saveState()
        expect(sent.length).toBe(1)
        expect(sent[0].t).toBe('snap')
        expect(sent[0].s.playing).toBe(true)

        const follower = radio('r')
        follower._isLeader = false
        follower._channel = fakeChannel(sent)
        follower.saveState()
        expect(sent.length).toBe(1)
    })

    test('an incoming playing:true never auto-starts the leader (live play flows only through commands); playing:false pauses it', () => {
        const c = radio('r')
        c._isLeader = true
        c.currentStationUrl = 'u1'
        c.setupAudio()

        c._syncApply({ playing: true })
        expect(c.playing).toBe(false)
        expect(c._playIntent).toBe(false)

        c.audio._fire('playing')
        expect(c.playing).toBe(true)

        c._syncApply({ playing: false })
        expect(c.playing).toBe(false)
        expect(c._playIntent).toBe(false)
    })

    test('a storage null (close in another tab) resets this tab without resurrecting the key', () => {
        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        c.playing = true
        c.currentStationUrl = 'u1'
        c.open = true

        c._storageListener({ key: 'r_state', newValue: null })

        expect(c.playing).toBe(false)
        expect(c.currentStationUrl).toBe('')
        expect(c.open).toBe(false)
        expect(c._resumeGesture).toBeNull()
        expect(localStorage.getItem('r_state')).toBeNull()

        c.destroy()
    })

    test('promotion continues playback only after another leader was observed; the initial grant stays silent', () => {
        pendingFetch()
        localStorage.setItem('r_state', JSON.stringify({ stationUrl: 'u1', stationName: 'A', playing: true }))

        const c = radio('r')
        c._sawLeader = false
        c._onLeader()
        expect(c.playing).toBe(false)
        expect(c._playIntent).toBe(false)
        expect(c.currentStationUrl).toBe('u1')

        c._sawLeader = true
        c._onLeader()
        expect(c.playing).toBe(false)
        expect(c._playIntent).toBe(true)

        c.destroy()
    })

    test('with Web Locks the tab queues as a follower until granted, and destroy aborts the request', () => {
        pendingFetch()
        const requests = []
        Object.defineProperty(navigator, 'locks', {
            configurable: true,
            value: { request: (name, opts, cb) => { requests.push({ name, opts, cb }); return Promise.resolve() } },
        })

        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        expect(c._isLeader).toBe(false)
        expect(requests.length).toBe(1)
        expect(requests[0].name).toBe('radio-leader:r')

        requests[0].cb()
        expect(c._isLeader).toBe(true)

        c.destroy()
        expect(requests[0].opts.signal.aborted).toBe(true)

        delete navigator.locks
    })

    test('without the Web Locks API the tool leads alone (single-tab semantics preserved)', () => {
        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        expect(c._isLeader).toBe(true)
        c.destroy()
    })

    test('a media start clears the play intent, timer and audio source so the radio cannot come back over the media', () => {
        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c._playIntent = true
        c.playing = true

        window.dispatchEvent(new CustomEvent('media:state', { detail: { playing: true } }))

        expect(c._playIntent).toBe(false)
        expect(c._stallTimer).toBeNull()
        expect(c.audio.src).toBe('')
        expect(c.playing).toBe(false)

        c.destroy()
    })

    test('a media start also cancels a still-connecting radio (pending intent, not yet playing)', () => {
        const c = radio('r')
        c.$watch = vi.fn()
        c.init()
        c.currentStationUrl = 'u1'
        c.setupAudio()
        c._playIntent = true

        window.dispatchEvent(new CustomEvent('media:state', { detail: { playing: true } }))

        expect(c._playIntent).toBe(false)
        expect(c.audio.src).toBe('')

        c.destroy()
    })

    test('restore() refills an empty station list so the dock-opened picker is never blank after a takeover', () => {
        global.fetch = vi.fn(() => okResponse([{ name: 'A', url_resolved: 'u1', stationuuid: 's1', codec: 'mp3', lastcheckok: 1, bitrate: 128 }]))
        const c = radio('r')

        c.restore()

        expect(c.open).toBe(true)
        expect(c.minimized).toBe(false)
        expect(global.fetch).toHaveBeenCalled()
    })

    test('the give-up branch pauses the pending stream so a late response cannot start playback', () => {
        vi.useFakeTimers()
        global.Audio = HangingAudio
        const c = radio('r')
        c.stations = [{ name: 'A', url_resolved: 'u1' }]
        c.currentStationUrl = 'u1'
        c.setupAudio()
        const pauseSpy = vi.spyOn(c.audio, 'pause')

        c.togglePlay()
        vi.advanceTimersByTime(6000)

        expect(c.status).toBe('هیچ ایستگاهی آمادهٔ پخش نیست')
        expect(pauseSpy).toHaveBeenCalled()
        expect(c._playIntent).toBe(false)
        expect(c._stallTimer).toBeNull()

        c.destroy()
        vi.useRealTimers()
    })

    test('the resume gesture ignores taps that land on the radio UI itself (the control owns the interaction)', () => {
        const sent = []
        const c = radio('r')
        c._isLeader = false
        c._channel = fakeChannel(sent)
        c._armResumeOnGesture()

        const root = document.createElement('div')
        root.setAttribute('x-data', "radio('r')")
        document.body.appendChild(root)
        root.dispatchEvent(new MouseEvent('pointerup', { bubbles: true }))
        document.body.removeChild(root)

        expect(sent).toEqual([])
        expect(c._resumeGesture).not.toBeNull()

        window.dispatchEvent(new MouseEvent('pointerup'))
        expect(sent.map((m) => m.c)).toEqual(['play'])
    })

    test('promotion continues only genuine on-air playback; a silent pending resume transfers as an armed gesture', () => {
        pendingFetch()
        localStorage.setItem('r_state', JSON.stringify({ stationUrl: 'u1', stationName: 'A', playing: false, resume: true }))
        const c = radio('r')
        c._sawLeader = true

        c._onLeader()

        expect(c._playIntent).toBe(false)
        expect(c.audio).toBeNull()
        expect(c._resumeGesture).not.toBeNull()
        expect(c.minimized).toBe(true)

        c.destroy()
    })

    test('closing during an in-flight station lookup cancels the late response (no resurrection)', async () => {
        let resolveFetch
        global.fetch = vi.fn(() => new Promise((r) => { resolveFetch = r }))
        const c = radio('r')
        c.$nextTick = (fn) => fn()

        const pending = c.fetchStations(false)
        c.closeModal()
        resolveFetch({ ok: true, json: () => Promise.resolve([{ name: 'A', url_resolved: 'u1', stationuuid: 's1', codec: 'mp3', lastcheckok: 1, bitrate: 128 }]) })
        await pending
        await new Promise((r) => setTimeout(r, 0))

        expect(c.currentStationUrl).toBe('')
        expect(c.stations).toEqual([])
        expect(localStorage.getItem('r_state')).toBeNull()
    })
})
