# Inspect the administration activity log

Administrators can inspect recorded actions and filter the list by keyword or a date range.

## Sub-features

- `activity-list` shows the recorded actor, action and target.
- `activity-filter` narrows the rows by search or date.
- `activity-reset` returns an empty result to the original list.

## How to get to it (user POV)

- Use the Activity log link in the admin sidebar, or open `/admin-next/activity-log`.

## Driving it with Cypress

Use a disposable stack with an administrator and the seeded activity log.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/activityLog/activityLog.cy.ts`. Check the six fixture rows and the first row's target and action after the list loads.
- Search for `question` and confirm three rows remain. Use the suite's start and end date cases, then filter to an empty result and choose Reset filters and search to restore six rows.

## Gotchas

- Counts and timestamps are from the fixture snapshot. Evidence can omit email addresses and IP addresses when the claim concerns filtering.
