# AI look

## Rules

- AI colour is `--ai-color`, `--ai-bg`, `--ai-text`, from the theme tertiary. The star is full strength. Never a muted blend, except the dark header glyph.
- An AI control is `x-ui.buttons.form variant="ai"` or `x-ui.buttons.ai-corner`. No bare star. Never the word «AI».
- Menu tiles and rail tabs get the halo and a small star inside the top-left. They do not get a purple fill.
- A daily cap shows `x-ui.quota-meter`. Cap 0 stops the feature. A negative cap is the demo-off sentence.
- Open a heading below only for the button, tile, halo or limit you are changing.
- Before changing a model, run each module's real prompt on it: a slower model can outlast that module's `timeout`.
- A backup model must accept what its primary is sent: GLM rejects PDF, so it never backs up reports.
- Backup model names come from env only; never default them in config.
- Never show an AI look where the tenant switch is off; gate at the shared source (`feedAiOn()`, `tenantOff('<module>:ai')`).
- `auto_awesome` is the only AI glyph and is reserved for AI.
- The halo goes only on AI navigation and on containers hosting an open or running AI action; idle ones get none.
- A generated suggestion is written only into an empty box and never overwrites typed text.
- A new AI module repeats the `AiClient::DEMO_OFF` branch on its quota string, and any printed cap or meter clamps with `max(0, …)`.
- A new instant AI feature charges and locks through `AiClient::throttle` / `charge`.
- A module uses `model` or `fast_model`; never add a per-module model env.
- Never log an AI response body; gateways echo prompts.
- Do not remove the `response_format` fallback ladder in `AiClient`.
- Messaging never reads the quota on ordinary renders; it loads it lazily through the `#[Renderless]` `aiEditQuota()`.

## Story

2027-01-02 (moved from Rules): Numbers live only in the limits heading below. Other docs point here. Do not restate them.

This file is the source for how every AI or smart feature looks. `viewPattern.md` §8.38 still holds: `variant="ai"`, `auto_awesome` reserved for AI. Where an older note says "amethyst", read `--ai-color`, `--ai-bg` and `--ai-text`. The recipes are unchanged.

### 1. The signature and its one color rule

The AI look is the theme's own accent + sparkle (2026-11-24, owner call, replaces the per-theme amethyst): `--ai-color` / `--ai-bg` / `--ai-text` are derived once in `resources/css/core/theme.css` from `--md-sys-color-tertiary` (`--ai-color` = tertiary, `--ai-bg` = 16% of it over the surface, `--ai-text` = 22% over `on-surface`), so the colour follows every theme and mode and is not purple by rule; one guard token `--ai-dim` darkens it toward `on-surface` where a light theme's tertiary is too pale (Obsidian light, 50%: the gold measured 1.65:1 on the surface). The `auto_awesome` glyph, never anything else. The same tokens colour AI with an LLM and the smart features without one. **The star is always `--ai-color`, full strength** — never a muted blend (`color-mix(... 55%, white)` on the old right-rail star is exactly what is banned), never primary, in light and dark alike. One documented exception: the top-navbar assistant glyph keeps its 55%-white blend because every theme's header is dark (viewPattern §8.38 item 3).

### 2. Buttons — one model, everywhere

Every AI **control** is one shape: the amethyst tonal button (`x-ui.buttons.form variant="ai"`), star on the right, text on the left. In compact contexts (inside a form field, a message row) the same button renders small; standalone panel actions render at normal size. **No bare-star controls exist anywhere** — the label rule (owner, 2026-11-23): a cramped space gets ONE word without «هوشمند»; a roomy space gets a verb + «هوشمند». Never the literal word «AI».

