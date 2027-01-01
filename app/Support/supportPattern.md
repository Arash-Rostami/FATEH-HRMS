# Access policies and upload names

## Rules

- These classes are static and framework-light. Every screen, action, bulk path, report, calendar, badge and the admin panel asks them. Never a hand-rolled check.
- Authorization lives here. Lifecycle lives in model hooks (`Task::booted`, `TaskDetail`, `Project::booted`). Metrics live in `App\Services\ProjectTask\TaskMetrics`.
- A new "who may do X" question becomes a policy verb here first. Every caller uses it: Livewire action, Kanban, bulk action, Filament page or action, search. A Filament action also needs the panel's `update` permission (`filamentPattern.md`).
- Never read `settings.deadline`, `sla`, `labels` or `auto_archive_days` directly. Go through the charter.
- Keep policies side-effect free and query-light. They run per card. Use already-loaded relations (`relationLoaded('project')`, `detail`) and `CycleLinkResolver::prime` for the cycle flag.

- Open the verb table below only for the policy you are editing.
- Task rights call `canManageTasks`; member and department rights call `canManageAudience`.
- `canMove` ignores "archived" on purpose: changing the status of an archived done task is the reopen path.
- Agent/MCP ticket reads call `TicketAccessPolicy::canView` with `elevatedBypass: false`.
- `canPost` fails closed; it and `Channel::scopeWritableBy` read the one `POST_ROLES` constant.
- Every channel membership, type, admin, delete or leave Action re-checks the policy; Blade only displays.
- The Launchpad file route re-checks `canView` on every request; never cache it.
- Give `FormAccessPolicy` a fully loaded user: a partial select or a profile without `employment_status` skips the staff check.
- The form data feed matches its token ability literally (never `can()`), and the issuer passes `canExport` on every request.
- Uploads are named with `FileNamer` (not profile files or chat attachments); never rename or rewrite stored paths.

## Story

2027-01-02 (moved from Rules): Do not put these back here: `CorrespondencePdf` and `CorrespondenceFonts` live in `app/Services/Correspondence/`; `ProjectCharter` lives in `app/Services/ProjectTask/`; `FaultTolerantGlobalSearchProvider` lives in `app/Services/Search/`; `FilamentPanelCustomizer` lives in `app/Providers/Filament/`.

Files, each with its verb table below: `TaskAccessPolicy`, `ProjectAccessPolicy`, `TicketAccessPolicy`, `SuggestionAccessPolicy` (review-stage gate, unchanged), `AiReportAccessPolicy`, `CorrespondenceAccessPolicy`, `LockPolicy` and `TopPositionPolicy`, `ChannelAccessPolicy`, `LaunchpadAccessPolicy`, `TasksheetAccessPolicy`, `FileNamer`.

## 1. `TaskAccessPolicy` (final, all static, user nullable -> false)

Roles it knows: creator (`user_id`), assignee (`assigned_to`), collaborator (`task_details.collaborators`), accountable (`task_details.responsible_user_id`), project owner (via `ProjectAccessPolicy::canManageTasks`).

| Verb | True for |
|---|---|
| `canView` / `canReply` | creator, assignee, collaborator, accountable, or anyone who can see the task's project (so project members and the project owner see AND reply to task comments) |
| `canChangeStatus` / `canEdit` | not a ticket mirror task, and worker (assignee; creator when unassigned; project owner) or collaborator — collaborators CAN move status |
| `canMove` (2026-11-30) | `canChangeStatus` AND not approval-frozen for this user (`isFrozenFor`): the one verb behind `UpdateTaskStatusAction`, `ReorderTaskAction` and `CyclePriorityAction` and the Project task modal read-only flag (`Project/Main::openEdit`) (the last also refuses archived tasks). It deliberately does NOT look at «archived»: changing the status of an archived done task is the reopen path (`clearArchiveOnStatusChange`, pinned by `test_reopening_an_archived_task_clears_archived_at`) |
| `canReassign` | worker; or the accountable taking it for himself |
| `canMoveProject` | creator or project owner, and not cycle-locked |
| `canDelete` | not a ticket mirror task, creator or project owner, and not cycle-locked |
| `canArchive` / `canUnarchive` | creator, assignee or project owner; archive additionally needs `done` and not pending approval |
| `canUndoAssignment` | the creator who delegated it away |
| `canApprove` | project owner (or any admin-panel session); the accountable only when the project owner is not `isVisibleOnBoard()` (none, inactive, guest or terminated — the same eligible-owner rule as `TaskNudge`) |
| `assignableIds` / `assertAssignable` | people allowed on a task: the project's charter roster when it has a project, else `User::visibleOnBoard()`; `assertAssignable` throws a `ValidationException` (also called from `Task::saving` and `TaskDetail::saving`, so every writer is covered) |

