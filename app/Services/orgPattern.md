# OrgFacts

## Rules

- `App\Services\OrgFacts` is the only home for an answer that is identical for the whole organization. Compute it once. Do not re-query it per user, per request, or per heartbeat.
- A per-user, per-department, or viewer-gated answer goes on its model (`cachedForUser`, viewer in the key). Never here. Personal gates stay at the consumer, outside the shared slot. `Suggestion::cachedAttention($user)` is the counter-example: an org-wide slot would leak one role's badge to everyone.
- Classify V/T/L before adding a fact, and record the new slot in modelPattern's tier list in the same change. Version-key on the writing model. A time-driven fact (day rollover, an ad expiring) always has a TTL backstop (default 300 seconds). It may be that stale. A write flips it at once.
- Prefer an already-warm source over a new slot. `todaysOccasions()` reads `Profile::cachedWithDates()` and adds no cache of its own.
- Current facts: `activeAds()` / `activeAdsMaxId()` (Tier V on `Ad`, 300-second backstop, `ActiveAds` badge); `todaysOccasions()` (today's birthday or anniversary map, `SpecialDays` badge and Status).
- Occasions use the Carbon roster (`HasOccasions`), the same semantics as the calendar grid and Contact chips. Do not bring back a `DATE_FORMAT('%m-%d')` compare. Feb 29 birthdays follow Carbon's non-leap remap. A same-day hire is not an anniversary (`start_date < today()`). The occasion modal's first-day welcome still covers that hire.
- Tests: these slots are version-keyed, so creating a row self-heals. A test that asserts a flip inside one method still calls `Cache::forget` first.

## Story

`PulseService::onlineStamp()` is the shape to copy: one shared slot, not a per-user fingerprint. See statePattern's Pulse presence part.
