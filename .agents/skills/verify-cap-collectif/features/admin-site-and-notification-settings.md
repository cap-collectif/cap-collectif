# Configure global, notification and performance settings

Administrators maintain instance identity, notification metadata and list performance options.

## Sub-features

- Confirm a global organization-name edit after reload.
- Change the fixture notification sender label.
- Save a performance value and check role restrictions.
- Search and toggle one module on a disposable stack.

## How to get to it (user POV)

- Open `/admin-next/global-settings`, `/admin-next/notification-settings`, `/admin-next/performance-settings` or `/admin-next/features`.

## Driving it with Cypress and Playwright

Use disposable fixture settings and administrator/super-administrator roles. Enable the appropriate migration for the Next.js settings routes.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/settings/globalSettings.cy.ts,e2e/backOffice/notificationSettings/notificationSettings.cy.ts,e2e/backOffice/performanceSettings/performanceSettings.cy.ts` from `cypress/`. Save the fixture fields and require each saved state in the page or after reopening. Verify the ordinary role restriction on the performance screen.
- For modules, use the Features page search and switch for a harmless presentation feature. Confirm `ToggleFeatureMutation`, reopen to see the persisted switch and check the public effect. Restore the original feature state.

## Gotchas

- Notification sender metadata does not establish mail delivery. The Cypress feature-flag infrastructure suite exercises a test fixture helper rather than the module UI.
