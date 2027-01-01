# Admin Panel Permission Logic

## Rules

- Role is the first gate. `user` cannot open the panel. `developer` bypasses every permission. `admin` needs a Permission row.
- A new admin resource asks `permits()`. Do not hand-roll a role check.
- "No permission row" is cached too, so a permission written without model events needs the Permission cache version bumped.
- Open "Mental model" and "Resource-level gating" below when you touch access. Do not read the whole file.
- A new gate adds the same developer bypass as the existing ones.
- Every resource uses `AuthorizesByPermission`, and its `moduleKey()` must be a key in `Permission::availableModules()`.
- A resource-level `canX` override does not block in-table row or bulk actions; gate them through `permits()` / `getAuthorizationResponse`.
- An override of `canViewForRecord()` calls `parent::`.
- Children that exist only inside a relation manager stay ungated on purpose; add no per-child permission module unless the owner asks.
- A new resource appears in the permission form only after the `permission_modules` cache is cleared (`optimize:clear`).
- Never wrap a reactively invalidated cache in `once()`.
- The developer role is never grantable from the UI.
- Nobody can delete their own permission row, and the `permission` module is never grantable or lockable.
- A module lock is a permission denial inside `permits()`: add no separate lock checks, and keep `GuardsModuleLock` on the page bases.

## Story

Reference for the role-first permission model used by the `admin` Filament panel.
Read this before touching anything in the permission chain.

- 2026-12-26: `forUser()` cached nothing for a user without a row, so every page queried. It now caches `false`; the after-commit bump stops a read inside an open save from keeping the old answer for a day.

## Mental model: role is the first gate, the Permission row is an admin-only refinement

| Role | Reaches panel? | How module access is decided |
|------|----------------|------------------------------|
| `user` | **No** — `User::canAccessPanel()` `default => false` | n/a |
| `admin` | Yes, **only if a Permission row exists** with `is_super_admin` or non-empty `abilities` | By the Permission row (see tiers below) |
| `developer` | Yes, unconditionally (`canAccessPanel` `developer => true`) | **Super admin by role — sees every module/action, no row, no exclusions.** Bypasses the whole Permission system. |

The Permission row (`permissions` table, one per user via `user_id` unique) is
**admin-only**: the form's user picker is scoped to `role = 'admin'`
(`User::getCachedAdminOptions()`), and `PermissionsRelationManager` only renders
when the owner being edited is an `admin`.

## Panel entry

`User::canAccessPanel(Panel $panel)` (`app/Models/User.php`):
- `developer => true`
- `admin => ($p = Permission::forUser($this->id)) && ($p->is_super_admin || !empty($p->abilities))`
- `default => false` (covers `user`)

`app/Http/Middleware/EnsureHasPermission.php` (in `AdminPanelProvider->authMiddleware`)
runs on every admin request **after** `canAccessPanel` and is the hard door:
- no `$user` → 403
- `developer` → pass through (bypass)
- no Permission row → 403
- row exists but `!is_super_admin && empty(abilities)` → 403 (locked-out guard rail)

## Developer bypass — every gate site

A developer is super admin by role, so each gate short-circuits `true`/skip before
touching `Permission::forUser()`. The bypass lives in **all six** call sites
(adding a seventh requires adding the same guard there too):

1. `app/Http/Middleware/EnsureHasPermission.php` — `if ($user->isDeveloper()) return $next($request);`
2. `app/Models/User.php` `permits()` — `if ($this->isDeveloper()) return true;` (`AuthorizesByPermission::permits()` has no guard of its own since 2026-10-26; it delegates here and inherits the bypass)
3. `app/Filament/Resources/PermissionResource.php` `canViewAny()` — developer sees the Permission admin
4. `app/Filament/Resources/UserResource/RelationManagers/PermissionsRelationManager.php` `canViewAny()` — developer may administer permissions (also enforces owner role === `admin`)
5. `app/Helpers/index.php` `canAdmin()` — used by Livewire/dashboard nav
6. `app/Http/Middleware/EnsureUserModulePermission.php` — per-module route middleware

