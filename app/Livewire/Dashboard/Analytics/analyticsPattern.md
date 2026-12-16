# Analytics user-panel pattern

## Module map

- `Main` loads the organisation-wide HR snapshot. `AnalyticsPresenter` supplies the categories, descriptions and Chart.js configuration.
- `HrAnalyticsService` owns the aggregate queries. The Filament widgets still receive the same chart data shape from its individual getters.
- The Blade view uses the shared title, help dialog and skeleton. `analytics.js` owns Chart.js loading and instances and uses the shared `chartBuilder` mixin to build the options.

## Cache and freshness

Each existing `hr:hr_*` cache entry stores the figures and the time they were generated together. The service TTL stays at the configured default, 300 seconds by default. The Livewire snapshot still caches for 300 seconds and uses the oldest timestamp among the included charts. Legacy entries without a timestamp remain readable until they expire. The header shows that the time is unavailable while any such entry is present.

## Charts and lazy loading

The vertical `hr_m` chart has a 0–100 value axis on Y. Its ticks append «٪» to the locale-formatted number. The Analytics options use the Persian locale for numeric ticks and tooltips and disable animation for reduced motion.

Keep the skeleton visible until the chart library loads and the first chart renders. An import failure replaces the skeleton with a plain error. The Livewire placeholder carries no Alpine state. The chart factory starts on the real view's inner section.

Deploy note: the per-chart cache entries changed shape from the raw dataset to `{data, generatedAt}` under the same `hr:hr_*` keys. During the 300 s overlap an old instance could read a new-shape entry, so run `php artisan cache:clear` (or forget the 17 `hr:hr_*` keys) on deploy.

Category choice is the shared `x-ui.forms.radio` (segmented, one option per category) inside a closed-by-default `x-ui.tools-panel`; it calls `switchCategory()` on change and follows the `category` state. Each chart panel is `rounded-2xl` with `x-ui.card-bar`, and module chips are `rounded-lg`.
