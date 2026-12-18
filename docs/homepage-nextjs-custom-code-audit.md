# Homepage custom-code dependency inventory

## Verified baseline

- The Twig homepage loads jQuery 3.5.1 through the shared layout and Bootstrap 3.4.1 through the homepage template. Built-in jQuery behavior includes equal-height cards and the Fancybox video lightbox. The public carousel used by the homepage is already a React component. [Shared layout](../src/Capco/AppBundle/Resources/views/layout.html.twig) · [Homepage template](../src/Capco/AppBundle/Resources/views/Homepage/homepage.html.twig) · [React carousel](../admin-next/shared/sections/carrousel/Carrousel.tsx)
- The local Twig HTML contained both scripts, card and video elements, and no `.carousel-sidenav li` elements or Bootstrap carousel data attributes. The legacy `App.carousel()` helper only adds or removes an active class on that selector. [Legacy helpers](../frontend/js/app.ts)
- Development, production bootstrap, and benchmark fixtures have no configured homepage-specific or site-wide custom code. The development analytics and advertising fixtures provide consent test scripts. These fixtures establish the repository baseline. [Development fixtures](../fixtures/Dev/SiteParameter.yaml) · [Production bootstrap fixtures](../fixtures/Prod/SiteParameter.yaml) · [Benchmark fixtures](../fixtures/Benchmark/SiteParameter.yaml)

## Customer checks pending

Customer instance settings were outside the available inventory. Inspect active homepage and site-wide code, the hero and custom HTML sections, and any scripts they load. Record the dependency and affected workflow for `$` or `jQuery`, `App` helpers, Fancybox, and Bootstrap plugin calls or data attributes. Include code that runs only after consent or in a translated or signed-in view.

Verify the affected workflows against the Twig baseline on preprod. Keep Bootstrap for the homepage while customer compatibility is unverified. A confirmed dependency can be retained or migrated and then retested before Bootstrap is removed.
