# Filter the participation dashboard

Authorized staff can inspect participation metrics for a project and time range.

## Sub-features

- Load project-scoped participation metrics.
- Change project and dates and confirm the dashboard refreshes.
- Check the administration entry point for a project owner.

## How to get to it (user POV)

- Open Analytics in the sidebar at `/admin-next/dashboard` as a fixture administrator.

## Driving it with Cypress and Playwright

Use Cypress with disposable fixtures. For the dashboard content check, choose a seeded project and range with known fixture activity and a fresh authenticated Playwright context.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/projectOwner/dashboardRights.cy.ts` from `cypress/`. Check the project owner's Administration entry and the legacy `/admin/dashboard` redirect to `/admin-next/projects`.
- As a fixture administrator, open `/admin-next/dashboard` and wait for `DashboardContainerQuery`. Select a fixture project and range and verify the displayed filters agree with the URL and the refreshed metric view. Test an empty range separately.

## Gotchas

- Some traffic metrics depend on an external analytics provider. Use the fixture-backed participation counts to check project/date scoping. The route/role Cypress spec does not assert metrics.
