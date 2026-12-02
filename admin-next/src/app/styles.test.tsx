/**
 * @jest-environment-options {"customExportConditions": ["node", "node-addons"]}
 */
/* eslint-env jest */
import { render, screen } from '@testing-library/react'
import { renderToStaticMarkup } from 'react-dom/server'
import { ServerStyleSheet } from 'styled-components'
import WYSIWYGRender from '@shared/form/WYSIWYGRender'
import { getTheme } from '@shared/navbar/NavBar.utils'
import { GlobalFrontOfficeCKEDITORStyles, GlobalFrontOfficeStyles } from './styles'

/**
 * @jest-status compliant
 * @jest-reason Checks computed table borders with the real shared stylesheet and content renderer.
 */
describe('Front office rich text table borders', () => {
  it.each([
    ['layout grid', '', '', '0px'],
    ['CKEditor layout grid', 'border="0"', '', '0px'],
    ['CKEditor table', 'border="1"', '', '1px'],
    ['CKEditor table with a larger border', 'border="2"', '', '1px'],
    ['explicit table', 'class="table"', '', '1px'],
    ['custom inline borders', '', 'style="border: 2px solid red"', '2px'],
  ])('renders %s borders', (_name, tableAttributes, cellAttributes, expectedWidth) => {
    const sheet = new ServerStyleSheet()
    try {
      renderToStaticMarkup(sheet.collectStyles(<GlobalFrontOfficeCKEDITORStyles />))
      render(
        <>
          {/* Match the UI reset used by the front office. */}
          <style>{'* { border-width: 0; border-style: solid; }'}</style>
          {sheet.getStyleElement()}
          <WYSIWYGRender
            className="old-editor"
            value={`<table ${tableAttributes}><thead><tr><th ${cellAttributes}>Heading</th></tr></thead><tbody><tr><td ${cellAttributes}>Content</td></tr></tbody></table>`}
          />
        </>,
      )

      for (const role of ['columnheader', 'cell']) {
        expect(getComputedStyle(screen.getByRole(role)).borderTopWidth).toBe(expectedWidth)
      }
    } finally {
      sheet.seal()
    }
  })
})

/**
 * @jest-status compliant
 * @jest-reason Checks the computed button styles on an authored link in front office rich text.
 */
it('renders an outlined primary button in front office rich text', () => {
  const sheet = new ServerStyleSheet()
  try {
    renderToStaticMarkup(
      sheet.collectStyles(
        <GlobalFrontOfficeStyles
          {...getTheme([])}
          bodyFonts="sans-serif"
          titleFonts="sans-serif"
          heroBodyFonts="sans-serif"
          heroTitleFonts="sans-serif"
        />,
      ),
    )
    render(
      <>
        {sheet.getStyleElement()}
        <WYSIWYGRender value='<p><a class="btn btn-primary btn--outline" href="/projects">Participer</a></p>' />
      </>,
    )

    const link = screen.getByRole('link', { name: 'Participer' })
    expect(link.getAttribute('href')).toBe('/projects')
    const style = getComputedStyle(link)
    expect(style.borderTopStyle).toBe('solid')
    expect(style.paddingLeft).toBe('12px')
  } finally {
    sheet.seal()
  }
})
