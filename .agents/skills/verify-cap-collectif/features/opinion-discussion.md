# Discuss opinions and propose versions

Participants can support or oppose an opinion, vote on arguments and open an opinion version.

## Sub-features

- Add and edit an argument on an opinion.
- Add and remove an argument vote.
- View voter details and apply author permissions on versions.

## How to get to it (user POV)

- Open the Les causes opinion in the Croissance consultation with `/projects/croissance-innovation-disruption/consultation/collecte-des-avis/opinions/les-causes/opinion-2`.
- Open an opinion's proposed modification from the Versions list.

## Driving it with Cypress

Use the disposable opinion, argument and version fixtures. Switch users for author and ordinary viewer cases.

- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/opinion/opinionArguments.cy.ts,e2e/frontOffice/consultation/arguments.cy.ts` from `cypress/`. Submit `#argument-form--FOR` and check `#opinion__arguments--FOR`. The edit case confirms losing previous votes. Toggle `.argument__btn--vote` and observe `AddArgumentVoteMutation` or `RemoveArgumentVoteMutation` and its feedback.
- Run `yarn cy:run --browser chrome --spec e2e/frontOffice/opinion/opinionVersion.cy.ts` from `cypress/`. Open voter details with `#opinion-votes-show-all`. The author deletion case verifies a redirect followed by 404 when revisiting the removed version.

## Gotchas

- The closed consultation disables `#arguments-body-FOR`. Keep author deletion on disposable fixtures.
