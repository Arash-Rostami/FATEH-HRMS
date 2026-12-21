export default function newTabMixin() {
    return {
        wantsNewTab(event) {
            return !!event && !!(event.ctrlKey || event.metaKey);
        },

        openNewTab(href, event = null) {
            if (!href || href === '-' || event?.repeat) return false;
            window.open(href, '_blank', 'noopener');
            return true;
        },
    };
}
