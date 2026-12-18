# Homepage custom-code dependency inventory

## Verified baseline

- The Twig homepage loads jQuery 3.5.1 through the shared layout and Bootstrap 3.4.1 through the homepage template. Built-in jQuery behavior includes equal-height cards and the Fancybox video lightbox. The public carousel used by the homepage is already a React component. [Shared layout](../src/Capco/AppBundle/Resources/views/layout.html.twig) · [Homepage template](../src/Capco/AppBundle/Resources/views/Homepage/homepage.html.twig) · [React carousel](../admin-next/shared/sections/carrousel/Carrousel.tsx)
- The local Twig HTML contained both scripts, card and video elements, and no `.carousel-sidenav li` elements or Bootstrap carousel data attributes. The legacy `App.carousel()` helper only adds or removes an active class on that selector. [Legacy helpers](../frontend/js/legacyApp.ts)
- Development, production bootstrap, and benchmark fixtures have no configured homepage-specific or site-wide custom code. The development analytics and advertising fixtures provide consent test scripts. These fixtures establish the repository baseline. [Development fixtures](../fixtures/Dev/SiteParameter.yaml) · [Production bootstrap fixtures](../fixtures/Prod/SiteParameter.yaml) · [Benchmark fixtures](../fixtures/Benchmark/SiteParameter.yaml)

## Next.js compatibility

The homepage makes jQuery, Bootstrap plugins, Fancybox, and the shared `window.App` helpers available before running the configured scripts. Its built-in video player and other built-in interactions keep using React and native HTML.

Bootstrap 3 component styles are scoped to editable content on the homepage and follow custom widgets moved under `body` by `App.customModal`. The site-wide and homepage snippets render after the footer and scripts execute in their original positions after hydration. The runtime calls late `DOMContentLoaded` and `load` listeners registered during synchronous execution of a classic snippet or the entry code of an inline module.

## Customer checks pending

Customer instance settings were outside the available inventory. Inspect active homepage and site-wide code, the hero and custom HTML sections, and any scripts they load. Record the dependency and affected workflow for `$` or `jQuery`, `App` helpers, Fancybox, and Bootstrap plugin calls or data attributes. Include code that runs only after consent or in a translated or signed-in view.

Verify the affected workflows against the Twig baseline on preprod. Keep Bootstrap for the homepage while customer compatibility is unverified. A confirmed dependency can be retained or migrated and then retested before Bootstrap is removed.
