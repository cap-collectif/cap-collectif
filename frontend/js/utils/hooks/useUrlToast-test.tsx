import React from 'react'
import { createRoot, Root } from 'react-dom/client'
import { act } from 'react-dom/test-utils'
import { IntlProvider } from 'react-intl'
import { toast } from '@cap-collectif/ui'
import messages from '../../../../translations/fr-FR.json'
import { useUrlToast } from './useUrlToast'

// Observe the public design-system notification boundary, retaining real URL parsing and translation.
jest.mock('@cap-collectif/ui', () => ({ toast: jest.fn() }))
jest.mock('react-intl', () => jest.requireActual('react-intl'))

const Notification = () => {
  useUrlToast()
  return null
}

/**
 * @jest-status compliant
 * @jest-reason Exercises cancellation redirect parameters through the real hook and French ICU messages.
 */
describe('Vote cancellation notifications', () => {
  let root: Root
  let container: HTMLDivElement

  beforeEach(() => {
    container = document.createElement('div')
    document.body.appendChild(container)
    root = createRoot(container)
  })

  afterEach(() => {
    act(() => root.unmount())
    container.remove()
    window.history.replaceState({}, '', '/')
  })

  const cases: [string, string, string, string, string][] = []
  for (const [voteType, possessive, demonstrative, ending] of [
    ['vote', 'Votre vote', 'Ce vote', 'annulé'],
    ['support', 'Votre soutien', 'Ce soutien', 'annulé'],
    ['sign', 'Votre signature', 'Cette signature', 'annulée'],
  ]) {
    cases.push(
      ['cancelled', voteType, 'proposal', 'success', `${possessive} a bien été ${ending}.`],
      [
        'closed',
        voteType,
        'proposal',
        'warning',
        `${possessive} ne peut plus être ${ending} car l’étape est terminée.`,
      ],
      ['already-cancelled', voteType, 'proposal', 'info', `${demonstrative} a déjà été ${ending}.`],
    )
    for (const [objectType, noun] of [
      ['proposal', 'proposition'],
      ['petition', 'pétition'],
    ]) {
      cases.push([
        'trashed',
        voteType,
        objectType,
        'warning',
        `Cette ${noun} a été mise à la corbeille : ${possessive.toLowerCase()} ne peut plus être ${ending}.`,
      ])
    }
  }
  cases.push(
    ['expired', 'vote', 'proposal', 'warning', 'Le lien a expiré'],
    ['invalid', 'vote', 'proposal', 'danger', 'Ce lien ne permet plus d’annuler votre participation.'],
  )

  it.each(cases)('displays %s for %s on a %s in French', (status, voteType, objectType, variant, content) => {
    const url = new URL(window.location.href)
    url.searchParams.set('keep', 'list')
    url.searchParams.set(
      'toast',
      JSON.stringify({
        variant,
        message: `front.proposal-vote.cancellation-${status}`,
        values: { voteType, objectType },
      }),
    )
    window.history.replaceState({}, '', url)
    act(() =>
      root.render(
        <IntlProvider locale="fr" messages={messages}>
          <Notification />
        </IntlProvider>,
      ),
    )

    expect(toast).toHaveBeenCalledTimes(1)
    expect(toast).toHaveBeenCalledWith({ variant, content })
    expect(new URL(window.location.href).searchParams.get('toast')).toBeNull()
    expect(new URL(window.location.href).searchParams.get('keep')).toBe('list')
  })
})
