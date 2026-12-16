import persistentStateMixin from "../mixins/persistentState.js";

const STORAGE_KEY = 'stopwatch-state';
const DISMISSED_KEY = 'stopwatch_dismissed_reminder_id';
const ALARM_CLAIM_KEY = 'stopwatch-alarm-claimed';
const HIDDEN_CLAIM_DELAY_MS = 1500;
const MISSED_GRACE_MS = 60000;
const MAX_CUSTOM_MINS = 1440;

export default function stopwatch(mp3) {
    return {
        ...persistentStateMixin(),
        timer: {running: false, seconds: 300},
        armedUntil: null,
        armedTotal: 300,
        armedReminderId: null,
        reminderTitle: null,
        missedNotice: false,
        soundBlocked: false,
        _alarmAttempt: 0,
        customMins: null,
        alarm: mp3,
        alarmInterval: null,
        alarmAudioInstance: null,
        open: false,
        minimized: false,

        init() {
            this.modal = this.$refs.stopwatchModal;
            if (this.modal) {
                this._windowStopwatchListener = () => this.mounted();
                this._windowKeydownListener = (event) => {
                    const top = this.$store?.toolStack?.top;
                    if (top && !this.$root?.contains(top)) return;
                    if (event.key === "Escape" && !event.defaultPrevented && this.modal.classList.contains('flex')) { event.preventDefault(); this.minimize(); }
                };
                window.addEventListener('stopwatch', this._windowStopwatchListener);
                window.addEventListener('keydown', this._windowKeydownListener);
            }
            this.restoreState();
            this.syncEventReminder();
            this._eventReminderListener = () => this.syncEventReminder();
            window.addEventListener('event-reminder-armed', this._eventReminderListener);
            this._visibilityListener = () => document.hidden ? this._schedule() : this.tick();
            document.addEventListener('visibilitychange', this._visibilityListener);
            this._schedule();
        },

        _schedule() {
            clearTimeout(this._tickTimer);
            this._tickTimer = null;
            if (!this.timer.running || !this.armedUntil) return;
            const left = this.armedUntil - Date.now();
            const delay = document.hidden ? left : (left % 1000) || 1000;
            this._tickTimer = setTimeout(() => this.tick(), Math.max(0, delay));
        },

        tick() {
            if (!this.timer.running) return;
            const remaining = Math.max(0, Math.round((this.armedUntil - Date.now()) / 1000));
            this.timer.seconds = remaining;
            if (remaining > 0) {
                this._schedule();
            } else {
                const deadline = this.armedUntil;
                this.timer.running = false;
                this.armedUntil = null;
                if (this.armedReminderId !== null) this._saveState(DISMISSED_KEY, this.armedReminderId);
                this.restore();
                this.startAlarmLoop(deadline);
                this.saveState();
            }
        },

        restoreState() {
            const raw = this._loadState(STORAGE_KEY);
            if (!raw) return;

            this.minimized = !!raw.minimized;
            this.armedReminderId = raw.armedReminderId ?? null;
            this.reminderTitle = raw.reminderTitle || null;
            this.missedNotice = !!raw.missedNotice;
            this.armedTotal = Number.isFinite(raw.armedTotal) && raw.armedTotal > 0
                ? raw.armedTotal
                : Math.max(1, Number(raw.seconds) || 300);

            if (raw.running && Number.isFinite(raw.armedUntil)) {
                const remaining = Math.round((raw.armedUntil - Date.now()) / 1000);
                if (remaining <= 0) {
                    this.timer.seconds = 0;
                    this.timer.running = false;
                    this.armedUntil = null;
                    this.armedReminderId = raw.armedReminderId ?? null;
                    if (this.armedReminderId !== null) this._saveState(DISMISSED_KEY, this.armedReminderId);
                    this.restore();
                    if (Date.now() - raw.armedUntil <= MISSED_GRACE_MS) {
                        this.startAlarmLoop(raw.armedUntil);
                    } else {
                        this.missedNotice = true;
                    }
                    this.saveState();
                } else {
                    this.timer.seconds = remaining;
                    this.timer.running = true;
                    this.armedUntil = raw.armedUntil;
                }
            } else if (typeof raw.seconds === 'number') {
                this.timer.seconds = raw.seconds;
            }
        },

        saveState() {
            this._schedule();
            this._saveState(STORAGE_KEY, {
                running: this.timer.running,
                seconds: this.timer.seconds,
                armedUntil: this.armedUntil,
                armedTotal: this.armedTotal,
                armedReminderId: this.armedReminderId,
                minimized: this.minimized,
                reminderTitle: this.reminderTitle,
                missedNotice: this.missedNotice,
            });
        },

        clearState() {
            this._clearState(STORAGE_KEY);
        },
        syncEventReminder() {
            if (window.__eventReminder && window.__eventReminder.id !== this._loadState(DISMISSED_KEY)) {
                this.armReminder(window.__eventReminder);
            }
        },
        armReminder({id, eventAtIso, title}) {
            if (this.timer.running) return;

            const target = new Date(eventAtIso).getTime();
            if (isNaN(target)) return;

            const seconds = Math.max(0, Math.round((target - Date.now()) / 1000));
            this.timer.seconds = seconds;
            this.armedTotal = seconds || 300;
            this.armedReminderId = id ?? null;
            this.reminderTitle = title;
            this.missedNotice = false;

            if (seconds === 0) {
                this.timer.running = false;
                this.armedUntil = null;
                if (this.armedReminderId !== null) this._saveState(DISMISSED_KEY, this.armedReminderId);
                this.restore();
                this.startAlarmLoop(target);
            } else {
                this.timer.running = true;
                this.armedUntil = target;
                this.minimized = true;
                this.open = false;
            }
            this.saveState();
        },
        startAlarmLoop(deadline) {
            this.stopAlarm();
            this.soundBlocked = false;
            const attempt = this._alarmAttempt;
            const ring = () => {
                if (attempt !== this._alarmAttempt || !this.claimAlarm(deadline)) return;

                const a = new Audio(this.alarm);
                a.loop = true;
                this.alarmAudioInstance = a;
                a.play().catch(() => {
                    if (this.alarmAudioInstance === a) this.soundBlocked = true;
                });
                this.alarmInterval = setInterval(() => this.stopAlarm(), 60000);
                this.notifyAlarm();
            };

            const dispatch = () => {
                if (attempt !== this._alarmAttempt) return;
                if (Number.isFinite(deadline) && navigator.locks?.request) {
                    navigator.locks.request(ALARM_CLAIM_KEY, ring).catch(ring);
                } else {
                    ring();
                }
            };

            if (document.hidden) setTimeout(dispatch, HIDDEN_CLAIM_DELAY_MS);
            else dispatch();
        },
        claimAlarm(deadline) {
            if (!Number.isFinite(deadline)) return true;
            const occurrence = `${deadline}:`;
            try {
                if (localStorage.getItem(ALARM_CLAIM_KEY)?.startsWith(occurrence)) return false;
                const claim = occurrence + Math.random().toString(36).slice(2);
                localStorage.setItem(ALARM_CLAIM_KEY, claim);
                return localStorage.getItem(ALARM_CLAIM_KEY) === claim;
            } catch {
                return true;
            }
        },
        notifyAlarm() {
            if (typeof Notification === 'undefined') return;
            if (Notification.permission !== 'granted') return;
            const body = this.reminderTitle ? `یادآوری: ${this.reminderTitle}` : 'زمان تعیین‌شده به پایان رسید.';
            try {
                new Notification('زمان تمام شد', {body, tag: 'timer-alarm', renotify: true});
            } catch {}
        },
        snooze(minutes = 5) {
            this.stopAlarm();
            this.missedNotice = false;
            this.soundBlocked = false;
            this.timer.seconds = minutes * 60;
            this.armedTotal = this.timer.seconds;
            this.timer.running = true;
            this.armedUntil = Date.now() + minutes * 60 * 1000;
            this.saveState();
        },
        stopAlarm() {
            this._alarmAttempt++;
            if (this.alarmInterval) {
                clearInterval(this.alarmInterval);
                this.alarmInterval = null;
            }
            if (this.alarmAudioInstance) {
                this.alarmAudioInstance.pause();
                this.alarmAudioInstance.currentTime = 0;
                this.alarmAudioInstance = null;
            }
        },
        toggleTimer() {
            this.timer.running = !this.timer.running;
            this.armedUntil = this.timer.running ? (Date.now() + this.timer.seconds * 1000) : null;
            if (this.timer.running) {
                this.armedTotal = Math.max(this.armedTotal, this.timer.seconds);
                this.stopAlarm();
                this.missedNotice = false;
                this.soundBlocked = false;
            }
            this.saveState();
        },
        resetTimer() {
            this.timer.running = false;
            this.timer.seconds = 300;
            this.armedTotal = 300;
            this.armedUntil = null;
            this.reminderTitle = null;
            this.missedNotice = false;
            this.soundBlocked = false;
            this.stopAlarm();
            this.saveState();
        },
        setTimerPreset(s) {
            this.timer.seconds = Number(s) || 0;
            this.armedTotal = this.timer.seconds;
            this.timer.running = false;
            this.armedUntil = null;
            this.reminderTitle = null;
            this.missedNotice = false;
            this.soundBlocked = false;
            this.stopAlarm();
            this.saveState();
        },
        setCustomMinutes() {
            if (this.timer.running || this.alarmInterval || this.customMins == null || this.customMins === '') return;
            const mins = Math.round(Number(this.customMins));
            if (!Number.isFinite(mins)) return;
            this.setTimerPreset(Math.min(MAX_CUSTOM_MINS, Math.max(1, mins)) * 60);
        },
        formatSeconds(s) {
            s = Number(s || 0);
            const hh = Math.floor(s / 3600);
            const mm = Math.floor((s % 3600) / 60).toString().padStart(2, '0');
            const ss = Math.floor(s % 60).toString().padStart(2, '0');
            return hh > 0 ? `${hh}:${mm}:${ss}` : `${mm}:${ss}`;
        },
        displaySeconds(seconds) {
            return this.formatSeconds(seconds).replace(/\d/g, digit => '۰۱۲۳۴۵۶۷۸۹'[digit]);
        },
        minimize() {
            this.minimized = true;
            this._hideModal();
            this.saveState();
        },
        restore() {
            this.minimized = false;
            this.open = true;
            this.modal.classList.remove('hidden');
            this.modal.classList.add('flex');
            this.saveState();
        },
        _hideModal() {
            this.open = false;
            if (this.modal) {
                this.modal.classList.remove('flex');
                this.modal.classList.add('hidden');
            }
        },
        closeModal() {
            this.stopAlarm();
            if (this.armedReminderId !== null) this._saveState(DISMISSED_KEY, this.armedReminderId);
            this.timer.running = false;
            this.timer.seconds = 300;
            this.armedTotal = 300;
            this.armedUntil = null;
            this.armedReminderId = null;
            this.reminderTitle = null;
            this.missedNotice = false;
            this.soundBlocked = false;
            this.minimized = false;
            this.clearState();
            this._schedule();
            this._hideModal();
        },
        mounted() {
            this.open = true;
            this.modal.classList.remove('hidden');
            this.modal.classList.add('flex');
            if (typeof Notification !== 'undefined' && Notification.permission === 'default') {
                Notification.requestPermission()?.catch?.(() => {});
            }
            this.syncEventReminder();
        },
        destroy() {
            clearTimeout(this._tickTimer);
            this._tickTimer = null;
            document.removeEventListener('visibilitychange', this._visibilityListener);
            this.stopAlarm();
            if (this._windowStopwatchListener) window.removeEventListener('stopwatch', this._windowStopwatchListener);
            if (this._windowKeydownListener) window.removeEventListener('keydown', this._windowKeydownListener);
            if (this._eventReminderListener) window.removeEventListener('event-reminder-armed', this._eventReminderListener);
            this.minimized = false;
            this._hideModal();
        }
    };
}
