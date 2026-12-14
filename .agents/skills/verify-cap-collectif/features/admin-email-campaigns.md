# Draft an email campaign and choose recipients

Staff can prepare a campaign and select a saved mailing list before sending.

## Sub-features

- Open campaigns and create a draft.
- Select a fixture sender and recipients, then reopen the saved draft.
- Browse saved mailing lists and match a list to the draft's recipient choices.

## How to get to it (user POV)

- Open Emailing → Campaigns at `/admin-next/emailing-campaigns`, or Mailing lists at `/admin-next/mailing-lists`.

## Driving it with Cypress and Playwright

Use a disposable stack with `emailing` enabled and a seeded recipient list.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/emailing/emailing.cy.ts` from `cypress/`. Choose the fixture sender and `liste Solidarité COVID-19`. Save and check `UpdateEmailingCampaignMutation`, the draft toast and the draft in the campaign list after search.
- Open Mailing lists, wait for `MailingListsPageQuery`, and filter using `#search-mailing-list`. Verify the named fixture list can also be chosen in the draft form.

## Gotchas

- The campaign suite saves a draft. It does not send an email. Keep scheduled or actual sending on a fixture-only environment with a configured mail sink.
