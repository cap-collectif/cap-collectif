'use client'

import { useServerInsertedHTML } from 'next/navigation'
import { ReactNode, useState } from 'react'
import { createGlobalStyle, ServerStyleSheet, StyleSheetManager, type CSSObject } from 'styled-components'

export const HomepageTheme = createGlobalStyle<{ $variables: CSSObject }>`
  .home-page body {
    ${({ $variables }) => $variables}
    color: var(--homepage-body-text, #333);
  }
`

export default function HomepageStyles({ children }: { children: ReactNode }) {
  const [sheet] = useState(() => new ServerStyleSheet())

  useServerInsertedHTML(() => {
    const styles = sheet.getStyleElement()
    sheet.instance.clearTag()
    return <>{styles}</>
  })

  if (typeof window !== 'undefined') return <>{children}</>
  return <StyleSheetManager sheet={sheet.instance}>{children}</StyleSheetManager>
}
