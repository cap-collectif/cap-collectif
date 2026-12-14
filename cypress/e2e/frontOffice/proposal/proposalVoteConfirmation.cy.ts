/* eslint-disable jest/valid-expect-in-promise -- Cypress manages its command queue; these callbacks are not Jest promises. */
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

type Ballot = { url: string; stepUrl: string; proposalId: string; stepId: string; title: string }

/**
 * @cypress-status compliant
 * @cypress-reason Exercises real email links, SQL and search updates, browser visibility and participant cookies.
 */
describe('Proposal vote confirmation links', () => {
  setupFeatureFlags({ new_vote_step: true, new_new_vote_step: false, captcha: false })

  before(() => cy.task('db:restore'))
  after(() => cy.task('db:restore'))

  for (const step of ['collect', 'selection'] as const) {
    it(`cancels a ${step} vote on another device and allows voting again from the list`, () => {
      cy.task<Ballot>('proposal-vote:fixture', step).then(ballot => {
        cy.request({
          method: 'POST',
          url: '/graphql/internal',
          body: {
            query:
              'query($id: ID!, $step: ID!) { node(id: $id) { ... on Proposal { votes(stepId: $step, first: 0) { totalCount } } } }',
            variables: { id: ballot.proposalId, step: ballot.stepId },
          },
        }).then(({ body }) => {
          assert.isUndefined(body.errors)
          const originalCount = body.data.node.votes.totalCount
          cy.clearAllCookies()
          cy.interceptGraphQLOperation({ operationName: 'ProposalsListQuery' })
          cy.visit(ballot.url)
          cy.wait('@ProposalsListQuery')
          cy.location('pathname').should('eq', new URL(ballot.stepUrl, 'https://capco.test').pathname)
          cy.contains('front.proposal-vote.cancellation-cancelled').should('be.visible')
          cy.getCookie('CapcoParticipant').should('exist')
          const card = `[id="proposal-${ballot.proposalId}"]`
          // The captcha popover repeats the button ID on its outer disclosure.
          const voteButton = `button[id="proposal-vote-btn-${ballot.proposalId}"]:not([aria-haspopup])`
          cy.get(card).should('be.visible').and('not.have.class', 'voted')
          cy.get(voteButton)
            .filter(':visible')
            .should(button => assert.strictEqual(button.text().trim(), String(originalCount - 1)))
          cy.get('[role="dialog"]:visible').should('not.exist')
          // Captcha is an external prerequisite for voting, outside the email-link contract.
          cy.window().then(win => win.localStorage.setItem('hasFilledCaptcha', 'true'))
          cy.reload()
          cy.wait('@ProposalsListQuery')
          cy.interceptGraphQLOperation({ operationName: 'AddProposalSmsVoteMutation' })
          cy.get(voteButton).should('be.visible').click()
          cy.wait('@AddProposalSmsVoteMutation').then(({ request, response }) => {
            assert.isString(request.body.variables.input.token)
            assert.isNotEmpty(request.body.variables.input.token)
            assert.isUndefined(response?.body.errors)
          })
          cy.get(card).should('have.class', 'voted')
          cy.get(voteButton).should(button => assert.strictEqual(button.text().trim(), String(originalCount)))
          cy.task('swarrot:consume', 'elasticsearch_indexation')
          cy.visit(ballot.url)
          cy.contains('front.proposal-vote.cancellation-already-cancelled').should('be.visible')
          cy.get(card).should('have.class', 'voted')
          cy.get(voteButton)
            .filter(':visible')
            .should(button => assert.strictEqual(button.text().trim(), String(originalCount)))
        })
      })
    })
  }

  for (const state of ['hidden', 'prerendering'] as const) {
    it(`waits for visibility before cancelling a ${state} page`, () => {
      cy.task<Ballot>('proposal-vote:fixture', 'collect').then(ballot => {
        cy.request(ballot.url).its('body').should('contain', 'cancel-proposal-vote')
        cy.intercept('POST', '**/proposal-vote/cancel*').as('cancelVote')
        cy.visit(ballot.url, {
          onBeforeLoad(win) {
            Object.defineProperty(win.document, 'visibilityState', {
              configurable: true,
              value: state === 'hidden' ? 'hidden' : 'visible',
            })
            Object.defineProperty(win.document, 'prerendering', { configurable: true, value: state === 'prerendering' })
          },
        })
        cy.get('form#cancel-proposal-vote').should('exist')
        cy.get('@cancelVote.all').should('have.length', 0)
        cy.document().then(doc => {
          Object.defineProperty(doc, 'visibilityState', { configurable: true, value: 'visible' })
          Object.defineProperty(doc, 'prerendering', { configurable: true, value: false })
          doc.dispatchEvent(new Event(state === 'hidden' ? 'visibilitychange' : 'prerenderingchange'))
        })
        cy.wait('@cancelVote').its('response.statusCode').should('eq', 303)
        cy.contains('front.proposal-vote.cancellation-cancelled').should('be.visible')
      })
    })
  }
})
