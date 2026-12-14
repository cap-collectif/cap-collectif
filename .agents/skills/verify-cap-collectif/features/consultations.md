# Take part in a consultation

Consultations let visitors read grouped opinions and signed-in participants add their own.

## Sub-features

- `consultation-browse` opens one consultation from a multi-consultation step.
- `consultation-opinion` submits an opinion in a section and opens its detail.

## How to get to it (user POV)

- Open `/project/strategie-technologique-de-letat-et-services-publics/consultation/etape-de-multi-consultation`. Choose a consultation, then use Back to list.
- Open `/project/croissance-innovation-disruption/consultation/collecte-des-avis` and choose Add an opinion in Les causes.

## Driving it with Cypress

Use a disposable stack with the multi-consultation and Croissance fixtures. Sign in as the fixture user to submit an opinion.

- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/consultation/multiConsultation.cy.ts`. Check the list of two `.consultation__preview` cards, open Deuxième consultation and use `#back-to-list-button`.
- From `cypress/`, run `yarn cy:run --browser chrome --spec e2e/frontOffice/opinion/opinion.cy.ts`. Open `#btn-add--les-causes`, complete `#opinion_title` and `#opinion_body`, and submit with `#confirm-opinion-create`. The new opinion opens under `/opinions/les-causes/titre`.

## Gotchas

- The add control opens the login prompt for a signed-out visitor. Opinion submission occurs inside a consultation section.
