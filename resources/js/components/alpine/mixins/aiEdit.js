export default function aiEditMixin() {
    return {
        aiEditBusy: false,
        aiEditId: null,
        aiEditNote: '',
        aiEditSoft: true,
        aiEditOk: false,
        aiEditMeter: '',
        aiEditFor: null,
        aiOut: false,
        aiQuota: '',

        resetAiEdit() {
            this.aiEditNote = '';
            this.aiEditOk = false;
            this.aiEditMeter = '';
        },

        async loadAiQuota() {
            if (this._aiQuotaLoaded || this._aiQuotaLoading) return;
            this._aiQuotaLoading = true;
            try {
                const r = await this.$wire.aiEditQuota();
                if (this._aiQuotaLoaded) return;
                this.aiQuota = r.meter || '';
                this.aiOut = !!r.out;
                this._aiQuotaLoaded = true;
            } catch {
            } finally {
                this._aiQuotaLoading = false;
            }
        },

        _aiShowMeter(r) {
            if (r.out !== undefined) this.aiOut = !!r.out;
            if (!r.meter) return;
            this.aiQuota = r.meter;
            this._aiQuotaLoaded = true;
            this.aiEditMeter = r.meter;
            clearTimeout(this._aiMeterTimer);
            this._aiMeterTimer = setTimeout(() => { this.aiEditMeter = ''; }, 6000);
        },

        async enhanceFromMenu(id, body) {
            if (!id || this.aiEditBusy) return;
            const opened = this.startEdit(id, body || '');
            const ta = this.aiEditBox(id);
            if (ta && body) {
                ta.value = body;
                this.autoDirection(ta);
                this.fitEdit(ta);
            }
            try { await opened; } catch { return; }
            return this.enhanceEdit(id);
        },

        async enhanceDraft() {
            if (this.aiEditBusy) return;

            const ta = document.getElementById('msg-ta');
            const text = (ta?.value ?? '').trim();
            if (!text) return this.toast('متن پیام خالی است.', 'warning');
            if (this._overLimit(text)) return;

            const room = this.aiRoomKey?.();
            let touched = false;
            const touch = () => { touched = true; };
            ta.addEventListener('input', touch);
            this.aiEditBusy = true;
            this.aiEditId = 'draft';
            this.resetAiEdit();
            this.aiEditFor = 'draft';

            try {
                const r = await this._aiDraftCall(text);
                this._aiShowMeter(r);
                if (this.aiRoomKey?.() !== room) return;

                if (touched) {
                    this.aiEditNote = 'متن تغییر کرد. برای متن تازه، دوباره پیشنهاد بگیرید.';
                    this.aiEditSoft = true;
                    return;
                }

                this.aiEditNote = r.message || '';
                this.aiEditSoft = r.soft !== false;

                if (!r.answer || !ta?.isConnected) return;

                if ((ta.value ?? '').trim() !== text) {
                    this.aiEditNote = 'متن تغییر کرد. برای متن تازه، دوباره پیشنهاد بگیرید.';
                    this.aiEditSoft = true;
                    return;
                }

                const undoable = this._aiDraftFill(ta, r.answer);
                ta.addEventListener('input', () => this.resetAiEdit(), { once: true });
                if (!this._aiBodyWatch) {
                    this._aiBodyWatch = true;
                    this.$watch('$wire.composer.body', (v) => { if (!v && this.aiEditOk) this.resetAiEdit(); });
                }
                this.aiEditOk = true;
                this.aiEditNote = (r.cut ? 'پیشنهاد کوتاه شد. ' : '') + 'پیشنهاد جایگزین شد؛ ارسال کنید' + (undoable ? ' یا با Ctrl+Z برگردید.' : '.');
            } catch (e) {
                console.error('smart-draft', e);
                if (this.aiRoomKey?.() !== room) return;
                const code = /^rewrite (\d+)/.exec(e?.message ?? '')?.[1];
                this.toast(
                    ['401', '419'].includes(code) ? 'اعتبار ورود شما به پایان رسیده است. صفحه را دوباره بارگذاری کنید.'
                        : code === '409' ? 'با حساب دیگری وارد شده‌اید. صفحه را دوباره بارگذاری کنید.'
                            : code === '429' ? 'تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.'
                                : 'ارتباط با سرویس هوش مصنوعی برقرار نشد. کمی بعد دوباره تلاش کنید.',
                    'error');
            } finally {
                ta.removeEventListener('input', touch);
                this.aiEditBusy = false;
                this.aiEditId = null;
            }
        },

        async _aiDraftCall(text) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 75000);
            try {
                const res = await fetch('/chat/rewrite', {
                    method: 'POST',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    redirect: 'manual',
                    signal: controller.signal,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        _token: token,
                        uid: document.documentElement.dataset.uid ?? '',
                        scope: this.aiScope,
                        room: Number(this.aiRoomKey?.()),
                        text,
                    }),
                });
                const json = (res.headers.get('content-type') ?? '').includes('application/json') ? await res.json().catch(() => null) : null;
                if (!res.ok || !json) throw new Error(`rewrite ${res.status}`);

                return json;
            } finally {
                clearTimeout(timer);
            }
        },

        _aiDraftFill(ta, text) {
            const active = document.activeElement;
            const mine = !active || active === ta || active === document.body;
            if (mine) {
                ta.focus({ preventScroll: true });
                ta.select();
            }
            const native = mine && !!document.execCommand?.('insertText', false, text);
            if (!native) {
                ta.value = text;
                ta.dispatchEvent(new Event('input', { bubbles: true }));
            }
            this.$wire.set('composer.body', ta.value, false);
            ta.selectionStart = ta.selectionEnd = ta.value.length;

            return native;
        },

        async enhanceEdit(id, btn) {
            if (!id || id !== this.aiEditCurrentId() || this.aiEditBusy) return;

            const ta = btn?.closest('[data-edit-box]')?.querySelector('textarea') ?? this.aiEditBox(id);
            const text = (ta?.value ?? '').trim();
            if (!text) return this.toast('متن پیام خالی است.', 'warning');
            if (this._overLimit(text)) return;

            let refocus = false;
            this.aiEditBusy = true;
            this.aiEditId = id;
            this.resetAiEdit();
            this.aiEditFor = id;

            try {
                const r = await this._isl().enhanceEdit(id, text);
                this._aiShowMeter(r);
                if (id !== this.aiEditCurrentId()) return;

                this.aiEditNote = r.message || r.note || '';
                this.aiEditSoft = r.soft !== false;

                if (!r.answer || !ta) return;

                if ((ta.value ?? '').trim() !== text) {
                    this.aiEditNote = 'متن تغییر کرد. برای متن تازه، دوباره پیشنهاد بگیرید.';
                    this.aiEditSoft = true;
                    return;
                }

                ta.value = r.answer;
                this.autoDirection(ta);
                const active = document.activeElement;
                if (active === ta || active === document.body || ta.closest('[data-edit-box]')?.contains(active)) {
                    this.fitEdit(ta);
                    refocus = true;
                } else {
                    ta.style.height = 'auto';
                    ta.style.height = Math.min(ta.scrollHeight, 320) + 'px';
                }
                this.aiEditApply(r.answer);
                this.aiEditOk = true;
                if (r.note) this.aiEditNote = r.note;
            } catch (e) {
                console.error('smart-edit', e);
                if (id === this.aiEditCurrentId()) this.toast('ارتباط با سرویس هوش مصنوعی برقرار نشد. کمی بعد دوباره تلاش کنید.', 'error');
            } finally {
                this.aiEditBusy = false;
                this.aiEditId = null;
            }

            if (!refocus) return;
            const focus = () => {
                if (id !== this.aiEditCurrentId()) return;
                ta.focus({ preventScroll: true });
                ta.selectionStart = ta.selectionEnd = ta.value.length;
            };
            this.$nextTick ? this.$nextTick(focus) : focus();
        },
    };
}
