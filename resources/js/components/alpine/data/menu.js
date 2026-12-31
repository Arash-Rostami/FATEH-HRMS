import { prefetchModule } from '../module-runtime.js';
import fancyboxMixin from '../mixins/fancybox.js';
import highlightMatchMixin from '../mixins/highlightMatch.js';
import persistentStateMixin from '../mixins/persistentState.js';
import newTabMixin from '../mixins/newTab.js';
import { OLD_PINS_KEY, PIN_LIMIT, PINS_EVENT, PINS_KEY, eligiblePinCount, readPins, writePins } from './shortcut.js';

const PIN_KEYS = {taskboard: 'tasks', project: 'projects', form: 'forms', announce: 'post', faq: 'faqs', channel: 'channels'};

const pinKeyOf = (i) => (i.href === '-' || i.adminOnly || i.pin === null ? null : i.pin ?? PIN_KEYS[i.module] ?? i.module ?? null);

const withSearchKey = (i) => ({...i, pin: pinKeyOf(i), _searchKey: `${i.title || ''} ${i.sub || ''} ${i.module || ''} ${pinKeyOf(i) || ''}`.toLowerCase()});

const BASE_ITEMS = [
    {id: 'admin-controller', href: '/admin', icon: 'admin_panel_settings', title: 'پنل مدیریت', sub: 'تنظیمات سیستمی', adminOnly: true, group: 'اصلی'},
    {id: 'dashboard-controller', href: '/dashboard', icon: 'home', title: 'خانه', sub: 'صفحهٔ اصلی', pin: 'home', group: 'اصلی'},
    {id: 'profile-controller', href: '/profile?tab=info', icon: 'person', title: 'پروفایل', sub: 'حساب و اطلاعات', module: 'profile', group: 'پروفایل'},
    {id: 'onboarding-controller', href: '/profile?tab=onboarding', icon: 'apartment', title: 'آنبوردینگ', sub: 'آشنایی با شرکت', module: 'profile', pin: null, group: 'پروفایل'},
    {id: 'tasks-controller', href: '/tasks', icon: 'dashboard', title: 'برد وظایف', sub: 'فردی/تیمی', module: 'taskboard', group: 'فضای کاری'},
    {id: 'projects-controller', href: '/projects', icon: 'workspaces', title: 'پروژه‌ها', sub: 'فضای کاری تیمی', module: 'project', group: 'فضای کاری'},
    {id: 'tasksheet-controller', href: '/tasksheet', icon: 'assignment_turned_in', title: 'تسک‌شیت', sub: 'گزارش عملکرد شخصی', module: 'tasksheet', group: 'فضای کاری'},
    {id: 'forms-controller', href: '/forms', icon: 'fact_check', title: 'فرم‌ساز', sub: 'ثبت و تأیید گزارش', module: 'form', group: 'فضای کاری'},
    {id: 'ai-report-controller', href: '/ai-report', icon: 'article', title: 'گزارش ساز هوشمند', sub: 'تولید گزارش با هوش مصنوعی', module: 'ai-report', group: 'فضای کاری', ai: true},
    {id: 'ai-assistant', href: '-', icon: 'auto_awesome', title: 'دستیار هوش مصنوعی', sub: 'گفتگو با هوش مصنوعی', module: 'ai-assistant', action: 'ai-assistant', group: 'فضای کاری', ai: true, requires: 'aiAssistant'},
    {id: 'correspondence-controller', href: '/correspondence', icon: 'mail', title: 'مکاتبات', sub: 'نامه‌های اداری', module: 'correspondence', group: 'خدمات', aiView: 'correspondence:ai'},
    {id: 'dms-controller', href: '/dms', icon: 'folder_open', title: 'مدیریت اسناد', sub: 'سرویس', module: 'dms', group: 'دانش سازمانی'},
    {id: 'launchpad-controller', href: '/launchpad', icon: 'rocket_launch', title: 'پیشخوان برنامه‌ها', sub: 'برنامه‌های تعاملی', module: 'launchpad', group: 'خدمات', ai: true},
    {id: 'library-controller', href: '/knowledge?tab=reports', icon: 'menu_book', title: 'کتابخانه (گزارشات)', sub: 'گزارش‌های رسمی واحدها', module: 'knowledge', group: 'دانش سازمانی'},
    {id: 'media-controller', href: '/knowledge?tab=media', icon: 'video_library', title: 'رسانه', sub: 'صوت و ویدیوی آموزشی', module: 'knowledge', pin: null, offKey: 'knowledge:media', group: 'دانش سازمانی'},
    {id: 'ths-controller', href: '/ths', icon: 'support_agent', title: 'تیکتینگ', sub: 'ثبت و پیگیری', module: 'ths', group: 'خدمات', aiView: 'ths:ai'},
    {id: 'suggestion-controller', href: '/suggestion', icon: 'lightbulb', title: 'پیشنهادات', sub: 'کانون نقاط نظر سازمانی', pin: 'suggestion', group: 'سازمان'},
    {id: 'reservation-seat', href: '/reservation?tab=seat', icon: 'chair_alt', title: 'رزرو میز', sub: 'جایگاه اداری', resourceType: 'seat', module: 'reservation', group: 'رزرواسیون'},
    {id: 'reservation-spot', href: '/reservation?tab=spot', icon: 'local_parking', title: 'رزرو پارکینگ', sub: 'جای پارک', resourceType: 'spot', module: 'reservation', group: 'رزرواسیون'},
    {id: 'reservation-car', href: '/reservation?tab=car', icon: 'directions_car', title: 'رزرو خودرو', sub: 'ماشین شرکت', resourceType: 'car', module: 'reservation', group: 'رزرواسیون'},
    {id: 'reservation-appointment', href: '/reservation?tab=meeting', icon: 'event_available', title: 'رزرو ملاقات', sub: 'جلسه کاری', resourceType: 'meeting', module: 'reservation', group: 'رزرواسیون'},
    {id: 'contacts-controller', href: '/contacts', icon: 'perm_contact_calendar', title: 'پیام‌رسان', sub: 'پیام‌رسان داخلی', module: 'contact', group: 'ارتباطات', aiView: 'contact:ai'},
    {id: 'channels', href: '/channels', icon: 'campaign', title: 'گروه‌ها', sub: 'گروه‌های موضوعی', module: 'channel', group: 'ارتباطات', aiView: 'channel:ai'},
    {id: 'ads-controller', href: '/ads', icon: 'work', title: 'فرصت‌های شغلی', sub: 'استخدامی', pin: 'ads', group: 'سازمان'},
    {id: 'authority-controller', href: '/authority', icon: 'verified_user', title: 'اختیارات', sub: 'واحدهای سازمانی', pin: 'authority', group: 'سازمان'},
    {id: 'energy-controller', href: '/energy', icon: 'energy', title: 'پرسشنامه انرژی', sub: 'ارزیابی فردی', module: 'energy', group: 'سازمان'},
    {id: 'calculator-controller', href: '-', icon: 'computer', title: 'ماشین‌حساب', sub: 'محاسبه و مرور نتیجه‌ها', action: 'calculate', group: 'ابزارها'},
    {id: 'stopwatch-controller', href: '-', icon: 'timer', title: 'زمان‌سنج', sub: 'شمارش معکوس با زنگ', action: 'stopwatch', group: 'ابزارها'},
    {id: 'radio-controller', href: '-', icon: 'radio', title: 'رادیو', sub: 'موسیقی آنلاین', action: 'radio', group: 'ابزارها'},
    {id: 'documents-controller', href: '/profile?tab=documents', icon: 'folder_open', title: 'مدارک و اسناد', sub: 'آپلود و دانلود', module: 'profile', pin: null, group: 'پروفایل'},
    {id: 'credentials-controller', href: '/profile?tab=credentials', icon: 'verified_user', title: 'دسترس', sub: 'مجوزها و رمزها', module: 'profile', pin: null, group: 'پروفایل'},
    {id: 'analytics-controller', href: '/analytics', icon: 'analytics', title: 'تحلیل‌های سازمانی', sub: 'آمار منابع انسانی', module: 'analytics', group: 'سازمان'},
    {id: 'post-tab', href: '/dashboard?tab=post', icon: 'announcement', title: 'اعلانات', sub: 'اطلاعیه‌های سازمان', module: 'announce', group: 'ارتباطات'},
    {id: 'feed-tab', href: '/dashboard?tab=feed', icon: 'newspaper', title: 'اخبار', sub: 'خبرهای سازمان', module: 'feed', group: 'ارتباطات'},
    {id: 'calendar-tab', href: '/dashboard?tab=calendar', icon: 'calendar_month', title: 'تقویم', sub: 'رویدادها و مناسبت‌ها', module: 'calendar', group: 'فضای کاری'},
    {id: 'status-tab', href: '/dashboard?tab=status', icon: 'badge', title: 'وضعیت همکاران', sub: 'حضور و وضعیت تیم', module: 'status', group: 'سازمان'},
    {id: 'gallery-tab', href: '/dashboard?tab=gallery', icon: 'photo_library', title: 'گالری', sub: 'عکس‌ها و آلبوم‌ها', module: 'gallery', group: 'سازمان'},
    {id: 'links-tab', href: '/dashboard?tab=links', icon: 'link', title: 'لینک‌ها', sub: 'پیوندهای کاربردی', module: 'links', group: 'ابزارها'},
    {id: 'faq-tab', href: '/dashboard?tab=faqs', icon: 'quiz', title: 'پرسش‌های متداول', sub: 'پاسخ پرسش‌های رایج', module: 'faq', offKey: 'faqs', group: 'دانش سازمانی'},
].map(withSearchKey);

