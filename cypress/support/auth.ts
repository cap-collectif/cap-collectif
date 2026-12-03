const LoginAsData = (email: string) => {
  switch (email) {
    case 'admin':
      return {
        email: 'admin@test.com',
        password: 'admin',
      }
    case 'super_admin':
      return {
        email: 'lbrunet@cap-collectif.com',
        password: 'toto',
      }
    case 'project_owner':
      return {
        email: 'theo@cap-collectif.com',
        password: 'toto',
      }
    case 'user':
      return {
        email: 'user@test.com',
        password: 'user',
      }
    case 'pierre':
      return {
        email: 'pierre@cap-collectif.com',
        password: 'toto',
      }
    case 'user_not_confirmed':
      return {
        email: 'user_not_confirmed@test.com',
        password: 'user_not_confirmed',
      }
    case 'valerie':
      return {
        email: 'valerie.massondelmotte@cap-collectif.com',
        password: 'toto',
      }
    case 'christophe':
      return {
        email: 'christophe.cassou@cap-collectif.com',
        password: 'toto',
      }
    case 'spyl':
      return {
        email: 'aurelien@cap-collectif.com',
        password: 'toto',
      }
    case 'agui':
      return {
        email: 'julien.aguilar@cap-collectif.com',
        password: 'toto',
      }
    case 'no_name':
      return {
        email: 'no_name@cap-collectif.com',
        password: 'no_name',
      }
    case 'ian':
      return {
        email: 'ian@cap-collectif.com',
        password: 'toto',
      }
    case 'sfavot':
      return {
        email: 'sfavot@cap-collectif.com',
        password: 'toto',
      }
    default:
      throw new Error(`Unsupported email: ${email}`)
  }
}

Cypress.Commands.add('login', ({ email, password }: Cypress.LoginOptions) => {
  cy.intercept('POST', '/login_check').as('LoginRequest')
  cy.url().then(url => {
    if (url === 'about:blank') {
      cy.visit('/')
    }
  })
  cy.contains('global.login').click()
  const log = Cypress.log({
    name: 'login',
    displayName: 'LOGIN',
    message: [`🔐 Authenticating | ${email}`],
    autoEnd: false,
  })

  cy.get('#login-form').within(() => {
    cy.get('input[name="username"]').type(email, { force: true })
    cy.get('input[name="password"]').type(password, { force: true })
    log.snapshot('before')
    cy.root().submit()
  })
  return cy.wait('@LoginRequest').then(() => {
    log.set({
      consoleProps() {
        return {
          email,
          password,
        }
      },
    })

    log.snapshot('after')
    log.end()
  })
})

Cypress.Commands.add('loginAs', (email: Cypress.LoginAsUsernames) => {
  return cy.login(LoginAsData(email))
})

Cypress.Commands.add('directLogin', ({ email, password }: Cypress.LoginOptions) => {
  const domain = new URL(Cypress.config('baseUrl')).hostname

  return cy.session(
    [email, password],
    () => {
      // cy.request uses baseUrl and applies login cookies without loading the application.
      const log = Cypress.log({
        name: 'login',
        displayName: 'LOGIN',
        message: [`🔐 Authenticating | ${email}`],
        autoEnd: false,
      })

      cy.request({
        url: '/login_check',
        method: 'POST',
        body: {
          username: email,
          password,
        },
        retryOnStatusCodeFailure: true,
        retryOnNetworkFailure: true,
      }).then(response => {
        // eslint-disable-next-line jest/valid-expect
        expect(response.status).to.eq(200)
        expect(response.body.success).to.eq(true)
        const setCookieHeader = response.headers['set-cookie']
        const setCookieHeaders = Array.isArray(setCookieHeader) ? setCookieHeader : [setCookieHeader]
        const sessionCookie = setCookieHeaders.find(cookie => cookie?.startsWith('PHPSESSID='))
        const sessionId = sessionCookie?.match(/^PHPSESSID=([^;]+)/)?.[1]

        if (sessionId) {
          cy.setCookie('PHPSESSID', sessionId, { secure: true })
        }

        log.set({
          consoleProps() {
            return {
              email,
              password,
            }
          },
        })

        log.snapshot('after')
        log.end()
      })
      cy.getCookie('PHPSESSID', { domain }).should('exist')
    },
    {
      validate() {
        cy.getCookie('PHPSESSID', { domain }).should('exist')
        // A cached cookie may outlive its server session; verify the requested identity.
        cy.request('POST', '/graphql/internal', { query: '{ viewer { email } }' }).then(response => {
          expect(response.status).to.eq(200)
          expect(response.body.errors).to.eq(undefined)
          expect(response.body.data?.viewer?.email).to.eq(email)
        })
      },
    },
  )
})

Cypress.Commands.add('directLoginAs', (email: Cypress.LoginAsUsernames) => {
  return cy.directLogin(LoginAsData(email))
})

Cypress.Commands.add('logout', () => {
  cy.get('#navbar-username').click()
  cy.contains('global.logout').click({ force: true })
  cy.clearCookie('PHPSESSID')
  Cypress.session.clearAllSavedSessions()
})

Cypress.Commands.add('isLoggedIn', () => {
  cy.get('header[role="banner"] button#login-button').should('not.exist')
  cy.get('#navbar-username').should('exist')
})

Cypress.Commands.add('isLoggedOut', () => {
  cy.get('header[role="banner"] button#login-button').contains('global.login').should('exist')
  cy.get('#navbar-username').should('not.exist')
})
