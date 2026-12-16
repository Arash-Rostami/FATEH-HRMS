export default function menuBadgesStore(Alpine) {
    const seen = {};

    Alpine.store('menuBadges', {
        s: {},

        set(key, active) {
            this.s[key] = !!active;
            delete seen[key];
        },

        on(key, fallback, rev) {
            if (!(key in this.s)) return !!fallback;
            const stamp = `${!!fallback}:${rev}`;
            if (!(key in seen)) seen[key] = stamp;
            if (seen[key] !== stamp) {
                delete this.s[key];
                delete seen[key];
                return !!fallback;
            }
            return this.s[key];
        }
    });
}
