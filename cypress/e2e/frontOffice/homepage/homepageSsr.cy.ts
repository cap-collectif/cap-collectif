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

  it('keeps the legacy homepage typography and themed sections at desktop and mobile widths', () => {
    cy.viewport(1440, 900)
    cy.visit('/')
    cy.get('body').should('have.css', 'color', 'rgb(51, 51, 51)')
    cy.get('.homepage-custom-html')
      .first()
      .then($content => {
        for (const tag of ['ul', 'ol']) {
          const $list = Cypress.$(`<${tag}><li>Item</li></${tag}>`).appendTo($content)
          expect($list.css('padding-inline-start')).to.equal('0px')
          expect($list.css('margin-bottom')).to.equal('0px')
          $list.remove()
        }
      })
    cy.get('.home-page-jumbotron h1').should('have.css', 'font-size', '63px')
    cy.get('.home-page-jumbotron .btn--outline').should('have.css', 'border-top-width', '1px')
    cy.get('.section--header').should('have.css', 'background-color', 'rgb(0, 108, 224)')
    cy.get('#projects').should('have.css', 'background-color', 'rgb(246, 246, 246)')
    cy.get('#videos .video-title').first().should('have.css', 'font-size', '17.6px')
    cy.get('#topics .bg--theme').first().should('have.css', 'height', '200px')
    cy.get('#topics .theme').should($cards => {
      const firstRow = $cards.toArray().filter(card => card.offsetTop === $cards[0].offsetTop)
      expect(firstRow.length).to.be.greaterThan(1)
      expect(new Set(firstRow.map(card => card.offsetHeight)).size).to.equal(1)
    })
    cy.get('#news .bg--post').first().should('have.css', 'width', '225px')
    cy.get('#proposals .proposal-preview-list')
      .first()
      .should($list => expect($list.css('grid-template-columns').split(' ')).to.have.length(4))
    cy.get('#share-button').click()
    cy.get('[role="menuitem"]').should('have.length', 5)
    cy.get('#share-button').type('{esc}')

    cy.viewport(390, 844)
    cy.get('.home-page-jumbotron h1').should('have.css', 'font-size', '40px')
    cy.get('#proposals .proposal-preview-list')
      .first()
      .should($list => expect($list.css('grid-template-columns').split(' ')).to.have.length(1))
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

  it('renders upcoming events and proposal cards from the configured steps in the initial HTML', () => {
    cy.setFeatureFlags({ calendar: true })
    cy.request('/').then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.querySelectorAll('article.eventPreview').length).to.be.greaterThan(0)
      expect(document.querySelector('article.eventPreview .card__title a')).not.to.equal(null)
      expect(document.querySelector('section#proposals .proposal-preview .card__title a')).not.to.equal(null)
    })

    cy.intercept('POST', '**/graphql/internal').as('homepageGraphql')
    cy.visit('/')
    cy.get('.homepage-proposal-likes').first().click()
    cy.get('[role="dialog"] .homepage-proposal-likers li').should('have.length.greaterThan', 0)
    cy.get('@homepageGraphql.all').should('have.length', 0)
  })

  it('renders video titles and links in the initial HTML', () => {
    cy.request('/').then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.querySelectorAll('#videos .video-title').length).to.be.greaterThan(0)
      expect(document.querySelector('#videos .video .play')?.getAttribute('href')).to.match(/^https?:\/\//)
    })
  })

  it('includes the project map section in the initial HTML when enabled', () => {
    cy.setFeatureFlags({ display_map: true })
    cy.request('/').then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.querySelector('#projectsMap h2')?.textContent).not.to.be.empty
      expect(document.querySelector('#projectsMap .homepage-map-canvas')).not.to.equal(null)
    })
  })

  it('includes the enabled newsletter form and its email label in the initial HTML', () => {
    cy.setFeatureFlags({ newsletter: true })
    cy.request('/').then(({ body }) => {
      const document = new DOMParser().parseFromString(body, 'text/html')

      expect(document.querySelector('#newsletterSubscriptionForm input[type="email"]')?.getAttribute('aria-label')).not
        .to.be.empty
    })
  })
})
