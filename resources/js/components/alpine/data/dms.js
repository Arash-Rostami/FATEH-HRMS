import maximizeMixin from "../mixins/maximize.js";
import tableToolsMixin from "../mixins/tableTools.js";
import recentListMixin from "../mixins/recentList.js";

export default function dms() {
    return {
        ...maximizeMixin('dms'),
        ...tableToolsMixin('dms'),
        ...recentListMixin({scope: 'dms', max: 6}),
        baseUrl: window.location.origin + '/',

        init() {
            this.initMaximize();
            this.initTableTools();
            this.loadRecent();
        },

        destroy() {
            this.destroyTableTools();
        },

        recordClick(item) {
            if (!item || !item.id) return;
            this.pushRecent({id: item.id, title: item.title || '', url: item.url || ''});
        },

        confirmAndSend(docId, url) {
            if (!url) {
                console.warn('DMS: No file provided for confirmation.');
                return;
            }

            this.$dispatch('open-pdf-viewer', {
                url,
                docId: docId,
                method: 'incrementRead',
                type: 'livewire'
            });
        },
    }
};
