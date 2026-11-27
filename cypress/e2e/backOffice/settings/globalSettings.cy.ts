import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Save check of a rarely used back-office settings page, following the appearance settings reference.
 */
describe('Global settings back office', () => {
  setupFeatureFlags({ unstable__sonata_migration_to_admin_next: true })

  const visitGlobalSettingsPage = () => {
    cy.interceptGraphQLOperation({ operationName: 'GlobalSettingsFormQuery' })
    cy.visit('/admin-next/global-settings', { failOnStatusCode: false })
    cy.wait('@GlobalSettingsFormQuery').its('response.statusCode').should('not.eq', 500)
  }

  // The title label, the "Published" switch and the value field share the id prefix:
  // resolve the value field from the label it is associated with
  const getOrganizationNameField = () =>
    cy
      .get('label#global_site_organization_name-title')
      .invoke('attr', 'for')
      .then(fieldId => cy.get(`[id="${fieldId}"]`))

  before(() => {
    cy.task('db:restore')
  })

  it('saves an edited setting as admin', () => {
    const organizationName = `Organisation ${Date.now()}`
    cy.directLoginAs('admin')
    visitGlobalSettingsPage()

    getOrganizationNameField().clear().type(organizationName)
    cy.interceptGraphQLOperation({ operationName: 'UpdateGlobalSettingsMutation' })
    cy.contains('button', 'global.save').click()
    cy.wait('@UpdateGlobalSettingsMutation').its('response.body.data.updateGlobalSettings.errorCode').should('be.null')

    visitGlobalSettingsPage()
    getOrganizationNameField().should('have.value', organizationName)
  })
})
