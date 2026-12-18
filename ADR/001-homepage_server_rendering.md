# Server-render the public homepage in Next.js

## Status

Accepted. Production cutover follows verification on preprod.

## Context

Symfony and Twig render the public homepage from each site's existing configuration. The `/projects` index already hands requests from Symfony to Next.js. Its Next.js layout uses a client-only wrapper, and parts of the page load their data through browser GraphQL queries.

## Decision

Keep `app_homepage` in Symfony and use the same Nginx handoff as `/projects`. Preserve the current layout, canonical locale URLs, admin editing workflow, and site configuration. Symfony remains responsible for section visibility and viewer permissions.

Use the per-instance `homepage_nextjs` feature toggle to switch renderers after Symfony handles return redirects and cookies. The toggle defaults to off and serves Twig with `private, no-store`. Both renderers keep homepage HTML out of shared caches.

Symfony continues to enforce the platform shield before the homepage handoff. Requests blocked by the shield continue to receive the existing Symfony shield screen. The SSR and browser GraphQL requirements apply to requests the shield allows through to the homepage.

Next.js renders the homepage hero, enabled sections, navigation, and footer in the initial HTML. Reuse the shared layout components with server-provided data and enable full SSR for this route. Reuse the existing server-side GraphQL transport and extend Symfony's read support where the homepage needs data that existing queries cannot provide with the correct visibility and ordering.

Preserve the homepage's existing DOM selectors for custom code, including IDs, class names, and the nesting they depend on. Keep `.home-page .home-page-jumbotron .header-img` on the hero and `.see-more-projects-button` on the existing link in both project section modes.

Replace the homepage's built-in jQuery behavior with CSS, React, and native HTML. Use CSS for equal-height card rows, a keyboard-accessible React dialog for the video lightbox, and the existing React carousel and skip links. Preserve the consent rules for configured scripts and run each script once at its intended time.

Application code on the homepage issues no GraphQL queries from the browser, including during interactions. Keep the existing write operations for voice messages, newsletter subscriptions, and other forms. Fetch the data needed to continue a workflow after a write on the server. For example, the voice message requirements depend on the ID returned by the submission, so they cannot be fetched during the initial render.

## Consequences

The migration must preserve the FranceConnect logout redirect, Symfony session notices such as account-deletion and email-confirmation feedback, and participation cookies. Completion of a cookie-writing request must account for the Nginx handoff, which replaces the Symfony `418` response.

## Release verification

Enable Next.js per instance once preprod verifies parity. Check anonymous and signed-in views, `/` and a published translated homepage, configured section visibility and ordering, and an instance with homepage-specific custom code. Inspect the initial HTML for the rendered navigation, footer, and page content. Monitor browser network requests during hydration and interactions. Exercise the existing write flows, including voice messages with follow-up requirements, plus logout, account-deletion feedback, and links that restore participation cookies. Verify rollback with the [homepage release procedure](../docs/homepage-nextjs-release.md).

Verify that the preserved selectors match the intended elements in the initial HTML and after hydration. Exercise active homepage-specific and site-wide snippets on the homepage to confirm their styles and DOM interactions still work.

Omit Bootstrap 3 from the Next.js homepage once the review of active customer snippets and custom HTML confirms they can run without it. Check for plugin calls and Bootstrap data attributes, then verify the affected behavior on preprod with Bootstrap disabled.

With the shield enabled, verify that Symfony still serves the shield screen for blocked visitors and hands authorized visitors through to the homepage.
