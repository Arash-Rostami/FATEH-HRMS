# Cache versions

## Rules

- A cache of model data uses `ModelCacheVersion::key()` or `HasModelCache::cached()`. Never a bare `Cache::remember` key.
- A normal save or delete bumps the version by itself, except `User`, `Read`, `Reaction` and `Comment`. Those skip the automatic bump. Bump one of those only if a versioned cache reads it. A bulk or raw write always needs one `ModelCacheVersion::bump()` right after it.
- Never wrap a versioned cache in `once()`.
- Do not mark a model `SkipsAutomaticCacheVersioning` unless it already has a proven reason. Chat models stay on the automatic bump.
- Do not assert the old key was deleted. Assert `key()` changed.
- Open a heading below only when the task needs that list.
- A cache that depends on the viewer carries the user or department in its key.
- Bump the version at once, never only inside `DB::afterCommit()` (tests roll back, so it never fires).
- Never use `Cache::tags()`; the `database` store lacks it.
- A non-model version key (`channel-read:{id}`, `Event::PUBLIC_VERSION_KEY`) has no automatic bump; bump it at the write site.
- Do not mutate a collection read through `Cache::memo()`, and add no static memo to save the version read.

## Story

### The problem this solves

Before this system, every cache that read model-derived data needed its own hand-wired invalidation: a `booted()` hook calling `Cache::forget('exact_key_string')`, with the key string duplicated between the read site and the hook. Two failure modes recurred:

1. A new `Cache::remember(...)` gets added and the matching `Cache::forget(...)` hook is forgotten, or a model had no cache-invalidation code at all — the classic "admin creates a record, users still see stale data" bug.
2. A write path bypasses Eloquent's per-model events entirely (`Model::insert()`, `Model::upsert()`, `Model::query()->update()`, raw `DB::table(...)`) and a hand-wired hook never fires because it was never reached.

Failure mode 1 is now structurally impossible for any new cache that follows the convention below — every model gets automatic coverage with zero code, including the ones that had none before. Failure mode 2 is a fundamental Eloquent/PHP limitation (see "What this does NOT cover") and still needs one explicit line — but that line is now trivial and hard to get wrong.

A real, live instance of failure mode 1 was found and fixed while building this: `Department` and `Skill` both wrapped their cached option lists in `once()` while *also* having a `booted()` hook that reactively `Cache::forget()`d them — `once()`'s in-process memo can't see a `Cache::forget()`, so a php-fpm worker kept serving stale Department/Skill dropdown options for up to `pm.max_requests` requests after an edit. Both are fixed as part of this migration (see "The `once()` gotcha" below).

### How it works

`ModelCacheVersion` stores one lightweight "version token" per model class (`Cache::forever("model_cache_version:{$modelClass}", $token)`, where `$token` is a microsecond-precision timestamp string plus a random tie-breaker — deliberately a plain string, not a float, since a 16-digit microsecond timestamp exceeds PHP float precision and would risk two rapid bumps rounding to the same value). `ModelCacheServiceProvider::boot()` registers three Eloquent **wildcard** event listeners — `eloquent.saved: *`, `eloquent.deleted: *`, `eloquent.restored: *` — that fire for **every model in the app, automatically, with zero per-model code**, and call `ModelCacheVersion::bump(get_class($model))` immediately (synchronously, not deferred to `DB::afterCommit()` — see "Why not `DB::afterCommit()`" below).

