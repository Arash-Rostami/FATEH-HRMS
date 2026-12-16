const COLLAPSIBLE_COLUMNS = ["todo", "in-progress", "pending", "done"];
const COLLAPSED_STORAGE_PREFIX = "taskboard-collapsed-";

export default function columnCollapseMixin() {
    return {
        collapsed: {},

        seedCollapsed() {
            for (let i = 0, len = COLLAPSIBLE_COLUMNS.length; i < len; i++) {
                const name = COLLAPSIBLE_COLUMNS[i];

                if (this.collapsed[name] === undefined) {
                    this.collapsed[name] = localStorage.getItem(COLLAPSED_STORAGE_PREFIX + name) === "1";
                }
            }
        },

        isCollapsed(name) {
            return this.collapsed[name] === true;
        },

        toggleCollapsed(name) {
            const isNowCollapsed = !this.isCollapsed(name);

            this.collapsed[name] = isNowCollapsed;

            try {
                localStorage.setItem(COLLAPSED_STORAGE_PREFIX + name, isNowCollapsed ? "1" : "0");
            } catch {}
        },
    };
}
