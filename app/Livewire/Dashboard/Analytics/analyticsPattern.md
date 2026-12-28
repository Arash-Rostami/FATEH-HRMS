# Analytics user panel

## Rules

- `HrAnalyticsService` owns the aggregate queries. Filament widgets keep using its individual getters, same chart data shape.
- Each `hr:hr_*` entry is `{data, generatedAt}`. Service TTL stays at the configured default (300 seconds). The Livewire snapshot caches for 300 seconds on top of it, so figures can be 10 minutes old (the legend says so), and uses the oldest included timestamp. An entry with no timestamp stays readable until it expires, and the header says the time is unavailable while any such entry is present. On deploy, clear `hr:hr_*` if an old shape may still be cached.
- The `hr_m` chart has a 0–100 Y axis. Ticks append «٪» to the locale-formatted number. Use the Persian locale for numeric ticks and tooltips. Disable animation for reduced motion.
- Keep the skeleton visible until the chart library loads and the first chart renders. An import failure replaces it with a plain error. The placeholder carries no Alpine state. The chart factory starts on the real view's inner section.
- Category choice is `x-ui.forms.radio` inside a closed-by-default `x-ui.tools-panel`. It calls `switchCategory()` and follows `category`. Each chart panel is `rounded-2xl` with `x-ui.card-bar`. Module chips are `rounded-lg`.

## Story

`Main` loads the organisation-wide HR snapshot. `AnalyticsPresenter` supplies categories, descriptions and Chart.js options. `analytics.js` loads Chart.js and uses the shared `chartBuilder` mixin. The view uses the shared title, help dialog and skeleton.