- Feed suggest: icon-only ✨ (`x-ui.buttons.ai-corner`, owner decision 2026-12-21) in the top-start corner of the comment box and inline in the per-comment row; the box that receives a suggestion is read-only (`wire:loading.attr="readonly"` on its own `suggestReply` target) only while that suggestion runs, so typed text is never overwritten; the suggestion is written only into an empty box.
- THS field triggers (`x-ui.buttons.ai-corner place="free"`, icon-only since 2026-12-21): small ✨ at the field ends; the tooltip carries the full «نوشتن هوشمند» wording and the need/over-limit text.
- Contact/Channel smart edit («بهبود هوشمند متن» is retired): the menu row is a tonal fill row labeled `✨ ویرایش هوشمند`.
- Ai-report: generate `ساخت هوشمند`, refine `ویرایش هوشمند` (the per-block refine keeps its own «اصلاح این بخش با هوش مصنوعی» label).
- Correspondence: generate `ساخت هوشمند` (+ the viewer's per-block «اصلاح بند»).
- «منشی هوشمند» (channel header/panel — a noun) and «ارسال هوشمند» (SMS modal) unchanged.

### 3. Navigation exception — menu tiles and rail tabs

Menu tiles (`menu.js` `BASE_ITEMS`) and right-rail tab icons do **not** get text or a purple fill. An AI-capable tile is a normal tile plus:

1. the **shimmer halo** (§5) around its border, and
2. one small `auto_awesome` star **inside the tile's top-left corner** (`absolute top-1 left-1`, `!text-[11px]`, always `--ai-color`) — within the tile bounds (the stuck-out corner star was rejected as unpolished), never over the icon, TOP-left because the notification badge owns the top-right and the disabled-lock chip owns the bottom-left.

The word «AI» never appears in the menu. On hover an AI tile gets an amethyst wash (`color-mix(in_srgb,var(--ai-bg)_45%,surface)`) with an `--ai-color` 35% border and glow, its icon chip fills solid `--ai-color`, and the icon and the corner star turn light; the title keeps its colour (`--ai-color` text on the wash fails contrast on a few light themes); a disabled tile gets none of this (2026-11-24, owner pick "filled amethyst chip"; replaces the 2026-11-23 pale-fill-only hover). The halo and the star's place never change. Every AI tile — `ai: true` entries (گزارش‌ساز، دستیار، پیشخوان) and `aiView` entries (مکاتبات، تیکتینگ، مخاطبین، گروه‌ها) alike — shows its module icon in `--ai-color` (2026-11-24, owner call; `aiView` tiles used to keep the primary icon); the corner star and halo appear per-tenant exactly as the `aiView` logic already gates it. The right-rail «اخبار» tab takes the full menu AI-tile recipe in lockstep: `color-mix(primary 8%, surface)` bg + ai-tinted 25% border + icon in `--ai-color` (every state, `!`-bound) + the halo + the `!text-[11px]` star inside the top-left corner (never stuck out — unpolished; never top-right — the badge owns it; the pin button is no conflict — it anchors to the PARENT cell's corner (`top-1 end-1` on the grid wrapper), not the tile's) and the filled-amethyst hover (the tab itself is the chip: solid `--ai-color` bg, light icon and star, `!`-bound so the rail's generic hover utilities cannot win), replacing the tiny 10px star in `navbars/right.blade.php` (owner calls 2026-11-24).

**In-page tabs (2026-11-29, owner call):** the Profile «دستیار» tab that connects the user's own AI agent (since 2026-11-30 a sidebar tab of its own, `ProfilePresenter::tabs()` entry flag `'ai' => true` rendered by `profile/tabs.blade.php` with the same `--ai-*` fill and hover recipe below; it used to be a Settings sub-tab) wears the signature on the WHOLE tab (owner call, same day, replaces the icon-only first version): the former `x-ui.buttons.tab-selector` entry carried per-tab overrides, `idleClass` (`!bg-[var(--ai-bg)] !text-[var(--ai-text)]` plus the generic hover washed toward `--ai-color`), `idleIconClass` (`!text-[var(--ai-color)]`) and `activeClass` (`!bg-[var(--ai-color)] !text-[var(--md-sys-color-surface)]`, the solid-chip recipe of the AI tiles' hover and the rail tile: solid `--ai-color` fill, the light `surface` colour for icon and label, never `on-primary`). The `!` bindings keep the component's generic utilities from winning. No star, no halo, no `auto_awesome`: those belong to AI-capable menu/rail tiles (this tab connects an external agent, it is not an on-platform AI feature). The tab is hidden entirely by `tenantOff('mcp')`.

