# Services

## Rules

- Default is an Action. A Service needs a second real caller, or no Livewire dependency, or a real interface.
- A Service does not know about Livewire, Forms, or toasts. It does not call an Action.
- Open "The one rule that decides everything" before adding a class. Open "`ProjectCharter`" or "`CorrespondencePdf`" only when you touch those.
- Two exceptions to line two: MCP tools call a module's Form-free, `auth()`-free Action methods, and `CreateTaskAction` / `UpdateTaskAction` take `TaskForm`.
- Check the consumers before treating `App\Services\ProjectTask\*` as one module's own.
- Task counts (active, overdue, due soon) come from `TaskMetrics`, never counted by hand.
- Read a project's cap, SLA, labels and roster through `$project->charter()`, never raw `settings`; check the deadline cap only when the deadline or project changed.
- A service that changes an approval or access state re-checks the policy inside `execute()`.
- A Service holding memoized per-request state is bound `scoped`, never `singleton`.
- AI calls go through `Ai\AiClient`.
- `SsoTokenService` has five copies (PHP in three repos, JS in two); change them all together.

## Story

2027-01-02 (moved from Rules): A master file sits outside its same-name folder. See "Folder convention".

2027-01-02 (moved from Rules): New canned text is a `TemplateService` bank, not a new service of constants.

The single source of truth for **when logic becomes a Service class**, where it lives, and how it relates to Livewire `Actions/` and `app/Traits/`. Read this before adding any class to `app/Services/*` or before deciding "does this need its own class at all."

---

### 1. The one rule that decides everything

> **A Service holds logic that doesn't need to be inside a specific Livewire component and is (or will genuinely be) used by more than one caller.** If neither is true, it isn't a Service yet.

Three tiers exist in this codebase, and each solves a different problem — they are not interchangeable:

| Tier | Lives in | Needs `$this` to be a Livewire component? | Reusable across modules? |
|---|---|---|---|
| **Action** | `app/Livewire/Dashboard/{Module}/Actions/` | No (plain invokable, injected via method DI) | No — one write, one module |
| **Service** | `app/Services/{Domain}/` | No — plain PHP, callable from anywhere (Actions, Jobs, Commands, other Services) | Yes — proven or structural, not hypothetical |
| **Trait** | `app/Traits/` | **Yes**, when it shares Livewire-bound behavior (`#[Computed]`, `dispatch()`, lifecycle hooks) | Yes, but only mixable — see `app/Traits/traitPattern.md` |

**Default is Action.** A brand-new feature that only one module needs starts in that module's own `Actions/` folder — full stop. It is promoted to a Service only when one of these becomes true, not "might become true":

1. A second module already calls the same logic (proven, not anticipated).
2. The logic has no Livewire dependency at all and could run from a queued Job, an Artisan command, or another Service.
3. The logic needs interface-based polymorphism (see §3).

Promoting prematurely is not "cleaner architecture" — it is an indirection with a single caller. Wait for the second real caller.

---

### 2. Action, then Service

An Action is the Livewire-facing glue: it validates/shapes input from a Form object, calls a Service (or a Model directly) for the actual write, then handles the Livewire-specific side effects (`dispatch()`, toast messages). A Service never wraps that back around — Services do not call Actions, and Services do not know about Livewire, Forms, or `#[Computed]` properties.

