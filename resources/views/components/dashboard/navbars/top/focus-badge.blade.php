<div aria-hidden="true" x-show="$store.focus.active" x-cloak
     {{ $attributes->merge(['class' => 'flex items-center gap-1.5 w-fit px-3 py-1.5 rounded-lg shadow-md bg-[var(--md-sys-color-primary-container)] text-[var(--md-sys-color-on-primary-container)]']) }}>
    <span class="relative flex h-1.5 w-1.5">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-current opacity-75"></span>
        <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-current"></span>
    </span>
    <span class="text-[10px] font-bold leading-none tracking-wide"
          x-text="'تمرکز' + ($store.focus.until ? ' · تا ' + new Date($store.focus.until).toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' }) : '')"></span>
</div>