### 4. Smart features without an LLM

Heuristic features wear the same signature but **always with text, never a lone star**: chips like «✨ هوشمند (خودپنهان)» (bottom-bar auto-hide preset — «نوار» dropped from the label, 2026-11-23), «✨ چینش خودکار» (home shortcuts), «✨ پیشنهادها» (status skill suggestions), and «✨ یادآوری» for status occasions — a reminder chip whose person's name sits BESIDE it, outside the chip, never a bare pulsing star next to a name. The home «دسترسی سریع سازمانی» card (the smart-arrangement container) carries the shimmer halo instead of its old primary shimmer strip.

### 5. The shimmer halo — a state, not decoration

The rotating border light (ported from the AI sibling's `#thinking-mode-btn`): a `::before` ring of masked `conic-gradient(from var(--shimmer-angle), ...)` in `--ai-color`, 1px (thinner reads more elegant on large cards; 1.5px was tried first and felt heavy), `mask-composite: exclude`, `--shimmer-angle` declared via `@property` and animated `0→360deg`, **one revolution per 5 seconds** (3s reads busy, 8s reads dead), `pointer-events: none`, inherits the element's radius.

It applies to two things only:

1. **AI-capable navigation** — menu tiles and rail tabs (§3), always on while the capability is on for the tenant, plus the home smart-arrangement card (§4).
2. **Parents hosting live AI** — the container of an open AI panel or an in-flight AI action: the channel «منشی هوشمند» panel while open, the feed comment composer while `suggestReply` runs (`wire:loading.class="ai-halo"`, bare target = any suggestReply call, intended), the THS create-field wrappers and the contact + channel edit boxes while their AI call is busy. Closed/idle containers get nothing.

The CSS class is `.ai-halo` (conic ring box in `resources/css/core/dashboard.css`, `aiHaloSpin 5s linear infinite` + `@property --ai-shimmer-angle` + the reduced-motion kill in `resources/css/core/animation.css` — 2026-12-01 split, motion-only doctrine).

### 6. Quota — the meaningful bar

Every AI feature with a daily cap (caps in §9) shows the `x-ui.quota-meter` bar (`«سهمیهٔ …» + fill + used/cap in Persian digits`) above or beside its trigger surface. The «N بار دیگر امروز» remaining-chip style is retired.

**Messaging smart edit exception (2026-12-21):** in the Contact and Channel composers and edit boxes the meter is temporary (shown about 6 s after each use, cleared on save/cancel, only where the user works: `aiEditFor` = `'draft'` or the message id), the composer ✨ hides when the quota is used up (`out` flag from `MessageEnhancer::result()`, initial value fetched lazily), and the permanent live count lives in the «اطلاعات همکار» / «اطلاعات گروه» panels (`aiQuota`). Nothing is read on ordinary renders: the composer ✨ and the details row call the `#[Renderless]` `aiEditQuota()` on `Contact\Main` / `Channel\Main` once per page (`loadAiQuota()` in `mixins/aiEdit.js`, guarded by `_aiQuotaLoaded`; any AI reply also fills `aiQuota`/`aiOut` and marks it loaded). The method returns `messagingAiQuota($scope)` (`['meter' => html, 'out' => bool]`, `app/Helpers/index.php`), which returns `['meter' => '', 'out' => true]` when `contactAiOn()` / `channelAiOn()` is false, so the tenant switch is gated at the shared source.

### 7. Loading

In-flight AI work uses the existing `x-ui.loaders.ai-shimmer` placeholder skeleton; when the parent also carries the halo (§5.2) both show together.

### 8. Rules of engagement

- No new colors, sizes or radii beyond the tokens and the two button scales; the halo's 1px ring and 5s pace are fixed constants.
- `auto_awesome` stays reserved for AI (ViewConventionTest guards this).
- Tenancy gates at the shared source unchanged: `feedAiOn()`-style helpers, `tenantOff('<module>:ai')`, `ai.assistant.access`; the look of a feature never advertises AI where the switch is off.
- Implementation must mirror this doc exactly; when the design evolves, this doc changes first, then the code.

### 9. Limits — defaults and per-module values

This section is the ONLY place the numbers live; every other pattern doc points here instead of restating them.

- **Where they are set.** `config/ai.php` → `gateway` holds the defaults. `AiClient::setting($module, $key)` reads `ai.<module>.<key>` and falls back to `ai.gateway.<key>`; `HasDailyQuota::quotaCap()` and the cooldown / pause / retry reads use the same fallback, so a module that omits a key still gets the default and never a cap of 0. Each module file `config/ai/<module>.php` states its other values explicitly (the cap follows the master, see below), so an override is a one-line edit; keys a module's code never reads are not defined.
- **Master cap (2026-12-04):** `config/ai.php` → `gateway.daily_cap` is the ONE number. Every `config/ai/<module>.php` reads it (`(require __DIR__ . '/../ai.php')['gateway']['daily_cap']`) instead of stating 5, so a demo server edits only the master; to give one module its own cap, type the number in that module's file (channel and its `enhance` block share `$cap`/`$enhanceCap` at the top of `channel.php`). **Example of a per-module override (2026-12-21, owner): `config/ai/contact.php` states its own cap of 10 (still follows a zero or negative master so both the zero stop and the demo-off value work); the Contact edit box and the composer rewrite share this one counter, and the legend row reads it from config.
- **Cap 0 = feature stopped, cap -1 = disabled in this demo:** `AiClient::json()` checks `AiClient::disabled($feature)` (cap below 0) FIRST and throws `DomainException('disabled')`, then `0` throws `'quota'`, both before any HTTP call; every caller's own entry check (`consumeQuota() > quotaCap()`) already rejects first, so the user sees the module's «quota» string. `0` keeps «quota finished, try tomorrow»; a negative cap swaps that string for `AiClient::DEMO_OFF` («این قابلیت در نسخهٔ نمایشی غیرفعال است.», the only place the sentence is written): `$cap < 0 ? $demoOff : …` in `config/ai/{channel,contact,feed}.php`, `AiClient::disabled('ticket')` in `Ths/Main.php`, and `AiClient::disabled(...)` in the lang files `ai_report/strings.php` (`errors.quota`, `fail_hints.quota`) and `correspondence/strings.php` (`errors.quota`). `HasDailyQuota::quotaMeter()` clamps the cap to 0 so the bar never shows a negative number; every other place that PRINTS the cap does the same (`max(0, …)` in the five user legends, the two ai-report admin guide tabs, and the `quota` computeds of `AiReport\Main` and `Correspondence\Workspace`), so a new legend or meter must clamp too. A new AI module repeats the `AiClient::DEMO_OFF` branch on its own quota string.
- **Defaults (`ai.gateway`):** daily cap **5** per user per day, cooldown **3 s**, HTTP timeout **45 s**, connect timeout **10 s**, max output **16384** tokens (the largest, for the heavy generators), service-down pause (`down_for`) **30 s**, retry window (`retry_within`) **10 s**.

| Module (config file) | Quota counter on | Cap | Cooldown | Timeout | Max output | Text limits (unchanged) |
|---|---|---|---|---|---|---|
| Contact smart edit (`contact`) | `Message` | 8 | 3 s | 45 s | 8192 | message 2000, answer 2000 |
| Channel summaries (`channel`) | `Channel` | 5 | 3 s | 45 s | 8192 | question 300, 300 messages / 24000 characters, answer 3000 |
| Channel smart edit (`channel.enhance`) | `ChannelMessage` (`channel.enhance`) | 5 | 3 s | 45 s | 8192 | message 2000, answer 2000 |
| Feed suggest (`feed`) | `Feed` | 5 | 3 s | 45 s | 8192 | 3000 characters |
| Ticket writing assistant (`ticket`) | `Ticket` | 5 | 3 s | 45 s | 8192 | input 1500 |
| Correspondence draft (`correspondence`) | `Correspondence` | 5 | 3 s | 45 s | 16384 | uploads |
| AI report (`report`) | `AiReport` | 5 | 3 s | 120 s | 16384 | uploads |

- **Two master models (2026-12-21).** The whole app has exactly two model envs, both read in `config/ai.php` → `gateway`: `model` = the ACCURACY master (`AI_MODEL_ACCURACY`, old name `AI_REPORT_MODEL` still read, fallback `Gemini-3-Flash-Preview`) and `fast_model` = the SPEED master (`AI_MODEL_SPEED`, blank falls back to the accuracy master). The AI report and letters (heavy, queued, exact figures) have no `model` key, so they use the accuracy master. The five features a user waits on (channel summaries, channel smart edit, contact smart edit, feed, ticket) set `'model' => (require __DIR__ . '/../ai.php')['gateway']['fast_model']` in their files (`channel.enhance` has its own line inside the `enhance` block, it does not inherit `channel`). A new AI module picks one of the two; never add a per-module env. To pin one module to another model, type the name in its file. After a change: `config:cache`, `service php8.4-fpm restart`, `supervisorctl restart all`. A model that thinks past `max_output` returns cut-off JSON (`too_large`), so a new model needs a test at the module's own `max_output` first. **Output ceiling (2026-12-21):** the five on-screen modules use `max_output` 8192, not 2048/4096: the speed model (Qwen) also spends the ceiling on hidden thinking, and a five-word draft rewrite already ended with `finish_reason=length` → `too_large` («پاسخ بیش از حد طولانی شد») at 2048; the ceiling is only a limit, short answers cost the same. **Hardening in `AiClient` (2026-12-21, hardened 2026-12-22), shared by every module:** one transparent retry inside `json()` on a connection error or a 5xx (on 429 only when a backup model exists, see «Backup models» below) — since 2026-12-22 also after a FULL timeout, because the shrinking timeout caps the second attempt at `retry_within` once the first has consumed the window, so the worst case stays one full timeout plus one bounded attempt, about 55 s, which the 3x busy-lock TTL still covers (before, a hang failed outright with no second chance); a 400/422 climbs a two-step ladder — first it drops the module `extra` params and re-sends (so a model that does not know a param still answers), then it walks `response_format` down a two-step fallback — the alternate format first (`json_object` ↔ the strict `json_schema`, whichever was not the configured default), then no `response_format` at all, and gives up after that (Arvan's Gemini provider started rejecting strict `json_schema` with a bare 400 «Provider returned error» on 2026-12-22 — the module prompts already specify the JSON shape, so a schema-less retry still returns valid JSON and `parseJson` + the report's repair pass backstop it); the request's `response_format` is **config-driven, default `json_object`** (`ai.gateway.response_format` in `config/ai.php`, config-only: `'json_object'` sends `{"type":"json_object"}`, `'strict'` sends the full strict `json_schema`, any other value sends none — after the 2026-12-22 incident the default is what the gateway accepts, so the happy path spends zero wasted calls; the strict schema the app shipped before the incident survives as the runtime fallback, and switching the default back to `strict` is a one-line config edit); `ai.<module>.extra` (e.g. `chat_template_kwargs.enable_thinking=false`: Qwen then answers a short rewrite in ~17 tokens instead of ~800 hidden-thinking tokens, 2.3 s vs 5.6 s, measured 2026-12-21; `reasoning_effort: "off"` is rejected with strict json_schema, `low` works) is merged ONLY when the active model differs from `gateway.model`, so a speed master that falls back to Gemini never receives it; the channel summary deliberately has no `extra` (it keeps thinking for accuracy); a blank key/url now fails fast — it logs the error and throws `unreachable` immediately instead of burning a connect timeout on a doomed request; every failure (connection, HTTP status only, never the response body: gateways echo prompts, Report/Correspondence tests guard that; `finish_reason` length/content_filter, empty content, a 200 body with `error` and no `choices` → `unreachable` without a paid second ask) is logged as `ai-client` warning with feature, model, finish and tokens; array-of-text-parts `content` is joined. Open owner decisions from the audit: reword the `too_large` text (it says «shorten your message»), retry once on `length`, `answer_max` above `input_max`, refund policy parity (ticket keeps quota on `blocked`).
- **Backup models (2026-12-31).** `gateway.backup_model` (`AI_MODEL_ACCURACY_BACKUP`) covers the accuracy master and `gateway.fast_backup_model` (`AI_MODEL_SPEED_BACKUP`) the speed master. Model names live in env only, with no default in config: blank means no backup. The one transparent retry in `AiClient` goes to the backup after a connection error, a timeout, a 5xx or a 429. The first attempt gives up `backup_time` seconds early (25; report 60) so the backup has that long and the total wait is unchanged. A module pinned to any other model, or a backup equal to its primary, has no backup. The stored `model` of a report or letter stays the primary even when the backup answered. GLM rejects PDF input, so it must not back up the report model.
- **Shared instant-feature steps (2026-12-31).** `AiClient::throttle($stem, $settings, $userId, $run, $busy)` holds the busy lock and arms the cooldown only when a charged call was made. `AiClient::charge($stem, $settings, $quotaModel, $userId, $call, $keep)` takes the daily unit, runs the call, sets `{stem}:ai:down` after a connection error, 5xx or 429, refunds unless the code is in `$keep`, and returns `value`, `error`, `status`; any other exception refunds and rethrows. Channel summary, both message polishers and feed use both; ticket uses only `charge` because its cooldown also starts when no call was made. Each caller still checks its own `ai:down` key.
- **Generation polling (2026-11-30).** `poll_seconds` is **5** in both `config/ai/report.php` and `config/ai/correspondence.php`; the `wire:poll.visible` elements read it and exist only while something is generating. The Ticket assistant and the Feed suggest have no poller.
- **Cooldown** is per user and starts only after a call that reached the gateway; a second try inside it returns the soft `busy` result without calling the model. **`down_for`** is the circuit breaker after a 5xx / 429 / connection failure.
- **Max output** must leave room for the model's hidden thinking tokens, so it is sized well above the visible answer (the 900-token cut-off story is in `channelPattern.md` §27, not repeated here).
- **Long generators (2026-12-24).** The HTTP call of correspondence is capped at 45 s and of the AI report at 120 s (Gemini-3.8-Flash took 39 to 92 s on a heavy report), while their queue jobs allow longer (`app/Jobs/jobsPattern.md`); if real generations hit the cap, raise only that module's `timeout` in its own file.
- **Where each rule is explained:** the shared AI layer and the `<module>:ai` convention → `app/Services/AiReport/aiReportPattern.md`; the quota trait and its holders → `app/Models/modelPattern.md`; module flows → `contactPattern.md` §20, `channelPattern.md` §27–28, `thsPattern.md`, `correspondencePattern.md` §11, `reportPattern.md`; the meter look → the quota section above.

### Notes

The look was approved on 2026-11-23 from a catalog file that was deleted after the code shipped. The colour moved from a fixed amethyst to the theme tertiary on 2026-11-24. The recipes did not change.

On 2026-12-22 the gateway started rejecting strict `json_schema` with a bare 400. The fallback ladder in the limits section is the fix. Do not remove it.
