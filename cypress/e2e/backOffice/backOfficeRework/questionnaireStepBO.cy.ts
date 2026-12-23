import { AdminQuestionnaireStepPage } from '~e2e/pages'
import { setupFeatureFlags } from '../../../support/setupFeatureFlags'

describe('Questionnaire Step back office', () => {
  setupFeatureFlags({ helpscout_beacon: false })

  beforeEach(() => {
    cy.task('db:restore')
    cy.directLoginAs('super_admin')
    cy.interceptGraphQLOperation({ operationName: 'UpdateQuestionnaireStepMutation' })
    cy.interceptGraphQLOperation({ operationName: 'UpdateQuestionnaireMutation' })
  })

  it('should update the questionnaire title and description', () => {
    AdminQuestionnaireStepPage.visitQuestionnaireStepPage()
    AdminQuestionnaireStepPage.fillLabel('Updated questionnaire title')
    cy.get('#questionnaire\\.description').clear().type('Updated questionnaire description')
    AdminQuestionnaireStepPage.addAShortAnswerQuestion('short title', 'short desc')
    AdminQuestionnaireStepPage.addAButtonsQuestion('short title', 'short desc')
    AdminQuestionnaireStepPage.openOptionnalSettingsAccordion()
    AdminQuestionnaireStepPage.fillMetaDescription('Meta description')
    AdminQuestionnaireStepPage.fillCustomCode('Custom code')
    AdminQuestionnaireStepPage.save()
      .its('request.body.variables.input.title')
      .should('eq', 'Updated questionnaire title')

    AdminQuestionnaireStepPage.visitQuestionnaireStepPage()
    cy.get('#label').should('have.value', 'Updated questionnaire title')
    cy.get('#questionnaire\\.description').should('have.value', 'Updated questionnaire description')
  })

  /**
   * @cypress-status compliant
   * @cypress-reason Checks local changes, explicit save and persistence across a fresh page load.
   */
  it('saves the conditional jump and redirection only when the step is saved', () => {
    const origin = "C'est la fin mais j'affiche quand même des choix"
    const destination = 'Hap ou Noel ?'
    const assertRedirection = () => {
      cy.getByDataCy('questionnaire-redirection').should('have.length', 12).contains(`${origin} -> ${destination}`)
    }

    const assertSaveCount = (count: number) => {
      cy.get('@UpdateQuestionnaireStepMutation.all').should('have.length', count)
      cy.get('@UpdateQuestionnaireMutation.all').should('have.length', count)
    }

    AdminQuestionnaireStepPage.visitQuestionnaireStepPageWithJumps()
    cy.getByDataCy('questionnaire-conditional-jump').should('have.length', 3)
    cy.getByDataCy('questionnaire-redirection').should('have.length', 11)

    AdminQuestionnaireStepPage.addAJump()
    cy.getByDataCy('questionnaire-conditional-jump').should('have.length', 4)
    assertSaveCount(0)

    AdminQuestionnaireStepPage.addARedirection(origin, destination)
    assertRedirection()
    assertSaveCount(0)

    AdminQuestionnaireStepPage.save()
    AdminQuestionnaireStepPage.visitQuestionnaireStepPageWithJumps()
    cy.getByDataCy('questionnaire-conditional-jump').should('have.length', 4)
    assertRedirection()
    assertSaveCount(1)
  })

  it('should include VOTING questionnaire in model list', () => {
    cy.task('run:sql', 'UPDATE questionnaire SET type = "VOTING" WHERE id = "questionnaire10"')
    cy.interceptGraphQLOperation({ operationName: 'QuestionnaireStepFormQuery' })
    cy.interceptGraphQLOperation({ operationName: 'QuestionnaireListFieldQuery' })
    cy.visit(
      'admin-next/project/UHJvamVjdDpwcm9qZWN0V2l0aEFub255bW91c1F1ZXN0aW9ubmFpcmU=/update-step/questionnaire-step/qStepProjectAnonymousQuestionnaire?operationType=CREATE',
    )
    cy.wait('@QuestionnaireStepFormQuery')
    AdminQuestionnaireStepPage.getFromModelTab().should('be.visible').click()
    AdminQuestionnaireStepPage.getFromModelTabListInput().should('be.visible').click()
    cy.wait('@QuestionnaireListFieldQuery')
    cy.contains('Questionnaire non rattaché').should('be.visible')
  })

  /**
   * @cypress-status compliant
   * @cypress-reason Covers browser layout and keyboard dismissal for an editor inside a question modal.
   */
  it('keeps the question and its advanced editor open when Escape exits fullscreen', () => {
    cy.viewport(1280, 900)
    AdminQuestionnaireStepPage.visitQuestionnaireStepPage()
    AdminQuestionnaireStepPage.editQuestion(0)

    cy.get('.cap-modal:visible').within(() => cy.contains('button', 'advanced-editor').click())
    cy.get('.jodit-toolbar-button_dots button:visible').click()
    cy.get('.jodit-toolbar-button_fullsize button:visible').click()
    cy.get('.jodit-container.jodit_fullsize').should($editor => {
      const editor = $editor[0]
      const { x, y, width, height } = editor.getBoundingClientRect()
      assert.deepEqual([x, y, width, height], [0, 0, 1280, 900])
      assert.exists(editor.ownerDocument.elementFromPoint(640, 450)?.closest('.jodit-wysiwyg'))
    })

    cy.get('.jodit_fullsize .jodit-wysiwyg').type('Unsaved description')
    cy.press(Cypress.Keyboard.Keys.ESC)

    cy.get('html').should('not.have.class', 'jodit_fullsize-box_true')
    cy.get('.cap-modal:visible').should('have.length', 2)
    cy.get('.cap-modal:visible').last().find('.jodit-wysiwyg').should('contain.text', 'Unsaved description')
  })

  it('edits a question and discards unsaved question changes', () => {
    AdminQuestionnaireStepPage.visitQuestionnaireStepPage()
    AdminQuestionnaireStepPage.editQuestion(0)
    cy.get('#temporaryQuestion\\.title').clear().type('Persisted question title')
    cy.get('#temporaryQuestion\\.description-JoditTextArea-fr_fr .jodit-wysiwyg')
      .clear()
      .type('Persisted question description')
    cy.get('#temporaryQuestion\\.helpText').clear().type('Persisted question help')
    cy.getByDataCy('last-step').click()
    cy.get('#temporaryQuestion\\.required').check({ force: true })
    cy.getByDataCy('finish-question').click()
    AdminQuestionnaireStepPage.save()

    AdminQuestionnaireStepPage.visitQuestionnaireStepPage()
    cy.contains('Persisted question title').should('be.visible')
    AdminQuestionnaireStepPage.editQuestion(0)
    cy.get('#temporaryQuestion\\.description-JoditTextArea-fr_fr .jodit-wysiwyg').should(
      'contain',
      'Persisted question description',
    )
    cy.get('#temporaryQuestion\\.helpText').should('have.value', 'Persisted question help')
    cy.getByDataCy('last-step').click()
    cy.get('#temporaryQuestion\\.required').should('be.checked')
    cy.get('button:visible').contains('global.back').click()
    cy.get('#temporaryQuestion\\.title').clear().type('Discarded question title')
    cy.contains('button', 'cancel').click()
    cy.contains('Persisted question title').should('be.visible')
    cy.contains('Discarded question title').should('not.exist')
  })
})
