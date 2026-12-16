const FA = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 });

export const fa = (n) => FA.format(n);

export const fmtSize = (bytes) => bytes >= 1048576
    ? `${fa(bytes / 1048576)} مگابایت`
    : `${fa(Math.max(1, Math.round(bytes / 1024)))} کیلوبایت`;

export const extOf = (name) => (name.split('.').pop() || '').toLowerCase();

export function screen(files, rules) {
    const accepted = [];
    const rejected = [];
    let used = rules.usedBytes;
    let count = rules.count;

    for (const file of files) {
        let reason = null;

        if (rules.accept.length && !rules.accept.includes(extOf(file.name))) reason = rules.msg.type;
        else if (rules.maxBytes && file.size > rules.maxBytes) reason = rules.msg.size;
        else if (rules.maxFiles && count >= rules.maxFiles) reason = rules.msg.count;
        else if (rules.totalBytes && used + file.size > rules.totalBytes) reason = rules.msg.total;

        if (reason) {
            rejected.push({ name: file.name, size: file.size, reason });
            continue;
        }

        accepted.push(file);
        count++;
        used += file.size;
    }

    return { accepted, rejected };
}

const idle = () => ({ count: 0, bytes: 0, base: [] });

export default function attach(options = {}) {
    const single = options.multiple === false;
    const append = !single && options.append !== false;

    return {
        busy: false,
        cancelling: false,
        dead: false,
        stalled: false,
        transferring: false,
        progress: 0,
        over: false,
        guide: false,
        rejected: [],
        reserved: idle(),
        picked: new Map(),
        urls: {},

        get input() {
            return this.$refs.input;
        },

        keys() {
            return (this.$root.dataset.keys ?? '').split(',').filter(Boolean);
        },

        reflected() {
            return this.keys().some((key) => !this.reserved.base.includes(key));
        },

        init() {
            this._watch = new MutationObserver(() => {
                if (this._done || this.reflected()) {
                    this._done = false;
                    this.reserved = idle();
                }
            });
            this._watch.observe(this.$root, { attributes: true, attributeFilter: ['data-count', 'data-bytes', 'data-keys'] });
        },

        destroy() {
            if (this._announced) {
                this._announced = false;
                window.attachBusy = Math.max(0, (window.attachBusy ?? 1) - 1);
                window.dispatchEvent(new CustomEvent('attach-busy', { detail: { busy: false } }));
            }
            this._watch?.disconnect();
            Object.values(this.urls).forEach((url) => URL.revokeObjectURL(url));
            clearTimeout(this._settle);
            clearTimeout(this._stall);
            clearTimeout(this._grace);
        },

        rules() {
            const root = this.$root.dataset;

            return {
                accept: options.accept ?? [],
                maxBytes: (options.maxKb ?? 0) * 1024,
                totalBytes: (options.totalKb ?? 0) * 1024,
                maxFiles: single ? 0 : (options.maxFiles ?? 0),
                count: append ? Number(root.count ?? 0) + Number(root.extra ?? 0) + this.reserved.count : 0,
                usedBytes: append ? Number(root.bytes ?? 0) + this.reserved.bytes : 0,
                msg: options.msg,
            };
        },

        pick() {
            if (!options.disabled) this.input.click();
        },

        onChange(event) {
            if (event.target !== this.input) return;

            const files = [...this.input.files];
            if (!files.length) return;

            if (this.dead || (!single && (this.busy || (append && this.reserved.count)))) {
                event.stopImmediatePropagation();
                this.input.value = '';
                this.rejected = files.map((file) => ({ name: file.name, size: file.size, reason: this.dead ? options.msg.dead : options.msg.wait }));
                return;
            }

            const screened = screen(files, this.rules());
            const accepted = single ? screened.accepted.slice(0, 1) : screened.accepted;

            this.rejected = screened.rejected;
            if (options.preview) accepted.forEach((file) => this.picked.set(`${file.name}:${file.size}`, file));

            if (accepted.length === files.length) {
                if (append) this.reserve(accepted);
                return;
            }

            if (!accepted.length || (!append && !single)) {
                event.stopImmediatePropagation();
                this.input.value = '';
                if (!append && !single && options.model) this.$wire.$set(options.model, []);
                return;
            }

            if (append) this.reserve(accepted);
            this.fill(accepted);
        },

        reserve(files) {
            this.reserved = {
                count: this.reserved.count + files.length,
                bytes: this.reserved.bytes + files.reduce((sum, file) => sum + file.size, 0),
                base: this.reserved.count ? this.reserved.base : this.keys(),
            };
        },

        fill(files) {
            const transfer = new DataTransfer();
            files.forEach((file) => transfer.items.add(file));
            this.input.files = transfer.files;
        },

        send(files) {
            this.fill(files);
            this.input.dispatchEvent(new Event('change', { bubbles: true }));
        },

        drop(event) {
            this.over = false;
            if (options.disabled) return;

            const dropped = [...(event.dataTransfer?.files ?? [])];
            if (dropped.length) this.send(dropped);
        },

        paste(event) {
            if (!options.paste || options.disabled) return;

            const data = event.clipboardData;
            const files = [...(data?.files ?? [])];
            if (!files.length || (data.getData('text/plain') ?? '').trim()) return;

            event.preventDefault();
            this.send(files);
        },

        start() {
            clearTimeout(this._settle);
            this._done = false;
            this.busy = true;
            this.progress = 0;
            this.watchdog();
            if (!this._announced) {
                this._announced = true;
                window.attachBusy = (window.attachBusy ?? 0) + 1;
                this.$dispatch('attach-busy', { busy: true });
            }
        },

        step(event) {
            this.progress = event.detail.progress;
            this.transferring = this.progress < 100;
            if (!this.cancelling) this.watchdog();
        },

        get cancellable() {
            return this.stalled && this.transferring && !this.cancelling;
        },

        watchdog() {
            this.stalled = false;
            clearTimeout(this._stall);
            this._stall = setTimeout(() => {
                this.stalled = true;
                this._stall = setTimeout(() => {
                    if (this.transferring) return this.cancel('timeout');
                    this.dead = true;
                    this.rejected = [{ name: options.msg.failedName, size: 0, reason: options.msg.dead }];
                    this.stalled = false;
                    this.transferring = false;
                    this.reserved = idle();
                    this.$dispatch('attach-dead');
                }, 45000);
            }, 45000);
        },

        cancel(reason = 'user') {
            if (this.cancelling || !this.transferring) return;

            this.cancelling = true;
            clearTimeout(this._stall);
            clearTimeout(this._grace);
            this._grace = setTimeout(() => this.stop(true), 10000);
            if (reason === 'timeout') this.rejected = [{ name: options.msg.failedName, size: 0, reason: options.msg.timeout }];
            if (options.model) this.$wire.cancelUpload(options.model);
        },

        aborted() {
            if (!this.cancelling) return this.settle(true);

            clearTimeout(this._grace);
            this._grace = setTimeout(() => this.stop(true), 1500);
        },

        settle(failed = false) {
            if (this.cancelling) return;

            const reflected = !failed && this.reflected();

            this._done = !failed && !reflected;
            this.stop(failed);
            if (reflected) this.reserved = idle();
            if (!failed) this.input.value = '';
        },

        failed() {
            this.settle(true);
            setTimeout(() => {
                if (!this.$root.querySelector('[data-server]') && !this.rejected.length) {
                    this.rejected = [{ name: options.msg.failedName, size: 0, reason: options.msg.failed }];
                }
            }, 900);
        },

        stop(failed = false) {
            if (this.dead) this.rejected = this.rejected.filter((item) => item.reason !== options.msg.dead);
            this.busy = false;
            this.dead = false;
            this.cancelling = false;
            this.stalled = false;
            this.transferring = false;
            this.progress = 0;
            clearTimeout(this._settle);
            clearTimeout(this._stall);
            clearTimeout(this._grace);
            if (this._announced) {
                this._announced = false;
                window.attachBusy = Math.max(0, (window.attachBusy ?? 1) - 1);
                this.$dispatch('attach-busy', { busy: false });
            }

            if (failed) this.reserved = idle();
            else this._settle = setTimeout(() => { this.reserved = idle(); }, 8000);
        },

        has(name, size) {
            return this.picked.has(`${name}:${size}`);
        },

        view(name, size) {
            const file = this.picked.get(`${name}:${size}`);
            if (!file) return;

            const key = `${name}:${size}`;
            let url = this.urls[key];
            if (!url) {
                url = URL.createObjectURL(file);
                this.urls[key] = url;
            }
            window.open(url, '_blank', 'noopener');
        },

        dismiss(index) {
            this.rejected.splice(index, 1);
        },

        fmt: fmtSize,
        fa,
    };
}
