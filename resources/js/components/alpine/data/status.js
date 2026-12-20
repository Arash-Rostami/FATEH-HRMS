const ABOUT_METADATA = [
    { key: 'department', icon: 'domain' },
    { key: 'division', icon: 'account_tree' },
    { key: 'section', icon: 'view_module' },
    { key: 'tenure', icon: 'schedule' },
];
const ABOUT_FIELDS = [
    { key: 'movies', icon: 'movie', label: 'فیلم، سریال و تئاتر', tone: 'tertiary' },
    { key: 'music', icon: 'headphones', label: 'موسیقی و پادکست', tone: 'secondary' },
    { key: 'hobbies', icon: 'palette', label: 'سرگرمی‌ها و علایق', tone: 'primary', layout: 'md:col-span-2' },
    { key: 'food', icon: 'restaurant', label: 'غذا و خوراکی', tone: 'gold' },
    { key: 'sports', icon: 'directions_bike', label: 'ورزش و تفریح', tone: 'sage' },
];
const CORE_KEYS = new Set(['bio', ...ABOUT_FIELDS.map(field => field.key)]);
const PAD = 56;
const DRAG_THRESHOLD = 5;

export default function status(view, wantsChart = false) {
    let aboutRequest = 0;

    return {
        view,
        collapsed: {},
        openId: null,
        down: false,
        dragged: false,
        startX: 0,
        startY: 0,
        startScroll: 0,
        startPageY: 0,
        hovering: false,
        mouseX: 0,
        mouseY: 0,
        toolsOpen: false,
        toolsX: 0,
        toolsY: 0,
        vBox: null,
        user: null,
        aboutMe: {},
        aboutDetailsReady: false,
        tab: 'levels',
        structureSub: 'layout',

        init() {
            const phone = window.matchMedia?.('(max-width: 767px)') ?? {matches: false, addEventListener() {}};
            this._phoneMql = phone;
            this._phoneFn = () => {
                if (phone.matches && this.view === 'chart') {
                    wantsChart = true;
                    this.view = 'grid';
                    this.$wire.toggleView('grid', false);
                } else if (!phone.matches && wantsChart && this.view === 'grid') {
                    wantsChart = false;
                    this.view = 'chart';
                    this.$wire.toggleView('chart', false);
                }
            };
            this._phoneFn();
            this.$watch('view', () => { if (!phone.matches) wantsChart = false; });
            phone.addEventListener('change', this._phoneFn);

            let node = this.$root.parentElement;
            const body = document.body;
            let scrollable = null;

            while (node !== null && node !== body) {
                if (node.scrollHeight > node.clientHeight + 1) {
                    scrollable = node;
                    break;
                }
                node = node.parentElement;
            }

            this.vBox = scrollable || document.scrollingElement || document.documentElement;
        },

        destroy() {
            this._phoneMql?.removeEventListener('change', this._phoneFn);
        },

        toggleDept(code) {
            this.collapsed[code] = !this.collapsed[code];
        },

        toggleCard(id) {
            this.openId = this.openId === id ? null : id;
        },

        openTools(e) {
            this.toolsOpen = true;
            this.toolsX = Math.min(Math.max(e.clientX, PAD), window.innerWidth - PAD);
            this.toolsY = Math.min(Math.max(e.clientY, PAD), window.innerHeight - PAD);
        },

        pan(dx, dy) {
            if (dx && this.$refs.depts) {
                this.$refs.depts.scrollBy({ left: dx, behavior: 'smooth' });
            }
            if (dy) {
                this.vBox.scrollBy({ top: dy, behavior: 'smooth' });
            }
        },

        resetData() {
            setTimeout(() => { this.user = null; }, 300);
        },

        async openAboutMe(profile) {
            const { user, aboutMe } = JSON.parse(profile);
            const request = ++aboutRequest;
            this.user = user;
            this.aboutMe = aboutMe ?? {};
            this.aboutDetailsReady = false;

            await this.$nextTick();
            if (request !== aboutRequest) return;

            this.$wire.showAboutModal = true;

            const loaded = await this.$wire.openAboutMe(user.id).catch(() => false);
            if (request === aboutRequest) this.aboutDetailsReady = loaded === true;
        },

        get showAboutDetails() {
            return this.aboutDetailsReady && this.user?.id === this.$wire.aboutMeUserId;
        },

        get aboutAvatars() {
            return this.user ? [this.user] : [];
        },

        get aboutName() {
            return this.user?.name || 'دربارهٔ همکار';
        },

        get aboutMetadata() {
            return ABOUT_METADATA.filter(({ key }) => this.user?.[key]);
        },

        get aboutColors() {
            const colors = this.user?.favoriteColors;
            if (!Array.isArray(colors)) return [];

            return colors.map(color => ({ color, style: { background: color } }));
        },

        get extraKeys() {
            return Object.keys(this.aboutMe).filter(k => this.aboutMe[k] && !CORE_KEYS.has(k));
        },

        get aboutFields() {
            const extras = this.extraKeys.map(key => ({ key, icon: 'edit_note', label: key.replaceAll('_', ' '), tone: 'neutral' }));
            return [...ABOUT_FIELDS, ...extras].filter(({ key }) => this.aboutMe[key]);
        },

        get aboutEmpty() {
            return !this.aboutMe.bio && this.aboutFields.length === 0;
        },

        aboutTone(tone) {
            if (tone === 'gold' || tone === 'sage') return `--c:var(--tool-${tone}-color);--b:var(--tool-${tone}-bg);--f:var(--tool-${tone}-color)`;
            if (tone === 'neutral') return '--c:var(--md-sys-color-outline-variant);--b:var(--md-sys-color-surface-variant);--f:var(--md-sys-color-on-surface-variant)';
            return `--c:var(--md-sys-color-${tone});--b:var(--md-sys-color-${tone}-container);--f:var(--md-sys-color-on-${tone}-container)`;
        },

        onMouseDown(e) {
            this.down = true;
            this.dragged = false;
            this.startX = e.clientX;
            this.startY = e.clientY;
            this.startScroll = this.$refs.depts?.scrollLeft ?? 0;
            this.startPageY = this.vBox.scrollTop;
        },

        onMouseMove(e) {
            this.mouseX = e.clientX;
            this.mouseY = e.clientY;

            if (!this.down) {
                return;
            }

            e.preventDefault();

            if (Math.abs(e.clientX - this.startX) > DRAG_THRESHOLD || Math.abs(e.clientY - this.startY) > DRAG_THRESHOLD) {
                this.dragged = true;
            }

            if (this.$refs.depts) {
                this.$refs.depts.scrollLeft = this.startScroll - (e.clientX - this.startX);
            }

            this.vBox.scrollTop = this.startPageY - (e.clientY - this.startY);
        },

        onMouseUp() {
            this.down = false;
        },

        onMouseLeave() {
            this.down = false;
            this.hovering = false;
        },

        onWheel(e) {
            if (this.$refs.depts && this.$refs.depts.scrollWidth > this.$refs.depts.clientWidth) {
                e.preventDefault();
                this.$refs.depts.scrollLeft += e.deltaY;
            }
        },

        onClickCapture(e) {
            if (this.dragged) {
                e.stopPropagation();
                this.dragged = false;
            }
        }
    };
}
