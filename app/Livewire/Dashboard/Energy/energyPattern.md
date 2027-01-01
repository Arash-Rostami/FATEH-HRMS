# Energy user panel

## Rules

- Only `survey` and `chart` are valid tab IDs. `EnergyQuestionService` supplies the monthly bank. `SubmitTestAction` validates and saves.
- Month, questions, prompts and sections are locked. On submit, rebuild the bank on the server. If the month changed while the survey was open, ask the user to reopen it.
- The Action rechecks the tenant switch, exact answer keys and booleans, at least one choice per category, and the exclusive «هیچ‌کدام» choice. Cooldown is checked inside the transaction.
- Each answer row uses `x-ui.forms.checkbox` bound to `answers.{category}.{index}`. Its own focus ring is the keyboard cue; do not add a second one. Selection fill is primary; the exclusive last option is secondary and unscored. Previous, next and submit are `x-ui.buttons.form` (tonal, primary, primary).
- Resolve every stored selection against its original month's bank. The expanded history shows all selected options.
- Trend and company averages use an 18-month window. Company averages count current staff only (`visibleOnBoard`), exclude the viewer, and use the EnergyTest cache version plus viewer ID with a 15-minute TTL. Personal history is the latest 12. Read each needed question bank once per chart render. Other computed results are request-local.
- Numeric ticks and tooltips use the Persian locale. Disable chart animation for reduced motion. Lazy survey and deferred chart placeholders carry no Alpine state.
- Every results panel has `x-ui.card-bar`. Personal history is `x-ui.tools-panel` (title «پاسخ‌نامه‌های من», hint from `ChartPresenter::historyHint()`). Flipping branches carry static `wire:key`s, including the checked marker and the cooldown chip.
- The team list never shows someone of the viewer's own rank in the viewer's own department: with nobody senior, both count as head. Exception: Persol CP's hand-picked name pairs. Each row shows its result's date.

## Story

2027-01-02 (moved from Rules): The survey card is full width on phones. The step chip has no shadow. Score hints come from `ChartPresenter::trendHint()` (lower is better, needs two results) and `cooldownHint()` (25-day interval). On phones the survey/results link folds into the title menu.

2026-12-28: two experts in a department with no senior saw each other's scores. `latestTest` and the history now share `recentTests`; the results mount is 9 → 8 queries, held by `test_query_budget_per_energy_results_mount_stays_at_the_recorded_ceiling`.

`Main` hosts the two tabs. `Chart` reads the viewer's results, company averages and eligible team results. `EnergyPresenter` and `ChartPresenter` supply labels and colours. `energyChart.js` renders and maximizes the charts.
