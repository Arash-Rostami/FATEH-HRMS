import { describe, expect, test, vi } from 'vitest'
import initVoicePlayer, { forgetRecordings, rememberRecording } from '../voice-player.js'

initVoicePlayer()

describe('voice player', () => {
    test('starting one recording pauses the others and the speed button cycles', () => {
        document.body.innerHTML = '<div data-voice data-secs="6"><audio></audio><button data-voice-play></button><button data-voice-speed>۱×</button>'
            + '<input type="range" data-voice-seek><span data-voice-time></span><span data-voice-icon="play"></span><span data-voice-icon="pause"></span></div><audio></audio>'
        const [first, second] = document.querySelectorAll('audio')
        const pauseFirst = vi.spyOn(first, 'pause').mockImplementation(() => {})
        const pauseSecond = vi.spyOn(second, 'pause').mockImplementation(() => {})
        const button = document.querySelector('[data-voice-speed]')
        const play = vi.spyOn(first, 'play').mockResolvedValue()

        document.querySelector('[data-voice-play]').click()
        expect(play).toHaveBeenCalled()
        first.dispatchEvent(new Event('timeupdate'))
        expect(document.querySelector('[data-voice-time]').textContent).toBe('۰۰:۰۶')

        second.dispatchEvent(new Event('play'))
        expect(pauseFirst).toHaveBeenCalled()
        expect(pauseSecond).not.toHaveBeenCalled()

        const paused = vi.fn()
        window.addEventListener('audio-pause-request', paused)
        first.dispatchEvent(new Event('play'))
        expect(paused).toHaveBeenCalled()

        URL.createObjectURL = vi.fn(() => 'blob:local')
        rememberRecording(new File(['a'], 'voice-message-6s-1.weba'))
        URL.createObjectURL = vi.fn(() => 'blob:other')
        rememberRecording(new File(['bb'], 'voice-message-6s-1.weba'))
        for (const n of [2, 3, 4, 5, 6, 7]) rememberRecording(new File(['a'], `voice-message-6s-${n}.weba`))
        document.querySelector('[data-voice]').dataset.name = 'voice-message-6s-1.weba:1'
        document.querySelector('[data-voice-play]').click()
        expect(first.getAttribute('src')).toBe('blob:local')

        const heard = vi.fn()
        first.closest('[data-voice]').addEventListener('voice-listened', heard)
        first.dispatchEvent(new Event('playing'))
        first.dispatchEvent(new Event('playing'))
        expect(heard).toHaveBeenCalledTimes(1)

        URL.revokeObjectURL = vi.fn()
        forgetRecordings()
        expect(URL.revokeObjectURL).toHaveBeenCalledWith('blob:local')

        for (const [rate, label] of [[1.5, '۱٫۵×'], [2, '۲×'], [1, '۱×']]) {
            button.click()
            expect([first.playbackRate, button.textContent]).toEqual([rate, label])
        }
    })
})
