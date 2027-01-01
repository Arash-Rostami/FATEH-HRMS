# Admin widgets

## Rules

- The class suffix is the kind: `Chart`, `Table`, or `Widget`. The class name matches the file name.
- A new chart lands in the charts tab by itself. Do not edit `Dashboard.php` to list it.
- HR charts are org-wide. Operational and Structural charts are scoped to the viewer's department. Do not flatten that.
- Org-wide counts are current staff only. VIP is not excluded.
- A chart over cached data sets `$pollingInterval = null`: Filament polls every 5 seconds by default.
- Open the heading below for the widget you are changing.
- A new stats tab is registered in three places (`getAllTabs`, `getActiveStatsCount`, `statsSchema`); a tab key that is not a module word needs a `TAB_MODULES` entry.
- Each chart data method is `get{Key}Data()`, matching its filter key; HR query logic lives in `HrAnalyticsService` (shared with the user panel), not in the widget.
- A chart data method called directly caches with `ModelCacheVersion::rememberGlobal`, not `#[Computed(cache: true)]`. (`#[Computed(cache: true)]` works only through no-argument property access.) Call the method as a property, not `$this->xData()`.
- Current staff is `User::currentStaff` / `User::CURRENT_STAFF_SQL` with UNALIASED `users` and `profiles` tables; the employment-status breakdown keeps terminated people on purpose.
- When joining `users` onto a `profiles` query, qualify `id`, `created_at` and `status`.
- Online and available stats bind `User::onlineSince()` and enum values, never literals.
- A top-N query needs a deterministic tie-breaker; null or invalid buckets go to an "other" dataset, never dropped.
- Dashboard tabs stay server-driven (`livewireProperty`), so the inactive tab's widgets are not mounted.
- Renaming `AccountWidget` means updating its explicit `->widgets()` registration.
- One test file per widget, no island files; the reflection helper must not be named `call`.

## Story

2026-12-28: the four HR charts each polled every 5 seconds, up to 48 requests a minute per open tab, for data cached 300 seconds.

Catalog and conventions for every widget in this directory. Cross-cuts with `app/Filament/filamentPattern.md` (rules 59 COW-alias-trap and 60 nullsafe-on-grouped-lookup live there).

### Naming

One rule, applied uniformly: **the class suffix denotes the Filament base kind.**

| Base class | Suffix | Examples |
|---|---|---|
| `ChartWidget` | `…Chart` | `HrDemographicsChart`, `OperationalChart`, `StructuralChart` |
| `TableWidget` | `…Table` | `UnmetSkillDemandTable` |
| `Widget` (custom view widget) | `…Widget` | `AccountWidget`, `ManagePreferencesWidget`, `ModuleAnalyticsWidget`, `ModulesGuideWidget` |
| `Page` (registered as a page, not a widget) | exempt | `Dashboard` |

Class name == PSR-4 filename (auto-discovery relies on this). Names are short, descriptive, and domain-prefixed where a domain grouping exists (`Hr*Chart` = HR analytics block; `Operational`/`Structural` = the two operations/org-analytics chart widgets).

**Data methods are key-driven, not free-named.** Each chart widget's Radio `module` filter has option keys (`hr_a`, `module_f`, …). The matching data method is the key camelCased + `Data`: `hr_a` → `getHrAData()`, `module_f` → `getModuleFData()`. `getData()` is a `match` on the active key dispatching to the one method per module. Stat builders in `ModuleAnalyticsWidget` follow the parallel `{domain}Data()` shape (`usersData()`, `channelsData()`, `departmentsData()`, …). Do not invent ad-hoc method names.

**Helpers.** The shared `DepartmentAxis` trait (below) exposes only `topDepartments()`. `positionAxis`/`positionMap`/`bucketSeries` are private to `HrAnalyticsService` (relocated there from the widgets, not widget-local). Widget-local helpers stay private and descriptively named (`getScopeCondition`, `activeModule`).

