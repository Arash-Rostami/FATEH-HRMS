import { screen } from '../data/attach.js';
import { rememberRecording } from '../../../core/voice-player.js';

export default function pasteImageMixin() {
    return {
        uploadNoun: 'پیوست',

        screenPicked(e, rules) {
            const input = e.target;
            const { accepted, rejected } = screen([...input.files], rules);
            accepted.forEach((file) => file.name.startsWith('voice-message-') && rememberRecording(file));
            this.uploadNoun = accepted.length && accepted.every((file) => /\.(m4a|weba)$/i.test(file.name)) ? 'صدا' : 'پیوست';
            if (!rejected.length) return;

            if (accepted.length) {
                const dt = new DataTransfer();
                accepted.forEach((file) => dt.items.add(file));
                input.files = dt.files;
            } else {
                e.stopImmediatePropagation();
                input.value = '';
            }

            this.$dispatch('toast', { message: rejected.map((file) => `${file.name}: ${file.reason}`).join(' '), type: 'error', timeout: 8000 });
        },

        pasteImage(e, inputId) {
            const data = e.clipboardData;
            const items = data?.items;
            if (!items) return;

            const fileItems = [];
            let imagesOnly = true;
            for (let i = 0, len = items.length; i < len; i++) {
                const it = items[i];
                if (it.kind !== 'file') continue;
                fileItems.push(it);
                if (!(it.type && it.type.startsWith('image/'))) imagesOnly = false;
            }
            if (!fileItems.length || (imagesOnly && clipboardHasText(data))) return;

            const files = [];
            for (let i = 0, len = fileItems.length; i < len; i++) {
                const f = fileItems[i].getAsFile();
                if (f) files.push(f);
            }
            if (!files.length) return;
            if (attachFiles(files, inputId)) e.preventDefault();
        }
    };
}

export function attachFiles(files, inputId) {
    const input = document.getElementById(inputId);
    if (!input) return false;

    const dt = new DataTransfer();
    for (let i = 0, len = files.length; i < len; i++) dt.items.add(files[i]);

    input.files = dt.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
    return true;
}

function clipboardHasText(data) {
    if (typeof data.getData !== 'function') return false;
    if (!visibleText(data.getData('text/plain'))) return false;
    return htmlHasVisibleText(data.getData('text/html'));
}

function visibleText(raw) {
    if (typeof raw !== 'string') return '';
    return raw.replace(/\u0000/g, '').replace(/&nbsp;|&#160;/gi, ' ').trim();
}

function htmlHasVisibleText(html) {
    if (typeof html !== 'string' || html === '') return false;
    const stripped = html
        .replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ' ')
        .replace(/<style\b[^>]*>[\s\S]*?<\/style>/gi, ' ')
        .replace(/<[^>]+>/g, ' ');
    return visibleText(stripped).length > 0;
}
