const RATES = [1, 1.5, 2];
const LABELS = ['۱×', '۱٫۵×', '۲×'];

const clock = (secs) => [Math.floor(secs / 60), Math.floor(secs % 60)]
    .map((n) => n.toLocaleString('fa-IR', { minimumIntegerDigits: 2 }))
    .join(':');

const recordings = new Map();

export function rememberRecording(file) {
    const key = `${file.name}:${file.size}`;
    if (recordings.has(key)) URL.revokeObjectURL?.(recordings.get(key));
    recordings.set(key, URL.createObjectURL?.(file));
}

export function forgetRecordings() {
    recordings.forEach((url) => URL.revokeObjectURL?.(url));
    recordings.clear();
}

const length = (box, audio) => (Number.isFinite(audio.duration) && audio.duration) || Number(box.dataset.secs) || 0;

function render(audio) {
    const box = audio.closest('[data-voice]');
    if (!box) return;
    const secs = length(box, audio);
    box.querySelector('[data-voice-seek]').disabled = !secs || (audio.readyState > 0 && audio.seekable.length === 0);
    box.querySelector('[data-voice-seek]').value =secs ? (audio.currentTime / secs) * 100 : 0;
    box.querySelector('[data-voice-time]').textContent = clock(audio.currentTime || secs);
    box.querySelector('[data-voice-icon="play"]').classList.toggle('!hidden', !audio.paused);
    box.querySelector('[data-voice-icon="pause"]').classList.toggle('!hidden', audio.paused);
}

export default function initVoicePlayer() {
    ['play', 'pause', 'ended', 'timeupdate'].forEach((type) => document.addEventListener(type, ({ target }) => {
        if (target.tagName !== 'AUDIO') return;
        if (type === 'play') {
            document.querySelectorAll('audio').forEach((audio) => audio !== target && audio.pause());
            window.dispatchEvent(new CustomEvent('audio-pause-request'));
        }
        render(target);
    }, true));

    document.addEventListener('playing', ({ target }) => {
        const box = target.closest?.('[data-voice]');
        if (!box || box.dataset.heard) return;
        box.dataset.heard = '1';
        box.dispatchEvent(new CustomEvent('voice-listened'));
    }, true);

    document.addEventListener('click', ({ target }) => {
        const button = target.closest?.('[data-voice-play], [data-voice-speed]');
        const audio = button?.closest('[data-voice]')?.querySelector('audio');
        if (!audio) return;
        if (button.hasAttribute('data-voice-speed')) {
            const next = (RATES.indexOf(audio.playbackRate) + 1) % RATES.length;
            audio.defaultPlaybackRate = audio.playbackRate = RATES[next];
            button.textContent = LABELS[next];
            return;
        }
        if (!audio.paused) return audio.pause();
        const local = recordings.get(audio.closest('[data-voice]').dataset.name);
        if (local && audio.getAttribute('src') !== local) audio.src = local;
        audio.play()?.catch(() => button.dispatchEvent(new CustomEvent('toast', {
            bubbles: true,
            detail: { message: 'این صدا در این مرورگر پخش نمی‌شود. آن را دانلود کنید.', type: 'error' },
        })));
    }, true);

    document.addEventListener('input', ({ target }) => {
        if (!target.matches?.('[data-voice-seek]')) return;
        const box = target.closest('[data-voice]');
        const audio = box.querySelector('audio');
        const secs = length(box, audio);
        if (secs) audio.currentTime = (target.value / 100) * secs;
    }, true);
}
