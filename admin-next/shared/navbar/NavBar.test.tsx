import { CapUIProvider } from '@cap-collectif/ui'
import { act, fireEvent, render, screen, within } from '@testing-library/react'
import { IntlProvider } from 'react-intl'
import NavBar from './NavBar'
import { NavBarContextProvider } from './NavBar.context'
import { getTheme } from './NavBar.utils'

const { renderToString } = jest.requireActual<typeof import('react-dom/server')>('react-dom/server.node')

it('shows Plus only after measuring links that overflow', () => {
  const links = ['News', 'Events', 'Projects'].map(title => ({
    title,
    href: `/${title.toLowerCase()}`,
    children: [],
  }))
  const view = (
    <CapUIProvider>
      <IntlProvider locale="en" messages={{ 'global.navbar.see_more': 'Plus' }}>
        <NavBarContextProvider skipLinks={[]}>
          <NavBar links={links} theme={getTheme([])} logo={null}>
            {null}
          </NavBar>
        </NavBarContextProvider>
      </IntlProvider>
    </CapUIProvider>
  )
  const initial = document.createElement('div')
  initial.innerHTML = renderToString(view)
  expect(within(initial).queryByRole('button', { name: 'Plus' })).toBeNull()

  let availableWidth = 360
  let measure: () => void
  const previousObserver = global.ResizeObserver
  global.ResizeObserver = class extends previousObserver {
    constructor(private readonly callback: ResizeObserverCallback) {
      super(callback)
    }

    observe(element: Element) {
      if (element.tagName === 'NAV') measure = () => this.callback([], this)
    }
  }
  const viewport = jest.replaceProperty(window, 'innerWidth', 1280)
  const itemWidth = jest.spyOn(HTMLElement.prototype, 'offsetWidth', 'get').mockReturnValue(100)
  const boxWidth = jest.spyOn(HTMLElement.prototype, 'getBoundingClientRect').mockImplementation(function () {
    return { width: this.tagName === 'NAV' ? availableWidth : 50 } as DOMRect
  })

  try {
    render(view)
    act(() => measure())
    expect(screen.queryByRole('button', { name: 'Plus' })).toBeNull()

    availableWidth = 235
    act(() => measure())
    expect(screen.queryByRole('link', { name: 'Events' })).toBeNull()
    fireEvent.click(screen.getByRole('button', { name: 'Plus' }))
    expect(screen.getByRole('menuitem', { name: 'Events' })).toBeTruthy()
    expect(screen.getByRole('menuitem', { name: 'Projects' })).toBeTruthy()

    availableWidth = 360
    act(() => measure())
    expect(screen.queryByRole('button', { name: 'Plus' })).toBeNull()
    expect(screen.getByRole('link', { name: 'Projects' })).toBeTruthy()
  } finally {
    boxWidth.mockRestore()
    itemWidth.mockRestore()
    viewport.restore()
    global.ResizeObserver = previousObserver
  }
})
