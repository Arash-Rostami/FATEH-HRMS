@persist('dashboard-tools')
    @unless(tenantOff('radio'))<x-dashboard.tools.radio/>@endunless
    @unless(tenantOff('calculator'))<x-dashboard.tools.calculator/>@endunless
    @unless(tenantOff('stopwatch'))<x-dashboard.tools.stopwatch/>@endunless
    <x-dashboard.ai-assistant/>
    <div id="tool-dock" class="fixed bottom-8 right-0 z-[999] flex flex-col-reverse gap-3 items-end pointer-events-none pr-4"></div>
@endpersist

<x-ui.modals.toast/>

<x-dashboard.modal.occasion/>

<x-dashboard.modal.release frame/>
