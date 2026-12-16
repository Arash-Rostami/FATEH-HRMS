const DESKTOP_BREAKPOINT = 1024;

const isDesktop = () => window.innerWidth >= DESKTOP_BREAKPOINT;

export default function sidebar() {
    let rail, rr = null, ty = 0;

    const rightRail = () => rr?.isConnected ? rr : (rr = document.querySelector('.right-rail'));

    const railTop = () => {
        const el = rightRail();
        const first = el?.querySelector('button');
        return first ? el.getBoundingClientRect().top + first.offsetTop : null;
    };

    const railHeight = () => {
        const buttons = rightRail()?.querySelectorAll('button');
        if (!buttons?.length) return null;
        const first = buttons[0];
        const last = buttons[buttons.length - 1];
        return last.offsetTop + last.offsetHeight - first.offsetTop;
    };

    const update = () => {
        if (ty && !rail.style.transform) ty = 0;
        const r = rail.getBoundingClientRect();
        const base = r.top - ty;
        const top = railTop();
        if (top === null) return;
        let y = top - base;
        const dpr = window.devicePixelRatio || 1;
        y = Math.round(y * dpr) / dpr;
        if (y === ty) return;
        ty = y;
        rail.style.transform = `translate3d(0,${y}px,0)`;
    };

    const resize = () => {
        const h = railHeight();
        const value = h === null ? '' : `${h}px`;
        if (rail.style.height !== value) rail.style.height = value;
        update();
    };

    const settle = (tries = 40) => {
        resize();
        if (railHeight() === null && tries > 0) requestAnimationFrame(() => settle(tries - 1));
    };

    return {
        isExpanded: false,
        activeTab: '',
        hoveredItem: null,

        init() {
            rail = this.$refs.rail;
            this.activeTab = window.location.pathname;
            rail.removeAttribute('x-cloak');
            settle();
            this.$nextTick(resize);
        },

        resize,
        settle,
        upd: update,

        expand() {
            if (!this.isExpanded && isDesktop()) this.isExpanded = true;
        },

        collapse() {
            if (this.isExpanded && isDesktop()) this.isExpanded = false;
        },

        setHover(item) {
            this.hoveredItem = item;
        },

        clearHover() {
            this.hoveredItem = null;
        },

        isHovered(item) {
            return this.hoveredItem === item;
        },

        isActive(item) {
            return this.activeTab.includes(item);
        },
    };
}
