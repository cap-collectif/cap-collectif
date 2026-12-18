import { parseFragment, serialize } from 'parse5'
import type { DefaultTreeAdapterMap } from 'parse5'
import { INERT_HOMEPAGE_SCRIPT, shouldDeferCustomScript } from '../custom-code'

export type PreparedHomepageCode = {
  code: string
  markup: string
}

const deferActiveScripts = (parent: DefaultTreeAdapterMap['parentNode']) => {
  for (const node of parent.childNodes) {
    if (!('tagName' in node)) continue

    if (node.tagName === 'script') {
      const type = node.attrs.find(attr => attr.name === 'type')
      if (!shouldDeferCustomScript(type?.value)) continue

      if (type) type.name = 'data-homepage-script-type'
      node.attrs.push({ name: 'type', value: INERT_HOMEPAGE_SCRIPT })
    } else {
      deferActiveScripts(node)
    }
  }
}

export const prepareHomepageCode = (code?: string | null): PreparedHomepageCode | null => {
  if (!code) return null

  // Keep the original DOM positions and make the scripts inert until hydration.
  const fragment = parseFragment(code.trimStart().startsWith('<') ? code : '<script></script>')
  if (!code.trimStart().startsWith('<')) {
    const script = fragment.childNodes[0]
    if ('tagName' in script) {
      // Keep raw JavaScript out of the HTML parser, including any literal closing script tags.
      script.attrs.push({ name: 'data-homepage-script-code', value: code })
    }
  }
  deferActiveScripts(fragment)

  return { code, markup: serialize(fragment) }
}
