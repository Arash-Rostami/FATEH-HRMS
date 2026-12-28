import { describe, expect, test, vi, beforeEach, afterEach } from 'vitest'
import voiceRecordMixin from '../voiceRecord.js'
import { attachFiles } from '../pasteImage.js'

vi.mock('../pasteImage.js', () => ({ attachFiles: vi.fn(() => true) }))

let tracks
let getUserMedia

class FakeRecorder {
    static isTypeSupported = (type) => type === 'audio/mp4'

    state = 'inactive'

    start() {
        this.state = 'recording'
    }

    stop() {
        this.state = 'inactive'
        this.ondataavailable({ data: new Blob(['audio']) })
        this.onstop()
    }
}

const stream = () => ({ getTracks: () => tracks })
const mixin = () => Object.assign(voiceRecordMixin(), {
    toast: vi.fn(),
    sendMessage: vi.fn(),
    uploading: 0,
    $wire: { activeUserId: 1, composer: { body: '', attachments: [] } },
})

async function record(c, end = () => c.stopRecording(true)) {
    attachFiles.mockImplementationOnce(() => { c.uploading = 1; return true })
    await c.startRecording('x')
    vi.advanceTimersByTime(2000)
    end()
    c.$wire.composer.attachments = ['voice']
}

const upload = (event) => document.getElementById('x').dispatchEvent(new Event(`livewire-upload-${event}`))

describe('voiceRecord', () => {
    beforeEach(() => {
        vi.useFakeTimers()
        attachFiles.mockClear()
        document.body.innerHTML = '<input id="x"><input id="composer-attachments">'
        tracks = [{ stop: vi.fn() }]
        getUserMedia = vi.fn(() => Promise.resolve(stream()))
        vi.stubGlobal('MediaRecorder', FakeRecorder)
        Object.defineProperty(navigator, 'mediaDevices', { configurable: true, value: { getUserMedia: (...a) => getUserMedia(...a) } })
    })

    afterEach(() => {
        vi.useRealTimers()
        vi.unstubAllGlobals()
    })

    test('stopping stages one voice file and releases the microphone', async () => {
        const c = mixin()
        await c.startRecording('composer-attachments')
        vi.advanceTimersByTime(2000)
        c.stopRecording()
        c.stopRecording()

        expect(attachFiles).toHaveBeenCalledTimes(1)
        const [[file], inputId] = attachFiles.mock.calls[0]
        expect(file.name).toMatch(/^voice-message-2s-\d+\.m4a$/)
        expect(inputId).toBe('composer-attachments')
        expect(tracks[0].stop).toHaveBeenCalled()
        expect(c.recording).toBe(false)
    })

    test('discarding or a recording under one second stages nothing', async () => {
        const c = mixin()
        await c.startRecording('x')
        vi.advanceTimersByTime(2000)
        c.discardRecording()
        await c.startRecording('x')
        c.stopRecording()

        expect(attachFiles).not.toHaveBeenCalled()
        expect(c.recording).toBe(false)
    })

    test('the send button sends once the upload finishes', async () => {
        const c = mixin()
        await record(c)
        expect(c.sendMessage).not.toHaveBeenCalled()
        expect(c.autoSending).toBe(true)
        upload('finish')
        upload('finish')

        expect(c.sendMessage).toHaveBeenCalledTimes(1)
        await vi.advanceTimersByTimeAsync(0)
        expect(c.autoSending).toBe(false)
    })

    test('nothing auto-sends with typed text, a failed upload, another chat or a self-ended recording', async () => {
        const typed = mixin()
        typed.$wire.composer.body = 'draft'
        await record(typed)
        upload('finish')

        const failed = mixin()
        await record(failed)
        upload('error')
        upload('finish')

        const moved = mixin()
        await record(moved)
        moved.$wire.activeUserId = 2
        upload('finish')

        const cutOff = mixin()
        const recorder = vi.spyOn(FakeRecorder.prototype, 'start')
        await record(cutOff, () => recorder.mock.contexts.at(-1).stop())
        upload('finish')
        recorder.mockRestore()

        const replied = mixin()
        await record(replied)
        replied.replyingTo = { id: 9 }
        upload('finish')

        const stopped = mixin()
        await record(stopped, () => stopped.stopRecording())
        upload('finish')

        const queued = mixin()
        await record(queued)
        upload('start')
        upload('finish')

        const dropped = mixin()
        await record(dropped)
        dropped.discardRecording()
        upload('finish')

        const lateText = mixin()
        document.body.innerHTML = '<footer><textarea></textarea><input id="x"></footer>'
        await record(lateText)
        document.querySelector('textarea').value = 'draft'
        upload('finish')

        for (const c of [typed, failed, moved, cutOff, replied, stopped, queued, dropped, lateText]) expect(c.sendMessage).not.toHaveBeenCalled()
    })

    test('a channel recording sends to its own channel only', async () => {
        const channel = () => {
            const c = mixin()
            const state = { activeChannelId: 1, composer: { body: '', attachments: [] } }
            c.$wire = new Proxy(state, { get: (target, key) => key in target ? target[key] : () => {} })
            return c
        }
        const stayed = channel()
        await record(stayed)
        upload('finish')

        const left = channel()
        await record(left)
        left.$wire.activeChannelId = 2
        upload('finish')

        expect(stayed.sendMessage).toHaveBeenCalledTimes(1)
        expect(left.sendMessage).not.toHaveBeenCalled()
    })

    test('a removed composer releases the microphone and stages nothing', async () => {
        const c = mixin()
        await c.startRecording('x')
        document.body.innerHTML = ''
        vi.advanceTimersByTime(1000)

        expect(tracks[0].stop).toHaveBeenCalled()
        expect(attachFiles).not.toHaveBeenCalled()
        expect(c.recording).toBe(false)
    })

    test('permission granted after a discard closes the stream', async () => {
        let grant
        getUserMedia = vi.fn(() => new Promise((resolve) => { grant = resolve }))
        const c = mixin()
        const pending = c.startRecording('x')
        c.discardRecording()
        grant(stream())
        await pending

        expect(tracks[0].stop).toHaveBeenCalled()
        expect(c.recording).toBe(false)
    })

    test('a denied microphone shows a toast and unlocks the composer', async () => {
        getUserMedia = vi.fn(() => Promise.reject(new Error('NotAllowedError')))
        const c = mixin()
        await c.startRecording('x')

        expect(c.toast).toHaveBeenCalledWith(expect.any(String), 'error')
        expect(c.recording).toBe(false)
    })
})
