export default function tagInput() {
    return {
        value: '',

        init() {
            const scope = (el) => el.closest('.custom-modal') ?? document;
            this._flush = (e) => {
                if (!this.blank && e.target.closest('[data-tags-flush]') && scope(e.target) === scope(this.$root)) this.add();
            };
            document.addEventListener('click', this._flush, true);
        },

        destroy() {
            document.removeEventListener('click', this._flush, true);
        },

        get blank() {
            return !this.value.trim();
        },

        add() {
            const tag = this.value.trim();
            if (!tag) return;
            Promise.resolve(this.$wire?.[this.$root.dataset.add]?.(tag))
                .then((added) => { if (added === true && this.value.trim() === tag) this.value = ''; })
                .catch(() => {});
        },
    };
}
