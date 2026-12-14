# Configure the navigation menu and footer

Administrators control the links and content shown in the navigation and footer.

## Sub-features

- Create, reorder or unpublish a menu item.
- Check restrictions on mandatory links.
- Configure a footer social link or a footer text/color setting.

## How to get to it (user POV)

- Open `/admin-next/menu-items`, `/admin-next/footer-social-networks` or `/admin-next/footer-settings` from the sidebar.

## Driving it with Cypress and Playwright

Use disposable fixture links and an administrator. The language switch for footer text requires `multilangue`.

- Run `yarn cy:run --browser chrome --spec e2e/backOffice/menuItem/menuItemAdminPage.cy.ts,e2e/backOffice/footerSocialNetwork/footerSocialNetwork.cy.ts` from `cypress/`. Create or edit the fixture link, reopen the list, confirm its title/position/publication state and verify its disappearance after deletion. Compare mandatory Contact link controls and the project-owner 403.
- For a footer color, open the Text/Color list, edit `color.footer.bg` using `#value`, save and wait for `UpdateFooterColorMutation`. Reopen the setting and verify the same color on the public footer.

## Gotchas

- The standard social network setting and footer social network setting have separate pages. Test the public navigation change before a fixture reset.
