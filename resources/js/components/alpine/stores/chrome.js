export default (Alpine) => {
    const pending = {};

    Alpine.store('chrome', {
        forceHidden: false,
        release: { html: '', loading: false, failed: false },
        menu: { html: '', loading: false, failed: false },

        load(name) {
            const fragment = this[name];
            if (!fragment) return Promise.resolve();
            if (fragment.html || pending[name]) return pending[name];

            fragment.loading = true;
            fragment.failed = false;

            pending[name] = fetch('/lazy/' + name, { credentials: 'same-origin', redirect: 'manual', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then((response) => (response.ok ? response.text() : Promise.reject(new Error(name))))
                .then((html) => { fragment.html = html; })
                .catch(() => { fragment.failed = true; })
                .finally(() => {
                    fragment.loading = false;
                    pending[name] = null;
                });

            return pending[name];
        },
    });
};
