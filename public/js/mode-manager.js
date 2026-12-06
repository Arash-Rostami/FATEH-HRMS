(() => {
    const root = document.documentElement;

    const RENAMED = {
        menu_declutter: 'menu-declutter',
        menu_view_mode: 'menu-view-mode',
        menu_sort_alpha: 'menu-sort-alpha',
        menu_recent_items: 'menu-recent-items',
        menu_last_item_id: 'menu-last-item-id',
        bgTone: 'bg-tone',
        fontSizeLevel: 'font-size-level',
        backgroundEnabled: 'background-enabled',
        patternEnabled: 'pattern-enabled',
        activePattern: 'active-pattern',
        readingRuler: 'reading-ruler',
        doubleClickCopy: 'double-click-copy',
        calculator_state: 'calculator-state',
        stopwatch_state: 'stopwatch-state',
        audio_player_state: 'audio-player-state',
        hero_gadgets: 'hero-gadgets',
        google_translate_enabled: 'google-translate-enabled',
    };

    const get = (key) => {
        try {
            return localStorage.getItem(key);
        } catch {
            return null;
        }
    };

    try {
        for (const [from, to] of Object.entries(RENAMED)) {
            const value = localStorage.getItem(from);

            if (value === null) continue;
            if (localStorage.getItem(to) === null) localStorage.setItem(to, value);
            localStorage.removeItem(from);
        }
    } catch {}

    const dark = (get('user-mode') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark';
    const theme = get('user-theme') || window.__defaultTheme || 'default';

    root.classList.toggle('dark', dark);
    root.classList.toggle('declutter', get('menu-declutter') === 'true');
    root.classList.toggle('scene-off', get('header-scene') === 'false');

    theme === 'default'
        ? root.removeAttribute('data-theme')
        : root.setAttribute('data-theme', theme);
})();