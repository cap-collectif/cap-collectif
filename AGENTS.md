# AGENTS.md

This file provides guidance to AI coding assistants (Claude Code, Gemini CLI, OpenAI Codex) when working with code in this repository.

Symlinks: `CLAUDE.md` and `GEMINI.md` point to this file.

## Agent skills

### Domain docs

This is a single-context repository with its glossary at `CONTEXT.md`; architecture records live in `ADR/`.
See `docs/agents/domain.md`.

### Repository skills

Shared Codex and Claude Code skills live in `.agents/skills/<name>/SKILL.md`.
For a shared skill, add a relative directory symlink at `.claude/skills/<name>`
pointing to `../../.agents/skills/<name>`. Edit the shared skill in `.agents/skills/`.

- `docs/agents/skills/cypress-local/SKILL.md`: launch and troubleshoot local Cypress E2E tests with the project's configured Node version and Chrome.

When a change affects a user-facing workflow, use [`verify-cap-collectif`](.agents/skills/verify-cap-collectif/SKILL.md)
to choose and run the relevant journey against the local app before marking the work complete.
Report the observed result and evidence, or the specific blocker if the journey cannot run.

### CircleCI investigations

Try the installed `circleci` CLI before browser access or unauthenticated API calls
when investigating pipelines, jobs, test failures, or artifacts. Check its help
and authentication first; a browser login failure does not mean CLI access is
unavailable. See [the CircleCI agent guide](docs/agents/circleci.md) for commands,
parallel execution logs, and sandbox troubleshooting.

