# Open related public pages and emailed actions

Visitors can reach district and organization pages and use public contribution links. Recipients can act on fixture email links.

## Sub-features

- Open a custom charter, district, organization profile or debate widget.
- Open the rejected-contributions page from a project.
- Use a fixture moderation or unsubscribe token and check invalid-link behavior.

## How to get to it (user POV)

- Open `/pages/charte`, `/project-district/premier-quartier`, `/profile/organization/giec` or a debate widget. For trash use the link from the Croissance consultation. For action links use a fixture email.

## Driving it with Cypress

Use a disposable stack with seeded public records, `project_trash` for rejected contributions and fixture email tokens.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/publicPages/publicNextRoutesSmoke.cy.ts,e2e/frontOffice/publicPages/tokenRoutes.cy.ts` from `cypress/`. Require visible `#charter-page`, `#district-page` and `#organization-page` on their local routes, and use `#trash-link` to open the project's rejected-contributions page.
- Check the known debate widget renders and the unknown ID returns not found. Use the fixture moderation and unsubscribe links and check each success, invalid or used-link result.

## Gotchas

- Keep complete action URLs and tokens out of evidence. A smoke check of a page shell does not establish each linked record's visibility.
