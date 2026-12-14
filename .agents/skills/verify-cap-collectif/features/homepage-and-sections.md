# Configure and verify homepage sections

Administrators arrange homepage content. Visitors see the enabled sections and links to projects, news or themes.

## Sub-features

- Check whether a configured homepage section is visible.
- Check featured project cards and the See more link.
- Open the admin section editor with the expected role.

## How to get to it (user POV)

- Open `/` and locate sections by their heading.
- In the back office open Homepage settings at `/admin/settings/pages.homepage/list` or Sections at `/admin/capco/app/section/list`.

## Driving it with Cypress

Use the seeded homepage sections and `themes` flag for the public assertions.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/homepage/homepage.cy.ts,e2e/backOffice/consultation/consultation.cy.ts` from `cypress/`. Check that `Section activée` renders and `Section désactivée` does not. Confirm the featured project count and `.see-more-projects-button`. In the admin suite open the section list and edit screen.
- For a homepage configuration change, save a text or visibility change on a fixture section and open a fresh public homepage to check the same heading or visibility. Compare before and after at the same viewport and locale.

## Gotchas

- The admin regression opens a seeded editor. Public sections and admin fixtures are independent unless driven in the same run.