Cycle lock (`Task::isCycleLocked()`): the CURRENT step task of an ACTIVE cycle can be neither deleted nor moved to another project; past-step tasks stay free. Ticket mirror tasks (`ticket_id`) are locked to the ticket (`Task::guardTicketLock`); only `Task::syncingFromTicket()` bypasses it.

## 2. `ProjectAccessPolicy`

`canView` (= `Project::isVisibleTo`), `canManageAudience` (project owner OR an admin-panel session), `canUseTemplate` (template owner OR an admin-panel session; both share one private `inAdminPanel()`), and `canManageTasks` (alias of `canManageAudience`, added 2026-10-09 — the owner's task powers: create/take/reassign/reopen/archive/delete/approve and move tasks of his project). Call `canManageTasks` for task rights and `canManageAudience` for member/department rights so the two can diverge later without a sweep.

## 3. `TicketAccessPolicy`

`canView($ticket, $user, $elevatedBypass = true)` (elevated roles, requester, assignee, or a HEAD of the target department — heads see every department ticket in any status; the MCP `ths_read_ticket` tool passes `elevatedBypass: false` so an agent key never gets the blanket admin/developer view), `canReply` (view and not closed), `canAssign` (requester only if he is a head; elevated or head otherwise), `canWithdraw` (requester, open/in-progress), `canReroute` (not closed; elevated or head), `canRelease` (the assignee of an in-progress ticket, or a head of its target department), `canSetEffectiveness` / `canClose`. A closed ticket is FINAL: it cannot be reopened or reassigned (`Ticket::saving` throws), withdrawn tickets never ask for a rating. "Head" = `User::isHeadOfDepartment` (ties-aware, cached — modelPattern Tier V). **Free assignment (2026-10-29):** while the target department's `free_assignment` flag is on, its current members (`isVisibleOnBoard()`: active, non-guest, not terminated; never the ticket's requester) ALSO pass `canView`/`canAssign`/`canReroute` for OPEN tickets targeted at it — and only those three verbs (`isFreeDepartmentMember` gate: same dept, no queries); `canRelease`/`canSetEffectiveness`/`canClose`/`canWithdraw` stay untouched, so a member loses every power the moment a colleague claims the ticket (`canReply` follows transitively from `canView` while the ticket is open — accepted, see thsPattern rule 22). `Ticket::scopeActionableBy` mirrors the gate, so every pool row passes `canView`.

## 3b. `AiReportAccessPolicy` (final, all static, user nullable -> false)

`canView` (the owner always, even when inactive; otherwise the report must be `active` AND the viewer an elevated role or an active recipient of a SAVED + ready report), `canGenerate` (`isVisibleOnBoard()` user AND `ReportAiService::isConfigured()`), `canRefine` (owner, `active`, ready or failed), `canSave` (owner, ready), `canShare` (`canSave` AND `active`), `canRename` / `canRevert` (`canSave` AND `active` AND no recipients - a shared or inactive report is frozen), `canDelete` (owner, not generating), `canToggleActive` (= `canDelete`). The presenter's permission helpers only delegate here. See `app/Livewire/Dashboard/AiReport/reportPattern.md`.

## 3d. `CorrespondenceAccessPolicy` (final, all static, user nullable -> false)

`hidesSubjectFrom($letter, int $viewerId)` (2026-11-30; takes the id, not a User, because the search resource only has `me()`; id 0 fails safe by hiding: the one «subject hidden from non-authors» rule: classification not normal AND the viewer is not the author; used by `Main::hideSubject`, the reply chip and the global search title/subtitle; the nudge and registry-only view mask without the author exception on purpose), `canView` (live user + letter not trashed; the author always; anyone else only when the status is not draft-like/saved AND they are in `recipients` or hold a `parties` entry), `canEdit` (author while draft-like/saved/rejected; an `approver` party while `shared`), `isAuthor`, `partyOf`, `isRegistry` (active user with `extra.admin.correspondence_registry` truthy — the admin toggle «مسئول ثبت نامه‌های دریافتی»), `canRegistry` (a clerk may open, metadata-only, a letter in `CorrespondencePresenter::REGISTRY_STATUSES` she cannot otherwise view), `canSteward` (author, or a clerk on a normal-classification letter / one she can view: wet-sign steps and manual delivery). The presenter, the `*LetterAction` classes and `Letter*` support classes, `GenerateAction`, Search and the PDF controller all ask here; `LetterFlow::run` re-asks on the locked row. See `app/Livewire/Dashboard/Correspondence/correspondencePattern.md` §4.