### Registration

`AdminPanelProvider` uses `discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')` — every class here is auto-discovered; no manual registration needed. Two explicit entries override discovery: `->widgets([AccountWidget::class])` (force-shown) and `->pages([ManagePreferences::class, Dashboard::class])` — note that `Dashboard` is a Page and `ManagePreferences` in that array is the Livewire `App\Livewire\Admin\ManagePreferences` page, **not** the `ManagePreferencesWidget` here (same short name, different FQN). Class renames are safe as long as the new name keeps class==filename; `AccountWidget` is the only one referenced by FQN outside this folder, so think twice before touching it.

### Catalog

| Class | Sort | Kind | Modules / scope |
|---|---|---|---|
| `AccountWidget` | -3 | custom Widget | account summary, view `filament.widgets.account-widget` |
| `ManagePreferencesWidget` | -2 | custom Widget | admin app-preference toggles (FilamentPreferences trait) |
| `ModuleAnalyticsWidget` | -1 | custom Widget | 30 `{domain}Data()` stat builders, tabbed, view `livewire.admin.widgets.filament-analytics` |
| `ModulesGuideWidget` | 0 | custom Widget | `config('modules')`-driven module guide, view `filament.widgets.guide` |
| `HrDemographicsChart` | 1 | ChartWidget | hr_a–hr_d (org-wide) |
| `HrQualificationChart` | 2 | ChartWidget | hr_e–hr_h (org-wide) |
| `HrUnitHealthChart` | 3 | ChartWidget | hr_i–hr_m (org-wide) |
| `HrEngagementChart` | 4 | ChartWidget | hr_n–hr_q (org-wide) |
| `UnmetSkillDemandTable` | 5 | TableWidget | ghost-skill demand + promote action, lazy |
| `OperationalChart` | 7 | ChartWidget | module_a–module_d (self-scoped) |
| `StructuralChart` | 8 | ChartWidget | module_e–module_i (self-scoped) |

Lower `$sort` = higher on the page. Utility widgets occupy the negatives; `ModuleAnalyticsWidget` was moved from `6` to `-1` (2026-08-26) so the dashboard's stats sit right below the preferences accordion, near the top, instead of after the HR/operations chart blocks — `ModulesGuideWidget` shifted from `-1` to `0` to make room. The HR block sits at 1–4; the operations/org-analytics block at 5, 7–8 (gap at 6 is harmless, sort need not be contiguous).

### Dashboard page — hero and two tabs

`Dashboard::getHeading()` (the typesetter/clock bar, view `filament.widgets.dashboard`) always renders above the tabs regardless of active tab — Filament renders the page heading and `content()` schema as separate regions. `Dashboard::content()` is overridden to wrap the widget grid in a `Tabs::make()` schema with two tabs instead of the base single `Grid`: **"نمای کلی"** (everything that is not a `ChartWidget`) and **"تحلیل‌های نموداری"** (every `ChartWidget` subclass). The split is by base class (`is_subclass_of($widget, ChartWidget::class)` on `normalizeWidgetClass($widget)`), not a hardcoded class list — a new `…Chart` widget lands in the charts tab automatically, no `Dashboard.php` edit needed.

