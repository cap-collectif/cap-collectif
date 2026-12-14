# Discover projects

Visitors browse participation projects, narrow the list and enter a project's first step.

## Sub-features

- `projects-list` loads active projects from the public directory.
- `projects-filter` searches by title and filters by theme, status or archive state.
- `projects-open` opens an internal project's detail from a result card.

## How to get to it (user POV)

- From the homepage's participatory projects section, follow the link to see all projects.
- Open `/projects` directly or use `/projects?state=ARCHIVED` to open the archived list.
- From the directory, select a project card's title to open its detail.

## Driving it with Cypress and Playwright

Preconditions are a ready stack and a seeded visible `Food project` and `Projet Archivé`. Project visibility depends on the viewer.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/projects/projectsFilter.cy.ts`. After `ProjectsListQuery`, the title search for `food` must produce one `.cap-project-card` for `Food project`. The archive filter and direct archived-list URL must show `Projet Archivé`.
- For the homepage entry and opening a result, use an anonymous Playwright page. At `/` click the visible link in the participatory projects section whose `href` is `projects` or `/projects`. Require `main#projects-page .cap-project-card` to appear. Locate a seeded internal project by its title inside the result card, save the directory evidence, and click its title link. Assert that the same-origin `/project/` URL matches that link and that the destination renders the selected title as a heading. Capture the link, heading and destination URL.

## Gotchas

- The title input is `#search-in-project-list-by-title input`. Wait for the query or the filtered list instead of using a fixed delay.
- External project cards leave the local site. Use an internal project for the detail proof.
- On the first local proof attempt, `/projects` returned HTTP 500 from Next.js's server-side GraphQL request. If that still occurs, capture the failing response and stop the directory journey before asserting cards.
