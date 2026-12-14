import { CapUIProvider } from '@cap-collectif/ui'
import { fireEvent, render, screen, within } from '@testing-library/react'
import { IntlProvider } from 'react-intl'
import PriorModerationDisableConfirmationModal from './PriorModerationDisableConfirmationModal'

const messages = {
  'admin.collect-step.prior-moderation.disable-confirmation-title': 'Disable moderation?',
  'admin.collect-step.prior-moderation.disable-confirmation-description-count':
    '{count, plural, one {# proposal is awaiting moderation. It will be published when the step is saved.} other {# proposals are awaiting moderation. They will be published when the step is saved.}}',
  'admin.collect-step.prior-moderation.disable-confirmation-submit': 'Disable and publish',
  'global.cancel': 'Cancel',
}

/**
 * @jest-status compliant
 * @jest-reason Verifies the visible confirmation contract before publishing pending proposals.
 */
describe('PriorModerationDisableConfirmationModal', () => {
  it('confirms publishing all pending proposals', () => {
    const onClose = jest.fn()
    const onConfirm = jest.fn()

    render(
      <CapUIProvider>
        <IntlProvider
          locale="en"
          messages={{
            ...messages,
            'admin.collect-step.prior-moderation.disable-future-publication-warning':
              'Future proposals submitted in this step will be published without moderation.',
          }}
        >
          <PriorModerationDisableConfirmationModal
            isLoading={false}
            onClose={onClose}
            onConfirm={onConfirm}
            pendingProposalsCount={2}
            show
          />
        </IntlProvider>
      </CapUIProvider>,
    )

    expect(screen.getByRole('heading', { name: 'Disable moderation?' })).not.toBeNull()
    expect(
      within(screen.getByRole('alert')).getByText(
        '2 proposals are awaiting moderation. They will be published when the step is saved.',
      ),
    ).not.toBeNull()
    expect(
      screen.getByText('Future proposals submitted in this step will be published without moderation.'),
    ).not.toBeNull()

    fireEvent.click(screen.getByRole('button', { name: 'Disable and publish' }))

    expect(onConfirm).toHaveBeenCalledTimes(1)
  })

  it('uses singular wording and closes without publishing when cancelled', () => {
    const onClose = jest.fn()
    const onConfirm = jest.fn()

    render(
      <CapUIProvider>
        <IntlProvider locale="en" messages={messages}>
          <PriorModerationDisableConfirmationModal
            isLoading={false}
            onClose={onClose}
            onConfirm={onConfirm}
            pendingProposalsCount={1}
            show
          />
        </IntlProvider>
      </CapUIProvider>,
    )

    expect(
      screen.getByText('1 proposal is awaiting moderation. It will be published when the step is saved.'),
    ).not.toBeNull()
    expect(
      screen.getByText('Les prochaines propositions déposées dans cette étape seront publiées sans modération.'),
    ).not.toBeNull()

    fireEvent.click(screen.getByRole('button', { name: 'Cancel' }))

    expect(onClose).toHaveBeenCalledTimes(1)
    expect(onConfirm).not.toHaveBeenCalled()
  })
})
