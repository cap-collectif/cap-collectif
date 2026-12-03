import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

const platformOrigin = 'https://capco.test'
const keycloakOrigin = 'https://keycloak.capco.test'
const keycloakRealm = 'capco-test'
const keycloakIssuer = `${keycloakOrigin}/realms/${keycloakRealm}`
const keycloakClientId = 'capco-local'
const projectsUrl = `${platformOrigin}/projects`
const openIdLoginPath = '/login/openid?_destination=https://capco.test/404.html'
const postLogoutRedirectUri = 'https://capco.dev/'
const switchUserPostLogoutRedirectUri = `${platformOrigin}/login/openid?_destination=${platformOrigin}/`
const keycloakProfileUrl = `${keycloakIssuer}/account?referrer=${keycloakClientId}&referrer_uri=${encodeURIComponent(
  projectsUrl,
)}`
const openIdLogoutUrl = (redirectUri: string) =>
  `${keycloakIssuer}/protocol/openid-connect/logout?post_logout_redirect_uri=${encodeURIComponent(
    redirectUri,
  )}&client_id=${keycloakClientId}`
const openIdTestUser = {
  username: 'test',
  password: 'test',
  // The local Keycloak realm fixture must expose this permanent user identity.
  email: 'openid-test@cap-collectif.test',
}

const waitForLocalOpenIdProvider = () => {
  cy.request({
    url: `${keycloakIssuer}/.well-known/openid-configuration`,
    retryOnNetworkFailure: true,
    retryOnStatusCodeFailure: true,
    log: false,
  }).then(({ body, status }) => {
    cy.wrap(status, { log: false }).should('eq', 200)
    cy.wrap(body.issuer, { log: false }).should('eq', keycloakIssuer)
    cy.wrap(body.authorization_endpoint, { log: false }).should('match', new RegExp(`^${keycloakIssuer}/`))
    cy.wrap(body.token_endpoint, { log: false }).should('match', new RegExp(`^${keycloakIssuer}/`))
    cy.wrap(body.userinfo_endpoint, { log: false }).should('match', new RegExp(`^${keycloakIssuer}/`))
  })
}

const authenticateWithLocalOpenIdProvider = () => {
  cy.visit('/404.html')
  cy.window().then(window => {
    window.location.assign(openIdLoginPath)
  })

  cy.origin(
    keycloakOrigin,
    { args: { ...openIdTestUser, origin: keycloakOrigin, realm: keycloakRealm } },
    ({ username, password, origin, realm }) => {
      cy.location('origin').should('eq', origin)
      cy.location('pathname').should('eq', `/realms/${realm}/protocol/openid-connect/auth`)
      cy.get('input[name="username"]').should('be.visible').type(username)
      cy.get('input[name="password"]').should('be.visible').type(password)
      cy.get('#kc-login').should('be.visible').click()
    },
  )

  cy.location('origin').should('eq', platformOrigin)
  cy.location('pathname').should('eq', '/404.html')
  cy.getCookie('PHPSESSID').should('exist')
}

const assertLocalOpenIdIdentity = () => {
  cy.request({
    method: 'POST',
    url: '/graphql/internal',
    body: {
      query: 'query CypressOpenIdViewerIdentityQuery { viewer { email } }',
    },
  }).then(({ body, status }) => {
    cy.wrap(status).should('eq', 200)
    cy.wrap(body.errors).should('be.undefined')
    cy.wrap(body.data?.viewer?.email).should('eq', openIdTestUser.email)
  })
}

const softDeleteOpenIdAccount = () => {
  cy.intercept('POST', '**/graphql/internal*', request => {
    const body = typeof request.body === 'string' ? JSON.parse(request.body) : request.body
    const query = typeof body?.query === 'string' ? body.query : ''

    if (query.includes('EditProfileBoxQuery')) {
      request.alias = 'EditProfileBoxQuery'
    }
  })
  cy.intercept('GET', '/profile/delete-account/csrf-token').as('deleteAccountCsrfToken')
  cy.intercept('POST', '/profile/deleteAccount/SOFT').as('softDeleteAccount')

  cy.visit('/profile/edit-profile#account')

  cy.wait('@EditProfileBoxQuery').then(({ response }) => {
    cy.wrap(response?.statusCode).should('eq', 200)
    cy.wrap(response?.body?.errors).should('be.undefined')
    cy.wrap(response?.body?.data?.viewer).should('not.be.null')
  })

  cy.get('#account-tabs').should('be.visible')
  cy.get('#account-tabs-tab-account').should('exist').and('be.visible').click()
  cy.get('#delete-account-profile-button').should('exist').and('be.visible').click()
  cy.get('#delete-account-soft').should('exist').and('be.visible').click()
  cy.get('#confirm-delete-form-submit').should('exist').and('be.visible').click()

  cy.wait('@deleteAccountCsrfToken').then(({ response }) => {
    cy.wrap(response?.statusCode).should('eq', 200)
    cy.wrap(response?.body?.csrfToken).should('be.a', 'string').and('not.be.empty')
  })
  cy.wait('@softDeleteAccount').its('response.statusCode').should('eq', 302)
  cy.location('pathname').should('eq', '/')
  cy.contains('account-and-contents-anonymized').should('be.visible')

  cy.visit('/404.html')
  cy.clearAllCookies()
  cy.clearAllLocalStorage()
  cy.clearAllSessionStorage()
}

