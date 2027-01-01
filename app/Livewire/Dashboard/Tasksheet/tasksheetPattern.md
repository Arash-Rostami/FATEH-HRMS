# Tasksheet module — patterns & conventions

## Rules

- This page reports one user's work across TaskBoard and Project. Do not invent a second activity store.
- Share and export go through the existing actions. A signed link re-checks access.
- General Livewire rules stay in `livewirePattern.md`. Open a heading below only for the Tasksheet decision you are changing.
- Completions are event-sourced: the latest done `StatusChange` in the window, credited to `payload.owner`, dropped when a later reopen exists — never read a past window from a task's current `status`.
- Every mutating method opens with `if ($this->readOnly) return;`, and `updating()` 403s `GUARDED_WHEN_READ_ONLY` under the signed share — never relax either.
- The six from/to date properties must never carry `#[Locked]`: `date` binds them as `wire:model="{{ $prefix }}Year"` and locking throws on any custom-range pick.
- `report()` and `activityFeed()` are the only public entry points of `TasksheetService`; every caller, export included, sources its numbers from `report()`, never a second query path.
- Read window/subject state only from the `#[Url]`-bound properties and `windowParams()`, never `request()` (lazy mounts and shared sends run without a query string); `viewingBaseline` stays out of share params.
- `report()`/`activityFeed()` always receive the viewer; non-subject views pass through `restrict()` (masked tasks, no comment bodies).
- The share radio binds `wire:model.live`, and its name/wire:keys carry the `$sfx` suffix because `share-fields` renders twice (popover + modal).
- Export passes text cells through `convertToPersian()` and leaves counts, sums and ids numeric so Excel can sort and sum.

## Story

Consolidates conventions for the user-panel `App\Livewire\Dashboard\Tasksheet\Main`, its
`App\Services\ProjectTask\TasksheetService` data layer, and the export/share flow around it.
Cross-panel/general rules (`#[Lazy]`, `dynamic-component`, `#[Url]`-bound state) stay in
`livewirePattern.md`; Tasksheet-specific decisions stay here.

## What Tasksheet is

A personal, cross-module performance report: for a chosen date window, it summarizes one user's
work spanning **both** TaskBoard (personal tasks) and Project (collaborative tasks) — completions,
on-time rate, cycle time, manager approvals, per-project/standalone breakdowns, highlights, and a
day-grouped activity feed — into one ERP-grade printable/exportable page, shareable with a manager
via a signed link. It reuses existing infrastructure end to end (activity log, risk chips, XLSX
export, org hierarchy, notification bell) rather than inventing parallel machinery.

## Event-sourced, not current-status

`TasksheetService` never counts "completed" by reading a task's *current* `status` column for a
past window — that would make a task completed-then-reopened silently vanish from a historical
report generated today, even though it genuinely was done during that window. Instead, "completed
in window" is derived from `TaskActivityType::StatusChange` activity rows (the latest done-event
per task, within the window), and — since 2026-10-09 — the completion is credited to **the doer**:
`ActivityLogger` stamps `payload['owner'] = assigned_to ?? user_id` on every `done` StatusChange, and
`TasksheetService::creditedTo()` reads it, so a ticket close, a manager drag, a bulk move or a cycle
advance credits the person who owned the work, not whoever moved the card (the former "event's actor"
rule is gone). A done event followed by a later reopen no longer counts; the current query also checks reopens after the selected end.
This is the same reasoning `servicePattern.md` §4 gives for why `TasksheetService` is not just an
extension of `ReportingService` (which is current-status-scoped by design, correct for a live board,
wrong for a frozen-in-time window).

## Single component, two modes — `readOnly` flag

One Livewire component, `Tasksheet\Main`, serves both the interactive self-view and the read-only
shared view — not two parallel components — because the two share ~90% of their rendering and state
shape. `mount(?int $subject = null)` sets `readOnly = $subject !== null` and resolves
`subjectUserId` from either the route parameter (signed share) or the `?user=` query param /
`auth()->id()` (self or admin-entry-point). The query param is read from the `#[Locked] #[Url(as: 'user')]`
property, never `request()`: under `#[Lazy]`, `mount()` runs on a POST with no query string. A subject
other than the viewer must be `visibleOnBoard()` (admin and developer excepted). The shared route is
`->lazy(false)`: until a lazy mount runs, `readOnly` is false and the guards are inert. The `?user=` path is otherwise unauthenticated by
routing/middleware, so `mount()` itself gates it: when `!$readOnly` and `subjectUserId !== auth()->id()`,
the viewer must be `isAdmin()`, `isDeveloper()`, or one of `TasksheetShareService::managersFor($subject)` (his department's heads, or the parent department's heads when he is a head) —
anything else is a 403. This does not apply to the signed-share path, which is already gated by the
route's `signed` middleware. Two routes point at the same class:

