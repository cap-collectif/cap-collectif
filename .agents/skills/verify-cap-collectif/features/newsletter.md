# Subscribe to and manage the newsletter

Visitors can subscribe from the homepage, and administrators can manage saved subscriptions.

## Sub-features

- `newsletter-subscribe` records a new email and rejects a duplicate.
- `newsletter-admin` adds, unsubscribes or deletes a subscription.

## How to get to it (user POV)

- Find the newsletter email field on the homepage. Administrators open `/admin-next/newsletter-subscriptions` from the sidebar.

## Driving it with Cypress

Use a disposable stack with the newsletter fixture and the `newsletter` flag for the homepage. Use fixture email addresses.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/newsletter/newsletter.cy.ts`. Fill `#newsletter_subscription_email`, submit and wait for `SubscribeNewsletterMutation`. Check `homepage.newsletter.success`, then reload and check `newsletter.already_subscribed` when submitting the same address again.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/newsletterSubscription/newsletterSubscriptionAdminPage.cy.ts`. After `newsletterSubscriptions_Query`, add or unsubscribe a fixture email and revisit the list to check its saved status. The deletion case checks the row disappears, and the project-owner case checks `/admin-next/403`.

## Gotchas

- HTTP 200 may contain a GraphQL error or a mutation error code. Use the payload and the persisted row to verify the outcome.
