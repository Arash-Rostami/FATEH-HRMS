# Project Instructions — Fateh

## MANDATORY: Read skills before any other work

On the very first turn of every session — before replying to the user, before any other action, and regardless of how trivial the user's opening message is (including a bare "hi") — you MUST read and internalize these skill files, then summarize their key rules to the user in at most five lines (subagents: read, do not summarize):

1. `.claude/skills/code-reviewer/SKILL.md` — all sessions
2. `.claude/skills/laravel-performance/SKILL.md` — all sessions
3. `.claude/skills/ollama/SKILL.md` — only when the session is Ollama-native (launched via the Ollama pipeline); skip it in plain Claude Code sessions, where the delegation policy already carries the lanes

Pattern docs are read through the map in `.claude/skills/code-reviewer/SKILL.md` (Steps 1–2): by trigger and by section, never every `*Pattern.md` and never a whole doc over 150 lines.
Order: the NEVER OVERLOOK box (every task, the trivial lane included) -> Tier 1 once, only when the session touches Livewire or Blade -> the Tier 2 sections whose trigger matches -> the doc of the module you touch.
When the pattern-doc gate denies an edit, read the section the map names for that doc, then retry.

This is a hard prerequisite, not a best-effort suggestion. Do not greet, self-introduce, answer, or call any other tool until every required `Read` call (two in plain Claude Code sessions, three when the Ollama skill applies) has been issued and summarized. Only after the summary is delivered may you proceed to the user's actual request.

This rule outranks any SessionStart-injected context that asks the same thing. If the SessionStart hook and this file both instruct the read, this file wins on ordering and priority.

The `vanilla mode` bypass phrase still applies: when the user clearly invokes `vanilla mode`, drop this read-first requirement along with the rest of the project policies for the remainder of the conversation. Resume it only on `resume project mode` or a new session.

## UNBREAKABLE: no hand-rolled item when a shared one exists (owner's rule, since 2026-12-21)

Never hand-build a button, icon button, chip, badge, tab, toggle, card, tile, empty state, loader, modal, input or any other UI piece when a shared component already covers it (`x-ui.buttons.*`, `x-ui.badge`, `x-ui.forms.*`, `x-ui.modals.*`, `x-ui.empty`, `x-ui.card-bar`, `x-ui.loaders.*`, `x-ui.quota-meter`, `x-ui.buttons.ai-corner`, `x-dashboard.*`, and the rest of `resources/views/components/`). Before writing any `<button`, `<span class="...rounded...bg-[var(...` tile or similar markup, search `resources/views/components/` and `viewPattern.md` §5 for the shared piece and use it; a missing look is added to the shared component, never worked around with copied classes. Only when no shared piece exists may new markup be written, and then say so in the report. Every reviewer brief must list "hand-rolled item where a shared component exists" as a REQUIRED finding (never an optional suggestion), and the Lead greps the changed views for hand-built `<button` and fill-tiles before reporting done. Dropdown menu rows and inline text links are not buttons. The owner must never have to repeat this.

## MANDATORY form & modal uniformity (owner's standing rules, since 2026-12-09)

Before touching ANY user-panel form, input, button, empty state or modal, read `resources/views/viewPattern.md` §8.44 «Form & modal uniformity checklist» (reuse shared `x-ui.*` pieces only; modals = `x-ui.modals.action` + `modal-docked`, standard title on top, no floating close button, footer «انصراف»/«بستن» in normal flow, never `x-ui.modals.base` directly; standard error row with `wire:key`; `x-ui.empty`; member-picker collapsed by default; delete the old code a migration leaves; reviewer then test agent after every form). Open work, the form-by-form status and the browser checklist live in `CHANGES-INDEX-2026-12-08.md` §J00 — read it at session start when the task is forms/modals. Never make the owner repeat these rules.

## MANDATORY button / chip / badge shape rules (owner's standing rules, since 2026-12-12)

Before touching ANY button, chip, badge, tag, toggle or button group in the user panel, read the «NEVER AGAIN» block in `resources/css/userStylesPattern.md`. The short form, never to be broken:
- **NO border** on any button, chip, badge, tag, toggle or group (floating dropdown panels keep their hairline; colour-swatch dots keep their `border-2` selected ring).
- **NO `rounded-full` pills** in the user panel (round only for dots, ping rings, toggle knobs; user avatars are the `rounded-[28%]` squircle).
- **Radius by rendered size:** 24–32px = `rounded-lg`; 36px and up = `rounded-xl`; count badges ≤24px = `rounded-lg`.
- **Fill must differ from the page tone:** `bg-[var(--md-sys-color-surface-container-highest)]` (never append a second `bg-*` to a presenter-coloured chip).
- **Badge padding, two tiers only:** compact `px-2 py-0.5 text-[10px]`; normal `px-2.5 py-1 text-[11px]`/`text-xs`.
- `md3-btn-outlined` is deleted; never reintroduce outlined buttons. Reuse `x-ui.buttons.*` / `x-ui.forms.track` instead of hand-rolling.