## 3e. `LockPolicy` and `TopPositionPolicy` (final, all static; admin-panel module locks, 2026-11-12)

`LockPolicy`: `blocks($module)` (kill switch, developer and top executives never wait, no key rows = open, else the session fingerprint must match one key), `remember($module, $lock)` (stores the unlock; a record lock stores under `locks.{module}:{id}`), `blocksRecord($module, $record)` and `lockedRecordIds($module)` (the per-record twin: channel-owner keys; the record's `owner_id` is exempt), `isHolder`, `manages($user, $slot)` (both thin forms of `Lock::slotFor`), `lockedKeys()`, `lockableModules()` (admin resources that are not tenant-off, minus `permission`; memoised per request), `flush()`. `TopPositionPolicy`: `isLocked($position)` for chairman/ceo and `mayAssign($actor)` (developer or no actor). Full rules: `app/Services/Lock/lockPattern.md`.

## 3f. `ChannelAccessPolicy` (final, all static, user nullable -> false; 2026-11-17)

`role(?Channel, ?User)` (`owner` via `owner_id` first, else the `viewer_role` attribute when the channel was loaded through `withViewerRole`, else one `channel_members` PK lookup), `isOwner`, `isAdmin`, `canPost` (the owner or a role in `POST_ROLES` = member, admin; the read-only «همراه» `viewer` and any unknown role fail closed; also the `post` key of `abilities()`, channelPattern §29; `Channel::scopeWritableBy`, the SQL gate of the Channel/Messaging Actions, reads the SAME `POST_ROLES` constant, pinned by `ChannelTest::test_can_post_and_the_writable_by_scope_agree_for_every_role_and_share_one_role_list`), `canPromote(Channel, ?User $target, ?bool $linked = null)` (2026-11-30; `$linked` lets a table pass the channel link answer it computed once so rows do not each query it; the verb itself `loadMissing`s the target `profile:id,user_id,employment_status` so a bare `User::find` can never fail open on a terminated member: channel not project-linked AND the target `isVisibleOnBoard()`: the rule the user panel's `SyncChannelAdminsAction` applies in SQL (`visibleOnBoard()` + `canManageAdmins`) and the Filament members «تغییر نقش به مدیر» action now applies per row, so staff can no longer make a guest, a terminated member or a project-chat member a channel admin; demoting stays unrestricted), `canManageMembers` (owner or admin), `canChangeType` (manage + not project-linked), `canManageAdmins` (owner + not project-linked), `canSetKey`, `canDelete`, `canLeave` (everyone but the owner), `abilities()` for views. Every membership/type/admin/delete/leave Action re-checks it; Blade only displays (the channel key keeps `Lock::ownsRecord`, so `canSetKey` is display-only). See channelPattern §26.

## 3g. `LaunchpadAccessPolicy` (final, all static, user nullable -> false; 2026-11-17)

`canView` (active user + row not trashed; the owner and elevated roles always, an audience member only while `status()` is `live`/`soon`; any active user while it is `live`/`soon` when the row is public, `settings['public'] === true`, see `launchpadPattern.md` §7), `canCreateIn` (`isVisibleOnBoard()` user; elevated, or the given department is their own), `canManage` (owner or elevated — the replace and delete levers), `workspaceBlock` (null only for a viewable row that is not `inactive`/`scheduled`/`expired`), `token(Launchpad, User)` / `tokenUser(int, string)` (the `{uid}-{exp}-{sig}` HMAC-SHA256 path token the outside-auth file route accepts — anchored-regex parse, `hash_equals`, TTL `launchpad.token_ttl_minutes`; why a path token and not a session route: `app/Livewire/Dashboard/Launchpad/launchpadPattern.md` §3). `Main`, the create/delete Actions, the hero-deck slide and `LaunchpadFileController` all ask here; the file route re-checks `canView` on every request (no cache, instant revocation). See `app/Livewire/Dashboard/Launchpad/launchpadPattern.md`.

## 3h. `TasksheetAccessPolicy` (final, all static; 2026-12-15)

`seesInactive(?User)` (admin or developer: may open an inactive subject, so `Main::mount()` 404s every other viewer for a subject that is not `visibleOnBoard()`, their own sheet excepted) and `canView(User $subject, ?User $viewer)` (self, then admin/developer, then the subject's managers from `TasksheetShareService::managersFor`; a null viewer is denied). Called by `Main::mount()` (403, skipped for the signed read-only share link) and re-checked inside `ExportTasksheetAction::execute()` whenever a viewer is passed (`Main` always passes `auth()->user()`; the null-viewer call is the internal/test path).

## 3i. `FormAccessPolicy` (final, all static, user nullable -> false; 2026-12-30)

Every verb passes one `actor()` gate: module off, inactive, guest or terminated (developers included) is false. `canBuild` (`form` create or update; reads no answers), `canViewForm` (`form` view, with admin panel access and inside the pilot; the publish bell's link), `canEditForm` (`form` update; publish, withdraw, close and open), `canApprovePublish` (a form waiting for this person's publish approval and not requested by them; `Form::waitingForPublishApproval` mirrors it), `canViewResponses` / `canExport` (`form_submission` view; there is no `export` ability), `canManageResponses` (`form_submission` update), `canFill` (the same query as `Form::availableTo`), `canView` (owner, developer; a never-submitted draft nobody else; a cancelled report then only a responses manager; otherwise an approver or a response viewer), `canDecide` (submitted, not own, in `awaiting`, or a responses manager while a seat is the sender or an inactive user). `vacantSeats` (not a permission check: the awaiting ids that are the sender or not an active user), `clearableSeats` (the seats one approve may remove: own, plus vacant ones for a responses manager; asked by the Action and by `FormSubmission::transition`), `canReturn` (submitted, not own, an awaiting seat or a responses manager), `canReopen` (approved, not own, responses manager), `canCancel` (not a draft or already cancelled, not own, responses manager; discarding an own draft does not ask it), `canAllowLateDate` (a published non-template root; responses manager, never for oneself), `canResubmit` (own returned report while the form is still addressed to the person; `FormSubmission::waitingFor` limits its returned branch the same way). Pass it a fully loaded user: a partial select or a `profile` without `employment_status` skips the staff check. Data feed (`/api/forms/{form}/feed`): a Sanctum token whose only ability is `feedAbility($rootId)`, matched literally (never `can()`, which honours `*`), checked by `FormFeedController` with `findToken`; `isFeedToken` makes every `auth:sanctum` route refuse it (`Sanctum::authenticateAccessTokensUsing` in `FortifyServiceProvider`) and `User::mcpTokens()` ignores it. The issuer must still pass `canExport` on every request.

## 5. `FileNamer` (2026-10-14) — the one upload-naming standard

`FileNamer::prefix()` = `strtoupper(config('app.tenant'))` (the `config/tenants.php` array key, never a hardcoded brand). `FileNamer::stored($module, $file)` returns `{PREFIX}-{MODULE}-{Ymd}-{random12}-{time}.{ext}` with the ext mime-guessed (`extension()`, client ext only as fallback) — the variables are defined first, the return composes them, and callers pass it as the `$fileName` closure of `storeAttachment()`/`storeAttachments()` (resolved BEFORE `storeAs()`, per livewirePattern.md's metadata-before-store rule) or from a Filament `getUploadedFileNameForStorageUsing`. `FileNamer::download($ext, ...$parts)` builds the ASCII-safe name a user receives (`PERSOL-CODE-v2-excel-2.xlsx`), derived at serve time so old files get it too. Adopted by DMS (prefix only — `DmsFormPresenter::forgeFileName` keeps its own variable block plus slug), THS, release request, report, suggestion, task, resource, feed, gallery, post, link, onboarding. Deliberately NOT applied to profile docs/images and chat attachments; other private uploads (form files, `StoreFormFileAction`) are named by it, as grade 3 requires. Never rename or rewrite stored paths: old records keep their old names.
### Notes

On 2026-11-10 the PDF helpers, the charter, the search provider and the Filament customizer left this folder. The homes are in the rules above. Do not look for them here.
