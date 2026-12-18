# Server-render the public homepage in Next.js

## Problem Statement

The homepage still uses Symfony and Twig while public pages such as `/projects` already route to Next.js. Its appearance and content vary by site. Administrators configure the hero and homepage sections, and some sites depend on custom CSS and JavaScript. Visitors also return to the homepage from account and participation flows that rely on Symfony redirects, session notices, or cookies.

The homepage needs to move to Next.js while preserving those behaviors. Moving the route alone is insufficient because the existing Next.js public layout defers rendering to the browser and several shared components issue browser GraphQL queries.

## Solution

Serve the current public homepage through Next.js using the `/projects` routing pattern. Visitors who can access the homepage receive the hero, visible homepage sections, navigation, and footer in the initial HTML. Homepage reads run on the server, including reads needed after a visitor opens a control or submits a form. Forms retain their existing write operations. Administrators continue using their current settings and editors.

Keep the Symfony shield screen for visitors who cannot access the homepage. Preserve the custom-code hooks in the homepage markup and replace the page's built-in jQuery behavior with CSS, React, and native HTML. Switch production over in one release after verifying parity on preprod. Drop Bootstrap 3 from the Next.js homepage once the customer dependency check passes.

## User Stories

1. As a visitor opening the homepage, I want the header, hero, visible homepage sections, and footer in the initial response, so that I can read and navigate the page while JavaScript loads.
2. As a returning visitor, I want the same homepage layout and responsive behavior, so that I can find familiar content and controls.
3. As a visitor following a saved link, I want the canonical homepage URL and its localized variants to keep working, so that bookmarks and shared links remain useful.
4. As a visitor opening a translated homepage, I want its URL to determine the language when my saved preference differs, so that I see the version I followed.
5. As a visitor opening an old language link, I want to land on the corresponding canonical URL, so that existing links still work.
6. As a visitor who can access a shielded site, I want the homepage to load after the existing access checks, so that I can use the site as before.
7. As a visitor blocked by the shield, I want the existing sign-in or access-denied screen, so that I know how to proceed or why access was refused.
8. As a signed-in visitor, I want the same account menu and authorized content, so that I can reach the actions available to my role.
9. As an anonymous visitor, I want the existing sign-in and registration options, so that I can access the site or create an account where allowed.
10. As a keyboard user, I want skip links, carousel controls, and video dialogs to remain operable, so that I can navigate and use the homepage without a mouse.
11. As a visitor sharing the homepage, I want its configured title, description, preview image, and share control, so that the shared link reflects the site.
12. As a visitor looking for projects, I want the section to show its configured recent or handpicked projects, so that I see the selection intended for the site.
13. As a visitor who wants to browse further, I want the existing project links and "See all projects" action, so that I can reach the project list.
14. As a visitor looking for participation opportunities, I want the same upcoming events, proposals, and other public content I am allowed to see, so that I can find relevant ways to participate.
15. As a visitor using the project map, I want the configured project markers and map interactions, so that I can explore projects by location.
16. As a visitor watching a homepage video, I want it to open in an accessible lightbox, so that I can watch it and return to the same place on the page.
17. As a visitor subscribing to the newsletter, I want the existing form, validation, and feedback, so that I can tell whether my subscription succeeded.
18. As a visitor sending a voice message, I want to record, review, and submit it through the existing flow, so that my message reaches the configured destination.
19. As a visitor whose voice message has follow-up requirements, I want to continue the existing workflow after submission, so that I can complete my participation.
20. As an anonymous participant following an email link, I want my participation cookies to be restored, so that I can resume the intended flow.
21. As a visitor returning from an account change, I want my confirmation notice to appear on the homepage, so that I know the action completed.
22. As a visitor signing out through FranceConnect, I want the existing redirect to work, so that I reach the intended destination.
23. As a visitor who has declined tracking, I want analytics and advertising scripts to respect my choice, so that the migration preserves my consent settings.
24. As a site administrator, I want to edit the hero, metadata, and homepage sections in the existing screens, so that I can maintain the site without re-entering content.
25. As a site administrator, I want section ordering, feature settings, and content limits to apply as before, so that the published homepage reflects my configuration.
26. As a site administrator with custom code, I want the existing IDs, classes, and nesting to remain available in the rendered page, so that my styles and DOM interactions still target the intended elements.
27. As a site administrator with a configured script, I want it to run at the intended time without duplicate execution, so that it does not register actions or report events twice.
28. As a platform maintainer, I want homepage reads to run on the server throughout the visit, so that initial content and interactive controls do not depend on browser GraphQL queries.
29. As a release owner, I want to compare Next.js with the current homepage on preprod, so that I can verify parity before switching production over.
30. As a release owner, I want evidence that active customer custom code works without Bootstrap before dropping it, so that customer-specific behavior survives the cutover.

## Implementation Decisions