## The two admin tiers (both stored on the same Permission row)

`Permission::can(string $module, string $action): bool` (`app/Models/Permission.php`)
is the single evaluator and source of truth:

```php
if ($this->is_super_admin) {
    return !$this->isModuleExcluded($module);
}
foreach ($this->abilities ?? [] as $row) {
    if (($row['module'] ?? null) === $module && in_array($action, $row['actions'] ?? [], true)) {
        return true;
    }
}
return false;
```

**Tier 1 — Super-ish admin:** `is_super_admin = true`, scoped by `excluded_modules`
(denylist). Sees every module except those excluded. **0..~20% exclusions allowed**
— zero is a valid "sees everything" super admin; beyond ~20% the row is really a
restricted admin and must use Tier 2 (enforced by `App\Rules\SuperAdminExclusion`).

**Tier 2 — Regular admin:** `is_super_admin = false`, scoped by `abilities`
(allowlist of `{module, actions[]}`). Sees **only** the listed modules, and only
the listed actions per module.

### Module vs action granularity
- **Module-level**: a module in `abilities` grants access; ≥1 action must be
  selected per module (`actions` CheckboxList is `->required()`).
- **Action-level**: within a granted module, unchecking specific actions denies
  them — the granular second step on top of module-level.

## Form (`PermissionFormPresenter`) — shared by `PermissionResource` and the relation manager

- `isSuperAdmin()` Toggle — `->live()`, `->default(false)`, `->afterStateUpdated`
  nulls the **inactive** side (`state ? 'abilities' : 'excluded_modules'` → null).
- `excludedModules()` — `->visible(fn(Get $get) => (bool)$get('is_super_admin'))`,
  `->rules(fn(Get $get) => $get('is_super_admin') ? [new SuperAdminExclusion()] : [])`.
- `abilities()` Repeater (module Select `->required()->distinct()`, actions
  CheckboxList `->required()`) — `->visible(fn(Get $get) => !$get('is_super_admin'))`,
  plus lockout guard `->required(fn(Get $get) => !$get('is_super_admin'))` so a
  non-super admin can't be saved with zero modules (would 403-lock them out).
- `user()` Select — scoped to `User::getCachedAdminOptions()` (admin role only).

The same `PermissionFormPresenter` backs both `PermissionResource::form()` and
`PermissionsRelationManager::form()` — one edit covers both.

## Data-layer invariant (`Permission::booted()`)

A `static::saving` hook nulls the inactive side regardless of which form path
wrote the row: `is_super_admin` → `abilities = null`; else → `excluded_modules = null`,
so a row never carries a misleading dead-side value (e.g. a super-admin row still
holding a populated `abilities` array `can()` would never consult). This is the
authoritative layer; the form-side `afterStateUpdated` is UX. The same `booted()`
flushes the per-user permission cache on `saved`/`deleted`.

## Resource-level gating (`AuthorizesByPermission` trait)

All 31 resources in `app/Filament/Resources/*Resource.php` `use AuthorizesByPermission`.
The trait maps every Filament authorization method to `permits($action)` in **two layers**:

- `canViewAny / canView / canCreate / canEdit / canDelete / canRestore / canForceDelete …`
  → `static::permits($action)` — page entry and navigation only.
- `getAuthorizationResponse($action, $record)` → allow/deny by ability map: `viewAny,view→view`;
  `create,replicate→create`; `update,reorder→update`; `delete,deleteAny,forceDelete,forceDeleteAny→delete`;
  `restore,restoreAny→restore`; unknown → deny. **This is what in-table row/bulk/header actions hit**
  (Filament v5 `Resource::get*AuthorizationResponse`); the app has no policies, and Filament allows when
  none exists, so a canX-only trait never hid or blocked in-table Delete/Edit. Unauthorized actions now
  auto-hide. Resource-level `canX` overrides (`canCreate=false` on Contact/EnergyTest/ReservationPolicy,
  `canForceDelete=false` on Project) are **not** consulted by it.
