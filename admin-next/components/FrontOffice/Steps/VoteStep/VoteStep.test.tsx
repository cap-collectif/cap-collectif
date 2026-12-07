import { CapUIProvider } from '@cap-collectif/ui'
import { buildToastUrl } from '@components/ParticipationWorkflow/utils/buildToastUrl'
import { render, screen } from '@testing-library/react'
import React from 'react'
import { IntlProvider } from 'react-intl'
import VoteStep from './VoteStep'

jest.mock('@components/BackOffice/AppProvider/App.context', () => ({ useAppContext: () => ({ viewerSession: null }) }))
jest.mock('@shared/navbar/NavBar.context', () => ({ useNavBarContext: () => ({ setBreadCrumbItems: jest.fn() }) }))
jest.mock('next-client-cookies', () => ({ useCookies: () => ({ get: () => undefined }) }))
jest.mock('nuqs', () => ({ parseAsString: { withDefault: jest.fn() }, useQueryStates: () => [{}] }))
jest.mock('react-relay', () => ({ useLazyLoadQuery: () => ({ step: null }) }))
jest.mock('src/app/styles', () => ({ LeafletStyles: () => null }))
jest.mock('./VoteStep.queries', () => ({ buildVoteStepQueryVariables: () => ({}) }))
jest.mock('./VoteStepHeroSection', () => () => null)
jest.mock('./VoteStepWebLayout', () => () => null)

const confirmation = 'Votre participation est validée'

const renderVoteStep = (type: 'CollectStep' | 'SelectionStep') =>
  render(
    <React.StrictMode>
      <IntlProvider
        locale="fr"
        messages={{
          'your-participation-is-confirmed': confirmation,
          'navbar.homepage': 'Accueil',
          'global.project.label': 'Projets',
        }}
      >
        <CapUIProvider>
          <VoteStep
            prefetchedStep={
              {
                id: 'step-id',
                label: 'Propositions',
                __typename: type,
                project: { title: 'Projet', url: '/project/test' },
              } as React.ComponentProps<typeof VoteStep>['prefetchedStep']
            }
          />
        </CapUIProvider>
      </IntlProvider>
    </React.StrictMode>,
  )

afterEach(() => {
  window.history.replaceState(null, '', '/')
})

it.each([
  ['collect', 'CollectStep'],
  ['selection', 'SelectionStep'],
] as const)('shows the confirmation toast on the %s step after a redirect', (route, type) => {
  const stepUrl = `/project/test/${route}/propositions?sort=last#list`
  const redirectUrl = buildToastUrl(stepUrl, { variant: 'success', message: 'your-participation-is-confirmed' })
  const historyState = { step: type }
  window.history.replaceState(historyState, '', redirectUrl)

  const { unmount } = renderVoteStep(type)

  expect(screen.getByText(confirmation)).toBeTruthy()
  expect(`${window.location.pathname}${window.location.search}${window.location.hash}`).toBe(stepUrl)
  expect(window.history.state).toEqual(historyState)

  unmount()
  renderVoteStep(type)

  expect(screen.queryByText(confirmation)).toBeNull()
})

it('ignores a malformed toast on the proposal list', () => {
  const stepUrl = '/project/test/collect/propositions?sort=last'
  window.history.replaceState(null, '', `${stepUrl}&toast=invalid`)

  renderVoteStep('CollectStep')

  expect(screen.queryByLabelText('Close')).toBeNull()
  expect(`${window.location.pathname}${window.location.search}`).toBe(stepUrl)
})