**Inactive-tab widgets are never mounted — server-driven tabs via `->livewireProperty()`, not CSS hiding.** All discovered widgets already default to `$isLazy = true` (`CanBeLazy::$isLazy` in `vendor/filament/support/src/Concerns/CanBeLazy.php`), so relying on Filament's default "client-only" `Tabs` (Alpine `x-bind:class="fi-active"` + CSS `h-0`/`invisible` toggle, both tabs' widgets built and mounted up front, non-active ones just collapsed visually) turned out to gate nothing — every widget on the page is already an unresolved `x-intersect` placeholder regardless of which tab it's in. The actual fix: `Tabs::make()->livewireProperty('activeDashboardTab')` with an **associative** `tabs([...])` array (`'overview' => Tab::make(...)`, `'charts' => Tab::make(...)` — the array key becomes the tab's key, matched against the bound property). Per `vendor/filament/schemas/resources/views/components/tabs/tab.blade.php`, when `livewireProperty` is set, a tab's `$childSchema` is rendered **only** `@elseif (strval($this->{$livewireProperty}) === strval($key))` — the other tab's `Grid::schema(fn() => $this->getWidgetsSchemaComponents(...))` closure is never invoked, so its widgets are never built into `Livewire::make(...)` components at all. Clicking a tab is `wire:click="$set('activeDashboardTab', 'charts')"` — a real Livewire round-trip that (re)mounts only the newly active tab's widgets. Verified two ways: an authenticated HTTP dump of `/admin` (default `overview` state) contains **zero** occurrences of any of the 6 chart widget class names anywhere in the response; `Livewire::test(Dashboard::class)->set('activeDashboardTab', 'charts')` then asserts the chart widgets appear and the overview widgets don't (`tests/Feature/Filament/DashboardTabsSmokeTest.php`). `$isLazy` on individual widgets still matters *within* the active tab (defers their own query behind `x-intersect` once mounted) — it's just no longer what gates tab-to-tab loading.

### Shared trait — `Concerns/DepartmentAxis`

```php
private function topDepartments(int $limit = 10, bool $everyone = false): array
```

Returns `[$codes, $labels, $idx]` — the top-N departments by profile count (current staff; `everyone: true` keeps terminated/inactive people, only guests out, and is used by the employment-status breakdown `rawHrLData`, whose own counts skip switched-off accounts that were not terminated), with a **deterministic `orderByDesc('cnt')->orderBy('department_id')` tie-breaker** and labels via `COALESCE(NULLIF(description,''), name, code)`. Since the HR-analytics extraction, the actual computation is called from `App\Services\HrAnalyticsService` (`getHrI..MData`, `getHrN..QData`), which `use`s the trait directly — neither `HrUnitHealthChart` nor `HrEngagementChart` `use`s it anymore (both delegate entirely to the Service), and `topDepartments()` coverage lives in `tests/Feature/Services/HrAnalyticsServiceTest.php`, not the widget test files. The tie-breaker matters: without it, equal-count departments return in arbitrary order and the chart bar order flickers between renders.

### Chart-widget shape

```php
use HasFiltersSchema;

protected static bool $isLazy = true;
protected bool $hasDeferredFilters = true;
protected int|string|array $columnSpan = ['sm' => 'full', 'md' => 1];
```

`filtersSchema()` returns a `Schema` with one Radio `module` filter; `filtersApplyAction`/`filtersResetAction` carry Farsi labels (`اعمال` / `بازنشانی`). `getData()` matches the active key → one `get{Key}Data()` method; `getType()`/`getOptions()` switch on the same key for chart type + axis config. Every data method is `#[Computed(seconds: 300, cache: true)]` and is called directly from `getData()` (the `#[Computed]` cache engages on property access; calling the method directly is consistent across siblings).

**The 4 `Hr*Chart` widgets' `get{Key}Data()` bodies are one-line delegations to `App\Services\HrAnalyticsService`** (`return app(HrAnalyticsService::class)->getHrXData();`) — the actual query/aggregation logic lives in that Service, not in the widget. This is deliberate: the same 17 analyses are also rendered in the user panel (`App\Livewire\Dashboard\Analytics\Main`), so the computation had to move somewhere framework-agnostic both consumers can call. Each widget still owns everything Filament-specific (`filtersSchema()`, `getDescription()`, `getType()`, `getOptions()`, `getHeading()`, the `#[Computed]` cache boundary) — only the query logic moved. `OperationalChart`/`StructuralChart` are NOT part of this — they remain self-contained (self-scoped, not reused elsewhere). Full cross-panel pattern (including the private helpers relocated alongside the data methods, and why the Service isn't Filament-specific) is documented in `app/Livewire/livewirePattern.md` under "Shared Service across panels — HR Analytics".

