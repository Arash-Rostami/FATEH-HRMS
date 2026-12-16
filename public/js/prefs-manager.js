(() => {
    const TONES = new Set(['snow', 'pearl', 'mist', 'ash']);
    const MODAL_FX = new Set(['iris', 'diag', 'blinds']);
    const DIALOG_FX = new Set(['unfold', 'makeway', 'zoom']);
    const HUE_RE = /^hue:(\d{1,3})$/;

    const COLUMN_TABLES = {
        'dms-col-hidden': '.dms-doc-table',
        'ths-col-hidden': '.ths-ticket-table',
        'reservation-col-hidden': '.reservation-command-table',
        'taskboard-col-hidden': '.taskboard-card',
        'taskboard-table-col-hidden': '.taskboard-table',
        'taskboard-list-col-hidden': '.taskboard-list',
        'ai-report-col-hidden': '.ai-report-table',
        'correspondence-col-hidden': '.correspondence-table',
        'launchpad-col-hidden': '.launchpad-table',
        'media-col-hidden': '.media-episode-table',
        'release-request-col-hidden': '.release-request-table',
    };

    try {
        const root = document.documentElement;
        const get = (key) => localStorage.getItem(key);

        root.classList.toggle('app-density-compact', get('app-density') === 'compact');

        const tone = get('bg-tone');
        const hue = HUE_RE.exec(tone ?? '')?.[1];

        if (TONES.has(tone)) {
            root.dataset.bgTone = tone;
        } else if (hue !== undefined && Number(hue) <= 359) {
            root.dataset.bgTone = 'hue';
            root.style.setProperty('--tone-h', hue);
        }

        const modals = document.getElementsByClassName('custom-modal');
        let tracking = false;

        const trackOrigin = (e) => {
            if (e.target?.closest?.('.custom-modal-content')) return;
            const ox = `${e.clientX}px`;
            const oy = `${e.clientY}px`;
            for (const modal of modals) {
                modal.style.setProperty('--modal-ox', ox);
                modal.style.setProperty('--modal-oy', oy);
            }
        };

        const applyModalFx = () => {
            const simple = get('modal-simple') === 'true';
            const fx = simple ? null : get('modal-style');
            const dialogFx = simple ? null : get('dialog-style');

            if (simple) root.setAttribute('data-modal-simple', '');
            else root.removeAttribute('data-modal-simple');

            if (MODAL_FX.has(fx)) root.setAttribute('data-modal-fx', fx);
            else root.removeAttribute('data-modal-fx');

            if (DIALOG_FX.has(dialogFx)) root.setAttribute('data-dialog-fx', dialogFx);
            else root.removeAttribute('data-dialog-fx');

            const track = fx === 'iris';
            if (track === tracking) return;
            tracking = track;
            if (track) document.addEventListener('pointerdown', trackOrigin, { capture: true, passive: true });
            else document.removeEventListener('pointerdown', trackOrigin, { capture: true });
        };

        const sync = () => {
            root.classList.toggle('declutter', get('menu-declutter') === 'true');
            root.classList.toggle('scene-off', get('header-scene') === 'false');
            applyModalFx();
        };

        sync();
        document.addEventListener('livewire:navigated', sync);
        document.addEventListener('prefs:modal-style', applyModalFx);
        new MutationObserver(() => {
            if (!root.classList.contains('declutter') && get('menu-declutter') === 'true') root.classList.add('declutter');
        }).observe(root, { attributes: true, attributeFilter: ['class'] });

        const { maxScope, uid } = root.dataset;

        if (maxScope && uid && window.self === window.top) {
            root.classList.toggle('max-restore', get(`max:${maxScope}:${uid}`) !== null);
        }

        let css = '';
        for (const key in COLUMN_TABLES) {
            try {
                const hidden = JSON.parse(get(key));
                if (!Array.isArray(hidden)) continue;
                for (const col of hidden) {
                    if (typeof col === 'string') css += `${COLUMN_TABLES[key]} [data-col="${col}"]{display:none!important}`;
                }
            } catch {}
        }

        if (css) {
            const style = document.createElement('style');
            style.id = 'dms-col-visibility-style';
            style.textContent = css;
            document.head.appendChild(style);
        }
    } catch {}
})();
