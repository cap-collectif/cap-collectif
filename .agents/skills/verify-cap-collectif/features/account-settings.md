# Manage a profile and account

Members can edit profile details, notification preferences and account settings. The account settings also provide the two anonymization choices.

## Sub-features

- `profile-edit` saves editable public profile details.
- `account-notifications` changes the member's email preferences.
- `account-anonymize` removes identifying account data. The separate content-erasure choice also removes associated content.

## How to get to it (user POV)

- From the account menu choose Settings. Use `/profile/edit-profile#profile`, `#followings`, `#notifications` and `#account` for the relevant tab.
- Open the fixture's public profile, such as `/profile/admin`, for a second view of public details.

## Driving it with Cypress

Use disposable fixture members. Account anonymization and content erasure are irreversible for the selected account.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/user/profile.cy.ts,e2e/frontOffice/user/account.cy.ts,e2e/frontOffice/userProfile/userProfile.cy.ts`. Save with `#profile-form-save`, wait for `global.saved` and revisit to confirm the setting or public profile.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/user/deleteAccount.cy.ts`. Open `#delete-account-profile-button`, select the fixture option and confirm at `#confirm-delete-form-submit`. Check the completion redirect and that the navbar returns to anonymous. For retention or erasure claims, separately revisit the fixture's public contribution and compare its content and author attribution.

## Gotchas

- The deletion spec proves submission and logout. The [domain glossary](../../../../CONTEXT.md) defines what should happen to associated content and to the public author label. Capture public metadata only.
