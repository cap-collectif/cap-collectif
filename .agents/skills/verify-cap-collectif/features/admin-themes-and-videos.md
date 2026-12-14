# Publish themes and videos

Administrators can maintain site themes and videos and verify that the published versions appear to visitors.

## Sub-features

- Create, edit and delete theme or video fixtures.
- Filter the theme list and check translated fields.
- Verify the public theme or embedded video when the corresponding surface is enabled.

## How to get to it (user POV)

- Open `/admin-next/themes` or `/admin-next/videos`. Their editors use `/admin-next/theme` and `/admin-next/video` with the selected ID.

## Driving it with Cypress

Use disposable content fixtures. Use the supported locale and public content flags for the corresponding display check.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/theme/themeAdminPage.cy.ts,e2e/backOffice/video/videoAdminPage.cy.ts` from `cypress/`. Save an edit, reopen the list and check persisted title and published state. On Themes, filter `Justi` and verify the expected matching row.
- On a public preview, open the published theme page or use the enabled homepage video section. Confirm that the edited title or configured embed is shown.

## Gotchas

- The video spec checks metadata in administration. For an actual playback claim, exercise the public embedded player separately.