### Scope: org-wide vs self-scoped

The four `Hr*Chart` widgets are **org-wide** (managerial/HR views, no per-user department filter). `OperationalChart` and `StructuralChart` are **self-scoped**: their `getData()` calls `getScopeCondition()` = `auth()->user()->profile?->department_id ?? ''` and pass it as the first arg to every `getModule{X}Data(string $departmentCode)` method, which applies `->where('departments.code', $departmentCode)` when non-empty (a manager viewing only their own unit). This is the intentional divergence — do not flatten it.

### Aggregation patterns

- **Single-query bucketing over derived columns.** Age/tenure are computed once in a derived subquery (`(SELECT … TIMESTAMPDIFF(YEAR, birthdate, NOW()) AS age …)`) then bucketed with `SUM(CASE WHEN age < 25 THEN 1 ELSE 0 END)` in one `groupBy` pass — not per-row `TIMESTAMPDIFF` repeated 5×. See `getHrCData`, `getHrFData`, `getHrGData`, `getHrKData`; `getModuleIData` is the same single-query bucketing but inline (`selectRaw` with `TIMESTAMPDIFF` in each `CASE`, no derived subquery).
- **Derived aggregates instead of correlated subqueries / cartesian fan-up.** `OperationalChart::getModuleAData` and `StructuralChart::getModuleEData`/`getModuleHData` use `leftJoinSub` for per-department task/ticket/energy/profile/report counts — computed once, joined once. The base `departments` table drives the row set; where a top-N row set is needed, `LIMIT 10` gets a deterministic `orderBy('departments.id')`/`orderBy('departments.code')` tie-breaker.
- **Single-pass 2D accumulation.** `HrAnalyticsService::getHrNData` builds the dataset array up front (one slot per `PresenceStatus::cases()`), then accumulates per row in one pass; `HrAnalyticsService::bucketSeries()` does the same for known-enum datasets plus one trailing rest dataset. See rules 59 (COW alias trap) and 60 (nullsafe on grouped-row lookup) in `filamentPattern.md`.
- **Null/invalid bucketing.** Enum/bucket columns never silently drop rows — null/invalid values land in a trailing `__other__` / `سایر` / `نامشخص` dataset appended only when such rows actually exist. `HrAnalyticsService::positionAxis($rows)` appends `__other__` only when a null/invalid position is present; `positionMap()` is the matching validity map (both relocated from `HrQualificationChart` to the Service).

MySQL `TIMESTAMPDIFF`/`NOW()`/`DATE_SUB` are intentional (MySQL-only project). No user input reaches SQL — the Radio option list is fixed → `match` → a fixed method; raw `field` values surface as Chart.js text labels (no HTML, no XSS).

### `UnmetSkillDemandTable`

A `TableWidget` listing `Skill::ghost()` rows ordered by `search_count` (pruned `select([...])` — only the columns the table + promote form need, not `SELECT *`). One `promote` row action opens a completion form reusing `SkillFormPresenter::category()`/`::icon()` (the same `Select`s the real `SkillResource` form uses — not duplicated `TextInput`s) then calls the model's own `activate()` inside `DB::transaction` with `Skill::lockForUpdate()->find($record->id)` (race-guard). `canView()` delegates to `SkillResource::canViewAny()`; `promoteAction()` is `visible`/`abort_unless`-gated on `SkillResource::canCreate()` (defense in depth). See `filamentPattern.md` "Approval-queue resource pattern" for why this must be a `TableWidget` (not a hand-rolled `@foreach` action loop).

### `ModuleAnalyticsWidget`

