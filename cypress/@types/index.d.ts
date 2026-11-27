/// <reference types="cypress" />

/**
 * Public interface for the global "cy" object. If you want to add
 * a custom property to this object, you should extend this interface.
 * @see https://on.cypress.io/typescript#Types-for-custom-commands
 *
 ```
 // in your TS file
 declare namespace Cypress {
    interface cy {
      // declare additional properties on "cy" object, like
      // label: string
    }
    interface Chainable {
      // declare additional custom commands as methods, like
      // login(username: string, password: string)
    }
  }
 ```
 */

declare namespace Cypress {
  import { RouteHandler } from 'cypress/types/net-stubbing'

  type InterceptGraphQLOperationOptions = {
    readonly operationName: string
    readonly schema?: string
    readonly alias?: string
  }
  type LoginOptions = {
    email: string
    password: string
  }
  type LoginAsUsernames =
    | 'admin'
    | 'super_admin'
    | 'project_owner'
    | 'user'
    | 'pierre'
    | 'user_not_confirmed'
    | 'valerie'
    | 'christophe'
    | 'spyl'
    | 'agui'
    | 'no_name'
    | 'ian'
    | 'sfavot'
  interface MailcatcherMessage {
    id: number
    sender: string
    recipients: string[]
    subject: string
    source: string
    size: string
    created_at: string
  }
  interface cy {
    appendOperationToGraphQLFetch(): void
  }
  interface Chainable {
    task(event: 'db:restore', arg?: any, options?: Partial<Loggable & Timeoutable>): Chainable<any>
    task(event: 'sso:clear-openid-configuration-cache', arg?: any, options?: Partial<Loggable & Timeoutable>): Chainable<null>
    task(event: 'sso:clear-test-sessions', arg?: any, options?: Partial<Loggable & Timeoutable>): Chainable<null>
    task(event: 'sso:prime-disabled-openid-configuration-cache', arg?: any, options?: Partial<Loggable & Timeoutable>): Chainable<null>
    task(event: 'sso:enable-openid', arg?: any, options?: Partial<Loggable & Timeoutable>): Chainable<null>
    interceptGraphQLOperation(options: InterceptGraphQLOperationOptions, response?: RouteHandler): Chainable<null>
    assertReactSelectOptionCount(selector: string, value: number): Chainable<any>
    selectReactSelectOption(selector: string, query: string): Chainable<any>
    selectReactSetOption(selector: string, query: string): Chainable<any>
    selectReactSelectFirstOption(selector: string): Chainable<any>
    selectDSSelectFirstOption(async?: boolean): Chainable<any>
    openDSSelect(selector: string, async?: boolean): Chainable<any>
    checkAccessDenied(url: string): Chainable<any>
    login(options: LoginOptions): Chainable<any>
    isLoggedIn(): Chainable<any>
    isLoggedOut(): Chainable<any>
    confirmCaptcha(): Chainable<void>
    getByDataCy(name: string): Chainable<void>
    loginAs(username: LoginAsUsernames): Chainable<any>
    directLoginAs(username: LoginAsUsernames): Chainable<any>
    logout(): Chainable<any>
    directLogin(options: LoginOptions): Chainable<any>
    setFeatureFlags(overrides: Record<string, boolean>): Chainable<null>
    enableFeatureFlag(flag: string): Chainable<any>
    disableFeatureFlag(flag: string): Chainable<any>
    dsSelectSetOption(selector: string, query: string): Chainable<any>
    setCapInputDate(index: number, date: string): Chainable<any>
    setCapInputDateTime(index: number, date: string): Chainable<any>
    checkTableLength(length: number): Chainable<any>
    purgeEmails(): Chainable<null>
    openMailTo(email: string): Chainable<MailcatcherMessage>
    mailShouldContain(text: string): Chainable<void>
    getMailCount(): Chainable<number>
  }
}
