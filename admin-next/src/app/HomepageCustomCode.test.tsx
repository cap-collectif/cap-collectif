import { render, waitFor } from '@testing-library/react'
import { ADS_COOKIE, ANALYTICS_COOKIE } from '@shared/utils/cookies'
import HomepageCustomCode, { installHomepageConsentCode } from './HomepageCustomCode'
import { INERT_HOMEPAGE_SCRIPT, runSharedCodeOnce } from './custom-code'
import { prepareHomepageCode } from './server/homepage-custom-code'

const { renderToString } = jest.requireActual<typeof import('react-dom/server')>('react-dom/server.node')

it('renders styles and structured data but leaves DOM-changing scripts for after hydration', () => {
  const siteCode = prepareHomepageCode('<script src="/replace-header.js"></script>')
  const homepageCode = prepareHomepageCode(
    '<style>header { color: red }</style><script type="application/ld+json">{"@type":"WebPage"}</script>' +
      '<script>document.querySelector("header").remove()</script>',
  )
  const html = renderToString(<HomepageCustomCode siteCode={siteCode} homepageCode={homepageCode} />)

  expect(html).toContain('<style>header { color: red }</style>')
  expect(html).toContain('<script type="application/ld+json">{"@type":"WebPage"}</script>')
  expect(html.match(new RegExp(`type="${INERT_HOMEPAGE_SCRIPT}"`, 'g'))).toHaveLength(2)
})

it('keeps custom code installed once after remounting and waits for each consent category', async () => {
  const append = document.body.append.bind(document.body)
  const replaceWith = Element.prototype.replaceWith
  const replaceSpy = jest.spyOn(Element.prototype, 'replaceWith').mockImplementation(function (...nodes) {
    for (const node of nodes) {
      if (node instanceof HTMLScriptElement) addedScripts.push(node)
    }
    replaceWith.apply(this, nodes)
  })
  const addedScripts: HTMLScriptElement[] = []
  const evalSpy = jest.spyOn(window, 'eval')
  const appendSpy = jest.spyOn(document.body, 'append').mockImplementation((...nodes) => {
    for (const node of nodes) {
      if (node instanceof HTMLScriptElement) {
        addedScripts.push(node)
        node.dispatchEvent(new Event('load'))
      } else append(node)
    }
  })
  const homepageCode = prepareHomepageCode(
    '<style>.header-img { color: red; }</style><script id="homepage-script">window.homepageLoaded = true</script>',
  )
  const analytics = '<script id="analytics-script">window.analyticsLoaded = true</script>'
  const ads = '<script id="ads-script">window.adsLoaded = true</script>'
  const siteCode = prepareHomepageCode('<script id="inline-module" type="module">1</script>')
  const view = () => (
    <HomepageCustomCode siteCode={siteCode} homepageCode={homepageCode} analytics={analytics} ads={ads} />
  )
  const scriptCount = (id: string) => addedScripts.filter(script => script.id === id).length

  try {
    document.cookie = `${ANALYTICS_COOKIE}=false`
    document.cookie = `${ADS_COOKIE}=false`
    const firstVisit = render(view())
    expect(firstVisit.container.querySelector('#homepage-custom-code style')).not.toBeNull()
    await waitFor(() => expect(scriptCount('homepage-script')).toBe(1))
    expect(scriptCount('inline-module')).toBe(1)
    expect(addedScripts.find(script => script.id === 'inline-module')?.type).toBe('module')
    expect(scriptCount('analytics-script')).toBe(0)
    expect(scriptCount('ads-script')).toBe(0)
    firstVisit.unmount()

    document.cookie = `${ANALYTICS_COOKIE}=true`
    render(view())
    installHomepageConsentCode('analytics', analytics)
    installHomepageConsentCode('ads', ads)
    await waitFor(() => expect(scriptCount('analytics-script')).toBe(1))
    expect(scriptCount('homepage-script')).toBe(1)
    expect(scriptCount('ads-script')).toBe(0)

    runSharedCodeOnce('analytics', analytics)
    expect(evalSpy).not.toHaveBeenCalled()

    document.cookie = `${ADS_COOKIE}=true`
    installHomepageConsentCode('ads', ads)
    await waitFor(() => expect(scriptCount('ads-script')).toBe(1))
  } finally {
    document.cookie = `${ANALYTICS_COOKIE}=; Max-Age=0`
    document.cookie = `${ADS_COOKIE}=; Max-Age=0`
    appendSpy.mockRestore()
    replaceSpy.mockRestore()
    evalSpy.mockRestore()
  }
})
