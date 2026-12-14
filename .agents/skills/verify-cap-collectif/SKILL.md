---
name: verify-cap-collectif
description: Drive the Cap Collectif public website and Next.js back office on the local Docker stack. Use this skill to verify participation, accounts, publishing, moderation or administration with the mapped Cypress and browser journeys.
---

# Verify Cap Collectif

The primary surface is the public participation website (Symfony/React and Next.js) at `https://capco.test`. The back office is under `/admin-next` on the same origin. Internal GraphQL and Mailcatcher can confirm outcomes when the journey needs them. Start with the [feature map](features/README.md).

## Launch

Run from the repository root. Read `doc/installation-locale.md` and `docs/agents/skills/cypress-local/SKILL.md` for the pinned prerequisites, local TLS and hostname setup, and Cypress conventions.

- **Existing stack:** run Doctor below. Reuse an instance mounted from this checkout for anonymous browsing in a fresh browser context. Start the stack with `castor infrastructures:up` if it is stopped and there is no competing Cap Collectif stack. The Compose project, container names, ports, database, Elasticsearch, Redis and RabbitMQ are shared local resources. Serialize fixture-based runs and use a disposable local stack or a separate Docker host for work that resets or changes fixtures.
- **Fresh disposable stack:** on a machine with the pinned Castor and Node versions, configure the local certificates and hosts with `castor system:generate-ssl` and `castor system:configure-vhosts`. Then run the following in order. Seed and queue commands are for an empty, disposable stack.

```bash
nvm use
corepack enable
castor infrastructures:build
castor infrastructures:up
corepack yarn install --immutable
test -f .env.local || castor app:setup-default-env-vars
castor app:composer
castor database:reset --environment=dev
castor app:generate-graphql
castor app:install-assets
castor app:rabbitmq-queues
corepack yarn build
castor qa:regenerate-test-data --confirm
castor qa:reset-feature-flags
```

The `capco_nextjs_1` container starts Next.js through `admin-next/run.sh`. When the journey requires async workers, run `castor app:start-consumers` on the disposable stack. The test hostname selects Symfony `test`; follow the local Cypress skill for Chrome and Node. Ready means the Doctor passes **and** the feature's first page renders its expected control or seeded record. Allow Next.js to finish compiling the first page.

## Doctor

Run this read-only check from the repository root. It confirms the application is running from this checkout, owns port 443, has its Composer dependencies, and serves the expected homepage over trusted local TLS. Run the page or operation named by the feature as a second check. For a credentialed Cypress journey, require the existing `cy.directLoginAs` validation of `viewer.email` before using the session.

```bash
(
  set -eu
  root="$(pwd -P)"
  test "$(docker inspect -f '{{.State.Running}}' capco_application_1)" = true
  test "$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/www"}}{{.Source}}{{end}}{{end}}' capco_application_1)" = "$root"
  test "$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/www"}}{{.Source}}{{end}}{{end}}' capco_nextjs_1)" = "$root"
  test "$(docker inspect -f '{{.State.Running}}' capco_nextjs_1)" = true
  docker port capco_application_1 443/tcp | grep -Eq ':443$'
  docker exec -w /var/www capco_application_1 test -r vendor/autoload.php
  home="$(curl --noproxy '*' --fail --silent --show-error --max-time 30 https://capco.test/)"
  printf '%s' "$home" | grep -qi '<title[^>]*>[^<]*Cap-Collectif'
  if printf '%s' "$home" | grep -qi '<b>Fatal error</b>'; then
    printf '%s\n' 'Symfony rendered a fatal error.' >&2
    exit 1
  fi
  git rev-parse --short HEAD
  printf '%s\n' 'Local Cap Collectif homepage served successfully.'
)
```

After a branch switch, a Symfony generated-container signature error can appear in an HTTP 200 response. Use `castor app:clear-cache --environment=test` to rebuild the local test cache, then rerun Doctor and the feature. An HTTP 200 shell with a failed GraphQL operation or an absent feature control still fails the journey. Check `castor infrastructures:logs --containers='application nextjs'` for local server errors.

## Drive

- Read the feature's prerequisites and choose its real entry point. On a disposable fixture stack, start with the existing Cypress spec in the map. Some specs restore MySQL and Elasticsearch and purge the RabbitMQ indexation queue. Cypress support also resets test flags before and after each test. After changing or resetting the local database, regenerate the test dump and Elasticsearch reference with `castor qa:regenerate-test-data --confirm` before running Cypress.
- On a shared stack, use a fresh, isolated Playwright context for public browsing and browser-local preferences. Do not run Cypress fixture hooks on a shared database. The cookie preferences recipe gives the full browser action and persistence assertions.
- Use Cypress page objects and observed GraphQL operations for synchronization. When writing a new test, follow `ADR/001-frontend_tests.md` and use only suites marked `@cypress-status reference` as templates. Treat fixture setup and mock captcha/SMS/places as preconditions or external boundaries. Exercise the real UI for the behavior being verified.

For a listed Cypress spec, use this setup from the root, then run its exact spec command from the feature file in the same shell.

```bash
nvm use
corepack enable
test "$(node --version)" = "$(cat .nvmrc)"
VERIFY_DIR="$(mktemp -d "$PWD/var/capco-verification-run.XXXXXX")"
export VERIFY_DIR
cd cypress
```

Append `--config "video=true,videosFolder=$VERIFY_DIR/videos,screenshotsFolder=$VERIFY_DIR/screenshots" --reporter spec` for recording. Save the command and exit status alongside the output. If piping through `tee`, enable `set -o pipefail` so Cypress failures propagate.

## Evidence

From the repository root create a unique directory with `mktemp -d "$PWD/var/capco-verification-run.XXXXXX"` for each browser run. Put the feature, entry point, revision from Doctor, action, result and any failing request or unmet prerequisite in that directory. Capture screenshots or video that show the action and result, and confirm persisted state through a reload, another user-facing view, or a read-only observation of the relevant response or side effect. For a dry run, observe the state it is expected to leave untouched. Omit session cookies, tokens, private replies and real personal data from artifacts.

## Cleanup

Close the isolated browser context and retain its evidence. Cypress headless runs close their own browser. Undo mutations on disposable fixtures through the UI or with the spec's restore hook. If this run started a dedicated stack, stop its containers with `castor infrastructures:stop` after closing the browser. Leave borrowed containers and pre-existing processes running. After every attempt, confirm the artifacts still exist.

## Helpers

Use the repository's `castor` tasks, Cypress specs and page objects cited in [the feature map](features/README.md). Run the Playwright recipe against the local hostname from an isolated browser context.
