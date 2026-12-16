# Energy user-panel pattern

## Module map

- `Main` hosts the survey and results tabs. Only `survey` and `chart` are valid tab IDs. `EnergyQuestionService` supplies the monthly bank, and `SubmitTestAction` validates and saves the submission.
- `Chart` reads the viewer's results, company averages and eligible team results. `EnergyPresenter` and `ChartPresenter` supply display labels and colours. `energyChart.js` renders and maximizes the charts.

## Survey and history

The month, questions, prompts and sections are locked Livewire properties. On submission, rebuild the current bank on the server. If the month changed while the survey was open, ask the user to reopen it so saved choices still match the questions they read. The Action rechecks the tenant switch, verifies the exact answer keys and boolean values, requires at least one choice per category, and enforces the exclusive «هیچ‌کدام» choice. The cooldown is checked inside the transaction.

Each answer is a row with the shared `x-ui.forms.checkbox` (live-bound to `answers.{category}.{index}`; its own focus ring serves keyboard users) and a row fill that shows selection (primary container, secondary for the exclusive last option). Previous, next and submit are `x-ui.buttons.form` (tonal, primary, primary). Keep the last option unscored. Resolve every stored selection against its original month's bank and show all selected options in the expanded history panel.

## Results, cache and lazy loading

The trend and company averages use an 18-month window. Company averages exclude the viewer and guests. They use the EnergyTest cache version and viewer ID with a 15-minute TTL. Personal history shows the latest 12 submissions, and each question bank needed for that history is read once per chart render. Other computed results are request-local.

Use the Persian locale for numeric ticks and tooltips and disable chart animation for reduced motion. Keep the lazy survey and deferred chart placeholders free of Alpine state so chart initialization runs against the real canvases.

Panels follow the recipe: every results panel carries `x-ui.card-bar`, and the personal history is the shared `x-ui.tools-panel` (title «پاسخ‌نامه‌های من», hint from `ChartPresenter::historyHint()`: count, best and lowest overall with Jalali dates). Branches that can flip carry static `wire:key`s, including the checked marker and the cooldown chip. The survey card is full width on phones (the `md:px-4` gutter starts at `md`) with `x-ui.card-bar`; the step chip has no shadow. The score panel shows two hint chips from `ChartPresenter`: `trendHint()` (latest vs previous overall, lower is better, needs two results) and `cooldownHint()` (days until the 25-day interval ends). On phones the survey/results link folds into the title ⋮ menu (`max-md:hidden` links + a `menu-row` for the other tab).