- `permits($action, ?Model $record = null)` → `!LockPolicy::blocks(moduleKey)` AND (when a record is passed) `!LockPolicy::blocksRecord(moduleKey, $record)` AND `Auth::user()->permits(static::moduleKey(), $action)` — every record-taking `can*` and `getAuthorizationResponse` pass the record (see `app/Services/Lock/lockPattern.md`); delegates to `Auth::user()->permits(static::moduleKey(), $action)`
  (null-user guard first; developer bypass and the instance memo live in `User::permits()`).
- `moduleKey()` = `Str::snake` of the class basename with the **trailing** `Resource`
  suffix stripped (`substr($base, 0, -strlen('Resource'))`) → `AuthorityResource` →
  `authority`, `EventResource` → `event`. **Must strip the suffix, not the first
  occurrence** — `Str::before($base, 'Resource')` would turn `ResourceResource` into
  `''`, never matching the `resource` key `availableModules()` produces, making that
  module ungovernable for non-super admins. Invariant: every resource's `moduleKey()`
  must be a key in `Permission::availableModules()`. If you add a resource, verify
  both produce the same key.

`PermissionResource` and `PermissionsRelationManager` override `canViewAny()` directly
(super-admin only, plus developer bypass). `PermissionResource` also overrides `permits()`
(`canViewAny() && trait permits`), so **every** page and action — not just entry — is
super-admin/developer only. Nobody can delete their own permission row (`getAuthorizationResponse`
denies `delete`/`forceDelete` when `record->user_id === Auth::id()`: row, edit-header,
relation-manager and bulk delete; bulk uses `->authorizeIndividualRecords()`).
`PermissionFormPresenter` module pickers (`abilities`, `excluded_modules`) drop the `permission`
module (`Arr::except(availableModules(), 'permission')`) so it can't be granted.

**Relation managers** (`app/Filament/RelationManagers/RelationManager.php`, shared base): tab
visibility and row/header/bulk actions follow the **related** model's resource permission
(when it has one); Attach/Detach/Associate/Dissociate (+bulk) follow the **owner** resource's
`update`; related models without a resource keep vendor behaviour (allow) — **owner decision 2026-10-16: intentional, no strict policy**: children that exist only inside a master resource's relation manager (DMS `Read`, Feed `Comment`/`Poll`/`Reaction`, Suggestion `Review`, Channel `ChannelMessage`, Project/User `Workflow`, Event `EventShare`) are viewable and manageable by anyone who can open the master record; do not add per-child permission modules unless the owner asks. An admin lacking the
related module loses that child tab (User page tabs each need that module's `view`; Channel
Members needs `user` view). Overrides of `canViewForRecord()` must call `parent::`. Edit/View pages automatically show a callout naming tabs hidden by these permission checks (`RelationManager::deniedByPermission()` + `ExplainsHiddenRelationTabs`; see filamentPattern.md).

**Cost:** one request = 2 cache-store GETs (Redis in production, `database` in dev; see `cachePattern.md`), not 2 per check — `User::permits()` memoizes
the Permission row on the instance (`$this->permissionRow ??= Permission::forUser(...)`;
the guard-cached `Auth::user()` is one object for the whole request, so nav ×
~30 `canViewAny` + per-row action checks all hit the memo). The trait's
`permits($action)` delegates to `Auth::user()->permits(static::moduleKey(), $action)`.
Still no `once()` memoization of `Permission::forUser` (see Caching) — the memo is
instance-scoped, dies with the request, and a null row re-reads the cache (which holds
`false` for "no row"), not the database. A fresh User instance after a permission save reads
the rotated version key and sees the change.

## Validation rules

