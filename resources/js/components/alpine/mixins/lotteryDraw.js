import {loadConfetti} from "./confetti.js";

const MAX_BALLOONS = 24;
const STEP_MS = 650;
const SPOTLIGHT_MS = 1800;
const REVEAL_MS = 2600;
const RISE_S = 13;
const NOISE_S = 2;
const COLORS = [
    '--md-sys-color-tertiary',
    '--tool-gold-color',
    '--tool-sapphire-color',
    '--tool-amethyst-color',
    '--md-sys-color-error',
];

const BUNCHES = [3, 1, 2, 1];
const BUNCH_SHIFT_PX = [0, 46, 20];
const BUNCH_LAG_S = [0, 0.35, 0.9];

const CONFETTI = {zIndex: 1000001, disableForReducedMotion: true};
const CONFETTI_RAIN_X = [0.05, 0.23, 0.41, 0.59, 0.77, 0.95];

const formatter = new Intl.NumberFormat('fa-IR');
const fa = (n) => formatter.format(Number(n));

const bunchOf = (slot) => {
    let group = 0;
    let member = slot;
    while (member >= BUNCHES[group % BUNCHES.length]) member -= BUNCHES[group++ % BUNCHES.length];
    return [group, member];
};

const createBalloon = (id, lane, lanes, elapsed) => {
    const [group, member] = bunchOf(lane);
    const phase = (elapsed + (group * 0.618 % 1) * RISE_S + RISE_S - BUNCH_LAG_S[member]) % RISE_S;

    return {
        id,
        lane,
        popped: false,
        style: `inset-inline-start:min(calc(${(group + 0.2) / lanes * 92}% + ${BUNCH_SHIFT_PX[member]}px), calc(100% - 5rem));animation-duration:${RISE_S}s;animation-delay:-${phase}s;color:var(${COLORS[id % COLORS.length]})`,
    };
};

let audio = null;
let noiseBuffer = null;

const audioContext = () => audio ??= new AudioContext();

function whiteNoise() {
    if (noiseBuffer) return noiseBuffer;

    noiseBuffer = audio.createBuffer(1, audio.sampleRate * NOISE_S, audio.sampleRate);
    const data = noiseBuffer.getChannelData(0);
    for (let i = 0; i < data.length; i++) data[i] = Math.random() * 2 - 1;

    return noiseBuffer;
}

function noise(at, duration, frequency, q, volume, rise) {
    const start = audio.currentTime + at;
    const source = audio.createBufferSource();
    const filter = audio.createBiquadFilter();
    const gain = audio.createGain();
    source.buffer = whiteNoise();
    filter.type = 'bandpass';
    filter.frequency.value = frequency;
    filter.Q.value = q;
    gain.gain.setValueAtTime(0.001, start);
    gain.gain.linearRampToValueAtTime(volume, start + rise);
    gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
    source.connect(filter).connect(gain).connect(audio.destination);
    source.start(start, Math.random() * (NOISE_S - duration), duration);
}

function voice(at, pitch) {
    const start = audio.currentTime + at;
    const oscillator = audio.createOscillator();
    const filter = audio.createBiquadFilter();
    const gain = audio.createGain();
    oscillator.type = 'sawtooth';
    oscillator.frequency.setValueAtTime(pitch, start);
    oscillator.frequency.linearRampToValueAtTime(pitch * 1.7, start + 0.35);
    oscillator.frequency.linearRampToValueAtTime(pitch * 1.35, start + 1.3);
    filter.type = 'bandpass';
    filter.frequency.value = 900 + Math.random() * 500;
    filter.Q.value = 3;
    gain.gain.setValueAtTime(0.001, start);
    gain.gain.linearRampToValueAtTime(0.09, start + 0.2);
    gain.gain.exponentialRampToValueAtTime(0.001, start + 1.4);
    oscillator.connect(filter).connect(gain).connect(audio.destination);
    oscillator.start(start);
    oscillator.stop(start + 1.45);
}

function playApplause() {
    if (!window.AudioContext) return;
    audioContext();

    noise(0,1.8, 1100, 0.6, 0.25, 0.3);
    for (let i = 0; i < 10; i++) voice(Math.random() * 0.25, 200 + Math.random() * 220);

    for (let i = 0; i < 150; i++) {
        const at = Math.random() * 2.2;
        noise(1 + at, 0.05, 900 + Math.random() * 1600, 1.2, 0.35 * (1 - at / 2.6), 0.002);
    }
}

