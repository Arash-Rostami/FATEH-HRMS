# Ads user panel

- `Main` is the lazy, read-only listing. It defaults to active ads and accepts only `active` or `archived` as status filters. The status control is the shared `x-ui.forms.radio` (counts inside the option text); changing it runs `updatedActiveFilter()` and the filter reset calls `setFilter()`, both exiting single-ad focus. Editing the search also exits focus.
- Search checks the trimmed query against the position, skill, and certificate. `0` is a searchable value. Status counts reflect the full listing, independent of the current search, and display Persian digits.
- The global search result opens the matching card through `FocusOnRecord`. The shared details and close buttons move focus to the visible face. The hidden face is inert, including its copy controls. The back face shows the full position title.
- Card entry animations are staggered by 50 ms up to 250 ms. The grid loads 12 ads at a time with the shared `x-ui.buttons.load-more`. The query fetches one extra row to decide whether to show the button, and sorts by creation time and ID for stable ordering. Search, status changes, and clearing a focused ad return to the first batch.
- `AdPresenter` (passed as `$presenter` from `Main::render()`) owns the card view logic: `isFresh()` (48 hours), `extraFields()` (filled pairs, tags stripped) and `enterDelay()`; the grid only prints values.
