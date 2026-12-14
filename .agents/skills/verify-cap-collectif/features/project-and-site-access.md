# Open restricted projects and a shielded site

Visitors can sign in to a shielded site and project access depends on their role or membership.

## Sub-features

- Require login for a signed-out restricted project visitor.
- Verify access for the configured group or role.
- Check sign-in and registration controls on a shielded homepage.

## How to get to it (user POV)

- Open the restricted project from its direct link, for example `/project/qui-doit-conquerir-le-monde-visible-par-les-admins-seulement/collect/collecte-des-propositions-pour-conquerir-le-monde`.
- Open `/` while shield mode is active, or open the restricted group fixture linked from the project access settings.

## Driving it with Cypress and Playwright

Use disposable fixtures and separate browser sessions for anonymous, ordinary member, restricted-group member and administrator.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/projects/project.cy.ts,e2e/frontOffice/shield.cy.ts` from `cypress/`. Compare the login prompt for anonymous access, unauthorized view for the ordinary account and proposal list for the administrator. Check the fixture group member can see the `Agent de la ville` restricted label.
- On the shield page use `#shield-mode`. Confirm an eligible account signs in and the unconfirmed fixture sees `#login-error`. Check whether `#registration-button` is exposed in the registration-enabled case.

- On a disposable stack, use Authentication → Shield at `/admin-next/authentication` to review the saved shield state and enabled login methods. Apply a fixture shield change, reopen the settings and verify the corresponding sign-in prompt in an anonymous browser. Restore the original values afterwards.

## Gotchas

- Run public assertions as the intended visitor. A successful administrator view does not prove access for a restricted member. The configuration entry is `/admin-next/authentication` when the corresponding feature is enabled.
