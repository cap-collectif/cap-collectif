# Report and moderate contributions

Participants can flag a contribution, and authorized staff can review reports and change a proposal's moderation state.

## Sub-features

- `report-proposal` submits a reason and message.
- `report-review` opens the report and shows moderation actions.
- `proposal-moderate` changes a proposal's status or deletes it.

## How to get to it (user POV)

- On the Rennes proposal detail ending in `/proposals/renovation-du-gymnase`, choose Report.
- In the admin sidebar open Reporting at `/admin-next/reporting`. An emailed report link can open its detail with `?id=…`. Use the proposal's administration page for status changes.

## Driving it with Cypress

Use a disposable stack with seeded proposals and reports. The reporting suite enables the Next.js migration flag.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/proposal/proposalPage.cy.ts`. In its report case use `.proposal__btn--report`, fill `#reportType` and `#reportBody`, then submit with `#report-button-submit`. Check `ReportMutation` and the success toast.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/reporting/reporting.cy.ts`. Open a seeded report after `reporting_Query`, then require the report body and Keep published action after `ReportingModalQuery`.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/moderation/proposalStatus.cy.ts`. From the proposal edit form, save a new status and reopen to check it persisted. The deletion case checks `DELETED` and removed followers.

## Gotchas

- The report detail suite opens a seeded report without moderating it. To prove a joined journey, identify the newly submitted report in the admin view before any fixture restore.
