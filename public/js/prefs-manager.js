(() => {
    const TONES = ['snow', 'pearl', 'mist', 'ash'];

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
    };

    try {
        const root = document.documentElement;
        const get = (key) => localStorage.getItem(key);

        root.classList.toggle('app-density-compact', get('app-density') === 'compact');

        const tone = get('bg-tone');
        const hue = /^hue:(\d{1,3})$/.exec(tone ?? '')?.[1];

        if (TONES.includes(tone)) {
            root.dataset.bgTone = tone;
        } else if (hue !== undefined && Number(hue) <= 359) {
            root.dataset.bgTone = 'hue';
            root.style.setProperty('--tone-h', hue);
        }

        const sync = () => {
            root.classList.toggle('declutter', get('menu-declutter') === 'true');
            root.classList.toggle('scene-off', get('header-scene') === 'false');
        };

        sync();
        document.addEventListener('livewire:navigated', sync);

        const { maxScope, uid } = root.dataset;

        if (maxScope && uid && window.self === window.top) {
            root.classList.toggle('max-restore', get(`max:${maxScope}:${uid}`) !== null);
        }

        const css = Object.entries(COLUMN_TABLES).flatMap(([key, table]) => {
            try {
                const hidden = JSON.parse(get(key));

                return Array.isArray(hidden)
                    ? hidden
                        .filter((col) => typeof col === 'string')
                        .map((col) => `${table} [data-col="${col}"]{display:none!important}`)
                    : [];
            } catch {
                return [];
            }
        }).join('');

        if (css) {
            const style = document.createElement('style');
            style.id = 'dms-col-visibility-style';
            style.textContent = css;
            document.head.appendChild(style);
        }
    } catch {}
})();
