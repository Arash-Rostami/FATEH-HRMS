function lastOpenStorageKey(scope) {
    if (!scope) return null;
    const uid = document.documentElement.dataset.uid;
    if (!uid) return null;
    return `last:${scope}:${uid}${window.self !== window.top ? ':f' : ''}`;
}

export default function lastOpenMixin(scope) {
    return {
        _lastOpenStorageKey: lastOpenStorageKey(scope),

        _persistLastOpen(id) {
            const key = this._lastOpenStorageKey;
            if (key === null || !id) return;

            try {
                localStorage.setItem(key, id);
            } catch (e) {}
        },

        _clearLastOpen() {
            const key = this._lastOpenStorageKey;
            if (key === null) return;

            try {
                localStorage.removeItem(key);
            } catch (e) {}
        },

        _noteRestore(id) {
            window.__restoreInits = (window.__restoreInits ?? 0) + 1;

            try {
                const crumb = {
                    scope: this._lastOpenStorageKey,
                    id,
                    n: window.__restoreInits,
                    t: Math.round(performance.now()),
                    y: Math.round(scrollY),
                    frame: window.self !== window.top,
                    vis: document.visibilityState,
                    at: new Date().toISOString(),
                    stack: (new Error().stack ?? '').split('\n').slice(1, 5).map((line) => line.trim()),
                };

                localStorage.setItem('chat:restore-trace', JSON.stringify(crumb));
                console.warn('[chat-restore]', crumb);
            } catch (e) {}
        },

        _readLastOpenId() {
            const key = this._lastOpenStorageKey;
            if (key === null) return null;

            try {
                const raw = localStorage.getItem(key);
                if (raw === null) return null;

                const parsed = parseInt(raw, 10);
                return parsed ? parsed : null;
            } catch (e) {
                return null;
            }
        },
    };
}