const FOLD_MAP = {'ي': 'ی', 'ك': 'ک', '\u200c': ''};

const foldChar = (c) => FOLD_MAP[c];

function foldSearch(value) {
    return String(value || '').trim().toLowerCase().replace(/[يك\u200c]/g, foldChar)
        .replace(/[۰-۹٠-٩]/g, (digit) => digit.charCodeAt(0) & 15);
}

const HOME_TABS = [
    {id: 'home', label: 'خانه', alias: 'home'},
    {id: 'post', label: 'اعلانات', alias: 'post announce', off: ['announce', 'post']},
    {id: 'feed', label: 'اخبار', alias: 'feed news'},
    {id: 'calendar', label: 'تقویم', alias: 'calendar'},
    {id: 'status', label: 'وضعیت', alias: 'status'},
    {id: 'gallery', label: 'گالری', alias: 'gallery'},
    {id: 'links', label: 'لینک‌ها', alias: 'link links'},
    {id: 'faqs', label: 'پرسش‌های متداول', alias: 'faq faqs', off: ['faq', 'faqs']},
].map((tab) => ({...tab, _searchKey: foldSearch(`${tab.label} ${tab.alias}`)}));

const tabIsOff = (tab, off) => (tab.off || [tab.id]).some((key) => off.has(key));

