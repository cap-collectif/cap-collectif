import { CapUIProvider } from '@cap-collectif/ui'
import { act, fireEvent, render, screen } from '@testing-library/react'
import * as React from 'react'
import { IntlProvider } from 'react-intl'
import { RelayEnvironmentProvider } from 'react-relay'
import { createMockEnvironment, MockPayloadGenerator } from 'relay-test-utils'
import type { OperationDescriptor } from 'relay-runtime'
import ProposalDrafts from './ProposalDrafts'

const mockSession = jest.fn()
const mockParticipantToken = jest.fn()

jest.mock('react-relay', () => ({
  ...jest.requireActual('react-relay'),
  useFragment: () => ({
    __typename: 'CollectStep',
    id: 'step-id',
    timeRange: { isOpen: true },
    form: { id: 'form-id', objectType: 'PROPOSAL' },
  }),
}))
jest.mock('@components/BackOffice/AppProvider/App.context', () => ({ useAppContext: () => mockSession() }))
jest.mock('@shared/utils/CookieMonster', () => ({
  __esModule: true,
  default: { getParticipantCookie: () => mockParticipantToken() },
}))
jest.mock('../ProposalForm/ProposalFormModal', () => () => null)

function page(operation: OperationDescriptor, first: number, last: number, hasNextPage: boolean) {
  return MockPayloadGenerator.generate(operation, {
    Query: () => ({
      [operation.request.node.params.name === 'ProposalDraftsQuery' ? 'step' : 'node']: {
        __typename: 'CollectStep',
        id: 'step-id',
        viewerProposalDrafts: { edges: [] },
        viewerProposalsUnpublished: {
          pageInfo: { endCursor: `cursor-${last}`, hasNextPage },
          edges: Array.from({ length: last - first + 1 }, (_, index) => {
            const number = first + index
            return {
              cursor: `cursor-${number}`,
              node: {
                id: `proposal-${number}`,
                title: `Proposal ${number}`,
                url: `/proposal/${number}`,
                notPublishedReason: 'WAITING_MODERATION',
                media: null,
                category: null,
              },
            }
          }),
        },
      },
    }),
  })
}

/**
 * @jest-status compliant
 * @jest-reason Exercises the personal list and cursor pagination with a Relay test environment.
 */
it.each([
  ['authenticated author', { id: 'author-id' }, undefined],
  ['anonymous participant', null, 'participant-token'],
])('loads the next personal proposals for an %s', async (_label, viewerSession, participantToken) => {
  mockSession.mockReturnValue({ viewerSession })
  mockParticipantToken.mockReturnValue(participantToken)
  const environment = createMockEnvironment()
  environment.mock.queueOperationResolver(operation => page(operation, 1, 100, true))

  render(
    <RelayEnvironmentProvider environment={environment}>
      <CapUIProvider>
        <IntlProvider locale="fr" messages={{ 'global.more': 'Voir plus' }}>
          <ProposalDrafts step={{} as never} />
        </IntlProvider>
      </CapUIProvider>
    </RelayEnvironmentProvider>,
  )

  await screen.findByText('Proposal 100')
  expect(screen.queryByText('Proposal 101')).toBeNull()
  fireEvent.click(screen.getByRole('button', { name: 'Voir plus' }))
  const next = environment.mock.getMostRecentOperation()
  expect(next.request.variables).toMatchObject({ cursor: 'cursor-100', count: 100 })
  if (participantToken) expect(next.request.variables.participantToken).toBe(participantToken)
  act(() => environment.mock.resolve(next, page(next, 101, 101, false)))

  expect(await screen.findByText('Proposal 101')).not.toBeNull()
  expect(screen.getByText('Proposal 1')).not.toBeNull()
  expect(screen.queryByRole('button', { name: 'Voir plus' })).toBeNull()
})
