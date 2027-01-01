# Forms Module Pattern Guide

## Rules

- Generic module: no industry, job or client concept in code. Anything specific is a per-form setting.
- `forms` holds roots (`root_id` null, editable) and revisions (frozen). A published revision is never updated or deleted; publish again instead.
- `PublishFormAction` is the only way a definition, audience or approver list goes live. It validates through `FieldCatalog` and normalises the audience.
- Publish approvers (`settings.publish_approver_ids`, optional) make publish set `forms.awaiting` `{token, by, at, left}` on the root instead of a revision. All must approve; the requester cannot be one; every approval goes through `PublishFormAction::finalize` (locks once, checks the token and the actor's seat, publishes only when it was the last one; the revision writer is private), in the requester's name, and records nothing if validation fails.
- Approve and return lock the root and match the screen's `awaiting.token` (never `lock_version`, which moves on request, return, withdraw and publish only). Return needs a reason of at most 500 characters; publish, withdraw, close and open need `canEditForm`, never the wider `canBuild`.
- While `awaiting` is set, edit, publish and delete are blocked in the UI and under the lock (`HasFormHooks` saves in a transaction and refuses a delete, or a title, definition, audience or settings change, against the locked row, so a stale model is refused too); close, open, late date, copy and template stay allowed. Do not block through `canEdit`: withdraw would disappear.
- The publish preview is the one staff screen that reads the editable root: `Fill` with a locked `preview` token, loaded only while the viewer is in `left` and the token matches, set as its own `live`. It has no draft, no series lookup and no file inputs, and `persist` refuses.
- `HasFormHooks` refreshes the menu of old and new publish participants whenever `awaiting` changes; `FormPublishNudge` tells pending approvers, then the requester.
- A second tab's `draft_exists` keeps the typed answers; `Fill::adopt` works only for the draft offered there (`taken`) and takes its values, clears and carried marks for every field this screen has not edited; it changes nothing when the joined table rows would pass the limit.
- Copy and template clear the audience, both approver lists and `awaiting`.
- Fill and publish approvers must be active and inside the module pilot (developers excepted), checked in `FieldCatalog`.
- The form's reports relation manager lists through `FormSubmissionResource::listable`, so its badge counts what it lists.
- Empty audience means nobody. This differs from `HasAudience`.
- Who may do what lives in `App\Support\FormAccessPolicy`; who can fill lives in `Form::scopeAvailableTo`. No check of its own anywhere else.
- A field key keeps its type for the life of the form, also after removal (`retired`, taken only from the previous revision).
- The builder saves real types: `v` integer 1, ids and `late_days` integers, `required` a bool, `calc.args` and `fields` lists.
- Each tenant file states `forms` itself (a pilot for `persol`: PBS, PS, BS; off for `fateh` and `demo`); a tenant that omits it gets it on. `APP_OFF` replaces the tenant map, so it must list `forms` too.
- A confirm dialog on a report passes the report id and its listener checks it: the dialog outlives the component that opened it, and the next report may already be open. The publish preview passes `['publish', formId, token]`.
- A field code is unique across the whole form, table columns included (`FieldPickers::uses`); `distinct()` only sees one repeater.
- Admin screens refuse anyone who fails `FormAccessPolicy::isEligible`, whatever their grants.
- Pages come only from `FieldCatalog::pages` (`settings.per_page`, default 10; a heading with `new_page` also starts one). A field on another page is not rendered but stays in `form.answers`; a save error moves `Fill::$step` to its page.
- A form link is `route('forms', ['form' => id])` (`Main::$shared`). It opens the fill screen and grants nothing: `Fill` alone decides access.
- Answers are written only through `FormSubmission::transition` via the module Actions, and every write from a screen carries the screen's locked `lockVersion`. The model itself refuses any other update, checks the decision policy and reason against the locked row, and limits the fields each move may change. Test fixtures use `create()`.
- A value that is hidden by `show_if`, or an option the live revision no longer has, must never block saving.
- Running totals and carry-over are read through `SeriesLookup` only, never stored; `show_if` is always evaluated without previous totals, so screen and submit agree.
- Previous values and sums never go into public Livewire state: `Fill` reads them again on every request. It keeps only two locked lists of field keys, `carried` (holds our suggestion) and `edited` (typed or cleared by the person, never refilled), saved with the draft in `form_submissions.carry_state` (keys only, never in exports, feed or history) and restored on mount. Render, save, submit and the first upload refresh untouched suggestions through one method (`Fill::suggest`, one lookup per request); a submit that finds one changed saves the draft and asks the person to review instead of sending.

- A draft is created only through `Fill::persist`, the first upload included: it is what refuses an unreadable answer instead of dropping it.
- A duplicate-form path uses `replicate()`, then nulls `root_id`, `version` and `live_id`; excluding them in `replicate()` leaves a model the hooks refuse to update.
- Never save or delete a partly loaded `Form`: the hooks need `root_id` and `live_id` selected.
- Never write `forms` or `form_submissions` with query-builder updates or deletes: model events and guards do not fire.
- `AnswerEngine` alone normalises, shows or hides, calculates and validates answers; screens and `form.js` never repeat those rules.
- The field key `form` is reserved: it is the screen's general error key.
- A screen write locks in one order (user row if a slot is taken, root shared, submission), reads nothing unlocked before it, and carries the screen's revision.
- Staff screens take titles from the live or the report's revision, never from the editable root; the only exceptions are the publish preview, its approval list row and its bell, where the root is frozen while waiting.
- A status change (not out of draft) deletes all participants' `forms-controller:nudge` rows; a pure `awaiting` step keeps them. Bells carry `FormNudge::stage`, so a late worker's stale row is replaced.
- A returned report is fixed in `Fill` through `addressedTo`, not `availableTo`, and nothing is writable once it stops being returned.
- `Detail` stamps `lockVersion` in `render`, and the message after a decision comes from the returned status, not the pressed button.
- Admin report decisions are view-page header actions with the mounted `lockVersion`; never-submitted drafts are listed only for developers.
- `compute()` without `$previous` leaves `running_total` empty; publish refuses a total-derived value as carry-over source, condition source or another total's argument.
- Carry-over is top level only, fills only empty or untouched fields, and never touches a returned report.
- Export and feed both read `SubmissionProjection` (approved only); never build a second column list.
- A feed token is one-form only and opens no `auth:sanctum` route; the export access is re-checked in `ExportSubmissionsAction`.
- The staff list never runs a count query: loaded rows, or `N+`.
- The `mount_forms` query budget is 3: the viewer's profile (audience department), the list, and the approver names when that cache is cold.
- A control that replaces the open `Fill` carries `data-form-leave`; a refused write dispatches no `form-saved`.

## Story

2027-01-02: forms gained a second approval before publishing; the waiting root is frozen, which is why its preview, list row and bell may read the editable title.

2026-12-31: the first upload saved through `store()` and silently dropped an unreadable number.

2026-12-31: forms got a shareable link; a `?form=` left in the URL after submitting reopened a blank form on reload, so `focusRecord` clears it.

2026-12-31: long forms split into steps (owner: a fixed maximum of questions per page, adjustable per form).

2026-12-30, stage S2 (data core only, no screens): tables `forms` and `form_submissions`, both models, `FormAccessPolicy`, `FieldCatalog`, `PublishFormAction`. Admin builder, filling, approval, totals and export come in later stages.

2026-12-30, stage S3 (admin builder, `app/Filament/Resources/FormResource`): a column reusing a main field's code passed the draft save and silently dropped a condition value, because the duplicate check was per repeater. Close and open are two actions with fixed targets, so a stale confirmation cannot reverse the other admin.

- A field may carry `help` (string, omitted when blank). Duplicating a question goes through `FormPacker::duplicate`, which renews its own and child keys and remaps references inside the copy.
- Which `show_if` operators fit a source type lives only in `FieldCatalog::operators`.
- A second "duplicate form" path must use `replicate()` and then null `root_id`, `version` and `live_id`. `replicate()` with those excluded leaves an instance the revision hooks refuse to update.
- The hooks refuse a model whose `root_id` or `live_id` was not selected, so never save or delete a partly loaded `Form`.
- Lists that check approvers eager-load `revision:id,settings`.
- Model events do not fire on query-builder updates or deletes; do not write to these tables that way.

2026-12-30, stage S4 (filling screens): `AnswerEngine` alone normalises, shows or hides, calculates and validates answers; the screens never repeat those rules.

- A duration whose end is before its start runs past midnight.
- The field key `form` is reserved: it is the screen's general error key.
- A new first draft is refused when this person submitted this form after the screen opened.
- A screen write locks in one order (user row when a slot is taken, root shared, submission) and reads nothing unlocked before it; it carries the screen's revision, so a republish refuses before anything changes or is purged. Discard removes the sender's own draft whatever the revision.
- Staff screens take titles from the live or the report's revision, never from the editable root.
- A missing space between two Blade component attributes leaves the raw `<x-...>` tag in the page and tests that only look for text still pass; the field test asserts no `<x-` remains.
- Livewire morphs before it dispatches `upload-finish`, so an upload control that the upload itself removes is heard only on `window`.

2026-12-30, stage S5a (approval, badge, bell):

- A read bell row is never recreated by reconcile, and an unread one can be dismissed before the queued reconcile runs, so a status change (not out of draft) deletes all of the participants' `forms-controller:nudge` rows for the report; a pure `awaiting` step keeps them.
- A delayed worker can still insert a bell from before the status change, so `FormNudge::stage` (history position of the last status change) is stored on the row and reconcile replaces a row of another stage, read or not.
- A send from draft or returned is checked by `transition` itself: it locks user, root and submission in that order and refuses seats or a revision that differ from the live revision.
- A publish that changes the audience refreshes, after commit, the menu state of senders holding returned reports on that form.
- A returned report waits for its sender only while the form is still addressed to them; it stays in their own reports either way.
- A vacant seat whose user no longer exists is noted with `FormPresenter::DEPARTED`.
- `FillRules::root` does not load `live`; the Action that reads the definition loads it.

2026-12-30, stage S5b (approval screens):

- A returned report is fixed in `Fill` (`submissionId` prop): root comes from `addressedTo`, not `availableTo`, so a closed form still accepts it, and nothing is writable once the report stops being returned.
- `Detail` stamps `lockVersion` in `render`, so a decision always carries the version on screen; its computed report is dropped even when the Action refuses.
- The message after a decision comes from the returned status, not from the button pressed.

2026-12-30, stage S5c (admin reports, `app/Filament/Resources/FormSubmissionResource`):

- List and view only. Decisions are header actions of the view page, which holds the `lockVersion` it was mounted with; a late date is a list header action and takes no lock version.
- Never-submitted drafts are listed only for developers.
- A sender keeps their own cancelled, once-submitted report in "my reports", read-only; nobody else can focus it.

2026-12-30, stage S6 (totals and carry-over):

- Counted reports are submitted and approved, same series (whole form when `series_by` is empty), strictly before by `(report_date, submitted_at, id)`.
- `compute()` without `$previous` leaves every `running_total` empty, so submit stores none.
- Carry-over is top level only, fills an empty or still-untouched field, and never touches a returned report.
- A value derived from a running total is never in `answers`, so publish refuses it as a carry-over source, a condition source or another total's argument: it came out empty with no error.

2026-12-30, stage S7 (export and feed):

- Export and feed both read `SubmissionProjection` (approved only, columns by field key); never build a second column list.
- The feed is `GET /api/forms/{root}/feed` with a one-form Sanctum token (`FormAccessPolicy::feedAbility`); such a token opens no `auth:sanctum` route.
- The export is `GET /forms/{form}/export` (`FormExportController`): web auth, `tenant.on:forms`, admin panel access plus `FormSubmissionResource::canViewAny`, re-checked by `ExportSubmissionsAction`.
- `FormPresenter` reads the database twice on purpose: the user `Detail` and the admin infolist share it.

2026-12-30, stage S8 (finish):

- The form view page has a statistics tab (submitted reports counted per status, one grouped query), shown only with response view permission.
- Table columns have no carry-from picker.

2026-12-30, the staff screen follows the Suggestions layout through the shared wrappers (`viewPattern.md` §8.45).

- The list count shows the loaded rows, or `N+` when more exist; it never runs a count query.
- Phones keep the list-or-item switch with the back button; the welcome panel stacks under the list when nothing is open.
- Field grids turn two-column from `lg`, because the list takes 320px from `md`.

2026-12-31: with the next waiting report opening by itself, a confirm dialog left open from the previous report could approve the new one.

2026-12-31, fill screen script (`data/form.js`, chunk `form`):

- `Fill::store()` dispatches `form-saved`; a refused write sends nothing, so the screen stays unsaved.
- A new control that replaces the open `Fill` carries `data-form-leave`, so unsaved answers are asked about first.
- The script holds no `show_if` or calculation rule; the server stays authoritative.
