# MCP — app-wide agent access (`App\Services\McpService`)

One MCP front door so a user's own agent can act as that user inside Fateh. `laravel/mcp` is pinned to 1.3.0 and tokens are Sanctum 4.5 personal access tokens. The single endpoint is `POST /mcp`, registered in `routes/ai.php` as `Mcp::web('/mcp', AppServer::class)` with middleware `auth:sanctum`, `tenant.on:mcp`, `throttle:30,1,mcp` (own limiter prefix, 30/min per user). Contact is the first module. Route and auth path: `app/Http/httpPattern.md` §12.

## Folder layout (servicePattern §4g)

```
app/Services/McpService.php                 master: const MODULES (the only module list), modules() (tenant-off filtered), tools(), abilities() (<key>:read|write)
app/Services/Mcp/
├── AppServer.php                           the one laravel/mcp Server; boot() sets tools = McpService::tools()
├── Contracts/
│   ├── AgentModule.php                     key(): string, tools(): array<class-string<AgentTool>>
│   └── AgentTool.php                       abstract base: allowed() gate, name, write throttle, error contract, audit line
├── Modules/Contact/                        ContactModule + five *Tool classes
├── Modules/Channel/                        ChannelModule + five *Tool classes
├── Modules/Announce/                       AnnounceModule + ListPosts/ReadPost (read-only, no write ability exists)
├── Modules/Reminder/                       ReminderModule + ListReminders/CreateReminder
├── Modules/Calendar/                       CalendarModule + ListEvents/CreateEvent
├── Modules/Taskboard/                      TaskboardModule + ListTasks/ReadTask/ReadTasksheet/CreateTask tools
├── Modules/Ths/                            ThsModule + ListTickets/ReadTicket/ListTicketOptions/CreateTicket tools
├── Modules/Reservation/                    ReservationModule + ListReservations/ReadReservation/CheckAvailability/CreateReservation tools
├── Modules/Faq/                            FaqModule + ListFaq/ReadFaq tools (read-only: no faq:write ability exists)
└── Modules/Notify/                         NotifyModule + ListNotifications tool (read-only)
```

`McpService::abilities()` is derived from the registered tools' `ability()` (unique, in tool order), so a module that has no write tool never offers a `<key>:write` ability.

All package coupling sits in `AgentTool` and `AppServer`; keep tools thin.

## Add a module in 3 steps

1. Create `Modules/<Id>/<Id>Module.php` implementing `AgentModule` (`key()`, `tools()`), with `public const KEY = '<module>'` and `key()` returning it.
2. Add the `*Tool` classes extending `AgentTool`, each implementing `module()` (return `<Id>Module::KEY`), `verb()` (return `self::READ` or `self::WRITE`), `run(Request, int $viewerId): array` and `schema()`. The name is derived (`<module>_<snake class minus Tool>`); validate inside `run()`; the viewer is always the token user, never a client-supplied id. Reuse the `AgentTool` helpers instead of re-typing their rules (2026-11-30 cleanup): `limitRule()`/`limitSchema()`/`beforeIdSchema()` and `BEFORE_ID_RULE` for paging, `clip()` (+ the `*_CUT` constants: `BODY_CUT` 2000, `REPLY_CUT` 500, `SNIPPET_CUT` 150, `SEARCH_CUT` 80, `DETAIL_CUT` 200, `PREVIEW_CUT` 300, `ANSWER_CUT` 4000) and `snippets()` for text cuts, `created()` for a create tool's `{id, created_at}`, `optionalText()`, `replyRows()` for the 10 newest comments/replies, `granted()` for «may this token read that other module». Ability strings are built with `McpService::abilityFor()`/`moduleOf()`, never by hand.
3. Add the module class to `McpService::MODULES`. Nothing else changes (not the server, the route or the docs map).

The module key MUST equal its `config/modules.php` id, so hiding the module also turns its tools off (see Tenancy).

## The single gate: `AgentTool::allowed()`