/**
 * @cypress-status compliant
 * @cypress-reason Covers the local Keycloak OpenID flow and its cache-safe test setup.
 */
describe('SSO', () => {
  setupFeatureFlags({ oauth2_switch_user: true, sso_by_pass_auth: true, login_openid: true })

  beforeEach(() => {
    cy.task('db:restore')
    cy.task('sso:clear-test-sessions')
    cy.task('sso:clear-openid-configuration-cache')

    // This task caches the disabled fixture configuration without starting an authentication
    // request. The following task must invalidate this entry, otherwise the next redirect will
    // keep using stale endpoints.
    cy.task('sso:prime-disabled-openid-configuration-cache')
    cy.task('sso:enable-openid')

    waitForLocalOpenIdProvider()
  })

  after(() => {
    cy.task('db:restore')
    cy.task('sso:clear-test-sessions')
    cy.task('sso:clear-openid-configuration-cache')
  })

  it('allows an OpenID logout redirect to capco.dev', () => {
    cy.request({
      url: openIdLogoutUrl(postLogoutRedirectUri),
      failOnStatusCode: false,
      followRedirect: false,
    }).as('openIdLogout')
    cy.get('@openIdLogout').its('status').should('eq', 302)
    cy.get('@openIdLogout').its('headers.location').should('eq', postLogoutRedirectUri)
  })

  it('redirects an OpenID user through Keycloak to switch users', () => {
    authenticateWithLocalOpenIdProvider()

    cy.request({
      url: '/logout?ssoSwitchUser=true',
      failOnStatusCode: false,
      followRedirect: false,
    }).as('switchUserLogout')
    cy.get('@switchUserLogout').its('status').should('eq', 302)
    cy.get('@switchUserLogout').its('headers.location').should('eq', openIdLogoutUrl(switchUserPostLogoutRedirectUri))
  })

  it('opens the Keycloak profile for an OpenID user', () => {
    authenticateWithLocalOpenIdProvider()
    cy.setFeatureFlags({ profiles: false })

    cy.intercept({
      method: 'GET',
      pathname: `/realms/${keycloakRealm}/account/`,
      query: { userProfileMetadata: 'true' },
    }).as('keycloakAccountProfile')
    cy.intercept({
      method: 'GET',
      pathname: `/realms/${keycloakRealm}/account/supportedLocales`,
    }).as('keycloakAccountSupportedLocales')

    cy.request({
      url: `/sso/profile?referrer=${projectsUrl}`,
      followRedirect: false,
    }).as('openIdProfile')
    cy.get('@openIdProfile').its('status').should('eq', 302)
    cy.get('@openIdProfile').its('headers.location').should('eq', keycloakProfileUrl)

    cy.visit('/projects')
    cy.get('#navbar-username').click()
    cy.get(`a[href="/sso/profile?referrer=${projectsUrl}"]`).should('be.visible').invoke('removeAttr', 'target').click()

    cy.wait('@keycloakAccountProfile').its('response.statusCode').should('eq', 200)
    cy.wait('@keycloakAccountSupportedLocales').its('response.statusCode').should('eq', 200)

    cy.origin(keycloakOrigin, { args: { origin: keycloakOrigin, realm: keycloakRealm } }, ({ origin, realm }) => {
      cy.location('origin').should('eq', origin)
      cy.location('pathname').should('eq', `/realms/${realm}/account`)
      cy.get('body').should('not.contain', 'Something went wrong')
      cy.get('[data-testid="referrer-link"]')
        .should('be.visible')
        .and('have.attr', 'href', 'https://capco.test/projects')
    })
  })

  for (const run of ['first', 'second']) {
    it(`allows an OpenID user to soft delete their account (${run} run)`, () => {
      authenticateWithLocalOpenIdProvider()
      assertLocalOpenIdIdentity()
      softDeleteOpenIdAccount()
    })
  }
})
