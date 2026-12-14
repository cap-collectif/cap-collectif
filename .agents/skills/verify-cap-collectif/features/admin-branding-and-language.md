# Set appearance, typography, site icon and languages

Administrators can apply site branding and configure which locales visitors can choose.

## Sub-features

- Open the appearance color editor and save a fixture color.
- Change a heading or body font and a favicon.
- Publish a locale and switch the default language.

## How to get to it (user POV)

- Use `/admin-next/appearance-settings`, `/admin-next/fonts`, `/admin-next/favicon` or `/admin-next/locales` from the Parameters area.

## Driving it with Cypress and Playwright

Use disposable site settings and the correct administrator role. Enable `multilangue` for locale management and use the migration flag if needed for the Next.js routes.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/appearanceSettings/appearanceSettings.cy.ts,e2e/backOffice/settings/settings.cy.ts` from `cypress/`. Check the color editor at visible `#value`, the access redirect and the legacy settings smoke tests. For color persistence, save and reopen the same row.
- Use the Fonts and Favicon editors to save fixture choices, reload, and confirm the same selection and public font or icon link. In Locales publish a fixture language and verify the default badge after reload and the public language selector.

## Gotchas

- The appearance Cypress suite opens the color editor without saving. The default locale cannot be unpublished. Restore branding and language settings after a manual fixture run.
