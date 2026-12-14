# Review private questionnaire replies and results

Authorized project staff can filter the reply list and view the private results of a questionnaire.

## Sub-features

- Find a seeded reply by its author and status.
- Open the Results tab when enabled.
- Verify the ordinary visitor cannot access private results.

## How to get to it (user POV)

- In a project, open Contributions and choose its questionnaire step. From `/admin-next/forms?formType=QUESTIONNAIRE`, open the questionnaire editor and choose Results.

## Driving it with Playwright

Use a disposable stack with fixture replies, an authorized project manager and a visitor outside the project. Enable `questionnaire_result` for the Results tab.

- In the reply list search with `#search-questionnaire` and observe `ReplyList_adminRepliesPagination`. Compare the displayed row or empty state after changing the author and status filters.
- Open Results in the fixture questionnaire editor and check a known aggregate against the fixture. Verify access denial for a signed-out or unrelated user separately. Use the [admin replies API suite](../../../../features/graphql-api/internal/Query/Questionnaire/Questionnaire_adminReplies.js) for role, status and query coverage.

## Gotchas

- Capture aggregate counts or access outcomes and omit private answers and identities. On an empty questionnaire, a missing chart can be expected.