- `App\Rules\SuperAdminExclusion` (`app/Rules/SuperAdminExclusion.php`) — fails when
  `count(excluded_modules) > max(1, floor(20% × availableModules))` (the `max(1, …)`
  guard keeps a tiny module count from yielding 0). Zero is allowed. Message key:
  `resources/permission/strings.validation.exclusion_too_many`.
- Lockout guard — `abilities` Repeater `required` when `!is_super_admin`. Message key:
  `resources/permission/strings.validation.abilities_required`.
- Per-module `actions` `required` (≥1 action per module) — Filament default message.

## Caching

- `Permission::forUser($userId)` cached 1 day under `user_permission:{$userId}`,
  flushed on the model's `saved`/`deleted`, and bumped again after commit. "No row" is
  cached as `false` and returned as `null`.
- `Permission::availableModules()` cached 1 day under `permission_modules` (derived
  by scanning `app/Filament/Resources/*Resource.php`).
- `User::getCachedAdminOptions()` cached 6h under `user_admin_options`, flushed on
  `User` saved/deleted alongside the other user caches.
- Developers never hit `forUser` (bypass short-circuits first), so no cache entry
  is needed for them.
- `once()` around a reactively invalidated cache: never — see `cachePattern.md`
  "The `once()` gotcha still applies…". All four `User::getCached*` option-list
  methods use bare `Cache::remember` for this.
- `Permission::availableModules()` is the deliberate `once()`-wrapped exception
  (also named in that section): it collapses the 4-5 calls within one Permission
  form/table/infolist render (`PermissionFormPresenter`, `PermissionTablePresenter`,
  `PermissionInfolistPresenter`, `ModuleGroup`) into one cache read. Because the key is never forgotten in code, a **new resource**
  (e.g. `NotifyRuleResource` → module `notify_rule`, 2026-10-27) only appears in the
  permission form's module list after the cache is cleared: the deploy runs
  `php artisan optimize:clear` (which also drops `notify:trackables`), or
  `Cache::forget('permission_modules')` by hand.

## Developer role cannot be granted from the UI

`UserFormPresenter::role()` uses `->disableOptionWhen(fn(string $value) => $value === UserRole::Developer->value)`
— the developer option is **shown** (existing developers display correctly) but
**not selectable**; the role is granted outside the UI (DB / console).

## Verifying (tinker)

Developer — no row needed, sees everything:

```php
\App\Models\User::find(1)->permits('feed', 'view');
\App\Models\User::find(1)->permits('feed', 'delete');
```

Regular admin with `abilities=[authority]`:

```php
\App\Models\User::find(5)->permits('feed', 'view');
\App\Models\User::find(5)->permits('authority', 'view');
```

Exclusion rule bounds (30 modules → max 6 = `floor(0.20 × 30)`):

```php
$fail = fn(string $m) => throw new \RuntimeException($m);
(new \App\Rules\SuperAdminExclusion())->validate('x', [], $fail);
(new \App\Rules\SuperAdminExclusion())->validate('x', range(1, 6), $fail);
(new \App\Rules\SuperAdminExclusion())->validate('x', range(1, 7), $fail);
```

## Module locks (second gate, 2026-11-12)

`permits()` in `AuthorizesByPermission` now reads `!LockPolicy::blocks(moduleKey()) && $user->permits(...)`: a locked module is simply a permission denial, so nav, search, tabs and row/bulk/header actions disappear through existing code; `GuardsModuleLock` (Livewire `booted` hook, public so Livewire can call it, on the page and relation-manager bases) closes pages that were already open. Developers and chairman/ceo bypass locks but never permissions. The `permission` module is never lockable (its `canViewAny` is overridden outside `permits()`). Rules, tables and limits: `app/Services/Lock/lockPattern.md`.

## Things that are intentionally NOT touched

- `Permission::can()` evaluator — correct, the single source of truth.
- DMS module — left untouched per the project security convention.
- `User::canAccessPanel()` role switch — already matches the model; only the
  middleware/`permits` bypass was added so the developer branch works without a row.