const RECENT_KEY = 'menu-recent-items';
const RECENT_MAX = 8;
const LAST_ITEM_KEY = 'menu-last-item-id';
const VIEW_MODE_KEY = 'menu-view-mode';
const SORT_ALPHA_KEY = 'menu-sort-alpha';
const MQ_LARGE = '(min-width: 640px)';
const SWIPE_THRESHOLD = 50;
const WHEEL_THRESHOLD = 20;
const WHEEL_COOLDOWN = 200;
const VIEW_MODES = new Set(['grid', 'list', 'grouped']);
const COLLATOR = new Intl.Collator('fa');
const byTitle = (a, b) => COLLATOR.compare(a.title, b.title);
const SYNTHETIC_EVENT = Object.freeze({preventDefault() {}, ctrlKey: false, metaKey: false});
const NO_HINTS = Object.freeze([]);
const perPageFor = (large) => (large ? 12 : 8);

export default function menu(options = {}) {
    const itemMap = new Map();
    let sortedKey = '', sortedCache = null;
    let groupedSource = null, groupedCache = null;
    let pagedSource = null, pagedPerPage = null, pagedCache = null;
    let recentFor = null, recentCache = null;
    let filterSource = null, filterQuery = null, filterCache = null;
    let pagesFor = null, pagesCache = null;
    let hintsTabs = null, hintsQuery = null, hintsCache = NO_HINTS;
    let desktopMql = null, desktopListener = null;
    let mql = null, mediaListener = null, declutterToggleListener = null, sheetListener = null, pinsListener = null, navigatingListener = null;
    const shortcutKeys = new Set(options.shortcutKeys || []);

    return {
        ...fancyboxMixin(),
        ...highlightMatchMixin(),
        ...persistentStateMixin(),
        ...newTabMixin(),
        menuOpen: false,
        railTabs: [],
        railActive: '',
        items: [],
        homeTabs: [],
        current: 0,
        perPage: 12,
        search: '',
        focusIndex: null,
        recentIds: [],
        showRecentOnly: false,
        pinEditMode: false,
        viewMode: 'grid',
        sortAlpha: false,
        isDark: false,
        touchStartX: 0,
        touchEndX: 0,
        touchStartY: 0,
        touchEndY: 0,
        wheelAt: 0,

        _pinsVersion: 0,
        pins: [],

        get hasAiItems() {
            return this.items.some((item) => item.ai);
        },

        get hasAgentItems() {
            return this.items.some((item) => item.agent);
        },

        get sortedItems() {
            const pins = this.pins;
            const alpha = this.sortAlpha;
            if (!alpha && !pins.length) return this.items;

            const key = (alpha ? '1|' : '0|') + this._pinsVersion;
            if (sortedKey === key) return sortedCache;

            const top = [], rest = [];
            for (const item of this.items) (pins.includes(item.pin) ? top : rest).push(item);
            if (alpha) {
                top.sort(byTitle);
                rest.sort(byTitle);
            }
            sortedCache = top.concat(rest);
            sortedKey = key;
            return sortedCache;
        },

        get groupedItems() {
            const visible = this.allVisibleItems;
            if (groupedSource === visible) return groupedCache;

            const groups = new Map();
            for (const item of visible) {
                const label = item.group || 'سایر';
                const group = groups.get(label);
                if (group) group.items.push(item);
                else groups.set(label, {label, items: [item]});
            }

            groupedSource = visible;
            groupedCache = [...groups.values()];
            return groupedCache;
        },

        get paginatedData() {
            const items = this.sortedItems;
            const pp = this.perPage;
            if (pagedSource === items && pagedPerPage === pp) return pagedCache;

            const pages = [];
            for (let i = 0; i < items.length; i += pp) pages.push(items.slice(i, i + pp));

            pagedSource = items;
            pagedPerPage = pp;
            pagedCache = pages;
            return pages;
        },

        _filteredItems() {
            if (this.showRecentOnly) {
                const ids = this.recentIds;
                if (recentFor !== ids) {
                    recentFor = ids;
                    recentCache = ids.map((id) => itemMap.get(id)).filter(Boolean);
                }
                return recentCache;
            }

            const q = foldSearch(this.search);
            if (!q) return null;

            const source = this.sortedItems;
            if (filterSource !== source || filterQuery !== q) {
                filterSource = source;
                filterQuery = q;
                filterCache = source.filter((item) => foldSearch(item._searchKey).includes(q));
            }
            return filterCache;
        },

        get activePages() {
            const filtered = this._filteredItems();
            if (filtered === null) return this.paginatedData;
            if (pagesFor !== filtered) {
                pagesFor = filtered;
                pagesCache = [filtered];
            }
            return pagesCache;
        },

        get allVisibleItems() {
            return this._filteredItems() ?? this.sortedItems;
        },

        get tabHints() {
            const q = foldSearch(this.search);
            if (!q || this.showRecentOnly) return NO_HINTS;
            const tabs = this.homeTabs;
            if (hintsTabs !== tabs || hintsQuery !== q) {
                hintsTabs = tabs;
                hintsQuery = q;
                hintsCache = tabs.filter((tab) => tab._searchKey.includes(q));
            }
            return hintsCache;
        },

        get tabHintText() {
            const names = this.tabHints.map((tab) => tab.label).join('، ');
            if (!names) return '';
            return names + ' از قبل در صفحهٔ خانه فهرست شده. نوار سمت راست را ببینید؛ در موبایل، نوار پایین.';
        },

        get activeIndex() {
            return this.search.trim() !== '' || this.showRecentOnly ? 0 : this.current;
        },

        get currentFocusableItems() {
            return this.viewMode === 'grid'
                ? this.activePages[this.activeIndex] || []
                : this.allVisibleItems;
        },

        get searchEl() {
            const mobile = this.$refs.searchInputMobile;
            return mobile && mobile.offsetParent !== null ? mobile : this.$refs.searchInput;
        },

        get notifiedCount() {
            let count = 0;
            for (const item of this.items) if (item.hasNotification) count++;
            return count;
        },

        _pageForItem(id) {
            if (id == null) return 0;
            const idx = this.sortedItems.findIndex((item) => item.id === id);
            return idx === -1 ? 0 : Math.floor(idx / this.perPage);
        },

        listCols(count) {
            return count > 12 ? 3 : count > 4 ? 2 : 1;
        },

        pageHasNotification(pageIndex) {
            return !!this.paginatedData[pageIndex]?.some((item) => item.hasNotification);
        },

        toggleTheme() {
            window.ThemeManager?.toggleMode?.();
            this.isDark = !this.isDark;
        },

        toggleSortAlpha() {
            this.sortAlpha = !this.sortAlpha;
            this._saveState(SORT_ALPHA_KEY, this.sortAlpha);
            this.focusIndex = null;
        },

        toggleDeclutter() {
            const focus = this.$store.focus;
            focus.setDeclutter(!focus.declutter);
        },

        togglePinEdit() {
            this.pinEditMode = !this.pinEditMode;
            this.focusIndex = null;
        },

        isPinned(item) {
            return !!item?.pin && this.pins.includes(item.pin);
        },

        togglePin(item, event) {
            if (event) {
                event.preventDefault();
                event.stopPropagation();
            }
            if (!item?.pin) return;

            const wasPinned = this.isPinned(item);
            const list = readPins();
            if (!wasPinned && eligiblePinCount(list, (key) => shortcutKeys.has(key)) >= PIN_LIMIT) {
                this.$dispatch('toast', {message: 'لیست پر است', type: 'warning'});
                return;
            }
            writePins(wasPinned ? list.filter((key) => key !== item.pin) : [...list, item.pin]);
            this.focusIndex = null;

            if (!wasPinned && this.search.trim() === '' && !this.showRecentOnly) {
                this.current = 0;
            }
        },

        recordRecent(item) {
            const id = item?.id;
            if (!id) return;

            this.recentIds = [id, ...this.recentIds.filter((r) => r !== id)].slice(0, RECENT_MAX);
            this._saveState(RECENT_KEY, this.recentIds);
        },

        toggleRecentOnly() {
            this.showRecentOnly = !this.showRecentOnly;
            this.search = '';
            this.current = 0;
            this.focusIndex = null;
        },

        handleItemClick(item, event) {
            if (item.disabled) {
                event.preventDefault();
                return;
            }
            if (item.href === '-') {
                event.preventDefault();
                if (item.action) this.$dispatch(item.action);
            }
            if (event.ctrlKey || event.metaKey || event.shiftKey) {
                setTimeout(() => this.recordRecent(item), 0);
                return;
            }
            this.recordRecent(item);
            this.closeMenu();
        },

        openInPlace(item, event) {
            this.handleItemClick(item, event);
            if (event.defaultPrevented || item.href === '-' || event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            document.documentElement.classList.remove('overflow-hidden');
            let url = null;
            try { url = new URL(item.href, location.origin); } catch (e) {}
            if (url !== null && /^https?:$/.test(url.protocol) && url.origin !== location.origin) {
                this.openNewTab(item.href);
            } else if (url === null || url.origin !== location.origin || !window.Livewire || url.pathname.startsWith('/admin')) {
                window.location.href = item.href;
            } else if (url.pathname === '/dashboard' && location.pathname === '/dashboard' && url.searchParams.get('tab')) {
                window.dispatchEvent(new CustomEvent('switch-tab', {detail: {tab: url.searchParams.get('tab')}}));
            } else {
                prefetchModule(item.module);
                window.Livewire.navigate(item.href);
            }
        },

        activate(item, event = null) {
            if (this.wantsNewTab(event) && !item.disabled && item.href !== '-') {
                if (this.openNewTab(item.href, event)) this.recordRecent(item);
                return;
            }
            this.openInPlace(item, {...SYNTHETIC_EVENT, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; }});
        },

        _focusPageEdge(last) {
            this.$nextTick(() => {
                const page = this.currentFocusableItems;
                this.focusIndex = (last ? page[page.length - 1] : page[0])?.id ?? null;
            });
        },

        moveFocus(delta) {
            const items = this.currentFocusableItems;
            const len = items.length;
            if (len === 0) return;

            const canPage = this.viewMode === 'grid' && this.search.trim() === '' && !this.showRecentOnly;
            const pos = items.findIndex((item) => item.id === this.focusIndex);

            if (pos === -1) {
                this.focusIndex = items[delta > 0 ? 0 : len - 1].id;
                return;
            }

            const target = pos + delta;

            if (target < 0 && canPage && this.current > 0) {
                this.prev();
                this._focusPageEdge(true);
                return;
            }

            if (target >= len && canPage && this.current < this.paginatedData.length - 1) {
                this.next();
                this._focusPageEdge(false);
                return;
            }

            this.focusIndex = items[Math.min(Math.max(target, 0), len - 1)].id;
        },

        openFocused(event = null) {
            const item = this.currentFocusableItems.find((i) => i.id === this.focusIndex);
            if (item) this.activate(item, event);
        },

        openTopResult(event = null) {
            const tab = window.innerWidth < 1024 && this.search.trim() !== '' ? this.railTabs.find(t => this.railMatches(t)) : null;
            if (tab) return this.openRailTab(tab.key);
            const item = this.currentFocusableItems[0];
            if (item) this.activate(item, event);
        },

        handleWheel(e) {
            if (Math.abs(e.deltaX) <= Math.abs(e.deltaY) || Math.abs(e.deltaX) < WHEEL_THRESHOLD) return;
            e.preventDefault();
            if (!this.canPage()) return;
            const now = Date.now();
            const idle = now - this.wheelAt >= WHEEL_COOLDOWN;
            this.wheelAt = now;
            if (!idle) return;
            if (e.deltaX < 0) this.next();
            else this.prev();
        },

        canPage() {
            return this.viewMode === 'grid' && this.search.trim() === '' && !this.showRecentOnly;
        },

        handleSwipe() {
            const d = this.touchEndX - this.touchStartX;
            if (Math.abs(d) < SWIPE_THRESHOLD || Math.abs(d) < Math.abs(this.touchEndY - this.touchStartY) || !this.canPage()) return;
            if (d > 0) this.next();
            else this.prev();
        },

        handleGlobalKeydown(e) {
            if (!this.menuOpen) return;

            const {key} = e;

            if (key === 'Escape') { e.preventDefault(); return this.closeMenu(); }

            const input = this.searchEl;
            const inSearch = document.activeElement === input || document.activeElement?.id === 'sheet_search';

            if (key.startsWith('Arrow')) e.stopImmediatePropagation?.();

            if (window.innerWidth < 1024) {
                if (key === 'Enter' && inSearch) { e.preventDefault(); this.openTopResult(e); }
                return;
            }

            if (key === '/' && !inSearch) {
                e.preventDefault();
                input?.focus();
                return;
            }

            if (!inSearch && ((key === 'Enter' && this.focusIndex === null && e.target?.closest?.('a[href],button'))
                || (key === ' ' && e.target?.closest?.('button')))) return;

            if (key === 'Enter') {
                const body = this.$store?.chrome?.menu;
                if (body?.failed && !body.html) return;
                e.preventDefault();
                if (inSearch) this.openTopResult(e);
                else this.openFocused(e);
                return;
            }

            if (inSearch) return;

            if (this.search === '' && key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                e.preventDefault();
                this.search = key;
                this.$nextTick(() => this.searchEl?.focus());
                return;
            }

            if (key === 'ArrowLeft' || key === 'ArrowRight') {
                e.stopImmediatePropagation();
                this.moveFocus(key === 'ArrowLeft' ? 1 : -1);
            }
        },

        loadRailTabs() {
            const el = document.querySelector('[data-rail-tabs]');
            try { this.railTabs = el ? JSON.parse(el.dataset.railTabs) : []; } catch (e) { this.railTabs = []; }
            this.railActive = el?.dataset.railActive ?? '';
        },

        openRailTab(key) {
            this.closeMenu();
            if (location.pathname !== '/dashboard' && window.Livewire) return window.Livewire.navigate('/dashboard?tab=' + encodeURIComponent(key));
            window.dispatchEvent(new CustomEvent('switch-tab', {detail: {tab: key}}));
        },

        railMatches(tab) {
            const q = this.search.trim();
            return q === '' || foldSearch(tab.label).includes(foldSearch(q));
        },

        async openMenu() {
            this.menuOpen = true;
            this.loadRailTabs();
            this.perPage = perPageFor(mql.matches);
            this.current = this._pageForItem(this._loadState(LAST_ITEM_KEY, null));
            if (window.innerWidth < 1024) return;
            await this.$store.chrome.load('menu');
            if (!this.menuOpen) return;
            this.$nextTick(() => this.searchEl?.focus());
        },

        warmMenu() {
            if (window.innerWidth >= 1024) this.$store.chrome.load('menu');
        },

        toggleMenu() {
            if (this.menuOpen) return this.closeMenu();
            this.openMenu();
        },

        closeMenu() {
            this.menuOpen = false;
            this.search = '';
            this.showRecentOnly = false;
            this.pinEditMode = false;
            this.focusIndex = null;
        },

        prev() {
            if (this.current > 0) this.current--;
        },

        next() {
            if (this.current < this.paginatedData.length - 1) this.current++;
        },

        updatePerPage(e) {
            const perPage = perPageFor(e.matches);
            if (this.perPage !== perPage) {
                this.perPage = perPage;
                this.current = 0;
            }
            if (this.menuOpen && window.innerWidth >= 1024) this.$store.chrome.load('menu');
        },

        init() {
            const canAdmin = options.canAdmin === true;
            const disabledTypes = new Set(options.disabledReservationTypes || []);
            const off = new Set(options.off || []);
            const pilot = new Set(options.pilot || []);
            const menuState = options.menuState || {};

            const wide = window.innerWidth >= 1024;
            const reservationRows = BASE_ITEMS.filter((base) => base.module === 'reservation' && !disabledTypes.has(base.resourceType));
            const reservationPinId = options.reservationDefault ? reservationRows.find((base) => base.resourceType === options.reservationDefault)?.id : undefined;

            const items = [];
            for (const base of BASE_ITEMS) {
                if ((!base.adminOnly || canAdmin) && !off.has(base.module) && !off.has(base.id.split('-')[0]) && (!base.requires || options[base.requires] === true) && !(base.resourceType && disabledTypes.has(base.resourceType)) && !(base.offKey && off.has(base.offKey))) {
                    const {id} = base;
                    const ai = base.aiView ? !!(options.aiViews && options.aiViews[base.aiView.split(':')[0]]) && !off.has(base.aiView) : base.ai;
                    const pin = base.module === 'reservation' && id !== reservationPinId ? null : base.pin;
                    const item = Object.freeze({
                        ...base,
                        pin,
                        ai,
                        aiIcon: ai === true,
                        agent: (options.agentModules || []).includes(base.module),
                        pilot: pilot.has(base.module) || pilot.has(base.id.split('-')[0]) || pilot.has(base.offKey),
                        get hasNotification() {
                            return globalThis.Alpine?.store('menuBadges')?.on(id, menuState[id], options.menuRevs?.[id]) ??!!menuState[id];
                        },
                    });
                    items.push(item);
                    itemMap.set(id, item);
                }
            }
            const home = itemMap.get('dashboard-controller');
            const fitHome = (isWide) => {
                if (!home) return;
                if (isWide) itemMap.delete(home.id);
                else itemMap.set(home.id, home);
                this.items = Object.freeze(isWide ? items.filter((item) => item !== home) : items);
                sortedKey = '';
                recentFor = null;
            };
            fitHome(wide);

            this.homeTabs = Object.freeze(HOME_TABS
                .filter((tab) => !tabIsOff(tab, off))
                .map(({id, label, _searchKey}) => Object.freeze({id, label, _searchKey})));

            this.recentIds = this._loadState(RECENT_KEY, []);

            const savedView = this._loadState(VIEW_MODE_KEY, 'grid');
            this.viewMode = VIEW_MODES.has(savedView) ? savedView : 'grid';

            this.sortAlpha = !!this._loadState(SORT_ALPHA_KEY, false);

            const oldPins = this._loadState(OLD_PINS_KEY, null);
            if (oldPins !== null) {
                const legacy = Array.isArray(oldPins) ? oldPins : [];
                const pinOf = (id) => BASE_ITEMS.find((base) => base.id === id)?.pin;
                const merged = [...readPins()];
                for (const key of legacy.map(pinOf)) {
                    if (key && shortcutKeys.has(key) && !merged.includes(key) && eligiblePinCount(merged, (k) => shortcutKeys.has(k)) < PIN_LIMIT) merged.push(key);
                }
                if (writePins(merged)) {
                    const left = legacy.filter((id) => !merged.includes(pinOf(id)));
                    if (left.length) this._saveState(OLD_PINS_KEY, left);
                    else this._clearState(OLD_PINS_KEY);
                }
            }
            this.pins = readPins();
            pinsListener = (e) => {
                if (e.key && e.key !== PINS_KEY) return;
                this.pins = readPins();
                this._pinsVersion++;
            };
            window.addEventListener(PINS_EVENT, pinsListener);
            window.addEventListener('storage', pinsListener);

            declutterToggleListener = () => this.toggleDeclutter();
            window.addEventListener('declutter-toggle', declutterToggleListener);
            sheetListener = () => { if (!this.menuOpen) this.toggleMenu(); };
            window.addEventListener('menu-sheet', sheetListener);

            navigatingListener = () => { if (this.menuOpen) this.closeMenu(); };
            document.addEventListener('livewire:navigating', navigatingListener);

            if (window.ThemeManager?.getUserMode) {
                this.isDark = window.ThemeManager.getUserMode() === 'dark';
            }

            this.initFancybox();

            mql = window.matchMedia(MQ_LARGE);
            this.perPage = perPageFor(mql.matches);
            mediaListener = (e) => this.updatePerPage(e);
            mql.addEventListener('change', mediaListener);

            desktopMql = window.matchMedia('(min-width: 1024px)');
            desktopListener = (e) => {
                fitHome(e.matches);
                if (this.menuOpen) this.closeMenu();
            };
            desktopMql.addEventListener('change', desktopListener);

            this.current = this._pageForItem(this._loadState(LAST_ITEM_KEY, null));

            this.$watch('search', (val) => {
                this.focusIndex = null;
                if (val !== '') this.showRecentOnly = false;
            });

            this.$watch('current', (val) => {
                this._saveState(LAST_ITEM_KEY, this.paginatedData[val]?.[0]?.id ?? null);
            });

            this.$watch('viewMode', (val) => {
                this._saveState(VIEW_MODE_KEY, val);
                this.focusIndex = null;
            });

            const player = this._loadState('audio-player-state', {});
            if (localStorage.getItem('audio_player_visible') === '1' && player?.playing && !player.custom) this.warmMenu();
        },

        destroy() {
            if (declutterToggleListener) window.removeEventListener('declutter-toggle', declutterToggleListener);
            if (sheetListener) window.removeEventListener('menu-sheet', sheetListener);
            if (navigatingListener) document.removeEventListener('livewire:navigating', navigatingListener);
            if (pinsListener) {
                window.removeEventListener(PINS_EVENT, pinsListener);
                window.removeEventListener('storage', pinsListener);
            }
            if (mql && mediaListener) mql.removeEventListener('change', mediaListener);
            if (desktopMql && desktopListener) desktopMql.removeEventListener('change', desktopListener);
            document.documentElement.classList.remove('overflow-hidden');
        },
    };
}