A custom `Widget` (not `StatsOverviewWidget`) rendering `livewire.admin.widgets.filament-analytics`. Holds `public string $activeTab` (Livewire tab state) and 30 `#[Computed(seconds: 300, cache: true)]` `{domain}Data()` builders returning arrays of `Filament\Widgets\StatsOverviewWidget\Stat`. **This `#[Computed(cache: true)]` genuinely caches — but only because every method is consumed as a bare no-argument property** (`$this->usersData`, `$this->adsData`, … in `getActiveStatsCount` / `statsSchema`), which routes through `BaseComputed::handleMagicGet`. That is the *one* shape where the attribute works; a method called directly (`$this->getModuleAData($dept)`) bypasses it — which is why the chart widgets (`StructuralChart`/`OperationalChart`/`Hr*Chart`) use `ModelCacheVersion::rememberGlobal` instead, not `#[Computed(cache: true)]` (see `filamentPattern.md` rule 25). `departmentsData()` reads `Department::getCachedModels()->count()` for the total + one `withCount('users')` (excluding `Guest` type only — VIP counts) + collection filter. Lazy-loaded.

**MANDATORY: every new admin Resource gets a tab here — extend, don't forget.** When a new `*Resource` is added under `app/Filament/Resources/`, add its stats to `ModuleAnalyticsWidget` in the same pass (treated like the `FilamentAdminGuide`/legend fan-out — see `filamentPattern.md` §3.4): (1) one `#[Computed(seconds: 300, cache: true)]` `{domain}Data(): array` method — a single `DB::table('table')->selectRaw("COUNT(*) as total, SUM(CASE WHEN ... THEN 1 ELSE 0 END) as ...")->first()` aggregate, returned as an array of 3–4 `Stat::make(label, value)->icon(...)->color(...)`, reusing the resource's own `strings.plural_label`/`fields.*` translation keys where a matching label already exists, adding new keys under `resources/dashboard/strings.php`'s `analytics.{domain}.*` only for stat labels that have no resource-string equivalent; (2) register it in `getAllTabs()` (icon + label); (3) register it in `getActiveStatsCount()`; (4) register it in `statsSchema()`. Alphabetical method placement within the file. **Tenant switches (2026-10-27):** `getAllTabs()` drops every tab whose module the tenant switched off (`! tenantOff(self::TAB_MODULES[$key] ?? $key)`); most tab keys already match a module word (`tasks`, `dms`, `notify`, `reminders`…), the four that do not are mapped in `TAB_MODULES` (`events` → `calendar`, `resources` / `reservation_policies` → `reservation`, `ai_reports` → `ai-report`); tabs with no module (`users`, `departments`, `permissions`, `support`) always show. A new resource tab whose key is not a module word needs a `TAB_MODULES` entry. Hiding is display-only: the data and tables stay. **Consume the method ONLY as a bare no-arg magic-property** (`$this->xData`, never `$this->xData()`) in all three registration points — a method-call bypasses the `#[Computed(cache:true)]` engagement entirely (see the cache-engagement note above). Skip only when the resource has no meaningful aggregate of its own — a pure pivot/junction resource already folded into its parent's tab doesn't need a duplicate (`SkillRequestResource`, model `SkillUser`, is covered by the existing `skillsData()`'s `skill_user` aggregate, not a separate tab). Add a `tests/Feature/Filament/Widgets/ModuleAnalyticsWidgetTest.php` `statMethodsProvider()` entry for the new method (smoke-tests it returns a non-empty array of `Stat` instances).

**mediaData() returns FIVE stats and the `media` tab is permission-gated (2026-11-21):** library items (description «فعال: N», top-level rows only), «سری ┆ ویدیو ┆ صوت» counts (description = episode count), learners (distinct users in `knowledge_progress`, description = those seen in the last 7 days), completed lessons (description = total hours, `SUM(position)/3600`) and the most-listened lesson (distinct learners, join on `media`, «—» when empty). Three queries, 5-minute cache; labels under `resources/dashboard/strings.analytics.media.*`. `TAB_MODULES['media'] = 'knowledge:media'` so the tenant flag hides it, and `getAllTabs()` also requires `MediaResource::canViewAny()` — the first tab gated by the viewer's own permission (the other tabs only follow tenant flags).

