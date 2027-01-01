# Suggestions Module Pattern Guide

## Rules

- `SuggestionAccessPolicy` is the only place eligibility and review rows are computed. Neither panel reimplements it.
- Any write based on a suggestion's reviews reloads them under `lockForUpdate()` inside its transaction.
- Open the heading below for the stage or pipeline you are editing.
- Every read path (list, detail, focus, search) goes through `canView` / `scopeVisibleTo`; change both together.
- Write actions re-check `canView` and the role inside the locked transaction.
- `departments[0]` is the home department, frozen at creation; never re-derive it from the live profile.
- `MA` is never a stakeholder (index 1+) or referral department; admin edit strips it from index 1+ only.
- `MA`/`MG` users cannot submit in either panel (department-less users neither, in the user panel); the admin path is only `CreateSuggestion::createSuggestionRecord()`.
- Query a JSON array element as `departments->[0]`; `departments->0` silently matches nothing.
- `syncStage()` does not read `Auth::user()`: the scheduler calls it.
- `scopeAttentionRequired` mirrors the access policy; change them together.
- Never change the stored `Review::AUTO_RESOLVE_COMMENT` text; translate it at display only.
- The scheduler only fills `neutral` and never overwrites a given verdict; the deadline display keeps the same 48h `updated_at` window.
- The senior decision maker is `isSeniorDecisionMaker()`, never `isCeo()`.
- `SN-` ids stay Gregorian.

## Story

2027-01-02 (moved from Rules): Self-fill and normal are two pipelines. They share one stage machine.

Employee suggestion-box workflow: submit → team remark → department remarks → CEO/chairman decision → (accepted → optional referral implementation → closed). Two submission pipelines (**self-fill** vs **normal**) that converge on the same stage machine and the same access-control rules. Livewire v4.1 user panel + Filament v5 admin resource, Laravel 12, PHP 8.2. MySQL 5.7/8-compatible baseline.

This doc is the **single source of truth** for the module's access rules, stage machine, and both pipelines. General Livewire conventions live in `app/Livewire/livewirePattern.md`; this doc covers Suggestion-specific architecture.

---

## 1. The one invariant that drives everything

> **`App\Support\SuggestionAccessPolicy` is the only place eligibility (`canDecide`/`canGiveFeedback`/`canMarkComplete`) and review-row construction (`buildReviewRows`) are computed — user panel and admin panel both call it, neither reimplements it.**

Modeled on the existing `TicketAccessPolicy` precedent (Ths module). Before this rework, the admin `CreateSuggestion` page had its own duplicate (and separately buggy) copy of `buildReviewRows()`, and `Detail.php` had ~40 lines of duplicated eligibility logic — any fix applied to one panel silently didn't apply to the other. That duplication is gone; both panels now import the same class.

---

## 2. Two submission pipelines

