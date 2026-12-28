import { describe, expect, it, vi } from 'vitest';
import tasksheet from '../tasksheet.js';

describe('tasksheet', () => {
    it('restores remembered recipients without an extra request', () => {
        const component = tasksheet();
        component.$wire = { shareRecipientIds: [], set: vi.fn() };
        component._loadState = () => [1, 2];

        component.init();

        expect(component.$wire.set).toHaveBeenCalledWith('shareRecipientIds', [1, 2], false);
    });
});
