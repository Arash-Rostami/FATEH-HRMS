@props(['module' => null])

@if($module === null || in_array($module, tenantPilotKeys(), true))
    <span {{ $attributes->merge(['class' => 'absolute -top-1.5 -left-1.5 z-10 w-4 h-4 rounded-lg flex items-center justify-center bg-[var(--md-sys-color-warning-container)] text-[var(--md-sys-color-on-warning-container)]']) }}
          title="نسخه آزمایشی" aria-label="نسخه آزمایشی">
        <span class="material-symbols-rounded !text-[11px]">science</span>
    </span>
@endif
