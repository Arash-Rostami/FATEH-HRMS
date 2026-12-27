import { attachFiles } from './pasteImage.js';
const MAX_SECS = 300;
const MIN_MS = 1000;
const BITRATE = 24000;
const FORMATS = [['audio/mp4', 'm4a'], ['audio/webm;codecs=opus', 'weba']];
const FA_DIGITS = '۰۱۲۳۴۵۶۷۸۹';

const release = (stream) => stream?.getTracks().forEach((track) => track.stop());

export default function voiceRecordMixin() {
    let recorder = null;
    let timer = null;
    let session = 0;
    let send = false;
    let pending = null;

    const composerText = (c, inputId) => c.$wire.composer?.body?.trim()
        || document.getElementById(inputId)?.closest('footer')?.querySelector('textarea')?.value.trim();
    const stagedCount = (c) => c.$wire.composer?.attachments?.length ?? 0;

    const sendWhenUploaded = (c, inputId) => {
        const input = document.getElementById(inputId);
        const room = c.$wire.activeUserId;
        const reply = c.replyingTo?.id;
        const done = pending = new AbortController();
        const { signal } = done;
        const show = () => { c.autoSending = false; };
        c.autoSending = true;
        signal.addEventListener('abort', show);
        input.addEventListener('livewire-upload-finish', () => {
            signal.removeEventListener('abort', show);
            done.abort();
            if (room === c.$wire.activeUserId && reply === c.replyingTo?.id && stagedCount(c) === 1 && !composerText(c, inputId)) Promise.resolve(c.sendMessage()).finally(show);
            else show();
        }, { signal });
        input.addEventListener('livewire-upload-start', () => done.abort(), { signal });
        input.addEventListener('livewire-upload-error', () => done.abort(), { signal });
        input.addEventListener('livewire-upload-cancel', () => done.abort(), { signal });
    };

    return {
        recording: false,
        recordSecs: 0,
        autoSending: false,

        async startRecording(inputId) {
            if (this.recording || this._switching || this.sending || this.uploading > 0) return;
            const run = ++session;
            let stream = null;
            this.recording = true;
            this.recordSecs = 0;
            send = false;

            try {
                const [mimeType, ext] = FORMATS.find(([type]) => MediaRecorder.isTypeSupported(type));
                stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                if (run !== session) return release(stream);

                const chunks = [];
                const startedAt = Date.now();
                const rec = new MediaRecorder(stream, { mimeType, audioBitsPerSecond: BITRATE });
                rec.ondataavailable = (e) => { if (e.data.size) chunks.push(e.data); };
                rec.onstop = () => {
                    release(stream);
                    if (run !== session) return;
                    clearInterval(timer);
                    recorder = null;
                    try {
                        if (Date.now() - startedAt < MIN_MS || !chunks.length) return this.toast('پیام صوتی خیلی کوتاه بود. دوباره ضبط کنید.', 'warning');
                        const seconds = Math.round((Date.now() - startedAt) / 1000);
                        const file = new File(chunks, `voice-message-${seconds}s-${Date.now()}.${ext}`, { type: mimeType.split(';')[0] });
                        const alone = send && !this.uploading && !stagedCount(this) && !composerText(this, inputId);
                        if (!attachFiles([file], inputId)) this.toast('پیام صوتی پیوست نشد.', 'error');
                        else if (alone && this.uploading > 0) sendWhenUploaded(this, inputId);
                    } finally {
                        this.recording = false;
                    }
                };
                rec.onerror = () => {
                    this.discardRecording();
                    this.toast('ضبط صدا با خطا متوقف شد. دوباره ضبط کنید.', 'error');
                };
                rec.start();
                recorder = rec;
                timer = setInterval(() => {
                    if (!document.getElementById(inputId)) return this.discardRecording();
                    this.recordSecs = Math.floor((Date.now() - startedAt) / 1000);
                    if (this.recordSecs >= MAX_SECS && rec.state !== 'inactive') rec.stop();
                }, 1000);
            } catch {
                release(stream);
                if (run !== session) return;
                this.recording = false;
                this.toast('ضبط صدا ممکن نشد. دسترسی میکروفون را بررسی کنید.', 'error');
            }
        },

        stopRecording(andSend = false) {
            if (!recorder) return this.discardRecording();
            if (recorder.state === 'inactive') return;
            send = andSend;
            recorder.stop();
        },

        discardRecording() {
            session++;
            pending?.abort();
            clearInterval(timer);
            if (recorder && recorder.state !== 'inactive') recorder.stop();
            recorder = null;
            this.recording = false;
        },

        recordClock() {
            const pad = (n) => String(n).padStart(2, '0');
            return `${pad(Math.floor(this.recordSecs / 60))}:${pad(this.recordSecs % 60)}`.replace(/\d/g, (d) => FA_DIGITS[d]);
        },
    };
}
