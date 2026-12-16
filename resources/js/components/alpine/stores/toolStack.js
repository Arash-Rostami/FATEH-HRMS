export default (Alpine) => {
    const launchers = new WeakMap();

    Alpine.store('toolStack', {
        stack: [],
        get top() {
            return this.stack.at(-1) ?? null;
        },
        open(dialog) {
            launchers.set(dialog, document.activeElement);
            this.stack.push(dialog);
        },
        close(dialog) {
            const wasTop = this.top === dialog;
            this.stack = this.stack.filter(entry => entry !== dialog && entry.isConnected);
            const launcher = launchers.get(dialog);
            launchers.delete(dialog);
            if (!wasTop) return;

            Alpine.nextTick(() => {
                if (this.top) return;
                const target = launcher?.getClientRects().length
                    ? launcher
                    : document.querySelector('button[aria-label="منوی اصلی"]');
                target?.focus({ preventScroll: true });
            });
        },
    });
};
