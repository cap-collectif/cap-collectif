import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

/**
 * @cypress-status compliant
 * @cypress-reason Save check of a rarely used back-office settings page, following the appearance settings reference.
 */
describe('Global settings back office', () => {
  setupFeatureFlags({ unstable__sonata_migration_to_admin_next: true })

  const visitGlobalSettingsPage = () => {
    cy.interceptGraphQLOperation({ operationName: 'GlobalSettingsListQuery' })
    cy.visit('/admin-next/global-settings', { failOnStatusCode: false })
    cy.wait('@GlobalSettingsListQuery').its('response.statusCode').should('not.eq', 500)
  }

  // Translations are disabled in tests: the row shows the keyname of the setting
  const getOrganizationNameRow = () => cy.contains('.cap-global-settings-list-row', 'global.site.organization_name')

  before(() => {
    cy.task('db:restore')
  })

  it('saves an edited setting as admin', () => {
    const organizationName = `Organisation ${Date.now()}`
    cy.directLoginAs('admin')
    visitGlobalSettingsPage()

    getOrganizationNameRow().find('.cap-global-settings-list-edit-button').click()
    cy.get('#global-setting-modal-value').clear().type(organizationName)
    cy.interceptGraphQLOperation({ operationName: 'UpdateGlobalSettingsMutation' })
    cy.get('#global-setting-modal-save-button').click()
    cy.wait('@UpdateGlobalSettingsMutation').its('response.body.data.updateGlobalSettings.errorCode').should('be.null')
    getOrganizationNameRow().should('contain', organizationName)

    visitGlobalSettingsPage()
    getOrganizationNameRow().should('contain', organizationName)
  })
})
