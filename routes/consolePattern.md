# Scheduler — `routes/console.php`

## Rules

- Every scheduled task lives in `routes/console.php`. No Kernel, no provider, no Horizon schedule. Timezone is `Asia/Tehran`. Cron runs `schedule:run` every minute. Tasks run serially on one scheduler host.
- Nothing shares 00:00. Each daily task has its own minute. Hourly tasks sit at :00, :15 or :45, and no two share a minute.
- DB prunes (01:10 through 03:25) finish before the file sweeps (03:35, 04:05, 04:35). Everything lands before 06:00. No daily task shares a minute with an hourly task.
- `withoutOverlapping()` on every task. The three hourly tasks use `withoutOverlapping(55)`, so one killed run costs at most one missed hour. `focus:send-summary` uses `withoutOverlapping(5)`: the default lock lives 24 hours, and one crash would otherwise silence a per-minute command for a day.
- The seven destructive tasks log `schedule failed: <command>` on failure: the six DB prunes, including `sanctum:prune-expired`, plus `storage:prune-tmp`. The launchpad planner is not one of them. Other tasks self-report or are not destructive. Those log lines are the hook if alerting is added later.
- `when(fn () => !tenantOff(...))` gates the taskboard sweep, the reminder sweep, `launchpad:refresh-plan`, and `focus:send-summary` (contact or channel on). Prunes are not tenant-gated. `livewire-tmp` is global.
- No `onOneServer()` until a second scheduler host exists. No `runInBackground()` except `presence:reset-stale`, whose re-pass can sleep 2 minutes. `model:prune` gets it only if it ever exceeds a minute.
- `reminders:sweep-due` stays at :00. Its windows are sliding (`due_at <= now()` and `due_at > now() - 1 day`). Delivery is idempotent. It is a safety net behind each reminder's own due job. Tests call the command, not the schedule time. Do not move it without re-reading `ConsoleCommandsTest`.
- The time table and the temp sweeper are below. Open them only when you change a schedule line.
- `storage:prune-tmp` never walks a disk: it deletes only the top level of `filesystems.tmp_prune.roots` plus Livewire's own `livewire-tmp` inbox appended in code; a module whose temp files must outlive the request adds one root entry there (AI Report is the one example), anything parked outside these roots is unreachable and unswept.
- Prune-tmp deletion is age-only (mtime, default 24h) and whole-unit: a folder with one fresh file inside is kept, never a partial delete. Write temp files by copy (`storeAs`/`put`), never by rename or move-in — a moved-in file keeps its old mtime and is swept early.
- PruneTmpStorage never follows or deletes symlinks: a symlink unit is kept, a symlinked root is refused.
- `launchpad:refresh-plan` (`Schedule::call` → `RefreshLaunchpadAction::plan()`) only queues delayed `RefreshLaunchpadJob`s, never calls an API itself, and `config('launchpad.refresh.limit')` stays at 43 or lower so its dispatch window closes before the :45 hourly task.

## Story

### Times

| Time | Command | Kind | Failure log |
|---|---|---|---|
| 01:10 daily | `model:prune` | DB prune (prunable models, per-row) | yes |
| 01:40 daily | `queue:prune-failed --hours=720` | DB prune (failed jobs table) | yes |
| :45 hourly | `suggestions:auto-resolve-stale` | workflow reconcile | — |
| every minute | `focus:send-summary` (`when` contact or channel on) | queues one summary job per user whose `focus_until` passed in the last 5 minutes (so two missed scheduler minutes still catch it) and who has contact/channel push on; the JOB (not the command) drops a deactivated or re-focusing user and one whose unread count is 0 (dedupe key set only after a successful dispatch, kept 15 minutes; no-op without VAPID; a scheduler outage longer than the 5-minute window loses the summaries of users whose focus ended during it, by design) | yes |
| 02:05 daily | `notifications:prune-stale` | DB prune (nudges older than N days + nudge rows of deactivated users) | yes |
| :15 hourly, 06:00–22:16 | `tasks:sweep-overdue` | task overdue nudges (`when` tenant) | — |
| :00 hourly | `reminders:sweep-due` | due reminders — email/SMS send | — |
| 02:35 daily | `tasks:archive-stale-done` | workflow | — |
| 03:05 daily | `edges:prune-stale` | DB prune (edge toasts) | yes |
| 03:15 daily | `reminders:prune-completed` | DB prune | yes |
| 03:25 daily | `sanctum:prune-expired --hours=24` | DB prune (expired Sanctum/MCP agent tokens, 24 h after expiry) | yes |
| 03:35 daily | `exports:prune-old` | file prune (Filament exports) | — (prints own counts) |
| 04:05 daily | `presence:reset-stale` | presence reset (chunked, deadlock-retried — 2026-12-21: plucks ids, updates in id-ordered chunks of 50, each in `DB::transaction(fn, 3)`; a failed chunk logs and, if anything remains, the whole pass re-runs once after 2 min, then exits FAILURE + `Log::warning` — a bulk users-table UPDATE never collides head-on with the 3-min `touchLastSeen()` writes again; `runInBackground()` so the 2-min re-pass never delays the sequential scheduler) | — |
| 04:35 daily | `storage:prune-tmp` | file prune (temp uploads; see below) | yes |
| 05:01 daily | `launchpad:refresh-plan` (`Schedule::call`, `RefreshLaunchpadAction::plan()`, `when` tenant `launchpad`) | job planner: one query, queues one delayed `RefreshLaunchpadJob` per due Launchpad item, never calls an API itself | yes |

