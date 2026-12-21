# OrgFacts — the single home for org-global facts (2026-12-21)

`App\Services\OrgFacts` (loose file per servicePattern §4g) is where an answer that is **identical for
the whole organization** is computed **once** and shared by every consumer — instead of being re-queried
per user, per request or per heartbeat tick. The exemplar: `PulseService::onlineStamp()` moved the
"who is online" aggregate out of every user's fingerprint into one shared 70s slot (2026-12-21, see
statePattern's Pulse presence part).

## The facts and their consumers

| Fact | Backing | Consumers |
|---|---|---|
| `activeAds()` / `activeAdsMaxId()` | Tier V on `Ad::class` (auto-orphaned on Ad writes), 300s TTL backstop | `ActiveAds` badge indicator |
| `todaysOccasions()` — `[user_id => 'birthday'\|'anniversary']` for today, derived in pure PHP from `Profile::cachedWithDates()` (Tier V, warm from the calendar; no extra slot — only the roster cache is read) | — | `SpecialDays` badge (via `hasSpecialDays()`), Status `todaysOccasions()` |

`Suggestion::cachedAttention($user)` is the per-user counter-example: `attentionRequired()` is
viewer-scoped (CEO vs employee see different verdicts), so it is a **per-user** Tier T slot on the
model (`cachedForUser`), never an OrgFacts method — an org-wide slot would leak one role's badge to
everyone.

## Rules

1. **Only genuinely org-global facts belong here.** A per-user, per-department or viewer-gated answer
   goes on its model (`cachedForUser`, with the viewer argument baked into the key) — never here.
   Personal gates (e.g. SpecialDays' `viewedToday('calendar')`) stay at the consumer, in PHP, outside
   the shared slot.
2. **Classify before adding** (modelPattern Tiers V/T/L) and record the new slot in modelPattern's tier
   list in the same change. Version-key on the writing model where writes bump the version; a TTL
   backstop (default 300s) must always be present for time-driven flips (day rollover, an ad expiring).
3. **Prefer an already-warm shared source over a new slot** — the occasions fact adds no cache of its
   own; it reads the roster cache the calendar already keeps warm.
4. **Tests:** cache is not transactional. The slots here are version-keyed (a row created in a test
   bumps the model version → fresh key), so tests that create data self-heal; tests asserting a flip
   within one method still do a targeted `Cache::forget` first.

## Known drift (accepted)

- A fact can be up to its TTL stale for time-driven flips; write-driven flips are instant (version key).
- Status' occasion list and the SpecialDays badge now use the Carbon-based roster semantics
  (`HasOccasions`), consistent with the calendar grid and Contact's occasion chips; the old
  `DATE_FORMAT('%m-%d')` SQL compare (leap-year Feb 29 only) is gone. Two edges follow: Feb-29
  birthdays follow Carbon's non-leap remap, and a same-day hire no longer shows as an anniversary on
  day one (`isAnniversaryToday()` requires `start_date < today()`) — the occasion modal's first-day
  welcome branch (OccasionComposer) still covers them.
