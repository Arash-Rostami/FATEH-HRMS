# Authority user panel

## Rules

- `Main` lists one department, with search and a focus mode for one record opened from global search. `perPage` and `homeDept` are `#[Locked]`. The list caps at 100 and grows by 20 through `loadMore`.
- `homeDept` is the profile department, set on mount. Reset shows when search is filled or `activeDept` differs from `homeDept`. It clears search and calls `setDept(homeDept)`, which exits focus.
- Departments use `x-ui.buttons.tab-selector` from `AuthorityPresenter::departmentTabs()`. Do not hand-build the chip row.
- Row data (details, approved delegation, badge, co-delegate) comes from `AuthorityPresenter::rowState()`. The view keeps no business logic.
- A responsible person who is not `visibleOnBoard()` shows «بدون مسئول». `details` is JSON with escaped Persian, so search it through `Authority::scopeSearch`, never a plain `LIKE`.

## Story

2027-01-02 (moved from Rules): Each row is a FAQ-style accordion: `rounded-2xl`, surface fill, `shadow-sm`, `x-ui.card-bar` on hover, open area on the lowest surface with faint dividers. No row fill darker than the page surface.

2027-01-02 (moved from Rules): The two view toggles and the summary/detail switch are desktop only. Phones always see the active tab.

None.
