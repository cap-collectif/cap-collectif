import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Verifies initial HTML and visible behavior on the public homepage.
 */
describe('Server-rendered homepage', () => {
  setupFeatureFlags({ shield_mode: false, homepage_nextjs: true })

  before(() => {
    cy.task('db:restore')
  })

  it('renders the default homepage without a language prompt for a French visitor', () => {
    cy.setFeatureFlags({ multilangue: true })
    cy.getCookie('locale').should('be.null')
    cy.request({ url: '/', headers: { 'Accept-Language': 'fr-FR' } }).then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.documentElement.lang).to.equal('fr')
      expect(document.querySelector('#change-language-navBar')).to.equal(null)
      expect(
        document.querySelector('html.home-page body.app_homepage #app-wrapper .home-page-jumbotron h1')?.textContent,
      ).not.to.be.empty
      expect(document.querySelector('main#main.main[data-homepage-renderer="next"] .section--header')).not.to.equal(
        null,
      )
      expect(document.querySelector('header nav')).not.to.equal(null)
      expect(document.querySelector('footer')).not.to.equal(null)
    })
  })

  it('keeps the localized homepage at its public URL', () => {
    cy.setFeatureFlags({ multilangue: true })
    cy.request({
      url: '/en/',
      followRedirect: false,
      headers: { 'X-Capco-Homepage-Identity': 'fr-FR 1' },
    }).then(({ status, body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(status).to.equal(200)
      expect(document.documentElement.lang, 'Next.js document language').to.equal('en')
      expect(document.querySelector('link[rel="canonical"]')?.getAttribute('href')).to.equal('https://capco.test/en/')
      expect(document.querySelector('[data-homepage-renderer="next"]')).not.to.equal(null)
    })

    cy.setFeatureFlags({ homepage_nextjs: false })
    cy.request({ url: '/en/', followRedirect: false }).then(({ status, body, headers }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(status).to.equal(200)
      expect(document.documentElement.lang, 'Twig document language').to.equal('en')
      expect(document.querySelector('.home-page-jumbotron')).not.to.equal(null)
      expect(document.querySelector('[data-homepage-renderer="next"]')).to.equal(null)
      expect(headers['cache-control']).to.include('no-store')
    })
  })

  it('serves the Symfony shield when the visitor cannot access the homepage', () => {
    cy.setFeatureFlags({ shield_mode: true })
    cy.request('/').then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.querySelector('#shield-mode')).not.to.equal(null)
      expect(document.querySelector('[data-homepage-renderer="next"]')).to.equal(null)
    })
  })

  it('keeps the internal homepage context private', () => {
    cy.request({ url: '/', headers: { 'X-Capco-Homepage-Context': 'notices' } }).then(({ body, headers }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(headers['cache-control']).to.include('no-store')
      expect(document.querySelector('[data-homepage-renderer="next"]')).not.to.equal(null)
    })
  })

  it('renders the signed-in menu from the server and keeps the response private', () => {
    cy.directLoginAs('user')
    cy.request('/').then(({ body, headers }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(headers['cache-control']).to.include('no-store')
      expect(document.querySelector('#navbar-username')?.textContent).to.include('user')
    })

    cy.intercept('POST', '**/graphql/internal').as('homepageGraphql')
    cy.visit('/')
    cy.get('#navbar-username').should('be.visible').click()
    cy.get('#logout-button').should('be.visible')
    cy.get('@homepageGraphql.all').should('have.length', 0)
  })

  it('includes the configured number of recent projects and the project list link in the initial HTML', () => {
    cy.request('/').then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.querySelectorAll('#projects .cap-project-card')).to.have.length(4)
      expect(document.querySelector('#projects .see-more-projects-button')?.getAttribute('href')).to.equal('/projects')
    })
  })

  it('includes enabled editorial sections and leaves disabled custom content out of the initial HTML', () => {
    cy.setFeatureFlags({ blog: true, themes: true })
    cy.request('/').then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.querySelectorAll('#topics .theme').length).to.be.greaterThan(0)
      expect(document.querySelectorAll('#news .media--news').length).to.be.greaterThan(0)
      const postWithoutAbstract = Array.from(document.querySelectorAll('#news .media--news')).find(post =>
        post.querySelector('.media-title')?.textContent?.includes("Post d'un projet privé"),
      )
      expect(postWithoutAbstract?.querySelector('.media--news__text')).to.be.null
      expect(document.querySelector('.home-page-section')?.textContent).to.include('Section activée')
      expect(document.querySelector('#main')?.textContent).not.to.include('Section désactivée')
    })
  })
})
