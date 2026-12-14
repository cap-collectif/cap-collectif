# Search the site

Visitors can search across public content, filter by result type and change the sort order.

## Sub-features

- `site-search-term` submits a query and displays its result count.
- `site-search-kind` filters to a content type or members.
- `site-search-date` changes sorting to date.

## How to get to it (user POV)

- Use the site search icon in the header when enabled, or open `/search` directly.

## Driving it with Cypress and Playwright

Search requires the `search` flag and a seeded Elasticsearch index. Use a disposable fixture stack for Cypress.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/search/search.cy.ts`. Search for `article` in `#search_term` and require `12` in `.search__results-nb` for the Cypress snapshot. The type cases use `input[value=argument]` and `input[value=user]`. The sort case chooses `date` in `#search_sort`.
- On a shared stack, open `/search` in an anonymous Playwright page, fill `#search_term` with `article` and submit its form. Verify the input retains `article`, the result count is shown and `ul.search__results li` has visible items. Capture the count and results after the reload.

## Gotchas

- The result count covers all matches. The page renders only the current page of results. Data outside the reference snapshot can legitimately change the count.
