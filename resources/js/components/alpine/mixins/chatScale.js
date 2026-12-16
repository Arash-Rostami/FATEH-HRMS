const KEY = 'chat-ui-scale';
const TARGET_SCOPES = ['contact', 'channel', 'project'];
const EVENT = 'chat-scale-changed';
const EVENT_TARGET = 'chat-scale-target-changed';
export const EVENT_TEXT_SIZE = 'chat-text-size-changed';
const STEPS = [0.8, 0.9, 1, 1.1, 1.2];
const DEFAULT_INDEX = 2;

export const MINE_STEPS = [40, 55, 70, 85, 100];

export function readChatTextStep(steps) {
    const step = steps?.all;
    return Number.isInteger(step) && step >= -1 && step <= 3 ? step : 0;
}

export function watchChatTextSize(scope, onChange, signal) {
    const key = `chat-settings:${scope}`;
    window.addEventListener(EVENT_TEXT_SIZE, (event) => {
        if (event.detail?.scope === scope) onChange(readChatTextStep(event.detail.steps));
    }, { signal });
    window.addEventListener('storage', (event) => {
        if (event.key !== key && event.key !== null) return;
        let step = 0;
        try {
            if (event.storageArea && event.storageArea !== localStorage) return;
            step = readChatTextStep(JSON.parse(localStorage.getItem(key))?.fontSteps);
        } catch {}
        onChange(step);
    }, { signal });
}

export const applyMine = (pct) => {
    const on = MINE_STEPS.includes(pct);
    const style = document.documentElement.style;
    style.setProperty('--chat-mine', on ? pct + '%' : '');
    style.setProperty('--chat-mine-ink', on && pct < 70 ? 'var(--md-sys-color-on-surface)' : '');
};

const apply = (index) => document.documentElement.style.setProperty('--chat-scale', String(STEPS[index]));

const announce = (index) => window.dispatchEvent(new CustomEvent(EVENT, { detail: index }));

export const readScale = () => {
    try {
        const saved = parseInt(localStorage.getItem(KEY), 10);
        if (saved >= 0 && saved < STEPS.length) return saved;
    } catch {}
    return DEFAULT_INDEX;
};

const readTarget = () => {
    for (const scope of TARGET_SCOPES) {
        try {
            const target = JSON.parse(localStorage.getItem(`chat-settings:${scope}`))?.scaleTarget;
            if (target === 'text' || target === 'ui') return target;
        } catch {}
    }
    return 'ui';
};

const writeTarget = (target) => {
    for (const scope of TARGET_SCOPES) {
        try {
            const key = `chat-settings:${scope}`;
            let stored = {};
            try { stored = JSON.parse(localStorage.getItem(key)) || {}; } catch {}
            localStorage.setItem(key, JSON.stringify({ ...stored, scaleTarget: target }));
        } catch {}
    }
};

const writeScale = (index) => {
    apply(index);

    try {
        localStorage.setItem(KEY, String(index));
    } catch {}

    announce(index);
};

export const clearScale = () => {
    document.documentElement.style.removeProperty('--chat-scale');

    try {
        localStorage.removeItem(KEY);
    } catch {}

    announce(DEFAULT_INDEX);
};

export default function chatScaleMixin() {
    return {
        scaleIndex: readScale(),
        scaleTarget: readTarget(),

        initChatScale(signal) {
            apply(this.scaleIndex);

            const onChange = (event) => {
                if (this.$root && !this.$root.isConnected) return window.removeEventListener(EVENT, onChange);
                this.scaleIndex = event.detail;
            };
            window.addEventListener(EVENT, onChange, { signal });

            const onTargetChange = (event) => {
                if (this.$root && !this.$root.isConnected) return window.removeEventListener(EVENT_TARGET, onTargetChange);
                this.scaleTarget = event.detail;
            };
            window.addEventListener(EVENT_TARGET, onTargetChange, { signal });

            window.addEventListener('storage', (event) => {
                if (event.key !== null && event.key !== KEY && !event.key.startsWith('chat-settings:')) return;
                if (this.$root && !this.$root.isConnected) return;
                this.scaleTarget = readTarget();
                const index = readScale();
                if (index === this.scaleIndex) return;
                this.scaleIndex = index;
                apply(index);
            }, { signal });
        },

        isTextScale() {
            return this.scaleTarget === 'text' && typeof this.bumpFont === 'function';
        },

        setScaleTarget(target) {
            if (target !== 'ui' && target !== 'text') return;
            this.scaleTarget = target;
            writeTarget(target);
            window.dispatchEvent(new CustomEvent(EVENT_TARGET, { detail: target }));
        },

        canShrinkScale() {
            if (this.isTextScale()) return !this.fontAtMin();
            return this.scaleIndex > 0;
        },

        canGrowScale() {
            if (this.isTextScale()) return !this.fontAtMax();
            return this.scaleIndex < STEPS.length - 1;
        },

        isDefaultScale() {
            if (this.isTextScale()) return this.fontStep() === 0;
            return this.scaleIndex === DEFAULT_INDEX;
        },

        resetScale() {
            if (this.isTextScale()) {
                this.bumpFont(null, -this.fontStep());
                return;
            }
            this.stepScale(DEFAULT_INDEX - this.scaleIndex);
        },

        scaleLabel() {
            if (this.isTextScale()) return new Intl.NumberFormat('fa-IR').format(100 + this.fontStep() * 10) + '٪';
            return new Intl.NumberFormat('fa-IR').format(Math.round(STEPS[this.scaleIndex] * 100)) + '٪';
        },

        stepScale(delta) {
            if (this.isTextScale()) {
                this.bumpFont(null, delta);
                return;
            }

            const next = Math.min(STEPS.length - 1, Math.max(0, this.scaleIndex + delta));
            if (next === this.scaleIndex) return;

            this.scaleIndex = next;
            writeScale(next);
        },
    };
}