## MANDATORY page-panel recipe (owner-approved, since 2026-12-12; programme closed)

Page panels (form/table/report panels) are `rounded-2xl bg-[var(--md-sys-color-surface)] shadow-sm`: NO border, NO hover shadow/glow/ring, only the `x-ui.card-bar` accent. Small boxes inside a panel: `rounded-xl` + `surface-container-highest`, no border. Floating panels (popovers, menus, pickers, peek) keep their own hairline/elevation. Only Home Quick Access keeps the moving `ai-halo` border. Always-apply checklist (shadow / border / background / hover / radius / badge tiers / reuse): top of `resources/css/userStylesPattern.md` — read it before ANY user-panel UI change so the owner never has to repeat it. Benchmark / anti-pattern / sample table: `resources/css/userStylesPattern.md` (top). The uniformity work is finished and browser-approved — never reopen it.

## MANDATORY morph-safety rule for all Livewire views (since 2026-09-14)

Every conditional branch (`@if`/`@elseif`/`@else`, `@forelse`/`@empty`) that can flip on user interaction (live search, `wire:click`, island refresh) MUST carry a `wire:key` on its root: directly on a single-root element, or via a `<div wire:key="..." class="contents">` wrapper for multi-root branches (never a `div` at `<tbody>`/`<tr>` level — key the `<tr>`). Keys are static, kebab-case, module-prefixed; branch keys never carry row ids; branches rooted in `<x-ui.empty>` (which swallows `$attributes`) always get the wrapper. Full rules + rationale: the "Morph-safety" section in `app/Livewire/livewirePattern.md`. Applies to every new or modified user-panel module, admin Livewire views included.

## Review model (subagent mode, since 2026-08-30)

`FATEH_REVIEW_MODE='subagent'` in `~/.claude/pipelines/models.ps1` is the pipeline default: `.claude/hooks/post_tool_review.php` is INERT in every session — it never gates, it only tracks edit state for the Stop hook. Review ownership lives with the Lead's own harness subagents: after each coherent unit of work, the session spawns a FRESH reviewer subagent via the `Agent` tool (`claude-reviewer` on sonnet), applying the two lenses (correctness/security, then performance/pattern-consistency) with safe fixes applied by the Lead or a coder subagent. No API call is made for coding, delivery, unit review, or fixes. API calls survive in exactly three places: plan enrichment (`FATEH_PLAN_MODEL`, kimi-k3 class; plus the OpenAI refiner `FATEH_MAX_MODEL` when the user invokes max) and the end-stage review round (`FATEH_REVIEWER_MODEL_A` correctness/security + `FATEH_REVIEWER_MODEL_B` performance/pattern + `FATEH_UI_MODEL` minimax UI-lens whenever the stage's diff touched UI views; one round per stage, findings fixed by the Lead). Legacy per-write API gates (quick/gate/sensitive reviewers) remain in the hook and slot map only for not-yet-synced sibling projects — unset `FATEH_REVIEW_MODE` there keeps them working. See `.claude/skills/ollama/SKILL.md` for the full engine.

## Claude pipeline lanes (plain Claude Code sessions)

The session itself is the Lead: it owns all planning/architecture/review decisions (never delegated). Three lanes at intake — **Trivial** (single file, few lines): code directly, no delegation, no subagent review. **Standard**: enrichment by `claude-planner` on sonnet (opus for critical parts only) only if the Lead judges it genuinely adds value, then coder slices to `claude-coder` (parallel only across file-disjoint slices with worktree isolation, else sequential), closed by a mandatory `claude-reviewer` pass. **Complex** (schema/auth/destructive/multi-module): enrichment REQUIRED, then one explicit question — refine further via the OpenAI refiner (`FATEH_MAX_MODEL`)? (auto-satisfied if the user already said "max") — then as standard. **Models (owner's permanent order, 2026-12-23; overrides `FATEH_CC_*`):** ALWAYS ask the owner before spawning any opus or fable agent. every review of a job (Review 1, Review 2, re-reviews) runs on sonnet; exactly one final pass over the whole session's work, only when the owner says the session is done (never after each task), on opus, or fable only when it demands very deep critique. Planning a project or module is split by part: sonnet for normal parts, opus only for critical ones (schema, auth/access, destructive, security, chat). Safeguards: secrets in context → no delegation, work directly; subagent failure → absorb in-harness same turn. `vanilla mode` voids this entire section along with the other policies.