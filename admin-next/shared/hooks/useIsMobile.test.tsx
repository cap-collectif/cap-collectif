import { act } from '@testing-library/react'
import { hydrateRoot } from 'react-dom/client'
import useIsMobile from './useIsMobile'

const { renderToString } = jest.requireActual<typeof import('react-dom/server')>('react-dom/server.node')

const Layout = () => <p>{useIsMobile() ? 'Mobile' : 'Desktop'}</p>

it('hydrates the server layout on mobile and responds to viewport changes', async () => {
  const mediaQuery = new EventTarget()
  let matches = true
  const query = {
    get matches() {
      return matches
    },
    addEventListener: mediaQuery.addEventListener.bind(mediaQuery),
    removeEventListener: mediaQuery.removeEventListener.bind(mediaQuery),
  } as MediaQueryList
  const matchMedia = jest.spyOn(window, 'matchMedia').mockReturnValue(query)
  const container = document.createElement('div')
  const onRecoverableError = jest.fn()
  let root: ReturnType<typeof hydrateRoot> | undefined

  try {
    container.innerHTML = renderToString(<Layout />)
    const serverLayout = container.firstElementChild
    expect(serverLayout?.textContent).toBe('Desktop')

    await act(async () => {
      root = hydrateRoot(container, <Layout />, { onRecoverableError })
    })
    expect(container.firstElementChild).toBe(serverLayout)
    expect(container.textContent).toBe('Mobile')
    expect(onRecoverableError).not.toHaveBeenCalled()

    act(() => {
      matches = false
      mediaQuery.dispatchEvent(new Event('change'))
    })
    expect(container.textContent).toBe('Desktop')
  } finally {
    if (root) act(() => root?.unmount())
    matchMedia.mockRestore()
  }
})
