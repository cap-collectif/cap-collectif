# Manage cookie preferences

An anonymous visitor can decline optional cookies on the homepage. The choice should survive a reload and the settings should remain accessible from the footer.

## Sub-features

- `cookies-decline` declines analytics and advertising cookies from the banner.
- `cookies-persist` remembers the choice, keeps the banner dismissed after reload and lets the visitor reopen the settings.

## How to get to it (user POV)

- In a fresh anonymous browser, visit `https://capco.test/` and choose Decline optional cookies from the consent banner.
- Open Cookie management from the footer to revisit the choice.

## Driving it with Playwright

Preconditions are a fresh browser context and a local instance configured to show the banner (analytics or advertising scripts configured in its site parameters). If the banner is absent on a fresh context, report the unmet prerequisite.

Run the following Playwright actions in the fresh context using a page called `page`. Set `evidenceDir` to the absolute directory allocated in [Evidence](../SKILL.md). The last assertion checks the actual consent cookies without exposing session values.

```js
const home = 'https://capco.test/'
const response = await page.goto(home, { waitUntil: 'domcontentloaded' })
if (!response?.ok()) throw new Error(`Homepage returned ${response?.status()}`)
const banner = page.locator('#cookie-banner')
await banner.waitFor({ state: 'visible' })
const decline = banner.locator('#cookie-decline-button')
await banner.screenshot({ path: `${evidenceDir}/decline-control.png`, animations: 'disabled' })
await decline.click()
await banner.waitFor({ state: 'hidden' })
await page.reload({ waitUntil: 'domcontentloaded' })
const manage = page.locator('footer #cookies-management')
await manage.waitFor({ state: 'visible' })
await banner.waitFor({ state: 'hidden' })
const names = ['hasFullConsent', 'analyticConsentValue', 'adCookieConsentValue']
const cookies = await page.context().cookies(home)
for (const name of names) {
  if (cookies.find(cookie => cookie.name === name)?.value !== 'false') {
    throw new Error(`Expected ${name}=false after declining optional cookies and reloading`)
  }
}
await manage.click()
const settings = page.getByRole('dialog').filter({ has: page.locator('#cookies-save') })
await settings.waitFor({ state: 'visible' })
await settings.locator('#cookies-save').waitFor({ state: 'visible' })
await page.screenshot({ path: `${evidenceDir}/preferences-after-reload.png`, animations: 'disabled' })
```

On a disposable Cypress stack the related regression suite is `yarn cy:run --browser chrome --spec e2e/frontOffice/rgpd/rgpd.cy.ts` from `cypress/`.

## Gotchas

- Use the actual banner click. Setting cookies in DevTools does not exercise the user flow.
- Cookie labels vary with locale and translations. The element IDs work in each locale.
- Close the isolated context to discard its consent. Keep the screenshots and consent assertions with the run evidence.
