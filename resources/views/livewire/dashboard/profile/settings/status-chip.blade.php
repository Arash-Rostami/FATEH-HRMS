<span class="shrink-0 flex">
    <x-ui.badge compact variant="success" x-show="row.status === 'ok'">فعال</x-ui.badge>
    <x-ui.badge compact variant="warning" x-show="row.status === 'todo'" style="display:none">نیاز به اقدام</x-ui.badge>
    <x-ui.badge compact variant="danger" x-show="row.status === 'blocked'" style="display:none">مسدود</x-ui.badge>
    <x-ui.badge compact x-show="row.status === 'unsupported'" style="display:none">پشتیبانی نمی‌شود</x-ui.badge>
</span>
