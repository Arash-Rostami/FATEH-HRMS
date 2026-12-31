import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import form from '../form.js';

const date = (Year = '', Month = '', Day = '') => ({ Year, Month, Day });

let component;
let answers;
let intercept;
let off;

const mount = (state) => {
    answers = state;
    off = vi.fn();
    component = form();
    component.$wire = {
        form: { get answers() { return answers; } },
        $get: (path) => path.split('.').slice(2).reduce((value, key) => value?.[key], answers),
        $refresh: vi.fn(),
        $interceptMessage: (callback) => { intercept = callback; return off; },
    };
    component.$dispatch = vi.fn();
    component.init();

    return component;
};

const roundTrip = (change, action = '$refresh') => {
    let sync;
    intercept({ message: { actions: new Set([{ name: action }]) }, onSuccess: (callback) => callback({ onSync: (run) => { sync = run; } }) });
    change();
    sync();
};

const confirm = () => window.dispatchEvent(new CustomEvent('confirmation-confirmed', { detail: { method: 'formLeave' } }));

const target = () => ({ target: document.createElement('select') });

const dirty = () => {
    const event = new Event('beforeunload', { cancelable: true });
    window.dispatchEvent(event);

    return event.defaultPrevented;
};

describe('form', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        window.Alpine = { raw: (value) => value };
    });

    afterEach(() => {
        component.destroy();
        vi.useRealTimers();
        document.body.innerHTML = '';
    });

    it('compares normalised state, not events', () => {
        mount({ qty: '5', tags: ['a', 'b'], rows: [] });

        answers = { qty: 5, tags: ['b', 'a'], rows: {} };
        expect(dirty()).toBe(false);

        answers.qty = 6;
        expect(dirty()).toBe(true);
    });

    it('rebaselines server changes to untouched fields and keeps typed ones dirty', () => {
        mount({ note: '', qty: '' });

        roundTrip(() => { answers.note = 'carried'; });
        expect(dirty()).toBe(false);

        answers.qty = '3';
        roundTrip(() => { answers.note = 'next'; });
        expect(dirty()).toBe(true);

        answers.qty = '';
        expect(dirty()).toBe(false);
    });

    it('keeps a removed row dirty', () => {
        mount({ items: { a: { name: 'x' } } });

        roundTrip(() => { answers.items = []; }, 'removeRow');

        expect(dirty()).toBe(true);
    });

    it('takes the marked state as saved and stays dirty without a save', () => {
        mount({ qty: '' });
        answers.qty = '1';

        component.mark();
        expect(dirty()).toBe(true);

        answers.qty = '2';
        component.saved();
        expect(dirty()).toBe(true);

        component.mark();
        component.saved();
        expect(dirty()).toBe(false);
    });

    it('refreshes a date only when complete or when it was complete', () => {
        mount({ day: date() });
        const change = () => component.changed(target(), 'form.answers.day', 'date');

        answers.day = date('1405', '1');
        change();
        expect(component.$wire.$refresh).not.toHaveBeenCalled();

        answers.day = date('1405', '1', '2');
        change();
        answers.day = date('1405', '1', '');
        change();
        change();
        expect(component.$wire.$refresh).toHaveBeenCalledTimes(2);
    });

    it('coalesces multi choice, skips x-model targets and drops the timer on mark and destroy', () => {
        mount({ tags: [] });
        const input = target();
        input.target.setAttribute('x-model', 'search');

        component.changed(input, 'form.answers.tags', 'choice');
        component.changed(target(), 'form.answers.tags', 'multi_choice');
        component.changed(target(), 'form.answers.tags', 'multi_choice');
        vi.advanceTimersByTime(500);
        expect(component.$wire.$refresh).toHaveBeenCalledTimes(1);

        component.changed(target(), 'form.answers.tags', 'multi_choice');
        component.mark();
        component.changed(target(), 'form.answers.tags', 'multi_choice');
        component.destroy();
        vi.advanceTimersByTime(500);
        expect(component.$wire.$refresh).toHaveBeenCalledTimes(1);
    });

    it('holds a marked click while dirty and replays it on confirm', () => {
        mount({ qty: '' });
        const button = document.body.appendChild(document.createElement('button'));
        button.setAttribute('data-form-leave', '');
        const clicked = vi.fn();
        button.addEventListener('click', clicked);

        button.click();
        answers.qty = '1';
        button.click();
        expect(clicked).toHaveBeenCalledTimes(1);
        expect(component.$dispatch).toHaveBeenCalledWith('form-leave');

        confirm();
        confirm();
        expect(clicked).toHaveBeenCalledTimes(2);
    });

    it('holds navigation and unload while dirty, and releases everything on destroy', () => {
        mount({ qty: '' });
        answers.qty = '1';
        const navigate = () => {
            const event = new CustomEvent('livewire:navigate', { cancelable: true, detail: { url: '/x' } });
            document.dispatchEvent(event);

            return event.defaultPrevented;
        };
        const unload = () => {
            const event = new Event('beforeunload', { cancelable: true });
            window.dispatchEvent(event);

            return event.defaultPrevented;
        };
        window.Livewire = { navigate: vi.fn() };

        expect(navigate()).toBe(true);
        expect(unload()).toBe(true);
        confirm();
        expect(window.Livewire.navigate).toHaveBeenCalledWith('/x');

        component.destroy();
        expect(navigate()).toBe(false);
        expect(unload()).toBe(false);
        expect(off).toHaveBeenCalled();
        delete window.Livewire;
    });
});
