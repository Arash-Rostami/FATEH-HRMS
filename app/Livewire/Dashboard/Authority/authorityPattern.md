# Authority user panel

- `Main` lists authorities for one department, with search and a focus mode for a single record opened from global search. `perPage` and `homeDept` are `#[Locked]`; the list is capped at 100 rows and grows by 20 through `loadMore`.
- `homeDept` is the department from the user's profile, set on mount. The filter bar's reset shows when the search is filled or `activeDept` differs from `homeDept`, and it clears the search and calls `setDept(homeDept)`, which also exits focus mode.
- Departments are chosen with the shared `x-ui.buttons.tab-selector` (tabs built by `AuthorityPresenter::departmentTabs()`); the old hand-built chip row is gone.
- Each row is a FAQ-style accordion: `rounded-2xl`, surface fill, `shadow-sm`, shared `x-ui.card-bar` on hover, open area on the lowest surface with faint dividers. No row-level fills darker than the page surface.
- Row data (details, approved delegation, badge, co-delegate) comes from `AuthorityPresenter::rowState()`; the view keeps no business logic.
- The two view toggles and the summary/detail switch are desktop only; phones always see the active tab.
