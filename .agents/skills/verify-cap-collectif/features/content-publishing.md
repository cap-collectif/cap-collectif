# Manage custom pages and blog posts

Administrators can create and edit static pages and articles. Visitors can read published content and filter blog posts by project.

## Sub-features

- `custom-page-manage` creates, edits and removes a page from the admin list.
- `blog-publish` creates an article and saves the published state.
- `published-content-read` opens a public page or filters the blog.

## How to get to it (user POV)

- Open `/admin-next/custom-pages` or `/admin-next/posts` in the admin sidebar. Open the public content from `/pages/faq`, `/pages/faq-en` or `/blog`.

## Driving it with Cypress

Use a disposable stack with admin and project-owner fixtures, published custom pages and articles. Blog tests enable `blog`.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/customPage/customPages.cy.ts,e2e/frontOffice/customPage/customPage.cy.ts`. Check the persisted title in the admin list, the delete confirmation and disappearance, and the seeded public `FAQ EN` heading in the public spec.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/backOffice/post/post.cy.ts,e2e/frontOffice/blog/blogPage.cy.ts`. Check that Create and publish persists the article, then use the public filter case to check that the seeded project shows `Post FR 5` and excludes `Post FR 8`.

## Gotchas

- For end-to-end publishing proof, separately open the same newly published item in a signed-out browser before restoring fixtures. The independent public specs open seeded items.
