# Manage redirect rules and custom code

Authorized staff can create redirects and version custom site markup.

## Sub-features

- Create a short URL and an explicit redirect.
- Verify status and Location, including edits and duplicate-source rejection.
- Save inert fixture markup and restore a previous version.

## How to get to it (user POV)

- Open `/admin-next/domain-url` or `/admin-next/custom-code` in Parameters.

## Driving it with Cypress and Playwright

Use a disposable stack and the super-admin fixture for redirects. Choose a unique local source path and same-site destination.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/domainUrl.cy.ts` from `cypress/`. Exercise short links and 301/302 redirects. Verify the first response's status and Location without following it. After deleting the fixture, the source path should return 404.
- For custom code use inert fixture markup, save to create a revision, reopen history and restore the previous version. Verify the active revision and public page output.

## Gotchas

- A cache can mask a changed redirect. Capture the first response and avoid stale cached results. Do not insert tracking scripts or external requests into the custom-code fixture.