True only when ALL hold: the current token is a real `PersonalAccessToken` (a session's `TransientToken` never passes), `expires_at` is not null, abilities do not contain `*`, the token can `<module>:<verb>`, `! tenantOff('<module>:mcp')`, `$user->isActive()` (a token outlives deactivation; the inactive-user gate seals only sessions), and `$user->hasTrustedEmail()` (an email is set and `email_verified_at` is not null: the same «email trust» an administrator switches on in the Filament user form and the same condition the Launchpad SSO hand-off requires; changing the email clears it in `HasUserHooks`, so every key of that user goes dead until the administrator trusts the new address; key creation refuses an untrusted user too). It runs from `shouldRegister()` (hides the tool in `tools/list`) and again from `handle()`.

MCP filters a hidden tool BEFORE `handle()` runs: a `tools/call` on it returns JSON-RPC `-32602` "Tool [x] not found.", mapped to HTTP 400. The `handle()` "Tool unavailable." answer is only a fallback. Denied discovery attempts are therefore not audited (known limitation).

## Where an agent-enabled module is marked in the UI (2026-12-01)

A module in `McpService::MODULES` shows a tiny `smart_toy` glyph in the app so users learn which sections their agent can reach: the menu tiles (grid and list), the right-rail home tabs (`post` => announce, `calendar` => calendar, `faqs` => faq, set as `'agent'` in `Tabs::tabs()`), and a two-line legend in the menu modal footer. The list comes from the existing `AiAssistantComposer`, which supplies `agentModules` (`McpService::modules()` keys; empty when `tenantOff('mcp')`; a module off through `<module>:mcp` is absent), so a tenant switch removes the marker with the tools. No new composer exists for it. Details and the colour rules (plain glyph, no chip, the rail inherits its icon colour): `resources/views/viewPattern.md` §8.38.

## Tokens

- Always explicit abilities `<module>:read` / `<module>:write` plus an expiry; never `*`. Issue read-only by default.
- Users mint and revoke tokens in Profile → «دستیار» tab (`App\Livewire\Dashboard\Profile\Agent`, a lazy sibling of `Credentials`, hidden and 404 when `tenantOff('mcp')`; see `app/Livewire/Dashboard/Profile/profilePattern.md`). `McpService::abilities()` is read by the form, the presenter and the create action (which intersects the request with it). Expiry is 7/30/90 days, at most 5 live tokens per user (`CreateAgentTokenAction::MAX_LIVE_TOKENS`), read-only preselected; the plain text lives only in the creation response (non-public component property, never in a snapshot). The card lists, counts and revokes only `User::mcpTokens()` (expiring, non-wildcard), live tokens sort first, and the active-user check runs on the row locked with `lockForUpdate`.
- The consent paragraph on the card and the legend sentence are derived per module from ONE source: `AgentTokenPresenter::READ_PHRASES` / `WRITE_PHRASES` (a write phrase only where the module has a write ability), joined by `readSummary()` / `writeSummary()` over `McpService::modules()` / `abilities()`; a tenant sees no phrase of a disabled module. A new module adds its labels, its phrases and its starter prompt there.
- Table `personal_access_tokens` is guarded inside the 2026-11-17 migration (create, or repair id/index/`expires_at` on an existing table); the same migration guards and owns `mcp_send_receipts` (the send receipts).

## Error contract, audit, limits

- **Blank arguments (2026-11-30):** `AgentTool::handle()` drops every empty-string argument before `run()`, so `""` is treated exactly like an omitted argument. Laravel skips non-implicit rules for `""`, so without this a blank `request_id` stored a receipt under the empty id (the next different send of that user was refused for 24 h) and a blank `limit`/`before_id`/`reply_to_id` reached typed parameters and failed as «Something went wrong.». Required fields still fail validation as before; pinned by `test_blank_string_arguments_behave_like_omitted_ones_and_never_store_a_receipt`.
- `ValidationException` passes through; `ModelNotFoundException` and an `HttpException` with status 403 or 404 (what `abort()` throws for a non-member or an observer) -> "Not available."; anything else, including other HTTP statuses, -> "Something went wrong." and only the exception class is logged (`mcp.tool.failed`), never the message.
- One `mcp.tool` log line per call: `user_id`, `token_id`, `tool`, `outcome` (`ok`, `rejected`, `not_available`, `failed`, `throttled`, `unavailable`), `target` (`peer_id`/`channel_id`/`message_id` only), `rows`, `ms`. Never a body. The audit write and the `mcp.tool.failed` warning are both wrapped in `rescue()`, so a logging fault can never change the result of a call or hide the generic error.
- Lists are cut at 30 rows. Writes: 10/min per user via `RateLimiter` `mcp-write:{userId}` (atomic `hit`), shared across all write tools and tokens.
- Tool descriptions, schemas and the tool's own error strings are English on purpose: they are agent-facing, an exception to the Persian-copy rule. Validation messages follow the app locale (Persian).

## Contact tools (`contact:read` / `contact:write`)

| Tool | Calls | Caps |
|---|---|---|
| `contact_list_contacts` | `FetchContactsAction` | limit 1..30, default 20; self excluded |
| `contact_search_messages` | `SearchMessagesAction` | query 3..64, 20 rows, body cut to 80 |
| `contact_read_thread` | `FetchThreadAction` | limit 1..25, optional `before_id`, body returned raw and cut to 2000; never writes `read_at`; no attachment URLs |
| `contact_send_message` | `SendMessageAction::create()` | body 1..2000 after `trim` (stored raw like the UI, which escapes at render; `<` is ordinary text), optional `reply_to_id`, no attachments |
| `contact_edit_message` | `SaveEditAction::edit()` | own message, 600 s window, returns `{ok}` and never says why it is false |

## Channel tools (`channel:read` / `channel:write`)

| Tool | Calls | Caps |
|---|---|---|
| `channel_list_channels` | `FetchChannelsAction` | limit 1..30, default 20; only the viewer's own memberships |
| `channel_search_messages` | `SearchChannelMessagesAction` | `channel_id` + query 3..64, 20 rows, body cut to 80 |
| `channel_read_messages` | one query inside the tool (no Channel action reused) | limit 1..25, optional `before_id`; membership in the same query (`whereExists` on `channel_members` + live channel), sender name by join; never writes the read cursor; body cut to 2000; no attachment URLs |
| `channel_send_message` | `SendChannelMessageAction::create()` | body 1..2000, optional `reply_to_id`, optional `request_id` (same receipts as Contact, fingerprint `sha1(json_encode(['channel', channel_id, reply, text]))`, tagged so a Contact send can never collide); `writableBy` refuses non-members and the observer role «همراه» |
| `channel_edit_message` | `SaveEditChannelMessageAction::edit()` | own message, window `SaveEditChannelMessageAction::EDIT_TIME_LIMIT` (600 s), `{ok}` only; `writableBy` applies |

A refusal that the Action raises through `abort()` (not a member, observer role; Laravel throws a plain `HttpException` for 403 and `NotFoundHttpException` for 404, caught as `HttpException` and narrowed to those two status codes: any other HTTP status takes the generic «Something went wrong.» path with the `mcp.tool.failed` warning) is mapped by `AgentTool` to the same «Not available.» answer as a missing row, so a caller never learns which. The receipt logic lives once in `AgentTool::once()` and both send tools use it. Every send and edit tool (Contact and Channel) validates its body through `AgentTool::text()`, which trims, runs `ContentSanitizerService::clean()` (the same cleaning the model applies on save) and then checks 1..2000, and it also requires at least one visible character (anything outside whitespace, separators, format characters such as U+200B/U+200C and combining or variation marks such as U+FE0F, while half-spaces inside Persian words are kept), so a body of only invisible characters is rejected instead of being stored blank. `channel_send_message` advances the sender's read cursor exactly like a UI send (the unread queries do not exclude the viewer's own messages, so leaving the cursor behind would show the user their own post as unread); the same caveat applies to a UI post, which also marks older unread messages as read. `once()` reads the receipt row (locked) only on a duplicate `request_id` (if a concurrent prune removed it between the insert and the read, the insert is retried once, so the call sends fresh instead of failing); a fresh send already holds the row lock from its own insert and updates it by `user_id` + `request_id`. Both send tools pass `strictReply: true` to their Action, which rejects a `reply_to_id` outside the same conversation or channel with a validation error (the UI silently drops it), so an agent never reports a reply that was not made. The check sits inside the fresh-send path after the receipt lookup, so an identical retry still replays the stored result even if the parent was deleted since, and it runs after the channel membership check, so it reveals nothing to a non-member. A replayed `request_id` is answered from its receipt without re-checking membership (same accepted behaviour as the Contact archived-peer replay). No delete, pin, reaction, forward, mark-read or attachments.