**aiReportsData() returns FIVE stats (2026-11):** total (description «امروز: N» by `created_at`), ready, failed (description = top `fail_reason` of the last 7 days through `AiReportPresenter::failReason` + «×N»), tokens (description «امروز N · ۷ روز M»), and «پرمصرف‌ترین کاربر» (heaviest owner of the last 7 days by `SUM(tokens_total)`, users join with the Guest exclusion, «—» when empty). Three queries; labels in `resources/ai_report/strings.stats.*`.

### Online vs available

`ModuleAnalyticsWidget::usersData()` returns FIVE stats: total, active, admins, **online** (`last_seen >= User::onlineSince()` — the single `User::ONLINE_MINUTES` window every online check uses, no presence involved) and **available** (online AND `presence NOT IN PresenceStatus::unreachableValues()`, i.e. not on leave/mission). Both bind `User::onlineSince()` and the enum values — never an inline `INTERVAL 15 MINUTE` or presence literal. `HrAnalyticsService::getHrOData()` binds the same `User::onlineSince()` and builds its dataset label from the constant (`آنلاین (۱۰ دقیقه)`). The `PresenceStatus::Angry` chart colour is `#FF3B30` (it used to equal Busy's `#B00000`, so the two were indistinguishable in the presence chart).

### Current staff only

Every org-wide aggregate touching `users`/`profiles` (the `Hr*Chart` widgets via `HrAnalyticsService`, `OperationalChart`/`StructuralChart`, `ModuleAnalyticsWidget`, `DepartmentAxis::topDepartments()`, `UserCountGroup`, and the user-panel `/analytics` page which rides `HrAnalyticsService`) counts CURRENT STAFF only: active, not guest, profile not terminated — the same rule as `User::scopeVisibleOnBoard()` (modelPattern "Current staff…", four spellings kept in sync). **VIP is not excluded.**
- Query-builder/raw joins use `->tap(User::currentStaff(...))`, and raw subselects interpolate `User::CURRENT_STAFF_SQL`. It needs the UNALIASED `users` and `profiles` tables joined (the SQL names them literally); never alias either.
- Eloquent counts use `Department::currentUsers()` (`withCount('currentUsers as users_count')`); `Department::users()` stays unfiltered for the admin RelationManager (users list shows everyone).
- The employment-status BREAKDOWN charts (`rawHrLData`) deliberately keep terminated people: they call `topDepartments(everyone: true)` (guests still out), so a department whose only people are terminated still appears. A switched-off account that was not terminated is not counted.

**Ambiguous-column trap when adding the join:** a `profiles`-only query that adds `->join('users', ...)` can silently break any bare (unqualified) `id`/`created_at`/`status` reference, since both tables have those columns — MySQL throws `Column '...' in field list is ambiguous`. Qualify every such column (`profiles.id`, `energy_tests.created_at`, …) at the same time the join is added, not after a test catches it.

### Tests

One file per widget (`<Widget>Test.php`), mirroring the one-file-per-target rule in `tests/Feature/coreTestPattern.md`. The widget logic is exercised by **direct reflection, not Livewire mounting**: `(new ReflectionClass($cls))->newInstanceWithoutConstructor()` + `ReflectionMethod::setAccessible(true)` to call each `get{Key}Data()` / `{domain}Data()` / private helper (`getModuleIData`; `topDepartments`/`bucketSeries`/`positionAxis`/`positionMap` relocated to `HrAnalyticsService` and reflected there in `HrAnalyticsServiceTest`, not here) directly. The `#[Computed]` cache does not intercept a raw `invoke()`, so a `ModuleAnalyticsWidget` `{domain}Data()` body runs fresh each call. **For the `rememberGlobal`-wrapped chart widgets (`StructuralChart`/`OperationalChart`) the raw `invoke()` *does* run through `Cache::remember`** — so the `Cache::flush()` in setUp/tearDown already isolates each test; to assert the cache itself, call twice on a non-flushed store and assert the second call returns the same payload without re-querying (see `modelPattern.md` "Verification shape"). `getData()` dispatch is tested by setting `$widget->filters` (public `HasFiltersSchema::$filters`) and calling the protected `getData()` via reflection, then asserting it equals the direct data-method call on the same instance. Skeleton is the verbatim `useMysql()` + `beginTransaction`/`rollBack` from `tests/Feature/Filament/Widgets/ManagePreferencesWidgetTest.php`, plus `Cache::flush()` in setUp AND tearDown; `ModuleAnalyticsWidgetTest` additionally calls `Once::flush()` alongside `Cache::flush()` (departmentsData reads `Department::getCachedModels()`, which memoizes via `once()` around `Cache::remember` — so `Once::flush()` is still required to reset that memo between tests, alongside `Cache::flush()`). **Render smokes (2026-10-28):** the former cross-cutting island file `tests/Feature/Filament/WidgetRenderCheckTest.php` was deleted per coreTestPattern's no-island rule — its ManagePreferences mount was an exact duplicate of `ManagePreferencesWidgetTest::test_widget_mounts_and_renders_successfully` (dropped), and the two unique render smokes moved into their own masters: `ModulesGuideWidgetTest::test_widget_renders_successfully` and `ModuleAnalyticsWidgetTest::test_widget_renders_successfully_with_count_up_plugin` (pins the `fi-count-up` markup). These mounts are render smokes only; the reflection convention above still governs every logic test.

**`Hr*Chart`'s query logic is now covered twice, deliberately.** `tests/Feature/Services/HrAnalyticsServiceTest.php` calls `HrAnalyticsService` directly (no reflection needed — it's a plain class) and is the primary, framework-independent coverage for all 17 data methods + the 3 relocated private helpers. The 4 `Hr*ChartTest.php` files keep only the Filament-specific assertions (`getData()` dispatch, `getOptions()`/`getType()` per-module branching) — the data-method-body tests that used to live there moved to the Service test alongside the code they exercise, not duplicated in both places.