Both pipelines create exactly one `Suggestion` row and go through `mergeDepartments()` (prepends the submitter's own department as `departments[0]` — a **stable, frozen-at-creation fact**, never re-derived from a live profile lookup) and `SuggestionAccessPolicy::buildReviewRows()`.

### 2.1 Self-fill (`self_fill = true`)

The submitter fills in feedback for every stakeholder department up front (`form.feedback[dept]`, `form.descriptionDepts[dept]`), typically because they already know each department's stance. The home verdict (`form.feedbackTeam`/`descriptionTeam`) is honoured only when self-fill is on; otherwise it is ignored. `MA` is never a valid referral target (`SubmitDecisionAction` rejects it; both panels drop it from the options). Accepting with a referral department that has no active ranked head throws a validation error on `decisionForm.referralDepts`; auto-created referral rows are `unknown`, not `neutral`. `buildReviewRows()` creates **one `Review` row per department in `departments[]`** (home dept + every other listed dept), each pre-populated from the form. Stage machine still runs normally afterward — a dept whose submitted feedback is a valid verdict (`agree`/`disagree`/`neutral`) counts as answered immediately, so a fully-self-filled suggestion can jump straight past `team_remarks`/`dept_remarks` to `awaiting_decision` in the same request.

### 2.2 Normal / non-self-fill (`self_fill = false`)

The submitter only writes the suggestion itself; departments are expected to review afterward. `buildReviewRows()` creates **exactly one `Review` row — the home department's**, with a placeholder verdict:
- If the submitter is a dept head (`isDeptHead()`), the home row is pre-agreed (`feedback = 'agree'`, auto-comment) — a manager submitting on behalf of their own team doesn't need to re-approve it.
- Otherwise (regular employee), the home row is `feedback = 'unknown'`, `comments = null` — a **blank placeholder**, not zero rows. This is the fix for the original production bug: a regular employee's suggestion used to create **no review row at all** for their home department, so `syncStage()` could never see a dept head's response and the suggestion sat permanently in `team_remarks` with nobody able to act on it (the dept head had no row to update, `canGiveFeedback()` requires a `!stageOk` match, and `myReview()` returned null). Now the placeholder row exists, the dept head sees it via `canGiveFeedback()` (stage `team_remarks`, `deptId === departments[0]`, feedback not yet a valid verdict) and can act.

No rows are created for other stakeholder departments up front in this pipeline — they get their placeholder-free entry the normal way, via `SubmitFeedbackAction::execute()` (`Review::updateOrCreate`) once the suggestion actually reaches `dept_remarks` for them.

### 2.3 `MA`/`MG`-department users cannot submit suggestions at all

`MA` is blocked because `syncStage()` (§3) reads *any* review row with `department_id === 'MA'` as the senior-decision-maker's verdict — an MA-department manager submitting their own suggestion had their pre-agreed home-department review misread as the final decision — auto-`accepted` in the same request, zero real review. `MG` carries no such data-collision risk (`syncStage()` never special-cases `MG`), but as of the MA→MG `isSeniorDecisionMaker()` fallback tier (§4), an MG user could otherwise submit a suggestion and later decide it themselves under the no-chairman/ceo-and-no-active-MA fallback — a conflict-of-interest surface deliberately closed the same way. Rather than reworking `syncStage()`'s MA-detection, creation itself is blocked for both MA- and MG-department users, in both panels:
- User panel: `CreateSuggestionAction::execute()` throws `ValidationException` if `Auth::user()?->profile?->department_id` is `MA` or `MG`; the create-suggestion buttons (`list.blade.php`, `empty.blade.php`) are hidden through `Main::canSubmit` (`SuggestionAccessPolicy::canSubmit`) for MA/MG users.
- Admin panel: the `user_id` field's `SuggestionSubmitterNotFromMaOrMg` rule (`SuggestionFormPresenter`) blocks form submission for an MA/MG-department submitter before `CreateSuggestion::createSuggestionRecord()` — the single shared creation path (§7) — ever runs. `SuggestionsRelationManager`'s `CreateAction` is `->visible()`-gated when the owner record's department is `MA` or `MG`, AND its `->using()` closure re-checks with `abort_if(..., 403)` before calling `createSuggestionRecord()` — defense-in-depth against a replayed/crafted action call bypassing a stale `visible` state (same `visible()` + server-recheck shape used elsewhere in the admin panel, e.g. `ReleaseRequestTablePresenter`, `RequestActions`).

A submitter with no profile department is blocked the same way (`errors.no_department`; create buttons hidden when `authDeptCode` is empty).

Note: `departments[]` (the stakeholder-department multi-select) still filters out only `MA`, not `MG` (`CreateSuggestionAction::mergeDepartments()`, `CreateSuggestion::createSuggestionRecord()`, `EditSuggestion`) — that filter exists solely because `MA` is the reserved decision-row sentinel; tagging `MG` as a stakeholder department carries no such collision, so it stays selectable.

This means `departments[0] === 'MA'` can no longer occur on any *newly created* suggestion — the case described below (§2.3.1) is now legacy-data-only, preserved for suggestions created before this guard shipped.

#### 2.3.1 `MA` is never a stakeholder department (legacy home-dept case)

`MA` (the CEO/chairman department) must never appear as a *stakeholder* entry in `departments[1..]` — if it did, `syncStage()` would require a valid `agree/disagree/neutral` review for `'MA'` before leaving `dept_remarks`, but `canGiveFeedback()` explicitly excludes top executives, and the only path to an `'MA'` review is `SubmitDecisionAction`, which only fires once the suggestion is already `awaiting_decision`. That's a deadlock — the suggestion gets permanently stuck in `dept_remarks`. `MA` legitimately CAN be `departments[0]` (the home dept, when an MA-department employee submits their own suggestion) — that's a different, unrelated case and must not be touched by this guard.

Both panels filter `'MA'` out of stakeholder positions (never index `0`) before persisting:
- User panel: `CreateSuggestionAction::mergeDepartments()` filters `$form->departments` before prepending the home dept.
- Admin panel: `CreateSuggestion::createSuggestionRecord()` (the static, reusable creation method — see §7) applies the same filter, and is the single code path used by **both** the standalone `Pages/CreateSuggestion` page and `UserResource\RelationManagers\SuggestionsRelationManager`'s create action.
- Admin edit: `EditSuggestion::mutateFormDataBeforeSave()` strips `'MA'` from `departments[1..]` only, always preserving whatever sits at index `0` — this is deliberately index-aware, not a blanket `!== 'MA'` filter, because a blanket filter would corrupt a legitimate MA-home-dept record. The Filament `Select` options for `departments` intentionally still include `MA` (excluding it from `options()` breaks Filament's own state-vs-options revalidation on unrelated edits to any pre-existing MA-home-dept suggestion — confirmed via `claude-reviewer`).

---

## 3. Stage machine (`HasStageHelpers::syncStage()`)

Read-only over `reviews` (must be loaded — `syncStage()` self-loads if missing), driven entirely by DB state, **no `Auth::user()` dependency** — this is what lets the 48-hour scheduled command (§6) call it with no authenticated user in context.

```
no home-dept review with a valid verdict (agree/disagree/neutral)  → team_remarks
home-dept valid, but NOT all departments[] have a valid verdict    → dept_remarks
all departments[] valid, no MA (CEO/chairman) review yet            → awaiting_decision
MA review feedback = agree    → accepted, or closed if every referral dept has complete=true
MA review feedback = disagree → rejected
MA review feedback = incomplete → under_review
MA review feedback = anything else → awaiting_decision
```

**`under_review` escape (2026-10-01).** The stage is no longer a dead end: the home department's head re-enters feedback from the Detail panel (`canGiveFeedback` has an `under_review` arm, §4); `SubmitFeedbackAction` resets the MA review's `incomplete` verdict to `unknown` before `syncStage()`, which falls to the default `awaiting_decision` arm — the CEO/chairman decides again. The loop is human-driven only: each cycle needs the MA to ask «تکمیل مجدد» again and the home head to answer. The 48h auto-resolve (§6) never touches `incomplete` MA verdicts.

`updateStageIfChanged()` only writes (`saveQuietly`, no observers) when the stage actually differs — this is also what makes `suggestions.updated_at` a free, already-existing "entered this stage at" timestamp; no new column needed for the 48-hour staleness check.

`departments[0]` is always the home/submitter department (guaranteed by `mergeDepartments()`'s `prepend()`), so both `syncStage()` and `SuggestionAccessPolicy` read it as a plain array index, never a live profile lookup.

---

## 4. `SuggestionAccessPolicy` (`app/Support/SuggestionAccessPolicy.php`)

| Method | Rule |
|---|---|
| `canView(?Suggestion, ?User)` | (2026-12-17) submitter, OR own `department_id` in `departments[]`, OR in the MA review's `referral[]`, OR `isSeniorDecisionMaker()` (checked last, it can query). Mirrored in SQL by `Suggestion::scopeVisibleTo($user)`; keep the two in step |
| `canSubmit(?User)` | has a `department_id` that is not `MA`/`MG` — the one source for the create button, `openCreate` and `CreateSuggestionAction` |
| `canDecide(?Suggestion)` | `Auth::user()->isSeniorDecisionMaker()` AND stage is `awaiting_decision` |
| `canGiveFeedback(?Suggestion)` | user is a dept head, **not** a top executive, has a `department_id`; stage `team_remarks` → must be the **home** dept (`departments[0]`); stage `dept_remarks` → dept must be **any** listed dept; AND that dept's review doesn't already carry a valid verdict; stage `under_review` → home dept (`departments[0]`) again — the §3 escape — and the valid-verdict veto is **skipped** for that stage so the head can resubmit |
| `canMarkComplete(?Suggestion)` | user is a dept head, **not** a top executive, has a `department_id`; the MA (CEO) review's `referral[]` must include that dept; that dept's own review must exist and not already be `complete` |
| `ceoReview(?Suggestion)` | `reviews->firstWhere('department_id', 'MA')` |
| `departmentReview(?Suggestion, deptId)` | `reviews->firstWhere('department_id', $deptId)` |
| `buildReviewRows(...)` | pure row-builder, no DB write — see §2 |

**Visibility (2026-12-17).** Nobody sees a suggestion outside `canView`. Every entry point goes through it: the list, `focusRecord` and the global search (`SuggestionResource::scope()`) use `scopeVisibleTo`; `Detail::suggestion()` returns null (the «gone» view) when `canView` fails; the three write Actions (`SubmitDecisionAction`, `SubmitFeedbackAction`, `MarkImplementationCompleteAction`) re-load the row with `lockForUpdate` inside the transaction and re-check `canView` + the role check there, so a concurrent change cannot slip through. The leaderboard stays global (names and counts only). A suggestion with empty `departments[]` is visible to its submitter and the senior decision makers only. `isSeniorDecisionMaker()` memoises its two global existence checks per user instance with `once()`.

**Validation (2026-12-17).** Every form field has a rule, a Persian message and an attribute name. Comments are capped at 2000 characters, the description at 10000; `decisionComment` is required for rejected / under_review, `referralActions` when accepting with referral units, the feedback comment when the verdict is «مخالف». Pickers use `Rule::in` over cached department codes with `distinct`, so a tampered payload fails validation instead of 500. `Main::$perPage` is `#[Locked]` and capped at 100.

### Position-based authority (`HasProfileHierarchy`)

- `isTopExecutive()` — `position` is literally `chairman` or `ceo`. Used to **exclude** top executives from `canGiveFeedback` (they decide, they don't give department feedback) and from the `team_remarks`/`dept_remarks` branch of the badge scope (§5).
- `isSeniorDecisionMaker()` — 3-tier fallback, evaluated as a live `exists()` check (not cached) since it's only hit when a decision-eligible view renders:
  1. `isTopExecutive()` — position is `chairman`/`ceo`. If any active user anywhere holds either position, only they qualify.
  2. Else, if any active user is in the `MA` department, MA-department membership qualifies.
  3. Else (no chairman/ceo AND no active MA user), MG-department membership qualifies instead.
  Tiers 2/3 exist **only** for installations that haven't assigned a chairman/ceo yet; the moment any active user holds one of those positions, both department-based paths stop applying to everyone else.
- `isCeo()` (legacy, `department === 'MA'`) is **unchanged** and still used elsewhere in the app outside the Suggestion module — do not conflate it with `isSeniorDecisionMaker()`.

---

## 5. Badge/nudge parity (`HasSuggestionAlert::scopeAttentionRequired`)

Same conditions `SuggestionAccessPolicy` encodes, expressed as a query scope (no pipeline branching — self-fill and normal suggestions both reach `team_remarks`/`dept_remarks` the same way once their placeholder/pre-filled rows are in):
- `awaiting_decision` for senior decision-makers (no profile department needed).
- `team_remarks` for the home department's head — matched via the JSON-array-index path `departments->[0]` (see gotcha below).
- `under_review` for the home department's head — the escape's rescue actor (§3), same `departments->[0]` path. Added 2026-10-01.
- `dept_remarks` for any listed department's head, only where that dept hasn't answered yet.
- referral `complete=false` rows for dept heads whose department was referred by the CEO.

2026-12-27: `SubmitDecisionAction` refuses a referral to a department headed by a top executive; `canMarkComplete` never lets that head finish it.

The user-panel list also rides this scope as a filter: `Main::$attentionOnly` + `setAttentionOnly(bool)` (resets pagination) applies `->when(..., fn($q) => $q->attentionRequired())` inside the existing `suggestions()` computed — the «در انتظار اقدام من» toggle is therefore guaranteed to match the red-edge badge cards (since 2026-11-07: error-coloured RIGHT edge + the `<x-ui.notification-badge/>` dot pinned inside the card's top-left corner via an `absolute top-1 left-2` wrapper, because the component positions itself `absolute -top-1 -right-1` relative to its nearest positioned ancestor) (the cards' red edge comes from `Main::attentionIds`, one `attentionRequired` query per page, not a per-card check). Added 2026-08-31.

**Gotcha — MySQL JSON array-index path syntax.** Laravel's `column->N` query-builder path syntax (e.g. `->where('departments->0', $deptId)`) compiles the segment as a **JSON object key** (`json_extract(col, '$."0"')`), not an array index. Against a JSON array like `["WP","AS"]` that never matches — silently returns zero rows, no error. To address array element 0 you must write `->where('departments->[0]', $deptId)` (bracket syntax — Laravel's `wrapJsonPathSegment()` only emits `$[0]` when the segment itself is wrapped in `[...]`). Verified via `EXPLAIN`/tinker during this rework. `departments` is a `longText` column (not native `JSON` type) — MySQL's `JSON_EXTRACT`/`JSON_UNQUOTE` still work on any column holding valid JSON text regardless of declared SQL type, so this is unrelated to the bug; the bug is purely the missing brackets.

---

## 6. Scheduled auto-resolve (`suggestions:auto-resolve-stale`)

`app/Console/Commands/AutoResolveStaleSuggestions.php`, `routes/console.php` → `Schedule::command(...)->hourly()->withoutOverlapping()`. Auto-discovered (no `Console/Kernel.php` in this project — Laravel 12 streamlined skeleton).

Two independent chunked (`eachById()`, since the sweep changes the stage column it filters on) sweeps, one transaction per suggestion (no menu flush since 2026-12-24; the 10-minute state TTL covers it), over suggestions whose `updated_at` (= time they entered their current stage, §3) is 48+ hours old. Both sweeps share one rule (private `autoFillNeutral()`): for each targeted department, if its review is still `unknown`/missing, fill `neutral`; any already-given verdict (`agree`/`disagree`/`neutral`/`incomplete`) is preserved untouched. `incomplete` is a final-stage "action needed" signal and is never auto-overwritten (silence = no opinion = `neutral`, not an endorsement = `agree`).
- `team_remarks` stale → `autoFillNeutral` for the home department (`departments[0]`) only, then `syncStage()`.
- `dept_remarks` stale → `autoFillNeutral` for **every** department in `departments[]`, then `syncStage()`.

2026-12-27: each transaction reloads the suggestion and its reviews under `lockForUpdate()`, still in the same stage, before filling. Filling from the chunk's earlier copy could overwrite a verdict submitted while the sweep ran.

**No new index added for `updated_at`.** Verified via `EXPLAIN`: MySQL uses the existing `suggestions_stage_index` (type `ref`) to narrow to the handful of suggestions currently in that stage, then filters `updated_at` in-memory ("Using where") over that already-small set — adding a composite index would be marginal and the command only runs hourly, so it was left alone per the "creatively minimal" principle.

`SuggestionPresenter::deadlineConfig()` (the "مهلت بررسی" info-row shown in both panels) mirrors this same 48h/`updated_at` window — it used to be a fixed `created_at + 5 days` figure, decoupled from the actual auto-resolve mechanism and actively misleading once this command shipped (a suggestion can be auto-resolved in as little as 48h). Keep the two in sync if either window ever changes. The amber "passed" state is suppressed on `accepted`/`rejected`/`closed`.

**System-generated watermark.** Every row `autoFillNeutral` writes carries the exact fingerprint comment `Review::AUTO_RESOLVE_COMMENT` (single-source constant on `App\Models\Review`, referenced by both the command — writer — and `SuggestionPresenter::buildReviewItem` — reader). The presenter exposes this as `is_system_generated` on each review item, and the user-panel detail card (`detail.blade.php`) renders a low-opacity diagonal "خودکار" watermark + a "تولید خودکار" chip on those rows so a scheduler-filled neutral is visually distinct from a department head's manual neutral. The fingerprint-comment signal is deliberately **not** the naïve `user_id === suggestion.user_id && dept !== home` heuristic — that would false-positive on the **self-fill** pipeline (§2.1), where `buildReviewRows` legitimately attributes non-home rows to the submitter (`SuggestionAccessPolicy::buildReviewRows` line 76 sets `user_id = submitterUserId` in `$base`, merged into every self-fill row). The fingerprint comment is the only thing self-fill can never produce (its non-home comments come from `$deptComments[$dept] ?? ''`), so it's the robust differentiator. Regression-guarded by `SuggestionTest::test_review_items_flag_only_auto_resolved_rows_as_system_generated` and `…_self_filled_non_home_review_is_not_flagged_as_system_generated`. Admin panel (`ViewSuggestion`) uses a separate infolist and is not yet watermarked — mirror there if parity is wanted.

---

## 7. File map

```
app/Support/SuggestionAccessPolicy.php                  single source of truth (eligibility + buildReviewRows)

app/Models/Suggestion.php                                model — STAGES/PURPOSES/RULES/PRIORITIES consts, casts, scopeForDepartment
app/Models/Review.php                                     model — FEEDBACKS consts, isComplete(), referralDepartments()
app/Models/Concerns/HasStageHelpers.php                     syncStage() — the stage machine (§3)
app/Models/Concerns/HasSuggestionAlert.php                  scopeAttentionRequired() — badge/nudge parity (§5)
app/Models/Concerns/HasProfileHierarchy.php                 isTopExecutive/isSeniorDecisionMaker/isDeptHead/isCeo (§4)

app/Console/Commands/AutoResolveStaleSuggestions.php     48h scheduled auto-resolve (§6)

app/Livewire/Dashboard/Suggestion/
├── Main.php                                              list/create panel (user panel)
├── Detail.php                                             single-suggestion view; canDecide/canGiveFeedback/canMarkComplete delegate to the policy
├── Forms/{SuggestionForm,FeedbackForm,DecisionForm}.php   create / feedback / decision forms
├── Actions/
│   ├── CreateSuggestionAction.php                        submit — mergeDepartments + policy buildReviewRows (user panel pipeline)
│   ├── SubmitFeedbackAction.php                          dept feedback — abort_unless(canGiveFeedback), updateOrCreate, syncStage
│   ├── SubmitDecisionAction.php                          CEO/chairman decision — abort_unless(canDecide), MA review + referral rows, syncStage
│   └── MarkImplementationCompleteAction.php               referral dept marks done — abort_unless(canMarkComplete), syncStage
└── Presentation/SuggestionPresenter.php                   view-shaping

app/Filament/Resources/SuggestionResource/
├── Pages/CreateSuggestion.php                            admin create — SAME SuggestionAccessPolicy::buildReviewRows (admin panel pipeline)
├── Pages/ViewSuggestion.php                               admin decision/feedback/mark-complete header actions — SAME policy visible() checks as Detail.php
├── Pages/{EditSuggestion,ListSuggestions}.php
├── RelationManagers/ReviewsRelationManager.php
└── Schemas/{SuggestionFormPresenter,SuggestionInfolistPresenter,SuggestionTablePresenter}.php

database/migrations/migrated/2026_09_19_000038_create_reviews_table.php
database/migrations/migrated/2026_09_19_000039_create_suggestions_table.php

tests/Feature/Livewire/Dashboard/SuggestionTest.php
```

**Leaderboard cache (2026-11-02):** `Main::topContributors` is global data (not per-user), so it is wrapped in the versioned `ModelCacheVersion::remember(Suggestion::class, 'top-contributors', …)` (default TTL `app.cache_ttl`, 300s) — `ModelCacheServiceProvider` bumps the `Suggestion` version on every save/delete, so the top-3 is never stale after a stage change; the eager load is narrowed to `user:id,name` so no credential columns are serialized into the cache. It stays rendered inline (not a lazy island) so the floating handle never pops in late.

**Reminders (2026-09-15, net-new):** `Suggestion` gained `HasReminders`; each list card (`suggestion/list.blade.php`) embeds a hover-reveal `<x-dashboard.reminder-trigger :for="$item" variant="inline">` in its footer row, alongside the reaction counts and created-date (last child, leftmost under RTL). Full architecture, the active/inactive visual contract, and the reason the card's clickable body had to become a `role="button"` `<div>` (with manual Enter/Space keydown handlers) instead of a real `<button>` it used to be (a `<button>` cannot validly contain another `<button>`) all live in `app/Livewire/Dashboard/Reminder/reminderPattern.md` §3c — not duplicated here.

---

## 8. Data model

### `suggestions`
```
id, title, description, departments (longText, JSON array of dept codes, departments[0] = home dept),
purpose (longText JSON), rule (longText JSON), attachment, stage (enum, default 'pending'),
self_fill (bool, default 0), priority (enum low/medium/high, default 'medium'), comments,
abort (bool, default 0), user_id, timestamps
indexes: abort, user_id, stage, priority, self_fill  -- no dedicated updated_at index (§6)
```

`priority` is user-settable since 2026-08-31: the user-panel create form (`SuggestionForm::$priority`, `required|in:low,medium,high`, default `medium`) renders the shared `x-ui.forms.radio` segment (since 2026-12-09 — the old icon-over-label colour tiles were dropped; `SuggestionPresenter::PRIORITY_META` keeps the icon trio `low_priority`/`drag_handle`/`priority_high` for the list chip), and `CreateSuggestionAction` persists it. `Main::suggestions()` orders `FIELD(priority, 'high', 'medium', 'low')` → `created_at desc` (priority dominates recency — high-priority items surface on top regardless of age; injection-safe because the FIELD literals are fixed enum values, same `FIELD()` pattern as ReportingService). The list-card chip, the detail card's «اولویت پیگیری» section (below «قواعد», same chip grammar), and the admin form all read the same column, so every surface matches. `priority` is `NOT NULL DEFAULT 'medium'` at the DB level — the presenter's `DEFAULT_PRIORITY='low'` exists only as a defensive fallback for display, never a real NULL.

### `reviews`
```
id, comments, actions, feedback (enum agree/neutral/disagree/incomplete/unknown),
department_id (text, dept code or 'MA' for the CEO/chairman review), complete (bool, default 0),
referral (longText JSON, dept codes the CEO referred to on acceptance), user_id, suggestion_id, timestamps
indexes: feedback, complete, user_id, suggestion_id, (suggestion_id, complete), department_id (prefix 191)
```

One `Review` row per (suggestion, department) pair, plus one row with `department_id = 'MA'` for the CEO/chairman decision.

**Suggestion ID is intentionally Gregorian (2026-10-19, product decision):** `SN-YYYYMMDD-id` (and the matching `DATE_FORMAT` search) keeps the Gregorian date; the same applies to DMS document codes. Do not convert to Jalali — it would invalidate existing IDs. Everything else a user reads stays Jalali (`viewPattern.md` §8.36).

## Persian wording and practical helpers (2026-11-19)

Preserve the module header «پیشنهادات» and shared app controls. Module-specific copy uses «واحدهای مرتبط», «نظر واحد» and «واحدهای مسئول اجرا». A neutral response is «بدون نظر قطعی», including scheduler-filled rows; it is not partial agreement. Never change the stored `Review::AUTO_RESOLVE_COMMENT` fingerprint for wording: the user detail, admin timeline and review infolist translate it only when displaying it.

Form helpers explain the current problem, proposed solution and expected benefit; purpose/rule are choices, not text-entry questions. Self-fill records the submitter-supplied opinions as department responses, so enable it only when those opinions are already known. It may skip the waiting stages. The ordinary route waits for the home department's head and then the other department heads.

User/admin guides distinguish acceptance from completed execution. Acceptance without referrals stays accepted; acceptance with referrals reaches closed only after every referred department records completion. Under-review is resolved on the same suggestion by the home-department head submitting a fresh response, followed by another senior decision; do not restore the obsolete instruction to create another suggestion. Auto-neutral is restricted to unanswered team/dept remark stages after the 48-hour window in the hourly sweep; it never approves a proposal or replaces an existing verdict. Submission restrictions apply to MA/MG department members; senior-decision authority follows the position/fallback policy, not MA membership alone. Rules, permissions, persisted keys and workflow behavior remain unchanged.