CircleCI cache keys are generated from tracked inputs by
`.circleci/generate-cache-keys.sh`, including CI commands, archive definitions and
Node/Yarn configuration. `.circleci/.circle-cache` is a shared manual invalidation
token included in every fingerprint; change it for a deliberate global cache reset.
Do not add per-family version counters. For routine changes, keep relying on automatic
invalidation: when adding build inputs or changing their paths, update the coverage and
run `node --test .circleci/cache-keys.test.cjs`. See the cache contract in
[`ADR/001-continuous_integration.md`](ADR/001-continuous_integration.md#cache).

## Rules for AI Assistants

**PHP style** — Read [CODING_STYLES.md](CODING_STYLES.md) before writing, modifying, or reviewing PHP.

1. **Comments in English**: Always write code comments in English, regardless of the conversation language.
2. **Default branch is `preprod`**: All new branches should be created from `preprod`, unless explicitly specified otherwise (e.g., urgent production hotfix from `master`).
3. **Consult ADRs**: Before implementing features or making architectural decisions, read relevant Architecture Decision Records in the `ADR/` directory. These documents explain important technical decisions, conventions, and patterns used in the codebase.
4. **Keep documentation in sync**: When making code changes, check if related documentation needs updating. This includes:
   - Local `README.md` files in affected directories
   - This `AGENTS.md` file if patterns/commands/architecture change
   - ADRs if architectural decisions are modified

   **Skip documentation updates for**:
   - Bug fixes that don't change documented behavior
   - Internal refactoring with no public-facing changes
   - Code style or formatting changes
   - Implementation details not covered by existing docs

   **Update documentation when**:
   - Adding/removing/renaming public APIs, commands, or configuration options
   - Changing architectural patterns or conventions
   - Modifying setup/build/test procedures
   - Adding new directories or significant features

   Not every code change needs a doc change—documentation describes the "what" and "why" at a high level.

## Architecture Decision Records (ADR)

| File | Topic |
|------|-------|
| `001-git.md` | Git workflow and branching strategy |
| `002-preprod_deployment_process.md` | Deployment process to preprod |
| `001-frontend_tests.md` | Frontend testing strategy |
| `001-phpunit_tests.md` | PHPUnit testing decision; topic guides indexed in `docs/tests/README.md` |
| `001-jest_tests.md` | Jest testing decision (frontend, admin-next, GraphQL API); topic guides indexed in `docs/tests/README.md` |
| `001-frontend_packages_management.md` | Package management for frontend |
| `001-custom_code.md` | Custom code guidelines |
| `001-translation_keys_naming_convention.md` | Translation key naming conventions |
| `001-map_stack_maplibre_openstreetmap.md` | Migration from Mapbox to MapLibre/OpenStreetMap |
| `001-admin_next_authorization_errors.md` | admin-next 403/access-denied handling for auth/role failures |

Each ADR contains: Context, Decision, Alternatives considered, and Consequences. Templates in `ADR/adr-docs/`.
For test implementation instructions, use `docs/tests/README.md` to select the relevant topic guides.

## Project Overview

Cap Collectif is a civic participation SaaS platform built with:
- **Backend**: Symfony 5.4 (PHP 8.1)
- **Frontend**: React 18 with Relay for GraphQL
- **Admin Panel**: Next.js 14 (`admin-next/`) with TypeScript
- **Data Layer**: MySQL + Elasticsearch + Redis
- **Message Queue**: Symfony Messenger (new) + RabbitMQ/Swarrot (deprecated, migrating)

## Patterns to Follow

1. **New mutations**: Input/Payload YAML + PHP class + InternalMutation.types.yaml entry
2. **New entities**: Implement IndexableInterface (if searchable), Ownerable (if owned), use appropriate traits
3. **New async messages**: Use Symfony Messenger (Message + Handler classes)
4. **New fixtures**: Register the PHP file in the corresponding fixtures/<environment>/fixtures.php index
5. **New voters**: Register in voters.yaml
6. **New DataLoaders**: Configure in graphql_dataloaders.yaml with cachePrefix

## ⚠️ Critical Preconditions

Before running certain commands, **ALWAYS verify** these critical preconditions:

### PHP and Castor Commands

**Never run PHP executables on the host machine.** Run every PHP command directly in the application container, using this wrapper:
```bash
docker exec -w /var/www capco_application_1 <command>
```

This applies to `php`, `bin/phpunit`, `bin/phpstan`, `bin/console`, `bin/php-cs-fixer`, and `bin/phpspec`. Do not first try the host executable.

**Run local developer tasks with Castor.** Install the pinned static binary using the
instructions in [the local installation guide](doc/installation-locale.md),
then use `castor <namespace>:<task>` from the repository root.

### Cypress E2E Tests

Cypress targets `capco.test`, and admin-next resolves the Symfony environment from
the request hostname (`capco.test` → `test`, `capco.dev` → `dev`). No
`NEXT_PUBLIC_SYMFONY_ENV` entry is required in `admin-next/.env.local`.

Before running Cypress after resetting or modifying the local database, regenerate the reference data:
```bash
castor qa:regenerate-test-data --confirm
```

Cypress no longer overwrites the reference database dump or Elasticsearch snapshot at the start of `cy:run`.

### Cypress test conventions for new tests

The normative Cypress conventions are documented in [`ADR/001-frontend_tests.md`](ADR/001-frontend_tests.md).
Do not infer conventions from unmarked existing tests: the Cypress suite contains tests that are
non-compliant or legacy.

Only tests marked `@cypress-status reference` may be used as templates for new tests. The allowed
statuses are `reference`, `compliant`, `non-compliant`, `legacy`, and `obsolete`. Apply the marker at
the smallest relevant scope (file, `describe`, or `it`); do not mark an entire mixed file as legacy.

Use this format in English:

```ts
/**
 * @cypress-status reference
 * @cypress-reason Canonical example for this type of Cypress test.
 */
```

For `legacy`, `non-compliant`, or `obsolete` tests, explain the reason and add a migration ticket when
available. Do not copy their implementation into new tests, even when the test still passes.

### Deterministic Cypress feature flags

All Cypress tests reset the test feature flag preset before each test/retry and
after each test. Declare suite overrides with `setupFeatureFlags` from
`cypress/support/setupFeatureFlags.ts`, before other hooks. Nested suites inherit
parent overrides and may override individual flags without an extra reset.
Use `cy.setFeatureFlags` for changes inside a scenario; it merges with the current
explicit overrides and writes directly to Redis. Do not configure flags in hooks.
See `ADR/001-frontend_tests.md` for the contract and the Castor tasks.

### Deterministic PHPUnit feature flags

All Symfony `KernelTestCase`/`WebTestCase` tests reset the Redis test preset before
and after each test. Declare class overrides with `FeatureFlagsAwareTest` and
`FeatureFlagsTrait`, and use `setFeatureFlags()` for scenario changes; it also
invalidates the existing Symfony feature manager cache. The shared web/command
test bases provide this contract. Plain unit tests using mocked flags do not
reset Redis. See `docs/tests/phpunit/donnees-isolation.md`.

### Yarn Version

The package manager is Yarn 4.x (Berry), managed via [Corepack](https://nodejs.org/api/corepack.html) — the exact version is pinned in the `packageManager` field of `package.json`, not installed globally.

**Before running any `yarn` command**, run `corepack enable` once per machine/environment (dev laptop, CI image). Without it, `yarn` may resolve to a different globally-installed version, or fail outright.

## Common Commands

### Build & Development
```bash
yarn build                    # Development build
yarn build:watch              # Watch mode
yarn build:prod               # Production build
yarn relay                    # Full GraphQL rebuild (backend schemas + Relay compiler)
yarn relay:watch              # Watch mode for Relay compiler only
```

### Testing
```bash
# PHPUnit (unit tests) ✅ Active
docker exec -w /var/www capco_application_1 bin/phpunit                                        # Run all tests
docker exec -w /var/www capco_application_1 bin/phpunit tests/UnitTests                        # Unit tests only
docker exec -w /var/www capco_application_1 bin/phpunit --filter=TestClassName                 # Run specific test

# Jest (API tests) ✅ Active
yarn test                     # Unit tests
yarn test:watch               # Watch mode
yarn test-e2e                 # GraphQL API e2e tests
yarn test-e2e-types           # Queries only
yarn test-e2e-mutations       # Mutations only
yarn test-e2e-types -u        # Update query snapshots
yarn test-e2e-mutations -u    # Update mutation snapshots

# Cypress (E2E tests) ✅ Active - the request hostname selects the Symfony environment
yarn cy:open                  # Open Cypress UI
yarn cy:run                   # Run Cypress tests

# PHPSpec ⚠️ Legacy (deprecated) - migrate to PHPUnit
docker exec -w /var/www capco_application_1 bin/phpspec run                                    # Run all specs
docker exec -w /var/www capco_application_1 bin/phpspec run --format=progress --no-interaction # CI mode

# Static Analysis
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/phpstan analyse         # PHPStan
```

### Linting & Quality
```bash
yarn lint                     # ESLint
yarn prettier                 # Format JS/TS/YAML
docker exec -w /var/www capco_application_1 bin/php-cs-fixer fix --config=.php-cs-fixer.dist.php -v
```

### Castor Commands (Docker & Infrastructure)
```bash
castor infrastructures:build                     # Build local Docker images
castor infrastructures:up                     # Start Docker containers
castor infrastructures:recreate               # Rebuild images and recreate containers, preserving volumes
castor infrastructures:stop                   # Stop Docker containers
castor infrastructures:restart                 # Restart Docker containers
castor infrastructures:down                   # Remove containers and networks, preserving volumes
castor infrastructures:destroy                # Remove containers, networks and data volumes
castor database:reset --environment=dev        # Reset DB, fixtures and Elasticsearch
castor qa:regenerate-test-data --confirm      # Reload test fixtures and rebuild Cypress DB dump/ES snapshot
castor database:migrate --environment=dev      # Apply pending migrations to existing DB without resetting it
castor database:mysql                         # Open the local interactive MySQL console
castor database:reset-elasticsearch           # Rebuild active ES index from current DB
castor app:composer                           # Install PHP dependencies with project options
castor app:composer -- require vendor/package  # Add a PHP dependency in the application container
castor app:install-assets                      # Install Symfony assets
castor app:generate-graphql                     # Generate PHP schemas and both Relay frontends
castor app:start-consumers                     # Start RabbitMQ/Messenger consumers
castor app:stop-consumers                      # Stop RabbitMQ/Messenger consumers
castor app:clear-cache                        # Clear Symfony cache
castor qa:restore-db --confirm                # Restore test database
```

Castor is reserved for local developer commands (`app:*`, `database:*`,
`infrastructures:*`, `qa:*`, `system:*`). CI/QA and automated
Jest/Cypress hooks invoke Docker, Symfony and the scripts in `scripts/qa/` directly;
they must not install or invoke Castor. PHPUnit selection and Elasticsearch
snapshot logic are shared with the local Castor wrappers through those scripts.

For a complete first installation and the required command order, see
[`doc/installation-locale.md`](doc/installation-locale.md). In particular,
Install JavaScript and PHP dependencies, reset the database if needed, then
run `app:generate-graphql` and `app:install-assets`. Create RabbitMQ
queues separately on first installation.

#### Scripts for agents

Keep durable scripts used primarily by coding agents in [`scripts/agents/`](scripts/agents/README.md).
Classify scripts by their intended use, not by whether an agent wrote them:
shared team tools stay in `scripts/`, and operational CI helpers stay in `.circleci/`.
Keep one-off investigation scripts outside the repository, in a temporary directory.

Every new agent script must have a short English header describing its purpose and
an entry in `scripts/agents/README.md` documenting its purpose, prerequisites,
invocation, and side effects. Update references and repository-relative paths when
moving a script. Do not describe all checks as mocked: some use real test services.

Run the documented commands from the repository root. These targeted checks
complement the project's regular test suites and validation against real services.

### Symfony Console Commands
```bash
# Feature flags
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/console capco:toggle:enable <flag>
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/console capco:toggle:disable <flag>
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/console capco:toggle:list

# Elasticsearch
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/console capco:es:create
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/console capco:es:populate

# Preview existing Univ-Lille CAS accounts whose username still matches their login
docker exec -w /var/www capco_application_1 php bin/console capco:univ-lille:rename-cas-users

# Apply the renames after reviewing the count
docker exec -w /var/www capco_application_1 php bin/console capco:univ-lille:rename-cas-users --apply

# Account anonymization by inclusive activity-date range
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/console capco:anonymize_users_automated --startAt=2020-01-01 --endAt=2020-12-31

# Preview how many identities would be anonymized without modifying application data
docker exec -w /var/www capco_application_1 php -d memory_limit=-1 bin/console capco:anonymize_users_automated --startAt=2020-01-01 --endAt=2020-12-31 --dry-run

# Run any Symfony command via Castor
castor app:console --command-name="<cmd>"
```

`capco:univ-lille:rename-cas-users` runs only on `univ-lille`. It counts accounts
whose username matches their nonempty CAS login exactly, including case, and
skips deleted and anonymized accounts. With `--apply`, it generates the same
random usernames as new registrations and updates profile URLs. Old links may
stop working. CAS IDs and email addresses stay unchanged. Rerunning the command
skips accounts already renamed. Deployment never runs it automatically.

The `--startAt` and `--endAt` account-anonymization options must be supplied together in
`Y-m-d` format. They narrow both the identities that already satisfy the configured inactivity
period and the anonymous debate arguments to the requested activity range; they never make a
recently active identity eligible. For users without a last login, both the inactivity
threshold and the optional activity range use the account creation date (`created_at`).

The optional `--dry-run` flag uses the same selection criteria and reports user, participant,
and total counts without modifying application data.

For participants without validated activity, inactivity and the optional range
use `created_at`. These participants receive no reminder. Participants with a
confirmed email who are eligible for a reminder receive the full configured
response period after a successful send.

The participant activity migration keeps the later of the stored and rebuilt
dates when there is a qualifying contribution. It clears any reminder sent
before that date. Without a qualifying contribution, it clears the activity date.

Compare the participant populations selected by the old and new rules on an
isolated copy of production data at the same cutoff before deploying. Production
applies Doctrine migrations on startup. Pause the existing
`user_anonymization_automated` flag for the rollout and restore its previous
setting once the migration and the comparison have been verified. Apply the activity migration only to the
copy for the second run, and use `--dry-run` for both. Count newly selected
participant IDs using the selection queries in the two revisions. Totals alone
can hide profiles added to the selection when other profiles are removed.


## Architecture

### Backend Structure (`src/Capco/`)
- **AppBundle**: Main application (entities, GraphQL, services, commands)
- **AdminBundle**: Sonata admin configuration
- **UserBundle**: Native Symfony user entity, authentication, password hashing, and account flows
- **ClassificationBundle**: Category/tag system

### GraphQL (4 Schemas → Internal is the standard)
Schema files at project root, types in `src/Capco/AppBundle/Resources/config/graphql/`:

| Schema | File | Status |
|--------|------|--------|
| **internal** | `schema.internal.graphql` | **Active** - All new development goes here |
| public | `schema.public.graphql` | Rarely used, will be removed |
| preview | `schema.preview.graphql` | Rarely used, will be removed |
| dev | `schema.dev.graphql` | Rarely used, will be removed |

> **Note**: Only use `internal` schema for new features. The other 3 schemas are rarely used and will be removed in the future.

GraphiQL endpoints:
- `https://capco.dev/graphiql/internal` - Internal schema
- `https://capco.dev/graphiql` - Public schema
- `https://capco.dev/graphiql` with header `Accept: application/vnd.cap-collectif.preview+json` - Preview schema

### GraphQL Type Organization
New features use feature-based folders under `src/Capco/AppBundle/Resources/config/graphql/internal/`:
```
<FeatureName>/
  |- enum/
  |- input-object/
  |- mutations/
  |- objects/
  |- relay-connection/
  |- interfaces/
```

### Mutation Pattern
Every mutation requires:
1. **Input type** (`XInput.types.yaml`) - `type: relay-mutation-input`
2. **Payload type** (`XPayload.types.yaml`) - `type: relay-mutation-payload` with `errorCode` field
3. **PHP class** implementing `MutationInterface` in `src/Capco/AppBundle/GraphQL/Mutation/`
4. **Declaration** in `InternalMutation.types.yaml`:
```yaml
myMutation:
    access: "@=hasRole('ROLE_USER')"  # or service-based access
    builder: 'Relay::Mutation'
    builderConfig:
        inputType: MyMutationInput
        payloadType: MyMutationPayload
        mutateAndGetPayload: '@=mutation("Capco\\AppBundle\\GraphQL\\Mutation\\MyMutation", args, getUser())'
```

### Global IDs
Base64 encoding of `type:uuid`. Register new types in `GlobalIdResolver.php` (`AVAILABLE_TYPES` constant).

Helper commands: `capco:decode-global-id`, `capco:encode-global-id`

### DataLoaders
Located in `src/Capco/AppBundle/GraphQL/DataLoader/`. Extend `BatchDataLoader`, configure in `/config/packages/graphql_dataloaders.yaml` with caching options.

### Message Queue

**Symfony Messenger** (recommended for new features):
- Configuration in `/config/packages/messenger.yaml`
- Messages in `src/Capco/AppBundle/Messenger/Message/`
- Handlers in `src/Capco/AppBundle/Messenger/Handler/`

**Swarrot/RabbitMQ** (deprecated, migrating progressively):
- Configuration in `/config/packages/swarrot.yaml` with 50+ message types
- Example types: `proposal.create`, `opinion.update`, `elasticsearch.indexation`, `user.email`
- Processors in `src/Capco/AppBundle/Processor/` follow naming: `<Entity><Action>Processor.php`

> **Note**: Use Symfony Messenger for all new async features. Swarrot is deprecated and will be migrated over time.

### Entity Patterns
Key traits in `src/Capco/AppBundle/Traits/`:
- `UuidTrait` - UUID primary keys
- `TimestampableTrait` - createdAt/updatedAt
- `PublishableTrait` - publishedAt, draft status
- `ModerableTrait` - moderation support
- `OwnerableTrait` - ownership by User or Organization

**Ownerable pattern**: Many entities implement `Ownerable` interface allowing ownership by either `User` or `Organization`.

### Authorization
Security voters in `src/Capco/AppBundle/Security/`:
- Extend `AbstractOwnerableVoter` for owner-based permissions
- Standard operations: `VIEW`, `CREATE`, `EDIT`, `DELETE`, `EXPORT`, `DUPLICATE`
- Register new voters in `config/packages/voters.yaml`

GraphQL access patterns:
```yaml
# Role-based
access: "@=hasRole('ROLE_ADMIN')"

# Service-based (complex logic)
access: '@=service("Capco\\AppBundle\\GraphQL\\Mutation\\DeleteEventMutation").isGranted(args["input"]["eventId"], getUser())'
```

### Feature Flags
Using `qandidate_toggle` with Redis. Access via `window._capco_featureFlags` on frontend.

### Frontend
- **Main**: `frontend/js/` - React 18 + Redux + Relay
- **Admin-Next**: `admin-next/` - Next.js 14 + TypeScript, uses `schema.internal.graphql`
- **Component Library**: `@cap-collectif/ui` (CapUI)

### Test Structure
- `spec/` - PHPSpec (mirror source structure)
- `tests/` - PHPUnit
- `features/graphql-api/` - GraphQL snapshot tests

### Fixtures
Located in `fixtures/` with folders:
- **`Dev/`** - Active, used for development
- **`Prod/`** - Active, production bootstrap
- `Qa/` - Appended after Dev on QA instances
- `Benchmark/` - Performance data

> **Important**: Register new fixture files in the corresponding environment index. See [the fixture guide](doc/fixtures.md) for reference resolution and persistence order.

## Key Configuration Files

| File | Purpose |
|------|---------|
| `config/packages/graphql.yaml` | GraphQL schema config |
| `config/packages/messenger.yaml` | Symfony Messenger config (new) |
| `config/packages/swarrot.yaml` | Swarrot config (deprecated) |
| `config/packages/voters.yaml` | Security voter registration |
| `config/packages/graphql_dataloaders.yaml` | DataLoader config |
| `config/packages/snc_redis.yaml` | Redis config |
| `config/rabbitmq.yaml` | RabbitMQ queues/exchanges |

## Other Useful Symfony Commands

```bash
# Data management
capco:load-prod-data          # Load production fixtures
capco:load-benchmark-data     # Load benchmark fixtures
capco:reinit                  # Reset instance

# Import/Export
capco:import:users            # Import users from CSV
capco:export:users            # Export users (use SQL, not GraphQL)
capco:export:consultation
capco:export:debate
capco:export:events:participants --eventId=<event-id> # Export one eligible event
```

The optional `--eventId` limits event participant exports to one event with
registration enabled. Without it, the command exports all eligible events.
An unknown or ineligible ID fails without exporting other events.

## Workspaces & Subdirectory Commands

This project uses Yarn workspaces.

> **Important**: Some subdirectories have their own build/test commands that are NOT run by root-level commands.

### admin-next/ (Next.js Admin Panel)
**Has its own Relay compiler** - changes to GraphQL queries in admin-next require running relay in that directory:
```bash
cd admin-next
yarn relay                    # Compile Relay queries (outputs to __generated__/)
yarn relay:watch              # Watch mode
yarn build                    # Build Next.js app
yarn dev                      # Development server (port 3000)
yarn test                     # Jest tests
yarn lint                     # ESLint
yarn ts                       # TypeScript check
```
> **Note**: Root `yarn relay` does NOT compile admin-next queries. Always run `yarn relay` in admin-next when modifying its GraphQL queries.

### cypress/ (E2E Tests)
```bash
cd cypress
yarn cy:open                  # Open Cypress UI
yarn cy:run                   # Run tests (development)
yarn cy:run:ci                # Run tests (CI mode)
yarn lint                     # ESLint
```
Or from root: `yarn cy:open`, `yarn cy:run`

> **Important**: See [Critical Preconditions](#️-critical-preconditions) section above for required environment setup before running Cypress tests.

### packages/ (Internal Tools)
- **packages/graphql-query-analytics/**: Elasticsearch query analytics

These are internal tooling and rarely need manual builds.