Conventions specific to this folder:
- **Reflection helper must not be named `call`** — it fatally collides with `Illuminate\Foundation\Testing\TestCase::call()` (public HTTP helper). Use `invoke` / `invokeMethod`.
- **Self-scoped `OperationalChart`/`StructuralChart`** `getModule{X}Data(string $departmentCode)` methods are called with `''` (org-wide) and with a real dept code; `getData()` dispatch tests `actingAs` a user whose profile points at the dept so `getScopeCondition()` resolves.
- **Top-10 axis robustness:** `HrUnitHealthChartTest` scales the seeded dept's profile count past the dev-DB top-10 threshold (`topTenThreshold()+3`) and asserts at the seeded dept's own index, so pre-existing dev-DB rows don't make counts non-deterministic. The parallel `maxDeptProfileCount()+3` helper lives in `HrAnalyticsServiceTest` (which covers the hr_n–hr_q axis the same way). `HrEngagementChartTest` tests only dispatch/type/options — no axis scaling.
- **Enum-constrained columns** (`profiles.gender`/`employment_status`/`degree` are MySQL `enum NOT NULL`) can't be seeded with invalid values to exercise the rest/`سایر`/`نامشخص` branch — cover those branches by reflecting on the private bucket helper with synthetic rows (coreTestPattern §8 cat. 3 skip otherwise), and `markTestSkipped` with a one-line note when the branch is genuinely unreachable at the DB level.

### Notes

`ModuleAnalyticsWidget` used to sit at sort 6, under the charts. It moved to -1 so the stats sit under the preferences accordion. Do not move it back under the charts.

`tests/Feature/Filament/WidgetRenderCheckTest.php` was an island file and was deleted. Its two unique smokes live in `ModulesGuideWidgetTest` and `ModuleAnalyticsWidgetTest`. Do not recreate the island file.