```php
Route::get('/tasksheet', Tasksheet\Main::class)->name('tasksheet');
Route::get('/tasksheet/shared/{subject}', Tasksheet\Main::class)->middleware('signed')->name('tasksheet.shared')->lazy(false);
```

**Security note, must not be relaxed:** every mutating method that changes window/scope
(`setPreset`, `setCustomRange`, `scopeToProject`, `clearScope`, `shareWithManager`, `export`,
`toggleBaselineWindow`) opens
with `if ($this->readOnly) return;`. This guard exists because Livewire methods are callable via
direct AJAX request regardless of what the Blade template hides — the `signed` middleware only
validates the initial GET that mounts the component; it does not re-validate subsequent Livewire
update requests. `toggleActivity()`/`loadMoreActivity()` are deliberately **not** guarded — they only
change local visibility/pagination of already-authorized data, not the report's window or subject.
The `#[Url]`-bound `preset`/`fromYear`/`fromMonth`/`fromDay`/`toYear`/`toMonth`/`toDay`/`scopeProjectId`
properties are safe to leave bound even in read-only mode specifically because the entire query
string is covered by the signed route's
signature — tampering with any of them invalidates the signature and 403s before the component ever
mounts. Do not "fix" this into two separate property sets later; the single-component design is safe
because of that fact, not despite it.

Only `preset` and `scopeProjectId` carry `#[Locked]`: they are set exclusively via the guarded methods
above (`setPreset()`/`setCustomRange()`/`scopeToProject()`/`clearScope()`), never via `wire:model`, so
locking them costs nothing. The 6 date-window properties (`fromYear`/`fromMonth`/`fromDay`/`toYear`/
`toMonth`/`toDay`) **cannot** carry `#[Locked]` — `header.blade.php` renders
`<x-ui.forms.date prefix="from" .../>` / `prefix="to"`, and `date.blade.php` expands that into
`wire:model="{{ $prefix }}Year"` etc., i.e. literally `wire:model="fromYear"`, `"toMonth"`, and so on,
only in the non-read-only branch. A plain grep for the literal property name misses this because the
binding name is built dynamically from `$prefix`. Locking these 6 breaks the interactive custom-range
picker outright (`CannotUpdateLockedPropertyException` the moment the user picks a date). The gap this
would otherwise reopen — a raw `/livewire/update` request against an already-mounted read-only
component bypassing the named-method guards — is closed instead by a class-wide `updating(string $name,
mixed $value)` lifecycle hook (Livewire's generic before-any-property-update hook, called once per
dirty property ahead of the specific `updating{Property}` hook) that `abort_if($this->readOnly &&
in_array($name, self::GUARDED_WHEN_READ_ONLY, true), 403)`s for all 11 properties (`shareTarget`
and `shareRecipientIds` included for the same reason — they are `wire:model`-bound picker state that
only ever renders in the non-read-only branch), `preset`/
`scopeProjectId` included for defense in depth even though they're also statically locked. This guard
only ever fires against tamper attempts: the date picker, preset buttons, and scope controls are only
rendered in the `@else` (non-read-only) branch of `header.blade.php` and sibling partials, so a
legitimate `wire:model` sync on these properties never runs while `$this->readOnly` is true.

## "My manager" is an approximation, not a real field

