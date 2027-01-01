# Ads user panel

## Rules

- `Main` is lazy and read-only. It opens on active ads. Status accepts only `active` or `archived`. The control is `x-ui.forms.radio`. Changing status, resetting the filter, or editing search exits single-ad focus.
- Search matches the trimmed query on position, skill, and certificate. `0` is searchable. Status counts ignore the search and use Persian digits.
- Global search opens the card through `FocusOnRecord`. Shared details and close buttons move focus to the visible face. The hidden face is inert, including its copy controls. The back face shows the full position title.
- The grid loads 12 at a time with `x-ui.buttons.load-more`, fetches one extra row, and sorts by creation time then ID. Search, status change, and clearing focus return to the first batch.

## Story

2027-01-02 (moved from Rules): `AdPresenter` owns `isFresh()` (48 hours), `extraFields()`, and `enterDelay()`. The grid only prints values. Card entry staggers by 50 ms up to 250 ms.

None.