- Keep the named Symfony homepage route and use the `/projects` handoff through Nginx, including the original request URI. Preserve the locale and canonical URL policy, with `/` for the default locale and prefixed roots such as `/en/` for published non-default locales.
- Symfony continues to make the platform shield decision before any homepage handoff. Requests that it blocks receive the existing screen and response status. Full SSR and the browser query requirement apply once the visitor can access the homepage.
- Use the existing Next.js App Router. Enable full SSR for the homepage and reuse shared navigation and footer components with server-provided data. Other public pages keep their current rendering behavior.
- Reuse the existing server-side GraphQL transport with the request's effective locale and viewer context. Extend Symfony reads where existing fields cannot supply the same public data, section order, or visibility. Symfony remains authoritative for access checks. Keep viewer-specific data scoped to the request.
- Preserve the existing layout, branding, hero settings, page metadata, share behavior, and empty states. Read the same stored site configuration. Use the current rules for feature settings, section order, configured limits, linked content, and which items each viewer can see.
- Support every current homepage section type. This includes introduction, videos, projects, themes, news, events, newsletter, social links, custom HTML, proposals, metrics, project map, regular carousel, and highlighted carousel. Projects retain both recent and handpicked modes. Render configured sections individually, including when multiple sections share a type.
- Supply homepage data and initial control state from the server. Loads triggered by a control or by a completed write also perform their GraphQL reads on the server. Preserve existing writes, including newsletter subscription and voice message submission. A voice message follow-up can read its requirements only after submission returns the new contribution ID.
- Preserve the FranceConnect redirect, Symfony session notices, and participation-cookie restoration. Ensure the browser receives any required cookies through the final response. The Nginx handoff replaces the Symfony `418` response, so cookies attached to that response alone are insufficient.
- Keep compatibility selectors, including `.home-page .home-page-jumbotron .header-img` and `.see-more-projects-button` in both project section modes. Preserve the IDs, classes, and nesting used by homepage-specific and site-wide snippets.
- Replace built-in jQuery behavior for the homepage with CSS, React, and native HTML. Use CSS for card heights, a keyboard-accessible React video dialog, and the existing React carousel and skip links. Preserve the timing and consent rules for configured scripts. A script must run once when its existing conditions allow it.
- Treat Bootstrap 3 removal as a separate compatibility check within the homepage migration. Review active customer snippets and custom HTML for Bootstrap plugin calls and data attributes, then exercise the affected behavior on preprod with Bootstrap disabled. Keep the dependency if this check identifies a remaining need.
- Use the existing release path and switch production over in one release after preprod confirms parity.

## Testing Decisions

- Exercise the public homepage through its real HTTP entry point. Use the Cypress front-office browser suite for journeys and inspect the raw response from the same route for SSR. Good tests assert what visitors receive, see, or can do. They can also assert the absence of a browser GraphQL read as an observable network contract.
- Check the initial HTML for actual hero, section, navigation, and footer elements on `/` and a published translated homepage. Validate canonical redirects, metadata, and the result when the URL conflicts with a stale locale cookie. Check anonymous and signed-in views, including the existing shield screen and the homepage once access is granted.
- Interpret the browser GraphQL traffic by operation type. Assert that application code sends zero browser GraphQL queries during hydration, after opening or using controls, and when resuming the voice message workflow. Exercise the existing mutations and uploads through the user interface. Where existing tests wait for homepage Relay queries, update them to wait for visible content or the action outcome.
- Verify section order, visibility, configured content, and empty behavior with representative configuration. Include both project modes, same-type sections, a disabled or feature-gated section, and viewer-dependent visibility. Check keyboard access and focus return for the video dialog, carousel controls, and skip links.
- Exercise the existing newsletter and voice message flows, including a voice message with follow-up requirements. Cover logout, confirmation and account-deletion notices, and participation-link cookie restoration through the actual handoff. Verify that a cookie-writing response reaches the browser and that the next request can resume participation.
- Compare a representative preprod configuration with the Twig baseline. Verify DOM selectors in the initial response and after hydration, active homepage-specific and site-wide custom code, script execution count, and behavior before and after consent. Run the Bootstrap-free check against the relevant customer configurations before removing it.
- Use the existing homepage, multilingual, newsletter, shield, and public Next route cases as behavior inventory. Use the Cypress ADR's marked reference cases for authoring patterns, including appearance settings and event registration. Add a focused GraphQL or Symfony test only when a changed server-side visibility or ordering rule cannot be isolated clearly through the homepage.

## Out of Scope

- Homepage redesign, new section types, and changes to admin editing screens or stored configuration.
- Rewriting the Symfony shield screen or changing which visitors can pass it.
- Enabling SSR across other routes or replacing their data fetching and legacy dependencies.
- Replacing existing write operations or removing GraphQL from the server.
- A per-customer rollout mechanism and repository-wide Bootstrap or jQuery removal.

## Further Notes

- [Homepage SSR ADR](../ADR/001-homepage_server_rendering.md) records the design decision. [Cap Collectif vocabulary](../CONTEXT.md) defines homepage sections and voice messages.
- The [locale ADR](../ADR/001-locale_source_of_truth.md), [shield ADR](../ADR/001-platform-access-restriction.md), [custom-code ADR](../ADR/001-custom_code.md), [Cypress ADR](../ADR/001-frontend_tests.md), and [preprod release process](../ADR/001-preprod_deployment_process.md) apply to the migration.
- The current carousel already uses React. The checked-in fixtures do not establish whether any customer instance depends on the Bootstrap script. Customer dependency verification remains a release check for removing it.
