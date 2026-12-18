const AUTH_URL = '/broadcasting/auth';
const EVENT = 'chat.signal';
const ACTIVITY_TIMEOUT_MS = 30000;
const PONG_TIMEOUT_MS = 8000;
const TRUST_AFTER_MS = 120000;
const MISSED_AFTER_MS = 3000;
const SUBSCRIBE_RETRY_MS = 30000;

let current = null;

export default function chatSignal(scope) {
    return {
        _sig: null,
        _sigOn: false,
        _sigConnected: false,
        _sigSubscribed: false,
        _sigSuspect: false,
        _sigConnectedAt: 0,
        _sigLastAt: 0,

        _signalHealthy() {
            if (!this._sigOn || !this._sigConnected || !this._sigSubscribed) return false;
            if (this._sigSuspect && Date.now() - this._sigConnectedAt < TRUST_AFTER_MS) return false;
            this._sigSuspect = false;
            return true;
        },

        _signalSet(key, value) {
            const was = this._signalHealthy();
            this[key] = value;
            if (was && !this._signalHealthy()) this._repollNow(false);
        },

        async _signalStart(signal) {
            const raw = this.$root?.dataset.signal;
            if (!raw || this._sig || this._sigStarting) return;
            let cfg;
            try {
                cfg = JSON.parse(raw);
            } catch {
                return;
            }
            this._sigStarting = true;
            if (current && current !== this) current._signalStop();
            current = this;
            let Pusher;
            try {
                ({ default: Pusher } = await import('pusher-js'));
            } catch {
                this._sigStarting = false;
                if (current === this) current = null;
                return;
            }
            if (signal.aborted || this._destroyed || this._sig || current !== this) {
                this._sigStarting = false;
                return;
            }

            this._sigOn = true;
            const pusher = new Pusher(cfg.key, {
                cluster: 'mt1',
                wsHost: cfg.host,
                wsPort: cfg.port,
                wssPort: cfg.port,
                forceTLS: cfg.tls,
                enabledTransports: ['ws', 'wss'],
                disableStats: true,
                activityTimeout: ACTIVITY_TIMEOUT_MS,
                pongTimeout: PONG_TIMEOUT_MS,
                channelAuthorization: {
                    endpoint: AUTH_URL,
                    headersProvider: () => ({
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        Accept: 'application/json',
                    }),
                },
            });
            this._sig = pusher;

            pusher.connection.bind('state_change', ({ current }) => {
                const connected = current === 'connected';
                if (connected) this._sigConnectedAt = Date.now();
                this._signalSet('_sigConnected', connected);
                if (!connected) this._signalSet('_sigSubscribed', false);
            });

            const channel = pusher.subscribe(`private-chat.${cfg.uid}`);
            channel.bind('pusher:subscription_succeeded', () => {
                this._sigLastAt = Date.now();
                this._signalSet('_sigSubscribed', true);
                if (!document.hidden) this._wakeOnPush();
            });
            channel.bind('pusher:subscription_error', (error) => {
                this._signalSet('_sigSubscribed', false);
                if (error?.status === 403) return;
                clearTimeout(this._sigRetry);
                this._sigRetry = setTimeout(() => {
                    if (this._sig && !this._sigSubscribed) channel.subscribe();
                }, SUBSCRIBE_RETRY_MS);
            });
            channel.bind(EVENT, (data) => {
                if (data?.s && data.s !== scope) return;
                this._sigLastAt = Date.now();
                if (!document.hidden) this._wakeOnPush();
            });

            signal.addEventListener('abort', () => this._signalStop(), { once: true });
        },

        _signalStop() {
            if (current === this) current = null;
            this._sigStarting = false;
            clearTimeout(this._sigRetry);
            this._sig?.disconnect();
            this._sig = null;
            this._sigOn = false;
            this._sigConnected = false;
            this._sigSubscribed = false;
        },

        _signalMissed() {
            if (!this._signalHealthy() || Date.now() - this._sigLastAt <= MISSED_AFTER_MS) return;
            this._sigSuspect = true;
            this._sigConnected = false;
            this._sigSubscribed = false;
            this._sig.disconnect();
            this._sig.connect();
            this._repollNow(false);
        },
    };
}
