# Forms Module Pattern Guide

## Rules

- Generic module: no industry, job or client concept in code. Anything specific is a per-form setting.
- `forms` holds roots (`root_id` null, editable) and revisions (frozen). A published revision is never updated or deleted; publish again instead.
- `PublishFormAction` is the only way a definition, audience or approver list goes live. It validates through `FieldCatalog` and normalises the audience.
- Empty audience means nobody. This differs from `HasAudience`.
- Who may do what lives in `App\Support\FormAccessPolicy`; who can fill lives in `Form::scopeAvailableTo`. No check of its own anywhere else.
- A field key keeps its type for the life of the form, also after removal (`retired`, taken only from the previous revision).
- The builder saves real types: `v` integer 1, ids and `late_days` integers, `required` a bool, `calc.args` and `fields` lists.
- Module is off for every tenant (`config/tenants/_base.php`). `APP_OFF` replaces the tenant map, so it must list `forms` too.
- A field code is unique across the whole form, table columns included (`FieldPickers::uses`); `distinct()` only sees one repeater.
- Admin screens refuse anyone who fails `FormAccessPolicy::isEligible`, whatever their grants.

- Answers are written only through `FormSubmission::transition` via the module Actions, and every write from a screen carries the screen's locked `lockVersion`.
- A value that is hidden by `show_if`, or an option the live revision no longer has, must never block saving.

## Story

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
- A missing space between two Blade component attributes leaves the raw `<x-...>` tag in the page and tests that only look for text still pass; the field test asserts no `<x-` remains.
- Livewire morphs before it dispatches `upload-finish`, so an upload control that the upload itself removes is heard only on `window`.