The recipient-resolution and notification-send logic lives in its own class,
`App\Services\ProjectTask\TasksheetShareService::shareWithManager(User $subject, ?User $recipient,
?User $requestedBy, array $windowParams)` — extracted out of `Main.php` because it has two real
callers from day one (`Main::shareWithManager()` for the self-service picker, and the admin
`UserResource`'s `shareTasksheet` record action), which clears `servicePattern.md` §1's promotion bar
immediately. It resolves the recipient via `TasksheetShareService::managerFor($subject)` — the lowest-id of `managersFor()`: ALL heads of the subject's department (`User::headsOfDepartment`, ties kept), or, when the subject is himself a head, the heads of the PARENT department (`subordinate_to`) — when no explicit `$recipient` is passed — there is no
`manager_id` field on `users`/`profiles`. This is consistent with the "no new schema for sharing"
decision (the whole share flow rides on a Laravel signed URL, no `shares` table either). It is a
known, accepted approximation: the highest-ranking person in a department is not guaranteed to be
someone's literal line manager. When resolution is ambiguous or null (no department, or the subject
already is the top of their department), the method returns a failure message rather than guessing or
silently failing, and `Main.php`/`UserResource` surface it as a toast/notification.

Note: it builds the notification inline (the former `InteractsWithNotifications` trait was deleted 2026-11-10; it hardcoded the recipient to `auth()->user()` and always `dispatch()`ed an event, never
`->url()`s). Tasksheet needs to notify a *different* user (the manager) with a clickable `->url()`
action, which that trait's contract can't express, so `TasksheetShareService` calls
`Filament\Notifications\Notification::make()->sendToDatabase($manager)` directly instead.