`launchpad:refresh-plan` sits at 05:01 so it does not collide with the hourly :00 task. Queued jobs run delayed 1, 2, 3… minutes. `limit` stays at 43 or lower so the window closes before :45. `config('launchpad.refresh.at')` drives the time.

### `storage:prune-tmp`

`app/Console/Commands/PruneTmpStorage.php`. One generic daily command for all temp files, not per-module.

**Why these two roots and nothing else.** Every file-upload form in the app parks its temp copy in Livewire's shared `livewire-tmp` inbox before the file moves to its final home; the command appends that root automatically in code (disk and path read from Livewire's own config, so they cannot drift). AI Report is the only module whose files must outlive the request (the worker reads them minutes later during the provider call), so it stages under `ai-report/tmp/{id}` — the one entry in `filesystems.tmp_prune.roots` (config `['disk', 'path']` pairs; a future module with the same need adds one line). Everything else in storage is a kept attachment on other disks/paths and is **structurally unreachable** — the command never walks a disk, only the top level of its allowlisted roots.

**Deletion rule (age-only, no DB).** A unit (top-level file or folder) is deleted when nothing inside it has been modified for `filesystems.tmp_prune.hours` (default 24); a folder is kept whole if any file inside is fresh — never a partial delete. Age is mtime-only: **write temp files by copy (`storeAs`/`put`), never by rename or move-in** — a file renamed or moved into a temp root keeps its old mtime and could be swept early (ctime cannot be used instead: the tests age files with `touch()`, which cannot backdate ctime). 24h is ~288x the real need: `GenerateReportJob` has `tries = 1`, `failed()` and its `finally` delete the folder, a refine stores new files (a file landing mid-run still keeps the unit: touched entries fail their delete-time mtime re-check, and a folder that gained one cannot be removed while non-empty), and Livewire itself already deletes inbox files older than a day on every finished upload — this command only adds the sweep for uploads that never complete.

**Safety guards (all in `safeRoot`/`sweep`/`inspect`/`unlink`).** Roots that are empty, `.`/`..`, symlinked (any parent segment), non-local-driver, unknown disks, tmp-less paths, or resolve outside their disk root are refused — counted invalid, error printed, run continues with other roots, overall exit FAILURE. An unreadable root counts as failed without aborting the remaining roots or the summary line. A symlink unit is kept (counted "skipped"), never followed or deleted (and `remove()` re-checks `isLink()` after `clearstatcache` right before descending, so a folder swapped for a symlink between the scan and the delete is refused; a Windows junction swap is not detectable this way and is accepted); a folder containing a symlink is kept whole. `hours`/`max` clamp at ≥ 1; at most `max` units per run (default 10000), so a huge backlog drains over nights — or rerun manually. Failures are per-unit: one warning log (`root/basename` only, no absolute paths) and the sweep continues; the summary line reports pruned count, freed MB, kept, failed, invalid.

**Dry run.** `php artisan storage:prune-tmp --dry` walks and decides identically but deletes nothing — use it on a new server before the first real run.

**First-deploy runbook.** Deploy the command + `config/filesystems.php` + `routes/console.php`; `php artisan optimize`; `storage:prune-tmp --dry` should report `0 failed; 0 invalid roots` (any invalid count means a bad config — fix first); then run it for real; `schedule:list` shows `storage:prune-tmp` at 04:35.

**Tests.** `tests/Feature/Console/ConsoleCommandsTest.php`, 14 `test_prune_tmp_*` tests, `Storage::fake('local')` — stale/fresh folders, empty folders, livewire-tmp, outside-allowlist survival, future mtimes, symlinks incl. a folder containing one (skip without privilege), refused roots, missing root no-op, dry run, per-run cap, idempotency.

### Notes

Before 2026-11-06, seven tasks fired together at midnight, including `model:prune` beside the edge sweep and the reminder mail sweep. That is why each daily task now has its own minute. Failure logging was added in that same rebalance.

`reminders:sweep-due` was tried at :01 and :02 and put back at :00 on 2026-11-30. Nothing else in this schedule uses minute 0. A one-minute move would only change which hour-boundary reminder waits.