Any cache key built via `ModelCacheVersion::key($modelClass, $suffix)` embeds the current version token. The moment that model's version bumps, every `key()` call for it returns a **different string** — the old cache entry is never explicitly deleted, it's simply orphaned (unreachable through `key()` again, expires naturally via its own TTL or the store's normal eviction). **Do not assert "the old key is gone" in a test** — assert that `key()` now returns something different, or that a fresh `Cache::remember()` through the new key recomputes. This project's own test suite got this wrong on the first pass (asserting `Cache::has($oldKey)` is false) and had to be corrected — the mechanism never deletes anything, it just stops pointing at it.

This is the same versioned-cache trick `App\Services\Menu\StateService` already uses for the menu-badge cache (see `statePattern.md`), generalized to work per-model instead of one global version.

**Why a version token instead of Laravel's native cache tags:** the store is environment-dependent (`CACHE_STORE`, default `database` in `config/cache.php` and `.env.example`; production runs Redis, see `temp/winterra/paas-setup.md`). Code must not rely on `Cache::tags(...)` (the `database` store lacks it). The version-token approach needs no tag support and works identically on every driver. `Cache::lock` needs an atomic-lock-capable store (`database` and Redis both qualify).

### Why not `DB::afterCommit()`

The first version of this system deferred the bump to `DB::afterCommit()` (theoretically more correct — don't invalidate for a change that might still roll back). This was wrong for this specific codebase: **every** existing cache-invalidation hook here (`Department`, `Skill`, `Permission`, `EnergyTest`, the old `ReservationPolicy`) fires immediately on the event, never deferred — and this project's mandatory test convention wraps every DB test in `DB::beginTransaction()`/`DB::rollBack()` (`RefreshDatabase` is broken here, see `coreTestPattern.md` §2). `DB::afterCommit()` callbacks never fire inside a transaction that gets rolled back, so the deferred version was silently untestable under this project's own established pattern — 8 tests failed silently-looking-like-a-real-bug before this was caught. Fire immediately, matching every sibling hook in this codebase. A second bump after commit, on top of the immediate one, is allowed where a read inside an open save would otherwise keep the old answer (`HasLockHooks`, `HasPermissionHooks`).

### Usage — the entire API surface

```php
use App\Services\Cache\ModelCacheVersion;

// Reading through a versioned cache:
$rows = Cache::remember(
    ModelCacheVersion::key(ReservationPolicy::class, 'resource_types_registry'),
    now()->addDay(),
    fn () => ReservationPolicy::query()->whereIn('key', self::DISPLAY_KEYS)->get(),
);

// Manually bumping (ONLY needed for bulk/raw writes — see below):
ModelCacheVersion::bump(ReservationPolicy::class);

// Tier V via the HasModelCache trait (model owns a cached*() method):
//   class Post { use HasModelCache;
//       public static function cachedPins(?string $department = null): Collection {
//           return static::cached("pins:{$department}", fn () => static::where('pinned', 1)->active()->visibleTo($department)->latest()->take(1)->get());
//       }
//   }   // key = {Post}:v{version}:pins:{dept} (viewer-scoped — the dept is part of the key) — auto-orphans on Post save/delete; TTL defaults to defaultSeconds()
//   cachedForUser($userId, $suffix, $cb) bakes u{userId}: into the suffix and uses viewerSeconds().

// Tier T global — cross-model aggregate, no version token, 300s config default:
ModelCacheVersion::rememberGlobal('op:module_a:{dept}', fn () => /* … */);
//   = Cache::remember($key, now()->addSeconds(ModelCacheVersion::defaultSeconds()), $cb)
//   For per-dept/per-user Tier T, bake the arg into the key yourself ( Livewire #[Computed(cache:true)]
//   is dead on a directly-called method — see app/Models/modelPattern.md "the one principle" ).

// TTL resolvers (config-driven, env APP_CACHE_TTL, default 300):
ModelCacheVersion::defaultSeconds();  // global/shared analytics
ModelCacheVersion::viewerSeconds();   // max(default, min(3600, user pref seconds)) — user-scoped caches only
```

`bump()`/`version()` are both wrapped in try/catch + `Log::warning` internally — a cache-store hiccup during a bump **never** breaks the save/delete that triggered it, and a failed version read falls back to `'0'` rather than throwing (matches this project's established `CleansAttachedFiles`-style "never let cache/storage failure break the primary operation" convention).

### What this covers, automatically

Every `$model->save()`, `$model->delete()`, `$model->update([...])`, `$model->forceDelete()` (still dispatches `deleted`), and `$model->restore()` call, for **every** Eloquent model in the app except the opt-out list in "Opting out" below — including models that had zero cache-invalidation code before this system, and any model created in the future. Nothing needs to `use` a trait or declare anything to get this coverage; it is wired once, globally, in `ModelCacheServiceProvider`.

### Opting out — `SkipsAutomaticCacheVersioning`

`User` implements `App\Services\Cache\SkipsAutomaticCacheVersioning` (as do `Read`, `Reaction` and `Comment`, documented below). Its own `booted()` hook already had a deliberate optimization: only bump the option-list caches when `wasChanged(['name', 'role', 'status'])`, specifically so the very-high-frequency `touchLastSeen()` write (gated to at most once per `User::TOUCH_MINUTES` (3) minutes per user by `UpdateLastSeen` middleware, and using `saveQuietly()` anyway so it doesn't even dispatch events) and any other frequent low-significance `User` write don't force a full recompute of the option-list caches on every request. If `User` didn't opt out, the global listener's unconditional bump would defeat that optimization and make those caches effectively never stay warm. A model implementing this marker interface must handle its own bumping entirely — the global listener skips it completely, not partially. `User`-keyed caches also depend on the profile: `HasProfileHooks` bumps the `User` version when a profile is created or its `employment_status`/`user_id`/`department_id`/`position` changes (the current-staff rule reads `profiles`).

Only add this marker for a model with a *proven*, *existing* reason to be more selective than "bump on every write" — it is not a general-purpose performance escape hatch, and the default (no marker, full automatic coverage) is correct for every other model in the app today.

**Feed-interaction hot-row opt-outs (2026-10-26):** `Read`, `Reaction`, `Comment` also implement the marker. The proven reason for each: they are written on every feed read, reaction and comment — per-action hot rows under heavy use — and nothing keys a versioned cache on any of them (their real invalidation rides `HasMenuState`/`StateService::flush()` and `PollDigestService`, separate systems the marker does not touch), so the global listener's bump was a dead write per action. Reader-absence was verified exhaustively, including multi-line call sites — a class-name grep alone misses calls whose class argument sits on the next line, the trap that briefly hid `UnreadNotifications`' `unread_menu_groups` reader for `DatabaseNotification`. `ModelCacheServiceProviderTest::test_feed_interaction_hot_models_skip_the_automatic_version_bump` is the tripwire: if one of these classes ever grows a versioned cache reader, the marker must be removed and the class must handle its own bumping (per the rule above) or that cache goes permanently stale.

**Boundary cases deliberately NOT opted out:** `Message`/`ChannelMessage` (the chat models stay on full automatic coverage by standing owner decision, even though no versioned reader keys on them today either — `ModelCacheServiceProviderTest::test_chat_models_stay_on_full_automatic_version_coverage` pins it), `Reply` (its version is folded into `TicketInsightsService`/`TasksheetService`/`ReportingService`/project-`Calendar` cache keys), `Feed`/`Post` (own `total_count`/`non_pinned_count`/category caches), `DatabaseNotification` (no versioned reader since 2026-12-24; left as is), `Task`/`TaskDetail`/`Workflow`/`Project` (report/tasksheet/calendar caches). Do not "optimize" these away.

### What this does not cover

Eloquent **only** dispatches model events for per-instance `save()`/`delete()`. These bypass events entirely, so the global listener never fires for them:
- `Model::insert([...])` (bulk insert — used by `TypeProvisioner::provision()`)
- `Model::upsert([...])` (used by `ReservationPolicyResource\Pages\EditPolicy::handleRecordUpdate()`)
- `Model::query()->update([...])` / `Model::query()->delete()` (mass update/delete — used by `Resource`'s cascade cleanup of a deleted type's policy rows)
- Raw `DB::table(...)->...` queries

For these, call `ModelCacheVersion::bump($modelClass)` manually, once, right after the write — every production write path in this codebase that does this already has the call wired (see the three examples above; two more wired sites since 2026-12-22: `DeleteEventAction`'s bulk event delete and `ShareEventAction`'s `insertOrIgnore` share sync — both also feed `TabPresenter::statStamp()`'s `ModelCacheVersion::version(Event::class)` part behind the Home stats). This is the **only** remaining manual step in the whole system, and it replaces what used to require remembering an exact `Cache::forget('the_same_key_string_as_the_read_site')` call — now it's just "bump the model class," no key string to keep in sync.

**Off-label string keys (2026-10-28):** `bump()`/`version()` accept any string, not just a model class. Two sanctioned instances: `Event::PUBLIC_VERSION_KEY` (2026-12-24, bumped by `HasEventHooks` and `DeleteEventAction` for public events only; `statStamp` reads it instead of the `Event` model version) and `MarkChannelReadAction` bumps `"channel-read:{$userId}"` inside its existing `$changed` gate (marking a channel read is a raw pivot `update()` that fires no Eloquent event; the key is per-reader so one user's read flips only their own stamp; a no-op re-open touching zero rows bumps nothing), and `TabPresenter::statStamp($userId)` reads it as one of the stamp parts behind the home badge tiles' `home_stats_{uid}:{stamp}` cache key (full design: `statePattern.md`'s Pulse section). A non-model key gets no automatic coverage by construction — its bump site is that one manual line, the same shape as the bulk-write rule above.

This project already has an established, separate compensating convention for the same underlying limitation — `App\Services\Menu\StateService::flush()` is called manually from ~10 Livewire Actions that do bulk mutations (see `statePattern.md`'s "Limitations / inherent drift" section). That convention is unrelated to this system (different cache, different concern) but the *shape* of the problem — bulk ops bypass events — is identical, and the fix is the same shape: one explicit call at the bulk-write site.

### Never wrap a versioned cache in `once()`

The rule (first found with the admin permission caches): **never wrap `Cache::remember(...)` in `once(...)` for any cache that gets reactively invalidated** — `once()` memoizes in PHP static state that survives **across queue-worker jobs and across test methods in one process** (and across requests only under in-memory runtimes like Octane; under plain FPM web requests statics reset per request — verified by an isolated same-PID test 2026-12-21). In those long-lived processes no version bump can evict the memo. This system does not change that rule — a versioned cache wrapped in `once()` has the identical bug: the worker keeps serving its `once()`-memoized value even after the version changes, until the worker recycles. `Department::getCachedOptions()`/`getCachedModels()`/`getCachedOptionsExcludingEmptyTickets()`/`anyHasCustomTicketOptions()` and `Skill::cachedActiveCatalog()` had this exact bug and had their `once()` wrapper removed as part of this migration. Only wrap in `once()` if the underlying data is genuinely deploy-time-static and never needs to react to a model change within a running worker's lifetime — `Permission::availableModules()` is the one remaining example (a filesystem glob of `Resource.php` files, nothing ever calls `Cache::forget`/bump on it, left untouched).

### Performance

**Write side:** every model save/delete now does one extra `Cache::forever()` write (a single indexed upsert on the `database` driver's `cache` table), unconditionally, even for models nobody has built a versioned cache against yet. Deliberate simplicity-over-micro-optimization tradeoff — the alternative (a manual allowlist of "which models are worth watching") reintroduces exactly the kind of registry-you-can-forget-to-update this system exists to eliminate.

**Read side:** a versioned cache read costs **two** cache-store round trips, not one — one to resolve the current version (`ModelCacheVersion::version()`), one for the actual `Cache::remember()`/`Cache::get()` call through the resolved key. This is a real, measured 2x vs. the old bare-literal-key approach (verified via `DB::getQueryLog()` in `ReservationTest::test_disabled_types_helper_issues_bounded_cache_lookups_when_warm`). One exception (2026-12-24): `Department::getCachedModels()`, `User::headsOfDepartment()` and `User::getCachedAllOptions()` (read once per log table row) read their values through `Cache::memo()`, which is reset between requests, jobs and tests while the version is still read live; callers must not mutate the shared collection, and `Cache::flush()` does not clear the memo inside the running request. No other in-process memoization was added to collapse this to one round trip, on purpose — any memo that survives across jobs in a long-lived process (a bare `static`, `once()`) risks the exact staleness bug this whole system exists to eliminate, and this project has already been burned by that once (see the `once()` section above). Two cheap indexed lookups on an internal ERP tool's realistic traffic is an accepted cost for correctness; do not "optimize" this without re-reading why it's shaped this way.

### Adopting this for a new cache

1. Identify which model's data the cache is derived from.
2. Build the key with `ModelCacheVersion::key(ThatModel::class, 'a_descriptive_suffix')` instead of a bare string literal.
3. If the write path is a normal `$model->save()`/`->delete()`, you're done — nothing else to wire.
4. If the write path is bulk/raw (see above), add one `ModelCacheVersion::bump(ThatModel::class)` call right after it.
5. Never wrap the `Cache::remember(...)` call in `once()` unless the data is genuinely deploy-time-static.

### What already uses this

`ResourceType` (registry cache + `forgetCache()`), `ReservationPolicy`/`ValidationService` (`getPolicies()`, `disabledTypes()`, `flushPolicyCache()` — the `booted()` hook was removed entirely, replaced by the global listener plus the three explicit bulk-write bump calls above), `Department` (all 4 option/model caches, `once()` removed), `Skill` (`cachedActiveCatalog()`, `once()` removed), `Permission` (`forUser()`/`cacheKey()` — `availableModules()`/`permission_modules` deliberately left untouched), `User` (all 4 option-list caches — opts out of the global listener via `SkipsAutomaticCacheVersioning`, keeps its own selective `booted()` hook, simplified to one `ModelCacheVersion::bump()` call), `EnergyTest` (`getAverageScoresForUser()`). `TicketInsightsService` (2026-10-16): `insights:dept:{code}:r{Reply version}`, `insights:closed:{code}`, `insights:typical:{code}` via `ModelCacheVersion::remember(Ticket::class, …)`, 10-minute TTL backstop (the keys fold the `Reply` version in only for the department summary, since replies feed first-response medians). Left untouched, by design: `DmsKeyGrouper`/`UserKeyGrouper`/`HasDmsCountHelpers`' `dms_document_counts` — these are documented TTL-only-by-design caches with no reactive invalidation intended (see `filamentPattern.md`'s DMS section), not an oversight.

### Notes

The first version deferred the bump to `DB::afterCommit()`. Tests roll back their transaction, so the callback never fired and 8 tests failed. Bumps now fire immediately, like every other hook here.

`Department` and `Skill` once wrapped a versioned cache in `once()`. A worker kept serving the old list after an edit. The `once()` wrappers were removed. Do not put them back.