export default () => {
    let timers = [];
    let revealTimer = null;
    let sequence = 0;
    let lanes = 0;
    let risingSince = 0;

    return {
        draw: null,
        drawEffect: 'count',
        drawMuted: false,
        drawBusy: false,
        drawCount: null,
        drawDim: false,
        drawWinner: null,
        balloons: [],

        async openDraw(id, title) {
            if (this.drawBusy) return;
            this.drawBusy = true;
            try {
                const state = await this.$wire.openDraw(id);
                if (!state) return;
                this.draw = {...state, id, title};
                this.balloons = [];
                this.fillBalloons();
                loadConfetti();
            } finally {
                this.drawBusy = false;
            }
        },

        closeDraw() {
            if (!this.draw) return;
            this.clearDrawTimers();
            this.drawBusy = false;
            this.draw = null;
            this.$wire.$refresh();
        },

        fillBalloons() {
            const wanted = Math.min(this.draw.people.length, MAX_BALLOONS);
            const balloons = this.balloons.slice(0, wanted);

            if (!balloons.length) {
                lanes = wanted ? bunchOf(wanted - 1)[0] + 1 : 0;
                risingSince = performance.now();
            }

            const taken = new Set(balloons.map((item) => item.lane));
            const elapsed = (performance.now() - risingSince) / 1000;

            for (let lane = 0; balloons.length < wanted; lane++) {
                if (!taken.has(lane)) balloons.push(createBalloon(sequence++, lane, lanes, elapsed));
            }

            this.balloons = balloons;
        },

        async burst(balloon) {
            if (this.drawBusy || balloon.popped) return;
            this.drawBusy = true;
            balloon.popped = true;
            if (!this.drawMuted && window.AudioContext) audioContext().resume();
            try {
                const before = this.draw.winners.length;
                const state = await this.$wire.burst(this.draw.id, before);
                if (!state || !this.draw) return;

                if (state.winners.length > before) {
                    await this.suspense();
                    if (!this.draw) return;
                    this.celebrate(state);
                }

                this.apply(state);
                this.balloons = this.balloons.filter((item) => item.id !== balloon.id);
                this.fillBalloons();
            } catch (e) {
                balloon.popped = false;
                console.error(e);
            } finally {
                this.drawBusy = false;
                this.drawCount = null;
                this.drawDim = false;
            }
        },

        async markAbsent(winnerId) {
            if (this.drawBusy) return;
            this.drawBusy = true;
            try {
                const state = await this.$wire.markAbsent(this.draw.id, winnerId);
                if (state && this.draw) this.apply(state);
            } finally {
                this.drawBusy = false;
            }
        },

        apply(state) {
            this.draw = {...this.draw, ...state};
        },

        async suspense() {
            if (this.drawEffect === 'spot') {
                this.drawDim = true;
                return this.pause(SPOTLIGHT_MS);
            }

            for (const n of [3, 2, 1]) {
                this.drawCount = fa(n);
                await this.pause(STEP_MS);
            }
            this.drawCount = null;
        },

        celebrate(state) {
            this.drawWinner = {...state.winners.at(-1), order: fa(state.winners.length)};
            clearTimeout(revealTimer);
            revealTimer = setTimeout(() => this.drawWinner = null, REVEAL_MS);

            if (!this.drawMuted) playApplause();

            window.confetti?.({...CONFETTI, particleCount: 140, spread: 100, startVelocity: 45});
            for (const x of CONFETTI_RAIN_X) {
                window.confetti?.({...CONFETTI, particleCount: 45, angle: 270, spread: 120, startVelocity: 14, gravity: 0.8, ticks: 600, origin: {x, y: -0.05}});
            }

            if (state.planned && this.presentCount(state) >= state.planned) {
                window.dispatchEvent(new CustomEvent('toast', {
                    detail: {message: `${fa(state.planned)} برنده برنامه‌ریزی کرده بودید. می‌توانید ادامه دهید.`, type: 'warning'},
                }));
            }
        },

        presentCount(state) {
            return state?.winners.filter((winner) => !winner.absent).length ?? 0;
        },

        pause(ms) {
            return new Promise((resolve) => timers.push(setTimeout(resolve, ms)));
        },

        clearDrawTimers() {
            timers.forEach(clearTimeout);
            clearTimeout(revealTimer);
            timers = [];
            this.drawCount = null;
            this.drawDim = false;
            this.drawWinner = null;
        },

        fa,
    };
};
