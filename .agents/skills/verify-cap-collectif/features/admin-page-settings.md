# Configure public page copy and contact forms

Administrators can edit localized page content and maintain the forms visitors see on the Contact page.

## Sub-features

- Edit localized Login, Cookie and Privacy settings.
- Update headers and metadata for editorial directory pages.
- Create, edit and delete a Contact form.
- Save legal, charter or project-directory copy and confirm it publicly.

## How to get to it (user POV)

- Use `/admin-next/login-settings`, `/admin-next/cookie-settings`, `/admin-next/privacy-settings`, `/admin-next/blog-settings`, `/admin-next/event-settings`, `/admin-next/theme-settings`, `/admin-next/member-settings`, `/admin-next/legal-settings`, `/admin-next/charter-settings` or `/admin-next/project-settings`. Contact forms are at `/admin/contact/list`; registration copy is at `/admin/settings/pages.registration/list`, or at `/admin-next/registration-settings` when `unstable__sonata_migration_to_admin_next` is enabled.

## Driving it with Cypress and Playwright

Use disposable multilingual fixtures and authorized administrator roles. Enable each page's feature flag where needed.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/loginSettings/loginSettings.cy.ts,e2e/backOffice/cookieSettings/cookieSettings.cy.ts,e2e/backOffice/privacySettings/privacySettings.cy.ts,e2e/backOffice/blogSettings/blogSettings.cy.ts,e2e/backOffice/eventSettings/eventSettings.cy.ts,e2e/backOffice/themeSettings/themeSettings.cy.ts,e2e/backOffice/memberSettings/memberSettings.cy.ts` from `cypress/`. Save French and English values where available and reopen the correct locale. Use the metadata-length validation cases for the page types that support them.
- Run `yarn cy:run --browser chrome --spec e2e/backOffice/contact/contact.cy.ts` from `cypress/`. Create a uniquely named fixture form through `#openAddModalButton`, persist it, then edit and remove the fixture. Verify the form list and required-title validation.
- For legal, charter, project or registration copy, save a change in the corresponding editor and look for the same text on the associated public page or form in the same locale. Confirm changes with a fresh browser session.

## Gotchas

- Admin save and public rendering are distinct checks. On a shared stack, avoid saving settings or reloading fixtures.
