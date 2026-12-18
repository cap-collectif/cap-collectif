import { Base, Multilangue } from '~e2e-pages/index'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

describe('Multilangue', () => {
  setupFeatureFlags({ multilangue: true, new_vote_step: false, homepage_nextjs: true })

  const acceptCookiesIfBannerIsVisible = () => {
    cy.get('body').then($body => {
      if ($body.find('#cookie-consent').length) {
        cy.get('#cookie-consent').click({ force: true })
      }
    })
  }

  // Profile scenarios persist the user's locale; restore it before each test and retry.
  beforeEach(() => {
    cy.task('db:restore')
  })
  ;['/en/', '/en/projects'].forEach(path => {
    /**
     * @cypress-status compliant
     * @cypress-reason Checks both Symfony and Next localized routes with the feature disabled.
     */
    it(`rejects the localized route ${path} when multilingual support is disabled`, () => {
      cy.setFeatureFlags({ multilangue: false })
      cy.request({ url: path, failOnStatusCode: false }).its('status').should('eq', 404)
      cy.visit(path, { failOnStatusCode: false })
      cy.get('.error-page').should('be.visible')
      cy.get('.error-page__back-home').should('be.visible')
    })
  })

  /**
   * @cypress-status compliant
   * @cypress-reason Checks the localized projects route and its persisted language together.
   */
  it('lets the English projects URL override a previous French preference', () => {
    cy.setCookie('locale', 'fr-FR', { hostOnly: true })
    cy.visit('/en/projects', { timeout: 120000 })
    cy.url().should('include', '/en/projects')
    cy.get('.cap-project-card').should('have.length.greaterThan', 0)
    cy.getCookie('locale').should('have.property', 'value', 'en-GB')
  })

  /**
   * @cypress-status compliant
   * @cypress-reason Checks locale propagation through a real navigation link between Symfony and Next.
   */
  it('keeps English when navigating from the homepage to the projects page', () => {
    Base.visitHomepage({ lang: 'en' })
    acceptCookiesIfBannerIsVisible()
    Multilangue.visitProjectsPage('en')
    cy.location('pathname').should('eq', '/en/projects')
    cy.get('.cap-project-card').should('have.length.greaterThan', 0)
    cy.getCookie('locale').should('have.property', 'value', 'en-GB')
  })

  /**
   * @cypress-status compliant
   * @cypress-reason Checks the language cookie survives authenticated back-office navigation.
   */
  it('keeps the selected language when an administrator opens the back office', () => {
    cy.directLoginAs('admin')
    Base.visitHomepage({ lang: 'en' })
    cy.getCookie('locale').should('have.property', 'value', 'en-GB')
    Base.visit({ path: '/admin-next/projects', operationName: 'projectsQuery' })
    cy.location('pathname').should('eq', '/admin-next/projects')
    cy.getCookie('locale').should('have.property', 'value', 'en-GB')
  })

  /**
   * @cypress-status compliant
   * @cypress-reason Checks the homepage route overrides a stale cookie and normalizes the English URL.
   */
  it('uses the default homepage locale and canonicalizes the explicit English prefix', () => {
    cy.setCookie('locale', 'en-GB', { hostOnly: true })
    Base.visitHomepage()
    cy.document().its('cookie').should('include', 'locale=fr-FR')
    cy.visit('/en')
    cy.location('pathname').should('eq', '/en/')
    cy.getCookie('locale').should('have.property', 'value', 'en-GB')
  })

  it('should show the locale selection banner only once after selecting a language from the header', () => {
    cy.intercept('POST', '**/api/change-locale/fr-FR').as('ChangeLocaleToFr')
    cy.setCookie('locale', 'fr-FR', { hostOnly: true })
    Base.visitHomepage({ lang: 'de' })
    acceptCookiesIfBannerIsVisible()
    cy.document().its('cookie').should('include', 'locale=de-DE')
    cy.get('#change-language-navBar')
      .should('be.visible')
      .within(() => {
        cy.get('#language-change-button-dropdown').click()
        cy.get('#language-choice-fr-FR').click()
        cy.contains('button', 'global.continue').click()
      })
    cy.wait('@ChangeLocaleToFr')
    cy.document().its('cookie').should('include', 'locale=fr-FR')
    cy.get('#change-language-navBar').should('not.exist')
    cy.reload()
    cy.get('#change-language-navBar').should('not.exist')
  })

  it('should not show the locale selection banner again after dismissing it', () => {
    cy.setCookie('locale', 'fr-FR', { hostOnly: true })
    Base.visitHomepage({ lang: 'de' })
    acceptCookiesIfBannerIsVisible()
    cy.document().its('cookie').should('include', 'locale=de-DE')
    cy.get('#change-language-navBar').should('be.visible').find('button[aria-label]').click()
    cy.reload()
    cy.getCookie('locale').should('exist')
    cy.get('#change-language-navBar').should('not.exist')
  })

  it('should show the locale selection banner again on a homepage in another language after a dismissal', () => {
    cy.setCookie('locale', 'fr-FR', { hostOnly: true })
    Base.visitHomepage({ lang: 'de' })
    acceptCookiesIfBannerIsVisible()
    cy.contains('error.404.title').should('not.exist')
    cy.document().its('cookie').should('include', 'locale=de-DE')
    cy.get('#change-language-navBar').should('be.visible').find('button[aria-label]').click()
    cy.reload()
    cy.getCookie('locale').should('exist')
    cy.get('#change-language-navBar').should('not.exist')

    Base.visitHomepage({ lang: 'en' })
    cy.get('#change-language-navBar').should('be.visible')
    cy.getCookie('locale').should('exist')
  })

  /**
   * @cypress-status compliant
   * @cypress-reason Checks native language names, the localized homepage URL and the persisted locale.
   */
  it('lets an anonymous visitor switch languages in the homepage footer', () => {
    Base.visitHomepage()
    cy.intercept('POST', '**/api/change-locale/de-DE').as('ChangeLocaleToDe')
    cy.get('#cookie-consent').should('be.visible').click()

    cy.get('footer').within(() => {
      cy.contains('#language-change-button-dropdown [lang="fr-FR"]', /français/i).should('be.visible')
      cy.get('#language-change-button-dropdown').should('be.visible').click()
      cy.get('#language-choice-de-DE').should('be.visible').click()
    })

    cy.wait('@ChangeLocaleToDe')
    cy.location('pathname').should('eq', '/de/')
    cy.getCookie('locale').should('have.property', 'value', 'de-DE')
    cy.contains('footer #language-change-button-dropdown [lang="de-DE"]', /deutsch/i).should('be.visible')
  })

  it('should allow a logged-in user to change the locale from the profile page', () => {
    cy.setFeatureFlags({ profiles: true })
    Base.visitHomepage()
    cy.setCookie('hasFullConsent', 'true')
    cy.directLoginAs('user')

    cy.interceptGraphQLOperation({ operationName: 'UpdateProfileAccountLocaleMutation' })
    Base.visit({ path: 'profile/edit-profile#account', operationName: '' })

    cy.getCookie('locale').should('exist')
    cy.get('#display__language').should('exist')
    cy.get('.react-select__value-container').click({ force: true })
    cy.get('#display__language-menuList').should('exist')
    cy.get('#display__language-menuList').contains('deutsch').click({ force: true })
    cy.get('#edit-account-profile-button').click({ force: true })
    cy.wait('@UpdateProfileAccountLocaleMutation')
    cy.getCookie('locale').should('have.property', 'value', 'de-DE')
  })

  it('should correctly change locale via footer on routes with parameters', () => {
    cy.setFeatureFlags({ new_vote_step: true, new_new_vote_step: true })
    Base.visit({
      path: `project/budget-participatif-rennes/collect/collecte-des-propositions`,
      operationName: '',
      timeout: 120000,
    })
    cy.get('.footer-links').should('exist')
    cy.getCookie('locale').should('exist')

    cy.contains('Budget Participatif Rennes').should('be.visible')
    cy.contains('Rénovation du gymnase').should('be.visible')
    cy.scrollTo('bottom')
    acceptCookiesIfBannerIsVisible() // Otherwise the footer is hidden and fail test
    cy.intercept('POST', '**/api/change-locale/de-DE').as('ChangeLocaleToDe')
    cy.get('#language-change-button-dropdown').click({ force: true })
    cy.get('#language-choice-de-DE').click({ force: true })
    cy.wait('@ChangeLocaleToDe')
    cy.getCookie('locale').should('have.property', 'value', 'de-DE')
  })
})