`Main::shareCandidates()` (feeds the shared multi `x-dashboard.member-picker`)/`shareRecipientIds` (array, max `MAX_SHARE_RECIPIENTS` = 10, one `shareWithManager` service call and one notification per person, one summary toast; remembered in `tasksheet_last_recipients`) back the «کاربران دیگر» branch of the recipient
radio group (`shareTarget`: `boss` = «مدیر دپارتمان» (the head of the sender's own department, the department above for a head; NOT an organisation-wide manager), default → `Main::shareManager()`, one `#[Computed]` read by both the form (shows «گیرنده: name» above the hint) and `shareWithManager()`, on top of the cached `headsOfDepartment()`, no extra query; `other` → reveals the multi member-picker) rendered by the shared `<x-ui.forms.radio>` component (two options, so the
segmented control; with more than four options it falls back to the `md3-input` container +
`.md3-radio-dot` list — see `userStylesPattern.md` grammar). It must bind `wire:model.live`: plain
`wire:model` is deferred in this Livewire install, so the conditional picker never re-renders. The fields live in `tasksheet/share-fields.blade.php` and render twice (desktop popover + phone modal), so radio names and wire:keys carry an `$sfx` suffix (`Pop`/`Modal`).
Both panels mirror this exact flow — admin `UserTablePresenter::shareTasksheet()` uses the same
segmented control + conditional Select, and when the boss branch resolves to nothing (or to the subject
themself), the toast steers to «کاربران دیگر» instead of failing silently. Since a sender can only ever
share a report they're already authorized to view (their own, or an already-gated admin view), this is
a UX choice, not an authorization gap.

## `viewingBaseline` — one-flag time machine over the scorecard's own baseline math

`window()` is the single funnel for every window consumer (`report`, `activityFeed`, `export`), so
flipping the in-memory `viewingBaseline` flag shifts the entire page (scorecard, drilldowns,
activity feed) to the **previous equal-length window** by re-windowing inside `window()`:
`end = current.start − 1s`, `start = current.start − (current.start.diffAsCarbonInterval(end))` —
the exact same baseline math `TasksheetService::baselineMetrics()` uses, so what the user sees when
they click a «قبلی: X%» delta chip is literally the window that number compares against. The flag is
a plain bool, deliberately **not** `#[Url]`-bound: a shared/saved link must stay truthful to its
preset, so baseline viewing is transient page state. `setPreset()`/`setCustomRange()` reset it to
false (a new current window makes the old baseline view meaningless). Every delta chip in
`scorecard.blade.php` toggles it (non-read-only mode; read-only renders chips as inert text), and
while active a «بازهٔ قبلی فعال است — بازگشت» banner sits on the window statement. `viewingBaseline`
carries no `#[Locked]` (it is toggled via `wire:click` only, but the readOnly gap is closed the
established way: method early-return + the `GUARDED_WHEN_READ_ONLY` `updating()` entry).

## Completion credit, live counters and detail groups

The current service separates three scopes; do not infer them from older touched-scope descriptions:
- `gather()` loads the subject's current owned tasks created by the selected end, plus tasks reached through relevant events in the window. Owned means assigned to the subject, created by the subject while unassigned, or listed as a collaborator.
- `completions()` credits the recorded doer (`payload.owner`, falling back to the current assignee/creator). The latest done event in the window is excluded if a later reopen exists, including a reopen after the window. Merely commenting or collaborating does not grant completion credit.
- The completed/on-time/calendar-duration metrics use those credited completions. Human approval counts exclude self-approval and system approval.
- `liveCounts()` examines current owned tasks in the gathered set. Deleted, archived, settled and suspended tasks are excluded. Overdue/in-progress are current states, even in a past-window report; due soon means through `TaskMetrics::DUE_SOON_DAYS` (3).
- Detail groups include credited completions or live overdue/in-progress flags. A comment-only task, or a due-soon task without either flag, does not automatically appear in the table.
- The narrative denominator is current owned ids union credited completion ids, not a count of all comments or assignments.

`scopeProjectId` only limits the displayed detail tables. It does not filter `report()`, highlights, the activity feed or Excel export. Copy must call it «فقط جدول این پروژه» and explain this consequence.

## `TasksheetService`'s two-method locked contract

`report(User $subject, Carbon $start, Carbon $end): array` and
`activityFeed(User $subject, Carbon $start, Carbon $end, int $page, int $perPage = 30): array` are
the **only** two public entry points, called identically by the Livewire component's `#[Computed]`
properties and by `ExportTasksheetAction`. This contract must stay locked — export must source its
rows from `report()`'s already-computed data, never re-derive numbers via a second, independent
query path, or the Livewire page and the exported file could show different numbers for the same
window. `report()` is Tier T cached (`Cache::flexible`, key embedding `ModelCacheVersion::version()`
for `Task`/`TaskDetail`/`Reply`, matching `ReportingService::analyticsInsights()`'s shape);
`activityFeed()` stays uncached (Tier L, same as `Reply` project-wide).

## Scorecard sparklines + full-report export (2026-08-31)

**Per-tile sparkline.** Each of the 4 scorecard tiles with a delta chip (`completed`, `on_time_percent`,
`cycle_time_days`, `approvals_received`) gained a tiny 2-bar `<x-ui.decor.sparkline>` (previous vs.
current, reusing the same generic bar-chart component the header's weekly-trend chart already uses,
just at `width=20 height=14`) next to its delta chip. Pure presentation of numbers `deltaChip()` already
computes — no new query, no new presenter method; `scorecard.blade.php`'s own `$sparkOf` closure just
reshapes `[previous, current]` into the array the sparkline component expects, returning `null` (no
sparkline) whenever either value is null, matching exactly when the delta chip itself would also be
null. `cycle_time_days`'s sparkline compares `median`/`previous_median` (the value actually shown and
delta-tracked), not `avg` (which has no tracked previous).

**Export was statistics-only; now mirrors the full page.** `ExportTasksheetAction` used to write only 3
header numbers, the narrative, and one flat task table mixing every project together. Rewritten (still
sourcing everything from the same locked `report()` call above — no new query path) to also write: the
full scorecard (all 4 metrics with previous/delta, plus the 3 plain counters), `highlights` (hardest
close / fastest turnaround / most collaborated, when non-null), `weekly_totals` as a 2-row table, a
per-project breakdown table (completed/on-time%/overdue/in-progress per project + standalone), and the
task-details table now grouped under a bold project-name sub-header per project (+ a "بدون پروژه"
group) instead of one undifferentiated list. Each section is its own private method on the Action
(`writeScorecard`/`writeHighlights`/`writeWeeklyTrend`/`writeProjectBreakdown`/`writeTaskDetails`) so
the file stays readable despite writing much more. Legend gained a row explaining the export is now a
full report, not just top-line numbers. Tests: `TasksheetTest.php`
(`test_scorecard_tile_renders_a_sparkline_when_a_baseline_exists` /
`..._omits_the_sparkline_without_a_baseline`, `test_export_produces_a_full_report_not_just_top_line_statistics`
— reads the generated xlsx back via `OpenSpout\Reader\XLSX\Reader` and asserts the new sections/project
grouping actually appear, not just that the file doesn't throw).

## Legend rework + badge-legend wiring (2026-08-31)

**Legend restructured into grouped tabs**, matching Project's tab/subgroup pattern instead of a flat
8-row list: معیارها (3 sub-pills: کارت‌های اصلی / نمودار و مقایسه / اولویت و وضعیت لحظه‌ای), وظایف و
پروژه‌ها (2 sub-pills), اشتراک‌گذاری و خروجی (flat), نکات (flat). Every scorecard metric, chart, and
chip now has its own row, including several that previously had none (میانگین/میانهٔ زمان انجام,
تأییدیهٔ دریافتی, نمودار ریز, نمودار هفتگی, معوق/در حال انجام/مهلت نزدیک, نکات برجسته, جدول ریز,
آکاردئون فعالیت‌ها, چاپ گزارش). The priority-chip row explicitly says the chips are a per-priority
count, never a combined/averaged number — this had read as vague before.

**Tasksheet was missing the standard per-module badge-legend button entirely** — unlike every other
module (see `viewPattern.md` §8.5), `tasksheet.blade.php` only ever had the "help" (`?`) header button, no
"notifications" (🔔) one beside it, even though a real Filament DB notification already fires on
`shareWithManager()`. Added: `BadgeLegendCatalog::all()['tasksheet-controller']` (new
`compliance.tasksheet` subgroup, `tone: sage` — bell-only, no matching dot, same family as
`reports-controller`), a `<x-dashboard.modal.badge-legend name="tasksheet-badge-legend" :items="[...]">`
include, and the header trigger button in the required DOM order (notifications button first, help
button second — swapping this order visually inverts the render under RTL flex, see §8.5).

**Activity timestamps now pair `toJalaliRelative()` with an absolute-time tooltip and fix its bidi
rendering.** `activity-accordion.blade.php`'s timestamp span gained `title="{{ toJalali($item['created_at']) }}"`
so hovering shows the exact date/time, not just "همین الان"/"۵ دقیقه پیش". Because the whole page is
`dir="rtl"` and a native `title` attribute's directionality follows its host element's `dir`, the
tooltip's digit groups would render reversed without help — fixed with `dir="ltr"` on the
title-carrying span plus a nested `<span dir="rtl">` wrapping just the visible relative label, so the
on-screen Persian text is unaffected and only the tooltip's bidi context flips. `cursor-help` added to
match every other native-`title` hover spot in the app. Same fix applied so far only here; `app/Livewire/livewirePattern.md`
documents the rule for the other `toJalaliRelative()` call sites (Project activity, TaskBoard history,
Feeds timeline, Posts grid) still pending the same three-part treatment.

## Share window params, print timing, row attrs (2026-10-02)

**Share link carries the sender's own window.** `Main::shareWithManager()` builds the signed link's
window params via a private `windowParams()`: `preset` always, `fy/fm/fd/ty/tm/td` only when
`preset === 'custom'` (nulls filtered), `project` only when `scopeProjectId !== null`.
`viewingBaseline` is deliberately excluded (a shared link stays truthful to its preset, same rule as
its `#[Url]` design). It must read the Livewire component state, never `request()->query()` —
Livewire actions POST to `/livewire/update`, where the query string is empty, so a `query()`-built
link silently fell back to the default month. The `?user=` admin URL param is unaffected (route, not
component, state).

**Print waits for the collapse.** `tasksheet.js`'s `printExpandAll()` delays `window.print()` by
300ms after setting `printMode = true`: the user panel loads Alpine's bundled `@alpinejs/collapse`,
whose default duration is 250ms (`modifierValue(modifiers, "duration", 250)` inside `livewire.js` —
the 600ms `[x-collapse]` override in `filament.css` is admin-panel-only), so printing on
`$nextTick` cut off rows still mid-expand. The `afterprint` collapse-restore is unchanged.

**URL-loaded custom ranges cap identically to interactive ones.** `customWindow()` caps a
`>365`-day range at `$start->copy()->addYear()->endOfDay()` on both paths — previously the URL path
stopped at `addYear()` (midnight), a one-day mismatch versus `setCustomRange()`.

**Per-row Alpine attrs use `data-*`, not `@js()`.** `row-table.blade.php`'s expand/collapse sites
carry `data-group`/`data-id` on the element each binding lives on and read them via `$el.dataset` —
`@js()` duplicated every value into the HTML twice and put JS strings inside `:class`/`x-show`
expressions. Note the span's `:class` reads its **own** `$el.dataset` (attrs on the span itself), not
the button's.

## Entry points (5)

TaskBoard toolbar, Project Report tab toolbar, Project sidebar header (icon-only button beside "ایجاد
پروژه", `resources/views/livewire/dashboard/project/sidebar.blade.php`), and the admin
`TaskResource`/`ProjectResource`/`UserResource` record actions open `/tasksheet` (or
`?user={id}` from the admin side). The three user-panel buttons navigate in place with `wire:navigate`
(owner rule 2026-12-15: a link to another module of the app never opens a new tab); only the admin
record actions open a new tab, because /admin is a separate app shell. On phones the share popover is replaced by a «اشتراک‌گذاری گزارش» row in the title-more menu that opens a docked `x-ui.modals.action` (`isShareOpen`, closed by `shareWithManager` on success); both surfaces include `tasksheet/share-fields.blade.php`. The user-panel TITLE BAR also carries `<x-ui.buttons.module-links>` (Tasks/Projects, hidden
in read-only mode) going the other direction — from Tasksheet back into either module — the same title-bar
links `taskboard.blade.php`/`project.blade.php` use between each other (2026-11-28; it was a `tab-selector`
strip inside `tasksheet/header.blade.php`, which now keeps only the date-range chips). Export, print and the
two legends sit in `<x-ui.buttons.title-more guide="tasksheet">` (mobile menu rows). The share popover is desktop-only (`hidden md:flex`); on the phone it is the menu row above.

**MCP (2026-11-30):** the MCP tool `taskboard_read_tasksheet` calls the same `TasksheetService::report()` for the token owner only. `TasksheetService::monthWindow(Jalalian)` (the former body of `Main::jalaliMonthWindow`, which now delegates) and `TasksheetService::MAX_DAYS` (the 365-day cap used by `Main::capRange`) are shared with it; see `app/Services/Mcp/mcpPattern.md`.

## File map

- `Main.php` — the component: mode flag, `#[Url]`-bound window/scope state, mutating methods, share/export triggers.
- `Presentation/TasksheetPresenter.php` — Jalali window statement, delta-chip shaping, role badges, project-health chip.
- `app/Services/ProjectTask/TasksheetService.php` — the data layer (§ above).
- `app/Services/ProjectTask/TasksheetShareService.php` — manager resolution + signed-link notification send (§ "My manager" above); called by both `Main::shareWithManager()` and admin `UserResource`'s `shareTasksheet` action.
- `Actions/ExportTasksheetAction.php` — OpenSpout XLSX streaming export, sourced from `TasksheetService::report()`.
- `resources/views/livewire/dashboard/tasksheet.blade.php` — the primary view (parent level, per `viewPattern.md` §2's cardinal rule).
- `resources/views/livewire/dashboard/tasksheet/` — its partials: `header`, `scorecard`, `highlights`, `projects-accordion`, `standalone-accordion`, `row-table`, `task-table`, `activity-accordion`, `share-fields`, `legend`, `placeholder`.
- `app/Traits/Livewire/RiskEscalationChip.php` — the success→warning→error tone-class primitive, extracted out of `ProjectPresenter` so `TasksheetPresenter` reuses the exact same escalation logic instead of a second copy (see `traitPattern.md` §2.2).

## Overhaul sync (2026-10-09)

- **Credit** goes to the doer (`payload.owner`, see «Event-sourced»); approvals received count only real manager approvals in an approval-required project and only for the credited doer (no more inflated «every Done is an approval»); `still_overdue`/`in_progress` are live snapshots (`live` flag on the tiles, labeled «همین حالا») and use `TaskMetrics` rules (suspended «توقف», archived, trashed tasks are excluded).
- **Median, not logged effort:** the tile/export label is «زمان معمول انجام». It is the median calendar time from creation to the done event, not worked hours. The legend explains the median with an example. Counts have no suffix, duration uses «روز», and on-time changes use «واحد درصد». `lowerIsBetter` changes the tone for duration; the arrow keeps the numeric direction. `baselineWindow()` remains the previous equal-length window ending just before the selected start.
- **Privacy:** when the viewer is not the subject (`isRestricted`: manager share, admin) `report()`/`activityFeed()` pass through `restrict()` — comment bodies are dropped and tasks in projects the viewer cannot see are masked («وظیفهٔ محدود» / «پروژهٔ محدود», personal tasks «وظیفه شخصی»); the cache key is `tasksheet2:…`. Trashed tasks stay in history with «(حذف‌شده)».
- **Window limits:** custom ranges cap at 365 days, an invalid custom range keeps the last good range and flags `rangeInvalid`, activity paging stops at `MAX_ACTIVITY` = 200.
- **Access:** a privileged viewer (admin/developer) can open an inactive subject; the manager is a head of the subject's department or the parent department's head; the signed share link now lives 7 days (was 14).
- **Custom range UI (2026-10-16):** the range picker is the shared `<x-ui.forms.date-span-popover apply="setCustomRange" :clear="false" :basisOptions="false" :active="$preset === 'custom'"/>` (icon button + error dot while a custom range is active) next to the three always-visible preset chips; no `HasDateSpan` trait (Tasksheet has one fixed window, no created/updated basis, no clear — `setPreset` is the reset), and `:clear`/`:basisOptions` take `false`, not `null` (null falls back to the component default).
- **Project chip / highlights:** project groups carry the project id; highlights skip same-day completions for "fastest" and require at least one comment for "most collaborated".

## Overhaul onto the shared pieces (2026-12-15)

- **Table:** `task-table.blade.php` is `<x-ui.table>` with `TasksheetPresenter::TABLE_TH_CLASS`/`TABLE_TD_CLASS` (aliases of Project's). The client-side column sort is gone on purpose (an Alpine reorder fought the Livewire morph); order is the server's. «تاریخ انجام», «مدت انجام» and «به‌موقع» are `hidden md:table-cell print:table-cell`: hidden on phones, always in print.
- **Tools panel:** date span, presets and the scope chip live in ONE closed-by-default `x-ui.tools-panel`; its hint is `TasksheetPresenter::toolsHint()` (preset or range, «بازهٔ قبل» on the baseline, «پروژه: …» when scoped). The read-only share view keeps its banner and a separate chip without a clear button. `PRESET_LABELS` is a presenter constant.
- **Buttons and badges:** share trigger, «ارسال» and presets are `x-ui.buttons.form` (40px); every badge is `x-ui.badge compact` or the two padding tiers with `whitespace-nowrap`. Scorecard loop keys carry `$loop->index` and must be separated from the next attribute by a space.
- **Loading:** everything under the tools panel is wrapped in `wire:loading.class="opacity-60 pointer-events-none"` targeting `setPreset,setCustomRange,toggleBaselineWindow`; the placeholder mirrors the real page (88rem, closed tools panel, 6-tile grid, two highlight cards below `lg` and three from `lg`, collapsed rows not open tables). Desktop title bars are the two link pills, the share icon and the icon cluster; the phone shows only the more-button.
- **Access:** the mount rule is `App\Support\TasksheetAccessPolicy` (`supportPattern.md` §3h), re-checked in `ExportTasksheetAction`.
- **Export:** text cells (narrative, delta, week labels, percent and cycle strings) go through `convertToPersian()`; counts, sums and ids stay numeric so Excel can sort and sum.

## Persian wording and practical helpers (2026-11-18)

Preserve the «تسک‌شیت» module header and shared app controls. UI wording distinguishes selected-window results from current work, explains the subject name, median calendar duration, overlapping live counts, and table-only project focus. Highlights use «کار شاخص این بازه» (priority tier multiplied by elapsed days, not measured difficulty), «کوتاه‌ترین زمان انجام» (same-day completions excluded), and «بیشترین نظر همکاران».

Sharing creates an authenticated signed link lasting seven days, not a saved snapshot and not a recipient-bound grant. Presets are evaluated when the link opens; use a custom date range for fixed dates. Baseline viewing is temporary and is excluded from share parameters; Excel uses the displayed window. Non-subject viewers get masked personal/inaccessible project titles and no comment/attachment bodies. Printing includes visible detail groups, not the activity feed; Excel includes all report groups regardless of table focus. Keep these facts aligned across page helpers, user legend, exports, share notifications and the admin share action.