Confirmed in this codebase: `ReorderTaskAction` calls `RankGenerator`, and `SaveEditReplyAction`/`DeleteReplyAction`/`ToggleReplyReactionAction` call `ProjectHeartbeat` — all four now live in `App\Services\ProjectTask\` alongside the Services they call, since all four also turned out to be genuine Services themselves (§4 below covers why). The layering still holds one level down: `TaskBoard\Actions\CreateTaskAction`/`UpdateTaskAction`/etc. (the ones with exactly one caller) are the ones that should call into `App\Services\ProjectTask\*` for portable sub-logic when it exists — that shape is what to replicate.

```
Livewire Main.php  →  Action (Livewire glue, one module)  →  Service (portable, ≥2 callers)  →  Model
```

---

### 3. Interface-based Services

Use an interface **inside** a Service namespace only when the same operation has genuinely different implementations selected by a runtime value (an enum, a type flag) — not just because "interfaces are good practice."

**Worked example (already in production, copy this shape):** `App\Services\ProjectTask\Contracts\ActivityLogRenderer`

```php
interface ActivityLogRenderer
{
    public function getIcon(Reply $reply): string;
    public function getLabel(): string;
    public function getBody(Reply $reply): string;
}
```

Sixteen implementations under `App\Services\ProjectTask\Renderers\` — `CommentRenderer`, `StatusChangeRenderer`, `AssignmentRenderer`, `ArchiveRenderer`, `ApprovalRenderer`, `AttachmentRenderer`, `ResponsibleChangeRenderer`, `DepartmentChangeRenderer`, `StateChangeRenderer`, `DeadlineChangeRenderer`, `PriorityChangeRenderer`, `LabelChangeRenderer`, `ProjectChangeRenderer`, `MetaChangeRenderer`, `SettingsChangeRenderer`, `WorkflowStepRenderer` — one per `TaskActivityType` enum case. `ActivityLogger::render(Reply $reply)` looks up the class by `$reply->type->value`, memoizes the resolved instance in a static array, and delegates. Adding a new activity type means adding one Renderer class and one array entry — nothing else changes.

**The tell that you need this pattern:** a bare `if ($isPersonalBoard) { ... } else { ... }` (or any boolean/enum-branch) scattered across multiple methods doing structurally the same thing with a different data source. That branch is the interface's two implementations, not yet extracted. (Concrete, unresolved instance of this in the current codebase: `taskboard/card.blade.php`'s `$isPersonalBoard` flag and `TaskBoard\Main::schemeOptions()/assigneeOptions()` duplicating the shape of `ReportingService::filterOptions()` scoped differently — candidate for a `BoardScope` interface with `PersonalBoardScope`/`ProjectBoardScope` implementations. The action-source pair `actionSourceDomainOptions()`/`actionSourceOptions()` is no longer part of this candidate set — the report tab dropped those filters, so they have no shared counterpart to collapse into; see the §4 gap note.)

---

### 4. `App\Services\ProjectTask` is not module-private

**Most files under `App\Services\ProjectTask\` are consumed by both `TaskBoard\Main.php` and `Project\Main.php`** (grep-verified) — the namespace is named after the shared domain (Task + Project activity/reporting logic), not either module, precisely so its name doesn't mislead about scope the way `App\Services\TaskBoard\` used to (renamed 2026-08-29, see the former "known naming debt" note this section used to carry). Do not assume a class here is single-module-private without checking consumers first.

| Class | What it does | Consumers |
|---|---|---|
| `ActivityLogger` | Polymorphic activity-feed writer/reader (`comment()`, `system()`, `render()`, `feedFor()`) over any `Model $repliable` | Task **and** Project (both `repliable`) |
| `Contracts/ActivityLogRenderer` + `Renderers/*` | Strategy pattern, one renderer per `TaskActivityType` — see §3 | via `ActivityLogger::render()` |
| `ReportingService` | Shared report/analytics query engine — `query()`, `rows()`, `summary()`, `schemeProgress()`, `filterOptions(int $projectId)` (returns only `assignees`/`departments`/`schemes` — labels + action-source options were dropped when those filters were removed from the report tab), `analyticsInsights(int $projectId)` (3-tab Flow/Risk/People insights for Project's analytics tab — superseded and removed the old `statusBreakdown`/`priorityBreakdown`/`departmentBreakdown`/`schemeCompletion` 2×2 grid, which were dead code with no callers), `boardDetailOptions()`/`boardActionSourceDomainOptions()`/`boardActionSourceOptions()` (TaskBoard-only) | TaskBoard's own report needs (still hand-rolled inline, not yet routed through this — see gap below) **and** Project's `report`/`analytics` tabs |
| `RankGenerator` | Pure LexoRank-style fractional-ranking algorithm for drag-drop reorder (`between()`, `rebalanceInsert()`, `sequence()`) — zero model coupling | `ReorderTaskAction`; anywhere ordered lists need insert-without-renumber |
| `MentionResolver` | `@name` parsing/highlighting over a participant collection | Task replies **and** Project activity comments |
| `ProjectHeartbeat` | Tiny static cache-version bump/read (`project:{id}:v`) — cross-tab "something changed" signal | Bumped by `ActivityLogger`, `EventSyncService`; read by Project's `tabDirty` badges |
| `EventSyncService` | Syncs a Task's deadline to the Calendar `Event`/`EventShare` system | TaskBoard's deadline-set path |
| `ChannelProvisioner` | Creates/resolves the real `Channel` backing a Project's "team chat" tab | **Project only** — never touches `Task` |
| `CyclePriorityAction`, `ReorderTaskAction`, `UpdateTaskStatusAction`, `ToggleReplyReactionAction`, `SaveEditReplyAction`, `DeleteReplyAction` | Single-purpose Task/Reply mutations (priority cycling, drag-reorder, status move, reaction toggle, comment edit/delete) | TaskBoard **and** Project — relocated here from `TaskBoard\Actions\` after both callers were confirmed (§1 rule 1); the last three explicitly branch on `repliable_type` (`Task::class`/`Project::class`), so they were written polymorphic from day one and simply hadn't been moved to match |
| `BoardCollaboratorResolver` | `resolve(EloquentCollection $tasks): array` — batches a board's `detail->collaborators` ids into one `User::whereIn()` lookup, returns `[id => {id, name, avatar_url, online}]` (`online` = `User::isOnline()`, so the query selects `last_seen` — drives the avatar-stack dot) | `TaskBoard\Main` (via `ManagesTaskModal::collaboratorLookup()`, now a one-line delegator) **and** `Project\Kanban` (calls it directly, since `Kanban` deliberately does not mix in `ManagesTaskModal` — see `projectPattern.md`'s Phase 3 Kanban-split section) |
| `CreateProjectAction` | `execute(ProjectForm $form): Project` — validates + creates a Project, filtering `memberIds` to existing users; `create(name, members, departments, settings)` — the primitive; `resolvePendingProject(TaskForm): ?int` — the inline "create pending project from the task form" seam (the single source for the guard + `create()` call both task Actions previously duplicated) | `Project\Main::createProject()` (original caller) **and** `TaskBoard\Main::createProjectFromTask()` (the "turn task into project" level-up tool) — relocated here from `Project\Actions\` after the second caller was confirmed (§1 rule 1); `resolvePendingProject` called by `CreateTaskAction`/`UpdateTaskAction` |
| `CreateTaskAction` / `UpdateTaskAction` | Full task create/update orchestration: `$form->validate()` + `$form->validateAttachments()` (field-level rules live ON `TaskForm`, per livewirePattern's form-object rule — these Services never build a `Validator` themselves), project-visibility/deadline-cap guards, stale guards (update), rank recompute, detail `updateOrCreate`. Shared helpers are single-sourced elsewhere: `storeAttachments` → `StoresAttachedFiles` concern, `resolvePendingProject` → `CreateProjectAction` above. **`labels` are silently script-normalized on write (2026-10-02):** `$form->labels` is mapped through `str_replace(['ي', 'ك'], ['ی', 'ک'], $l)` before the `Task::create()`/`update()` call — Arabic-script ي/ك and Persian-script ی/ک are visually identical but distinct Unicode code points, and a tag typed in one script never matched a filter/option built from the other (confirmed live, not theoretical — see `Kanban::kanbanLabelOptions()`/`kanbanLabelFilter` and `ManagesTaskModal::labelOptions()`, which independently collapse/OR across both scripts for data already in the DB before this fix landed, since this write-side guard only prevents new drift). **Documented exception to §2/§5's "Services never take Form objects":** both take `TaskForm` — kept because both modules call them and the form IS the payload carrier; the coupling is trigger-and-read: they trigger the form's own `validate()` (rules live on the Form, never defined in the Service) and read its fields — they never `dispatch()`, render, or hold Livewire state of their own | `TaskBoard\Main` **and** `Project` (via `ManagesTaskModal`) — the reason they're Services, not `TaskBoard\Actions\` |
| `ApproveTaskAction` | `execute(Task, User): bool` — the approval lifecycle's single writer; re-checks `TaskAccessPolicy::canApprove` + `isPendingApproval` inside `execute()` (the line-166 rule), stamps `approved_at`/`approved_by`, logs the `Approval` activity | Born here (never an `Actions/` class): three callers from day one — `ManagesTaskModal::approveTask()`, `Project\Kanban::approveTask()` (thin delegate), `TaskResource`'s admin record action |
| `LastTouchResolver` | `resolve(array $taskIds): array` — latest user-reply-per-task in one batched query (`whereIn('id', Reply::selectRaw('MAX(id)')->…->groupBy('repliable_id'))` subquery — one row per task, NOT hydrate-all-then-discard); user names come from the warm `User::getCachedAllOptions()` cache (no per-load users query — a User save bumps the version so renames are fresh next call); returns `[task_id => {user_id, user_name, created_at}]` | `TaskBoard\Main::loadTasks()` **and** `Project\Kanban::kanbanBoard()` — the `BoardCollaboratorResolver` splice precedent, one call per board load |
| `ProjectSettings` | `bag(ProjectForm, ?string $currentDeadline)` — normalizes the 6 known settings keys (`requires_approval`/`sla`/`deadline`/`custom_schema`/`labels`/`auto_archive_days`) into the persisted `projects.settings` JSON via `Project::pruneSettings`; the project deadline must be complete, valid and not in the past unless unchanged (ValidationException, never an unhandled 500) | `ProjectForm` create/update **and** admin `ProjectFormPresenter::settings()` — one normalizer for both panels |
| `HandleWorkflowTransition` | `execute(Workflow $wf): void` — the single fan-out reaction to `Workflow::booted()`'s `updated` event (`current_step`/`status` change): populates the new current step's linked `Task` via `PopulateStepTaskAction` (reuse-guard re-points to an existing not-done, same-project task instead of duplicating) and mirrors the transition to the project's Activity tab via `ActivityLogger`/`Renderers\WorkflowStepRenderer` | `Workflow::booted()` (`app/Models/Workflow.php`) — the only caller by design, per the "one remote control" principle (see `projectPattern.md`'s Workflow section) |
| `PopulateStepTaskAction` | `execute(Workflow, array $step, ?Project): Task` — creates the real `Task` a `populate_task` step activates: creator/assignee/deadline resolution chain, `detail()->create()` with `state` defaulted to `Completion` (so `UpdateTaskStatusAction`'s empty-`state` guard never blocks it reaching `done`) and `action_source`/`action_source_domain` stamped with the cycle name + step label | `HandleWorkflowTransition` only |
| `TaskMetrics` (2026-10-09) | Static, query-level single definition of the shared metrics: `active/overdue/dueSoon/breached(Builder, ...)` (active = not done/pending, not archived/deleted, not «توقف»; overdue = deadline before today's start; due-soon = next `DUE_SOON_DAYS`=3), `statusCounts`, `totals` (total/done/percent), `deadlineFilterScope(string $filter)` (2026-10-30: the overdue/today/week filter closure both `TaskBoard\Main` and `Project\Kanban` `->tap()` onto their scoped query — the two former private per-component copies, folded here) | TaskBoard, Project header/Report/Analytics/Calendar, Tasksheet, `TasksImminent` badge, admin widgets (`ModuleAnalyticsWidget`, `OperationalChart`); a component that counts these by hand is a bug |
| `CycleLinkResolver` (2026-10-09) | `resolve(Collection $tasks)`: ONE batched query on the projects' active cycles -> `[taskId => {workflow_id,name,step_label,is_current}]`; `prime()` hands each Task its link (`Task::setCycleLink`, then `cycleStep()`/`isCycleLocked()` are free); `syncAssignees()` is the write-through (D4) that rewrites the current step's `assignee_user_ids` when the task's assignee/collaborators change (`Task::updated` + `TaskDetail::saved`; `withoutSync()` suspends it for the cycle's own writes) | `TaskBoard\Main::loadTasks`, `Project\Kanban::kanbanBoard` card arrays, `TaskAccessPolicy` (cycle lock), Task/TaskDetail hooks |
| `ProjectCharter` (moved from `app/Support` 2026-11-10) | The project as the single governor of people/dates/labels — see §4e; every task create/update/duplicate/cycle-population/report reads cap, SLA, labels, roster, auto-archive days from `$project->charter()` instead of raw `settings` | `CreateTaskAction`, `UpdateTaskAction`, `DuplicateTaskAction`, `PopulateStepTaskAction` (SLA default / clamp), `ReportingService`, `ArchiveStaleDoneTasks`, pickers |
| `Renderers\WorkflowStepRenderer` | `ActivityLogRenderer` implementation for `TaskActivityType::WorkflowStep` (see §3) — icon `conversion_path`, label «چرخه کاری», body branches on `payload['event']` (`started`/`advanced`/`rejected`/`completed`/`cancelled`) | via `ActivityLogger::render()`, same dispatch as every other renderer |

**Flat-namespace Service (2026-09-21):** `App\Services\ExceptionPresenter` — static `present(Throwable $e): array{title, body, reference}` classifying exceptions into translated Persian messages (QueryException by MySQL driver code: duplicate/FK-violation/value-too-long/format/number-range/missing-required/busy/connection/config; plus ModelNotFound/Authorization/TokenMismatch/PostTooLarge/`League\Flysystem\FilesystemException`/generic) and appending the reference line to the body. **Logging is gated by the framework (2026-11-02):** `present()` writes its `Log::error` entry only when `app(ExceptionHandler::class)->shouldReport($e)` says so — the presenter had been bypassing Laravel's report filter, so benign client errors (CSRF/session-expired on stale Livewire updates, validation rejects like the ticket-responsible-on-closed guard) landed in the production log as full ERROR entries one type at a time. `shouldReport` consults the framework's built-in skip-list plus anything the app adds via `dontReport` in `bootstrap/app.php`, so new benign types go quiet automatically; every consumer keeps presenting the same friendly title/body — only the log gets quieter. Two matching presenter rules (2026-11-02): a `ValidationException` is classified with title `validation_title` («عملیات مجاز نیست») and its FIRST validation message as the body (so the admin sees why e.g. a closed ticket's responsible can't change, not a generic «خطای سیستمی»); and the «کد پیگیری» reference line is appended to the body ONLY for reported exceptions — a reference that was never logged would send support to a log line that does not exist. The `reference` key is still always returned. Two consumers in different panels — the admin Filament exception traits (`app/Traits/Handles{Action,Save}Exceptions.php`, reached via the `App\Filament\Pages\*` base pages) and the Livewire renderable in `bootstrap/app.php` — which is why it's flat `App\Services\` rather than a domain namespace. Ported from BMS-CM; translations live in `lang/fa/errors/strings.php`.

**Domain Service (2026-10-16):** `App\Services\Ticket\TicketInsightsService` — `forTicket()`, `forDepartment()`, `typicalCloseMap()`/`typicalCloseDays()`, `ticketTimeline()`; returns plain display arrays for the admin `ThsResource` infolist tabs AND the user-panel Ths create-form hint / modal strip (two panels, one implementation, so it is a Service). Metrics, fallback chains and cache keys: `app/Livewire/Dashboard/Ths/thsPattern.md` item 12.

**Domain Service (2026-11-05):** `App\Services\AiReport\*` — Livewire-free, called by `GenerateReportAction`/`UpdateReportAction` (user panel), `GenerateReportJob` (queue) and the admin preview, hence Services: `BlockCatalog` (flat strict JSON schema for the gateway + server-side `validate()`/`clean()` of the returned spec), `ReportAiService` (report prompt, schema and one budgeted repair turn on top of `Ai\AiClient`, logs nothing, `isConfigured()` is a static delegate), `FileExtractor` (`finfo`-driven kind map `MIMES`, pdf/image inline parts, docx/xlsx/csv/txt text under config caps, `<<<FILE>>>` fencing). Recipe and gotchas: `app/Livewire/Dashboard/AiReport/reportPattern.md`.

**Domain Service (2026-11-08):** `App\Services\Ai\AiClient` — the shared OpenAI-compatible `chat/completions` call (`Authorization: apikey` header, strict JSON schema), `isConfigured()`, `json(messages, schema, feature)` (hardened 2026-12-21: transparent one-shot retry on connection/5xx, `ai.<module>.extra` params for the speed model with a 400-fallback, structured `ai-client` failure logging — see `config/ai/aiPattern.md` §9), `lastTokens()` (tokens of the last call, set even when the call throws), static `parseJson()` and `setting(feature, key)` (feature key, else gateway key, else a `RuntimeException` naming both and advising `config:clear`); shared gateway in `config/ai.php`, each module's settings in `config/ai/<module>.php`. The request's `model` is `setting(feature, 'model')` (two masters in `config/ai.php`: `gateway.model` accuracy from env `AI_MODEL_ACCURACY` and `gateway.fast_model` speed from env `AI_MODEL_SPEED` (url and key: `AI_API_URL`/`AI_API_KEY`; the old `AI_REPORT_*` names still work as fallbacks); modules without a `model` key use the accuracy one, the five on-screen modules link to the speed one, see `config/ai/aiPattern.md` §9) and `temperature` is the optional `ai.<module>.temperature` (default 0.2). Callers: `ReportAiService` (AI Report, user panel + queue), `Ths\Actions\SuggestTicketTextAction` and `Jobs\GenerateCorrespondenceJob` (Smart letters; the prompt, schema and output validation live in that job and in `config/ai/correspondence.php`, there is deliberately no `Services/Correspondence` folder — see `app/Livewire/Dashboard/Correspondence/correspondencePattern.md` §11) — hence a Service. The ticket-text logic itself (prompt, clean, skeleton, quota/busy handling) stays in that Ths Action until a second caller (e.g. the reply box) exists; only then is it promoted to a Service. Convention for new AI features: `app/Services/AiReport/aiReportPattern.md`.

**`FilesystemException` case (2026-10-05):** catches `League\Flysystem\UnableToRetrieveMetadata` and its siblings (all implement `FilesystemException`) — thrown by Filament's `BaseFileUpload` mimetype-validation closure when a Livewire temporary upload's underlying file is gone by the time the form validates (interrupted/dropped transfer on a large video/image: Livewire writes the small `.json` metadata sidecar from the client-reported name/size/type BEFORE storing the real bytes — `FileUploadConfiguration::storeTemporaryFile()` — so a cut-off transfer leaves an orphaned `.json` with no file, and later mimetype validation throws instead of failing cleanly). Presents as "بارگذاری فایل ناقص ماند" (upload incomplete, re-select and re-upload) rather than the generic fallback. See `app/Filament/filamentPattern.md`'s base-page section for why this needed a second fix at the Page level too.

**Known gap:** `TaskBoard\Main::loadTasks()` (kanban-grouped, paginated-per-column, rank-ordered) is a genuinely different query shape from `ReportingService`'s flat report rows — do **not** force these two together, that difference is real. `TaskBoard\Main`'s `schemeOptions`/`assigneeOptions` `#[Computed]` methods still duplicate `ReportingService::filterOptions()`'s query shape with a different scope (personal tasks vs. `project_id`) — that duplication should collapse into one scoped call (§3). The action-source pair (`actionSourceDomainOptions`/`actionSourceOptions`) is now TaskBoard-only: the report tab dropped those filters and `filterOptions()` no longer returns them, so there is no shared counterpart to collapse into — leave them on `Main` (+ the underlying `boardActionSourceDomainOptions()`/`boardActionSourceOptions()` on this service) until/unless a second consumer reappears.

---

### 4b. `TenantService` is bound `scoped`

Holds the tenant module on/off lookup, the off-link CSS and the default-theme CSS (`off()`, `offName()`, `lookup()`, `offCss()`, `themeCss()`). It is a Service, not a helper, because it carries memoized state (the lookup, the CSS) that must be reset per request/queue job: it is registered with `$this->app->scoped(TenantService::class)`, never `singleton` (a long-lived worker or the future per-request tenant must not reuse a stale lookup). Callers use the one-line helpers in `app/Helpers/index.php` (`tenantOff`, `tenantOffName`, `tenantOffKeys` (off module ids + raw `app.off` words like `radio`, handed to `menu.js` by `navbars/top.blade.php`), `tenantOffCss`, `tenantThemeCss`), which only resolve the service and forward — no logic lives in the helpers. Details and the `with` dependency policy: `config/tenants/tenantPattern.md`. Master test: `tests/Feature/Services/TenantServiceTest.php`.

### 4c. Notify services

A domain namespace with an interface-based channel family (§3): `Contracts\NotifyChannel` implemented by `Channels\MailChannel` and `Channels\SmsChannel` (the former flat SMS service now lives in `SmsChannel`; the user-panel `SendSmsAction` calls `SmsChannel::text()`). `NotifyService::handle()` is the hot path called from the `HasNotifyEvents` model trait (watch filter, then the in-memory `NotifyConditions` record filter); `SendNotifyRuleJob` (queued) does the sending. Admin-only surface (`NotifyRuleResource`). Full map, hot-path/cache contract, recursion rules and deploy notes: `app/Services/Notify/notifyPattern.md`. Master tests: `tests/Feature/Services/NotifyServiceTest.php`, `tests/Feature/Services/SmsChannelTest.php`, `tests/Feature/Jobs/SendNotifyRuleJobTest.php`.

### 4d. `CorrespondencePdf`

The one PDF producer for an approved letter: `path($letter)` returns the relative `local`-disk path `correspondence/{id}/letter-{hash}.pdf` (hash = sha256 of `content_hash` + the letterhead snapshot signature + a renderer version), reusing the cached file when `pdf_hash` matches, otherwise rendering `livewire.dashboard.correspondence.paper` (`mode=pdf`) through mPDF under the cache lock `correspondence-pdf:{id}`; `absolute($relative)` resolves it to a real path inside the storage root or null; `renderColumns()` is the column list every PDF/link read must select. Throws `RuntimeException` with a closed code (`not_approved`, `pdf_unavailable`, `font_missing`, `too_large`, `pdf_failed`). Callers: `SendCorrespondenceJob`, `CorrespondencePdfController`, `CorrespondenceLinkController`. Needs `mpdf/mpdf` and a writable `storage/app/mpdf-tmp`; details in `correspondencePattern.md` §12.

### 4e. `ProjectCharter`

The project governs people, dates and labels for its tasks. Zero migrations: everything reads `projects.settings` JSON through the instance.

- Roster: `rosterQuery()` = `User::visibleOnBoard()` where owner OR `member_ids` OR profile department in `departments`; `rosterIds()` (memoized, one query), `rosterOptions()` ([id => name] for pickers), `isMember()`. Used for assignment validation, task/cycle pickers, @mention list, header member count, project chat audience (`SyncProjectChannelMembershipJob`), owner succession (`Project::ensureActiveOwner`).
- Dates: `cap()` (settings.deadline end of day), `slaHours()`, `defaultDeadline($from)` (SLA default clamped to the cap; only when the user gave no deadline), `clamp()` (cycle population only), `assertDeadline($deadline, $current, $key)` — the cap is checked ONLY when the deadline actually changed or the project changed, so legacy over-cap tasks stay editable.
- Labels: `labels()` is the project vocabulary (`settings.labels`); `assertLabels($new, $old, $key)` is STRICT when the vocabulary is non-empty and validates only labels ADDED since the task's current ones (legacy labels survive); empty vocabulary = free text. `normalizeLabels()` (static) folds Arabic ي/ك to Persian and dedupes.
- Other knobs: `requiresApproval()`, `customSchema()`, `autoArchiveDays()` (default 45; `ArchiveStaleDoneTasks` reads it), `escalationDays()` (default 3, 0 = off; overdue escalation to the accountable), `dueSoonHours()` (default 24), `defaultDepartment()` (the single department when the project has exactly one; applied on create only).
- `Project::KNOWN_SETTING_KEYS` = requires_approval, sla, deadline, custom_schema, labels, auto_archive_days; `Project::SETTING_LABELS` names the extra keys (`escalation_days`, `due_soon_hours`) for the settings chips; `Project::pruneSettings` drops empty values on save.
- Null project (personal task) means the caller skips the charter entirely.

### 4f. Other homes moved out of Support

`App\Services\Correspondence\CorrespondenceFonts` (letterhead font registry, sibling of `CorrespondencePdf`; see `correspondencePattern.md`) and `App\Services\Search\FaultTolerantGlobalSearchProvider` (admin global search; `filamentPattern.md` rule 65).

`App\Services\SsoTokenService` (final, all static, neutral: no project words, needs `ext-sodium`): `sign(array $claims, string $secretKey)` and `verify(string $token, array $publicKeys, string $issuer, string $audience, int $skew = 30): ?array`. Token = `b64url({"alg":"EdDSA","typ":"JWT"}).b64url(claims).b64url(Ed25519 signature)`; `verify` checks alg, signature against any listed key, `iss`, `aud`, `iat`/`exp` with skew and `exp - iat <= 60`, and returns null on any failure. Fateh signs with it (Launchpad SSO handoff); sibling Laravel apps copy the file verbatim into their own `app/Services`. Keys are base64 strings. Five copies must stay behaviourally identical, so change all together: this class, BMS-CM and BMS-CX `app/Services/SsoTokenService.php` (PHP, byte-identical verbatim copies; `sign()` stays on purpose so the copies are byte-identical and the tests can mint tokens), porterra-lite `src/lib/ssoToken.js` and AI `utils/ssoToken.js` (JS, identical); the safe-`next` rule is identical in every receiver: relative path, one leading `/`, no `//`, `..`, backslash, `scheme:` prefix, `://` or control characters.

### 4g. Folder convention

- **One class, no parts** → the file sits loose in its parent folder (`app/Services/HolidayService.php`); never a folder for a single file.
- **A master class with related parts** → the master stays OUTSIDE as `Foo.php` and its parts live in a sibling folder with the same name, `Foo/` (`Foo/Bar.php`, namespace `App\Services\Foo`). The parts never repeat the master's name (`Foo/Bar.php`, not `Foo/FooBar.php`), and the master is the only entry point other code imports.
- **Precedent already in the repo:** every Filament resource (`AdResource.php` + `AdResource/{Pages,Schemas,RelationManagers,…}`, 30 of them). Livewire modules are the folder-first variant of the same idea (`Dashboard/Ths/Main.php` + `Actions/`, `Forms/`, `Presentation/`).
- **Services keep today's folder-per-service layout** (`Menu/`, `Search/`, `ProjectTask/`) where it already exists: a folder with several equal peers and no natural master is fine. The convention applies when ONE class is the master and the rest are its helpers.
- **`Template` (2026-11-12) is this convention applied to text banks.** The abstract master `App\Services\TemplateService` (its folder drops the `Service` suffix, like `Menu/` beside `MenuService`-style names) gives every bank the same three static methods — `all()`, `for($key)` (`[]` when the key is unknown), `pick($key, $vars = [])` (one random line, `{name}`-style placeholders filled from `$vars`, `''` when the key is unknown) — and a bank only declares `protected static function lines(): array` keyed by name. Banks live in `Template/Words/` (`Quotes` key `general`, `Sms` keys `birthday`/`anniversary`, `Greetings` keys `morning_saturday`… and `morning`/`afternoon`/`evening`/`night`); `GreetingService` keeps only the day/time-of-day logic. New canned text (SMS, quotes, greetings, …) is a new bank extending `TemplateService`, never a new `*Service` or `*Templates` class full of constants. Callers import the bank directly; tests: `TemplateServiceTest` (the shared contract), `QuotesTest`, `GreetingServiceTest`, `CalendarTest` (SMS).
- **`Mcp` (2026-11-29) is the master-plus-extension-seam case.** `McpService` (master, the only module list) + `Mcp/` (`AppServer`, `Contracts/`) and one `Mcp/Modules/<Id>/` folder per module; a new module is that folder plus one line in `McpService::MODULES`. `routes/ai.php` imports `Mcp\AppServer` directly (required by `Mcp::web`), the one exception to "the master is the only import". See `app/Services/Mcp/mcpPattern.md`.
- **Not yet applied:** the single-file folders `Ai`, `User`, `Ticket`, `Dms` and the loose services at the root predate this rule; flatten or regroup them in the services housekeeping job (`Messaging` is the shared home of Contact and Channel: `PollDigestService`, `MessageEnhancer` (the engine shared by smart edit; the modules' actions are the thin per-module callers), `AttachmentScreening` (the one list of chat attachment types, size and refusal texts, read by both composer Forms and by the browser pre-check in the three chat views), `ClientIdConflictException` (the duplicate-ticket error shared by both send actions and `ChatController`, moved here from Contact on 2026-12-17), `TypingStore` (the one place that builds the typing cache keys `typing:dm:{from}:{to}` / `typing:ch:{room}` and clears them after a fast send; values and TTLs stay per module: Contact a flag, Channel a map) and `Concerns/ResolvesClientId` (the shared duplicate-ticket lookup used by both send actions; each action keeps its own membership and permission rules)), with imports, master tests and docs updated in the same job.

### 5. Do and don't

**DO**
- Start every new write operation as an Action in its own module's `Actions/` folder.
- Promote to a Service only on a proven second caller, a non-Livewire caller, or genuine polymorphism.
- Keep Services free of Livewire concerns — no `dispatch()`, no `#[Computed]`, no Form objects. If a "Service" needs those, it's actually Livewire-bound behavior — see `app/Traits/traitPattern.md`.
- Name the Service namespace after the **domain**, not the module that happened to write it first, once a second module depends on it.
- Reach for an interface only when there's real per-case behavior branching (§3), keyed off an enum or explicit type — not preemptively.

**DON'T**
- Don't create a Service for a single-caller operation "for cleanliness" — that's premature abstraction (see the laravel-performance skill, North Star).
- Don't let a Service call back into an Action or a Livewire component — the dependency direction is one-way (Livewire → Action → Service → Model). **One sanctioned exception (2026-11-29): the MCP tools under `app/Services/Mcp/Modules/<Id>/` call the module's plain Action methods (`create()`, `edit()`, `execute()` of the read Actions)** so the module's rules live once; those methods stay free of Form objects and `auth()` (`app/Services/Mcp/mcpPattern.md`).
- Don't assume a namespace like `App\Services\ProjectTask\` is module-private without checking consumers first — §4 is the proof this assumption already failed once.
- Don't duplicate a Service's query shape in a Livewire component's own computed properties just because the scope differs slightly — parameterize the Service instead (§3's `BoardScope` gap).

---

### See also
- `app/Traits/traitPattern.md` — when shared logic must be a trait instead of a Service.
- `app/Livewire/livewirePattern.md` — `@island`/`#[Computed]` rules for the Livewire layer these Services are called from.
- `app/Livewire/Dashboard/Channel/channelPattern.md`, `.../Contact/contactPattern.md`, `.../Project/projectPattern.md` — module docs that consume this layer.
- `App\Services\ProjectTask\TasksheetService` — event-sourced (not current-status) two-method locked contract (`report()`/`activityFeed()`) shared by the Livewire page and its export action; see `app/Livewire/Dashboard/Tasksheet/tasksheetPattern.md`.
- `app/Services/Notify/notifyPattern.md` — the Notify service family (rules, channels, `HasNotifyEvents`).
- `App\Services\ProjectTask\TasksheetShareService` — manager-resolution + signed-link share notification, two callers (`Tasksheet\Main` and admin `UserResource`); see `app/Livewire/Dashboard/Tasksheet/tasksheetPattern.md`'s "My manager" section.

### Notes

`CorrespondencePdf`, `CorrespondenceFonts`, `ProjectCharter` and `FaultTolerantGlobalSearchProvider` used to live in `app/Support`. They moved on 2026-11-10. Do not look for them there.
