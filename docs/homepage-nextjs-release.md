# Next.js homepage release

Symfony owns the public homepage route and its locale, shield, and return checks. Each instance serves Twig by default. With `homepage_nextjs` enabled, Symfony hands allowed requests to Next.js through the same Nginx route as `/projects`.

## Preprod verification

On the same instance, verify Twig, enable Next.js, then return to Twig. Run the sequence on `/` and on a published locale root with anonymous and signed-in sessions. Record the host, commit, browser, account, locale, and enabled sections. [Preprod release process](../ADR/001-preprod_deployment_process.md)

| Check                | Evidence to capture                                                                                                                                                                                                                                                                                                                                                                              |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Routing and access   | Initial HTML contains the header, hero, enabled sections, and footer. `/` and each enabled locale root retain their canonical URL. Symfony still serves the shield to blocked visitors.                                                                                                                                                                                                          |
| Rendering            | Compare desktop and mobile output and keyboard behavior. Cover recent and handpicked projects, introduction, videos, themes, news, events, metrics, social links, custom sections, proposals, the project map, newsletter, and both carousel variants. Compare configured order and disabled or empty sections with Twig.                                                                        |
| Return flows         | Confirm FranceConnect logout, account deletion notices shown once, and restored participation cookies after redirect.                                                                                                                                                                                                                                                                            |
| Newsletter and voice | Run real newsletter submissions with the configured CAPTCHA and test success, duplicates, and validation. Record and submit a voice message while signed in and anonymously. Complete or resume requirements and optional consent. Check that another visitor cannot reopen the workflow.                                                                                                        |
| Browser network      | Filter browser network traffic for GraphQL on initial load, locale changes, interactive sections, and after successful writes. Expect the existing mutations as applicable and zero application-owned GraphQL queries. The voice upload stays on `/api/voice-messages`.                                                                                                                          |
| Customer code        | Inspect the active site-wide and homepage snippets, hero HTML, custom sections, and linked scripts. Verify selectors before and after hydration, count script execution, and exercise analytics and ads with each consent status. Keep the included jQuery and Bootstrap bridge until the compatibility check supports removing it. [Dependency inventory](homepage-nextjs-custom-code-audit.md) |
| Caching              | Confirm that Twig and Next.js responses carrying account data, participant data, or notices are private. Alternate between visitors to check that responses stay isolated. Confirm that public requests cannot request the internal homepage context.                                                                                                                                           |

## Cutover and rollback

After preprod acceptance, deploy Symfony, the matching internal GraphQL schema, Next.js, and the proxy configuration together. Run the following command in the target instance's application container to enable Next.js.

```sh
php bin/console capco:toggle:enable homepage_nextjs
```

Repeat the access, network, and private response checks.

For an immediate rollback, run this command in the same container.

```sh
php bin/console capco:toggle:disable homepage_nextjs
```

Verify Twig at the public URL.