## Contact — limits and send receipts

No delete, no mark-read, no attachments. Archived peers stay readable in the read tools (matches the UI's archived filter); send and edit refuse them.

Optional `request_id` on send (8..64 of `[A-Za-z0-9_-]`): a 24 h receipt per user in table `mcp_send_receipts` (unique `user_id` + `request_id`; `request_id` is `utf8mb4_bin`, so `Send-1` and `send-1` are different keys; no FK so it survives message deletion), written in the same transaction as the message and pruned by a separate statement before the transaction on the next send of that user (no gap lock inside it); the fingerprint is `sha1(json_encode(['contact', peer, reply, cleaned body]))` (every create tool in every module hashes a json_encode of its normalised fields, never a `|` join). A concurrent duplicate waits on the unique index until the first transaction commits, then replays; two simultaneous retries of an existing receipt can still deadlock on the lock upgrade, so the receipt transaction is retried up to 3 times (`DB::transaction(..., 3)`) and is not described as deadlock-free. A different message under the same id is rejected; a replay returns the stored `id`/`created_at` without touching `messages`. A failed send rolls the receipt back, so the retry is a clean first send. Reminder and Calendar create tools reuse the same table: their reminder/event id lives in the `message_id` column (naming debt, no schema change), the replay answer is the same `{id, created_at}` as a first result (no extra `ok` key), and their fingerprint is `sha1(json_encode([...normalised fields]))`, never a `|` join of free text. Both call a `create()` split of the panel's own Action (`CreateReminderAction::create`, `SaveEventAction::create`), never `Model::create`; the Calendar visibility predicate is the single `Event::scopeVisibleTo`, shared with `CalendarPresenter`. List tools cap at 30 rows with no cursor except Announce (`before_id`, id order, `pinned` is only a field): their descriptions tell the agent a full page may be cut (Calendar's says the list may be incomplete and to offer a narrower range, never "continue after the last date", which would skip same-day events). Length rule for every create tool: validate against the COLUMN size, not the panel's looser rule (tasks.title, tickets.request_subject and events.title are VARCHAR(191); reminders.title is 255; ticket type/area/department keys 191), so an over-long value is a field error and never a failed insert; the panel's own 255 rules are an older mismatch and are deliberately left alone. Retry rule for every create tool: validate primitive types first (an array must be a field error, never a cast), compute the fingerprint, and run anything that depends on the clock or on current configuration (Taskboard's «deadline not before today», Ths department/type/area option rules) INSIDE the fresh-create closure, so an identical retry after midnight or after an administrator changed routing replays the 24 h receipt instead of failing. The consent wording comes from `AgentTokenPresenter` only; the Tasksheet report phrase is appended only while the `tasksheet` module is on. Announce titles go through `plainText()` like the body, because titles are authored in the rich-text editor and are stored as markup.

## Announce tools (`announce:read` only; there is no write ability)

| Tool | Reuses | Limits |
|---|---|---|
| `announce_list_posts` | `Post::forViewer()` (active + audience) and `Post::unreadItemIds()` for the `unread` flag/filter | limit 1..30, default 20; id-descending on every page, optional `before_id`; pinned rows follow the panel (only the newest visible pin plus every unpinned post, the `HasReachableUnread` predicate), and `pinned` is also a field; title and 150-char body through `plainText()`; never touches the read state; without the `unread` filter the `unread` flag is looked up only for the rows of the returned page (`Post::unreadItemIds($uid, $pageIds)`), with it the id set is built once for the SQL filter; every timestamp is serialized null-safe (`?->toIso8601String()`, in every module's tools) so one undated legacy row never fails a whole page |
| `announce_read_post` | `Post::forViewer()->findOrFail` | body cut to 2000 through `plainText()`; never marks read |

## Reminder tools (`reminder:read` / `reminder:write`)

| Tool | Reuses | Limits |
|---|---|---|
| `reminder_list_reminders` | `Reminder::forUser()->active()` (the panel's default filter) | limit 1..30, soonest first, notes cut to 200; a full page may be cut (said in the description) |
| `reminder_create_reminder` | `CreateReminderAction::create()` (form-free split of `execute()`) | standalone, one-time, channels `inapp:edge,nudge` (no badge: reminderPattern §6); title 2..255, notes up to 2000 trimmed like the panel; Jalali date + `HH:mm`; required `request_id`; replay `{id, created_at}` |

## Calendar tools (`calendar:read` / `calendar:write`)

| Tool | Reuses | Limits |
|---|---|---|
| `calendar_list_events` | `Event::scopeVisibleTo` (shared with `CalendarPresenter`) + `withoutOffModuleSyncs` + `withExists` for the origin | Jalali from/to, at most 92 days, limit 1..30 oldest first, description cut to 200; a full page may be cut; events synced by Reservation or Taskboard (description prefix) are listed only when the key ALSO has that section's `:read` and its `:mcp` switch is on, the same boundary the bell applies (a calendar-only key never sees a booking's participants) |
| `calendar_create_event` | `SaveEventAction::create()` (form-free split) | private personal event only, duration from `Event::DURATION_MINUTES_OPTIONS`, description up to 1000, reserved reservation/taskboard prefixes rejected; required `request_id` |

## Taskboard tools (`taskboard:read` / `taskboard:write`; Tasksheet is not a separate module)

| Tool | Reuses | Caps |
|---|---|---|
| `taskboard_list_tasks` | `Task::scopeOnTab($userId, $tab)` (extracted from `TaskBoard\Main::tabQuery()`, one definition for the board and the tool): `my-tasks` = `ownedBy`, `assigned-tasks` = created by the viewer and delegated | non-archived only, optional `status`, limit 1..30, `before_id` id cursor; `assignee` eager-loaded by name |
| `taskboard_read_task` | `TaskAccessPolicy::canView` (owner, assignee, collaborator, responsible user, project visibility; else 404 -> «Not available.») | description cut at 2000, checklist 30 steps, the 10 newest `comment` replies cut at 500; never marks anything read |
| `taskboard_read_tasksheet` | `TasksheetService::report($owner, $start, $end, $owner)` (the panel's own call; viewer = subject so nothing is masked, and no `user_id` input exists, so another person's report is unreachable even for managers); default window `TasksheetService::monthWindow(Jalalian::now())` (extracted from `Tasksheet\Main::jalaliMonthWindow`, which delegates); both Jalali dates or neither, at most `TasksheetService::MAX_DAYS` (365, also used by `Main::capRange`) — longer is rejected here, where the panel silently shortens | flattened scorecard + weekly counts + summary + three highlights + at most 10 project summaries with no task lists; also hidden when the `tasksheet` module is off (own `allowed()` override: `tasksheet` is a child of `taskboard`, so `taskboard` off already hides it but not the reverse); report is Tier T cached by the service |
| `taskboard_create_task` | `CreateTaskAction::create()` (the transaction-free tail of `execute()`; `execute` still wraps it in its own transaction and passes the attachment storage as a closure so the order of side effects is unchanged) | title 2..191, description <= 5000, optional Jalali `deadline_date` (12:00, not before today via the shared `ResolvesTaskDeadline::assertDeadlineNotPast`, the panel's `deadline_past` message), optional priority; personal task: no assignee, project, labels, checklist or attachments |

Deliberate differences from the panel: `taskboard_list_tasks` omits the board's 45-day done-column window (every non-archived task is listable); `ths_create_ticket` requires a subject of at least 2 characters (`cleanTitle`), stricter than the panel's form. Reply bodies and ticket descriptions are stored and rendered as escaped plain text by the panel, so they are returned as stored (cut); the task description is shown through `superClean` on the card, so `taskboard_read_task` returns it through `plainText()` before cutting.

Status changes are not offered: `UpdateTaskStatusAction` returns a bare `false` for every refusal (approval freeze, ticket lock, done-without-result) and reads `auth()->user()`, so an agent could not tell why; add it only with a reason-bearing Action.

## Ths (tickets) tools (`ths:read` / `ths:write`)

| Tool | Reuses | Caps |
|---|---|---|
| `ths_list_tickets` | the «mine» list query of `Ths\Main::tickets()` (`requester_id`, index `idx_requester_id`); type/area labels from the `Ticket` accessors | optional `status`, limit 1..30, `before_id` |
| `ths_read_ticket` | `TicketAccessPolicy::canView($ticket, $user, elevatedBypass: false)` (requester, assignee, department head, free-assignment member; the admin/developer blanket is DELIBERATELY off for agent keys, so a leaked key of an elevated user cannot read every ticket) | description cut at 2000, the 10 newest replies cut at 500, no attachments, never rates or marks read |
| `ths_list_ticket_options` | `TicketForm::optionRules()` (extracted from `TicketForm::rules()`) + `Ticket::getCustomRequestTypeOptions/AreaOptions`, `Department::getOfferedTicketOptions` | none: an object, not a row list |
| `ths_create_ticket` | `SubmitTicketAction::create()` (the tail of `execute()`), validated by the same `TicketForm::optionRules()` the panel form uses | subject 2..191, description <= 5000, priority low/medium/high, no attachments |

The panel has NO daily creation quota (the `HasDailyQuota` on `Ticket` only meters the AI writing assistant). Its only creation guard is the 10-second duplicate-subject `Cache::add` inside the Action, which the tool inherits; beyond it the shared 10/min MCP write limit applies. A new ticket seeds `extra.department` and `extra.target_department` exactly like a panel ticket, so department routing, mirror tasks and notification rules are the model hooks' own.

## Reservation tools (`reservation:read` / `reservation:write`)

| Tool | Reuses | Caps |
|---|---|---|
| `reservation_list_reservations` | `Reservation::forUser` + `forHistoryTab($tab, false, null, $span)` (the history page's own scopes; indexes `idx_reservations_user_status`, `idx_reservations_start_time`) | own rows only, tab upcoming (default) / previous / cancelled / released, optional Jalali window, limit 1..30, no cursor (ordering is by time, so the description says a full page may be cut) |
| `reservation_read_reservation` | `Reservation::forUser` + `findOrFail`: there is no module policy, ownership is the panel's rule for history; colleagues' reservations (visible in the panel's daily view) are NOT exposed | resource, cancellation fields |
| `reservation_check_availability` | `Resource::available($type, $start, $end, $allowOverlap)` (the booking cards' query; `idx_resources_type_status`, the reservation overlap index) with `allow_overlap_release` from `ValidationService::getPolicies`, `isTypeActive`, and the viewer's `booking` permission for the type (else «Not available.») | full-day types check the whole day, hourly types need both times; `before_id` cursor, limit 1..30 |
| `reservation_create_reservation` | `BookAction::execute()` (already form-free; the panel's `Main::book` calls the same method) with the new optional `$elevatedBypass = false`, so an admin key gets the ordinary rules; the calendar invitation for meetings is the `Reservation` model hook, untouched | one booking, no recurrence, no cancel/edit; INSIDE the fresh-receipt transaction the tool takes `lockForUpdate` on the user row and then the resource row BEFORE any other read (same order as `BookAction`, so the InnoDB read snapshot is taken after the locks and the overlap/quota queries see a competing commit; a plain `findOrFail` first would hide it under REPEATABLE READ), validates the LOCKED user (active, trusted email, `BookingPermission::allows` on its fresh `booking` map) and the type of the LOCKED resource (registered `ResourceType`, active), and derives full-day/hourly and the times from them; a missing, forbidden, unregistered or inactive resource all answer the same «Not available.» before any type-specific requirement is revealed. Only `ReservationRefusedException` (thrown by `ReservationError::throw()` and the long-hold guard; it extends `\Exception`, so every panel `catch (Exception)` is unchanged) becomes a validation error with the rule's own message; every other exception type takes the generic «Something went wrong.» path so an internal error text never reaches the agent. `BookingPermission::allows()` is the one permission predicate shared by the validator, the availability tool and this tool |

The create closure resolves the resource, the full-day/hourly decision and every booking rule (past, notice, quota, conflicts, availability) INSIDE the receipt closure, so a retry with the same `request_id` replays `{id, created_at}` even after midnight or a policy change; a domain `Exception` of the rules becomes a validation error on `reservation` carrying the rule's own message, while a missing resource stays «Not available.».

## FAQ tools (`faq:read` only)

| Tool | Reuses | Caps |
|---|---|---|
| `faq_list_faq` | `FAQ::scopeMatching($search, $category)` (extracted from `Tab\Faqs::faqs()`, same SQL; the panel has no visibility filter, every user sees every entry) | limit 1..30, `before_id` (id order, the panel shows created order), question cut at 300, answer snippet 150, both through `plainText()` |
| `faq_read_faq` | `FAQ::findOrFail` | answer through `plainText()` cut at 4000, flagged |

## Notify (bell) tool (`notify:read` only)

The bell has no module id of its own; `notify` (the automatic mail/SMS service) is the closest existing key, so turning `notify` or `notify:mcp` off hides the tool. `notify_list_notifications` mirrors `UnreadNotifications`: the signed-in user's `notifications()` (already newest first) with `data->format = filament`, `unread()` by default (`unread_only=false` adds read rows, which the user-panel bell does not show), only rows whose `menu_key` prefix (the part before `:`) is in `NotifyModule::BELL_KEY_MODULES` (contacts-controller → contact, channels-controller → channel, posts-controller → announce, reminders-controller → reminder, shared-events → calendar, tasks-controller → taskboard, ths-controller → ths) AND whose mapped module the token may read (`<module>:read`) and has not switched off for agents (`<module>:mcp`) are returned, filtered in SQL (`data->menu_key = 'prefix'` for the bare badge rows the panel bell also shows, OR `LIKE 'prefix:%'` for the nudges), newest first with `id` as the tie-breaker, read in keyset batches of 60 by `(created_at, id)` (at most 20 rounds = the newest 1200 matching rows, no continuation cursor: an inbox with more hidden rows than that can still come back short or empty, and the tool description says so; rows without a date sort last and are reached with an id-only cursor) and cut to the limit AFTER the post-filters, so up to that budget hidden rows do not hide older visible ones; nullable timestamps (`created_at`, FAQ `updated_at`, reservation `created_at`) are serialized null-safe; the individual `shared-events:nudge` rows (not the bare `shared-events` badge, which carries no event text and is kept) are additionally kept only when their event passes `Event::withoutOffModuleSyncs()` AND `visibleTo($viewer)` (a revoked share drops the alert) AND, for a booking- or task-synced event, the key also has `reservation:read` / `taskboard:read` with that module's `:mcp` switch on (a calendar alert is the booking's text, so it needs the booking module's consent); every other row, including those of modules with no MCP module (ads, AI report, correspondence, DMS, gallery, feeds, projects, workflow, reports, suggestions) and rows without a `menu_key`, is DROPPED (least disclosure; a new nudge key must be added to the map together with its module); rows whose `menu_key` is switched off per `tenantOffName` are dropped (after the SQL limit, so a page can be short), the aggregate "N new" folding is NOT applied. Rows: id, title and body through `plainText()`, the `view` action's URL path, read flag, created_at. No cursor (ids are UUIDs). It never calls `markAsRead`, `NudgeService`, `StateService::flush` or any reconcile, and an admin key sees only its own rows.

## Naming and client neutrality

The server version announced in `initialize` is `config('app.version')` (set in `AppServer::boot()`, the same value as the footer and the release list; never a typed number). The server display name is `(config('app.name_en') ?: config('app.tenant')) . ' Agent Access'` (`McpService::serverName()`, set in `AppServer::boot()`, same fallback as the client key; the key is `McpService::serverKey()`, one definition for the server and the Profile card), and the server key in client snippets is `Str::slug(config('app.name_en'))`, falling back to `Str::slug(config('app.tenant'))` when the slug is empty; an env-var name that would start with a digit gets the prefix `MCP_` so it stays a valid shell identifier. Nothing is hardcoded to one tenant, vendor or model: the Profile card lists the generic facts first (address, Streamable HTTP, Bearer header) and then five labelled examples, one convention per provider/use case: command lines for Claude Code (`claude mcp add --transport http`), OpenAI Codex (`codex mcp add --url … --bearer-token-env-var`, the token held in an env var named from the server key, e.g. `WINTERRA_MCP_TOKEN`, read with a hidden `read -rsp 'MCP token: '` prompt so it never lands in shell history; every command-line row is ONE chained line `read -rsp 'MCP token: ' VAR && printf '\n' && export VAR && <client command>`, so a multi-line paste cannot make `read` swallow the next line; Bash/Git Bash only, and Codex must inherit the variable from that terminal) and Gemini CLI (`gemini mcp add --transport http --header`), an `mcp.json` in the Cursor shape, and a config-file row for stdio-only clients (a stdio client launches the command itself, with no prompt or shell expansion): `{"mcpServers": {NAME: {"command": "npx", "args": ["mcp-remote", URL, "--header", "Authorization:${AUTH_HEADER}"], "env": {"AUTH_HEADER": "Bearer <token>"}}}}`. The card opens with a collapsible «راهنمای اتصال» guide (nine steps in five groups; copy lives in `AgentTokenPresenter::guide()`; always starts closed). The card shows ONE client example at a time (a client-only `x-model` select; no round trip, because a request would wipe the one-time token). The one-time token block carries `data-secret` and also lists the header, `mcp.json` and stdio config rows filled with the real token, and the card root removes every `[data-secret]` element on `livewire:navigating` and on `pagehide` (the back/forward cache), so the plain text never lingers in the navigation cache. Shell-history rule: a real token never appears inside a shell command; every command-line row asks for it through the hidden prompt and uses the env var. A never-used live token shows «در انتظار اتصال» (the list polls every 15 s with `wire:poll.15s.visible`, only while one waits, no reveal is open and the tab is visible), a used one «استفاده شده»; the card also has starter prompts, read/write presets, «لغو همهٔ کلیدها» (own `mcpTokens()` only), a revoke dialog that names the token and a «کلیدهای فعال» meter (the create action's cap of 5 stays the only authority). Client flags change between versions: they come from each vendor's docs and the user should check their program's own MCP page.

## Tenancy

Revocation timing: a token's Channel access follows `channel_members`, and a project roster change removes the member through the queued `SyncProjectChannelMembershipJob`, so access to a project-linked chat ends when that job runs, exactly like the UI. Revoke the token itself for an instant cut.

`mcp` is a standalone unregistered tenant key (no `config/modules.php` entry); unlisted = ON. `channel:mcp` works like `contact:mcp`. It is the master switch (route, Profile tab, token creation, expiry badge). Each module's tools have their own switch `<module>:mcp` (`'contact:mcp' => false`), also unregistered and never a `views` entry (views drive the selector pills). `tenantOff('contact:mcp')` is also true when `contact` is off (the check tests the part before the colon), so hiding a module turns its tools off with no `with` line. A tenant that turns off every module's `<module>:mcp` should also set `mcp` off, or the tab shows with nothing to select. See `config/tenants/tenantPattern.md`.

## Known follow-ups

- `FetchThreadAction` is not yet adopted by Contact `Main::messages()` (chat refactors need a fresh owner request).
- The two-leg `FORCE INDEX (idx_sent_covering)` query is duplicated across Contact actions.
- The edit window 600 is duplicated from `Main` (`EditMessageTool::EDIT_WINDOW_SECONDS`); a parity test guards it.
- `FetchContactsAction` eager-loads `profile.department`/details and an occasion aggregate the tools do not need (acceptable at limit 30).
- Done: expired tokens are pruned daily by `sanctum:prune-expired --hours=24` (03:25, `routes/console.php`). Deactivating a user is refused by the gate (`isActive()`), but a password change does NOT invalidate tokens: it is not a substitute for revoking a stolen token, so revoke the token itself (whether to revoke all tokens on password change is an open product decision).
- Expiry badge (a badge, not a nudge): a live token with 6 days or fewer left (`User::MCP_EXPIRY_NOTICE_DAYS`, `expiringMcpTokenCount()`) shows the app's standard red dot (`<x-ui.notification-badge />`, `AgentBadge`, `app/Services/Menu/statePattern.md`) on the main-menu «پروفایل» tile and on the Profile «دستیار» tab, plus the text badge on the token row; no «!» or count pills (owner call). Off with the `mcp` tenant switch; revoke/revoke-all flush the menu state, and prune needs no flush (it only removes tokens expired 24 hours before).
- The write budget is spent before validation and on replays.
- Bad-token requests are throttled only after auth (one token lookup each).
- Deploy: before the first production migrate run `SELECT COUNT(*), COUNT(DISTINCT id), COUNT(DISTINCT token) FROM personal_access_tokens`; the repair adds a primary key and a unique index and aborts on duplicates. The card copies `url('/mcp')`, so before issuing tokens on production set `TRUSTED_PROXIES` correctly, run migrate, then `php artisan config:clear` and rebuild the route/config caches, and finally open the card and confirm the displayed address starts with the public `https://` domain.
- Sanctum tokens are reserved for MCP in this app. If another Sanctum use appears, add a discriminator (token name prefix or a column) and move `User::mcpTokens()` onto it.
- Search pair-scoping is proven by a SQL-binding test, because FULLTEXT cannot see uncommitted rows in a transaction test.

## Tests

`tests/Feature/Services/McpServiceTest.php`: one master file, array cache and limiter, real `/mcp` route tests (including the 31st-call 429 throttle) and a drift guard that every tool ability starts with its module key. Run only this file plus the affected Contact tests.
