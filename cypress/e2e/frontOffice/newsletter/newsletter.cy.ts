import { Base } from '~e2e-pages/index'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

describe('Newsletter', () => {
  setupFeatureFlags({ newsletter: true, turnstile_captcha: false, display_map: false, homepage_nextjs: true })

  beforeEach(() => {
    cy.task('db:restore')
    cy.interceptGraphQLOperation({ operationName: 'HomepageNewsletterSubscribeMutation' })
  })

  const typeEmail = (email: string) =>
    cy.get('#newsletter_subscription_email').type(email, { scrollBehavior: 'center' })
  const submit = () => cy.get('#newsletterSubscriptionForm button[type="submit"]').click({ scrollBehavior: 'center' })

  beforeEach(() => {
    cy.setCookie('analyticConsentValue', 'false')
    cy.setCookie('adCookieConsentValue', 'false')
  })

  Cypress.on('uncaught:exception', (err, runnable) => {
    // returning false here prevents Cypress from failing the test
    return false
  })

  it('correctly handles subscribing, for non-subscribed and subscribed emails, without captcha', () => {
    cy.setFeatureFlags({ captcha: false })

    // Subscribing with a non-subscribed email should work the first time
    Base.visitHomepage()
    typeEmail('iwantsomenews@gmail.com')
    submit()
    cy.contains('registration.constraints.captcha.invalid').should('not.exist')

    cy.wait('@HomepageNewsletterSubscribeMutation')
    cy.contains('homepage.newsletter.success').should('exist').and('be.visible')

    // reload page after successfully subscribing
    cy.reload()

    // after reload, try subscribing again:
    // it should not work since the email is already registered now
    typeEmail('iwantsomenews@gmail.com')
    submit()
    cy.contains('registration.constraints.captcha.invalid').should('not.exist')
    cy.wait('@HomepageNewsletterSubscribeMutation')
    cy.contains('newsletter.already_subscribed')
  })

  it('User wants to subscribe to newsletter, with unchecked captcha', () => {
    cy.setFeatureFlags({ captcha: true, turnstile_captcha: true })
    cy.intercept('GET', 'https://challenges.cloudflare.com/turnstile/v0/api.js*', { forceNetworkError: true })

    Base.visitHomepage()
    typeEmail('iwantsomenews2@gmail.com')
    submit()
    cy.contains('registration.constraints.captcha.invalid').should('be.visible')
  })

  it('User wants to subscribe to newsletter, with checked captcha', () => {
    cy.setFeatureFlags({ captcha: true, turnstile_captcha: true })

    Base.visitHomepage()
    typeEmail('iwantsomenews2@gmail.com')
    cy.get('input[name="cf-turnstile-response"]').invoke('val').should('not.be.empty')

    submit()
    cy.contains('registration.constraints.captcha.invalid').should('not.exist')
    cy.wait('@HomepageNewsletterSubscribeMutation')
    cy.contains('homepage.newsletter.success')
  })
})
