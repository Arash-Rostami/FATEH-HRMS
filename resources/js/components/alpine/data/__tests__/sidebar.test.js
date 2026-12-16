import { describe, expect, test, vi } from 'vitest'
import sidebar from '../sidebar.js'

describe('sidebar.init', () => {
    test('sets activeTab from the current URL pathname', () => {
        window.history.pushState({}, '', '/admin/projects');
        const s = sidebar();
        s.$refs = { rail: document.createElement('aside') };
        s.$nextTick = vi.fn();
        s.init();
        expect(s.activeTab).toBe('/admin/projects');
    });
});

describe('sidebar.expand / collapse — desktop breakpoint gated', () => {
    test('expand only takes effect at or above the desktop breakpoint', () => {
        const s = sidebar();
        Object.defineProperty(window, 'innerWidth', { value: 500, configurable: true });
        s.expand();
        expect(s.isExpanded).toBe(false);

        Object.defineProperty(window, 'innerWidth', { value: 1024, configurable: true });
        s.expand();
        expect(s.isExpanded).toBe(true);
    });

    test('collapse only takes effect at or above the desktop breakpoint', () => {
        const s = sidebar();
        s.isExpanded = true;
        Object.defineProperty(window, 'innerWidth', { value: 500, configurable: true });
        s.collapse();
        expect(s.isExpanded).toBe(true);

        Object.defineProperty(window, 'innerWidth', { value: 1024, configurable: true });
        s.collapse();
        expect(s.isExpanded).toBe(false);
    });
});

describe('sidebar hover state', () => {
    test('setHover/clearHover/isHovered track the currently hovered item', () => {
        const s = sidebar();
        expect(s.isHovered('projects')).toBe(false);
        s.setHover('projects');
        expect(s.isHovered('projects')).toBe(true);
        expect(s.isHovered('tasks')).toBe(false);
        s.clearHover();
        expect(s.isHovered('projects')).toBe(false);
    });
});

describe('sidebar.isActive', () => {
    test('matches when the active tab path contains the given item segment', () => {
        const s = sidebar();
        s.activeTab = '/admin/projects/5';
        expect(s.isActive('projects')).toBe(true);
        expect(s.isActive('tasks')).toBe(false);
    });
});
