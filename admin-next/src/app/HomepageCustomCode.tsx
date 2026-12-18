'use client'

import { ADS_COOKIE, ANALYTICS_COOKIE } from '@shared/utils/cookies'
import { useEffect, useRef } from 'react'
import createLegacyApp from '../../../frontend/js/legacyApp'
import { INERT_HOMEPAGE_SCRIPT, isJavaScript, markCustomCodeInstalled } from './custom-code'
import type { PreparedHomepageCode } from './server/homepage-custom-code'

const bootstrapSrc = 'https://stackpath.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js'
const bootstrapIntegrity = 'sha384-aJ21OjlMXNL5UyIl/XNwTMqvzeRMZH2w8c5cRVpzpU8Y5bApTppSuUkhZXN0VxHd'

let scriptQueue = Promise.resolve()
let inlineModuleSequence = 0

const enqueue = (install: () => Promise<void>) => {
  scriptQueue = scriptQueue.then(install).catch(error => {
    console.error('Unable to install homepage custom code', error)
  })
}

const deferPassedPageEvent = (
  target: Document | Window,
  type: 'DOMContentLoaded' | 'load',
  isExecuting: () => boolean,
  hasPassed: () => boolean,
) => {
  const replay = new EventTarget()
  const listeners = new Map<EventListenerOrEventListenerObject, EventListener>()
  const add = target.addEventListener
  const remove = target.removeEventListener

  target.addEventListener = (name, listener, options) => {
    if (name !== type || !listener || !isExecuting() || !hasPassed()) {
      add.call(target, name, listener, options)
      return
    }

    if (!listeners.has(listener)) {
      listeners.set(listener, event => {
        if (typeof listener === 'function') listener.call(target, event)
        else listener.handleEvent(event)
      })
    }
    replay.addEventListener(name, listeners.get(listener), options)
  }

  target.removeEventListener = (name, listener, options) => {
    if (name === type) replay.removeEventListener(name, listeners.get(listener), options)
    remove.call(target, name, listener, options)
  }

  return () => {
    target.addEventListener = add
    target.removeEventListener = remove
    if (!listeners.size) return

    const event = new Event(type)
    Object.defineProperties(event, {
      target: { value: document },
      currentTarget: { value: target },
    })
    replay.dispatchEvent(event)
  }
}

const captureLatePageEvents = (isExecuting: () => boolean) => {
  const navigation = performance.getEntriesByType?.('navigation')[0] as PerformanceNavigationTiming | undefined
  const completeReady = deferPassedPageEvent(
    document,
    'DOMContentLoaded',
    isExecuting,
    () => !!navigation?.domContentLoadedEventStart || document.readyState === 'complete',
  )
  const completeLoad = deferPassedPageEvent(
    window,
    'load',
    isExecuting,
    () => !!navigation?.loadEventStart || document.readyState === 'complete',
  )
  return () => {
    completeReady()
    completeLoad()
  }
}

const runInlineModule = (script: HTMLScriptElement, insert: () => void) => {
  const event = `capco-homepage-inline-module-${inlineModuleSequence++}`
  const onModuleStart = () => {
    // Modules have no currentScript. Capture only during their synchronous entry code.
    queueMicrotask(captureLatePageEvents(() => document.currentScript === null))
  }
  const cleanup = () => document.removeEventListener(event, onModuleStart)
  document.addEventListener(event, onModuleStart, { once: true })
  script.addEventListener('load', cleanup, { once: true })
  script.addEventListener('error', cleanup, { once: true })
  script.textContent = `globalThis.document.dispatchEvent(new globalThis.Event(${JSON.stringify(event)}));\n${
    script.textContent
  }`
  try {
    insert()
  } catch (error) {
    cleanup()
    throw error
  }
}

const runScript = async (script: HTMLScriptElement, insert: () => void) => {
  const isModule = script.type.trim().toLowerCase() === 'module'
  if (isModule) {
    if (!script.hasAttribute('async')) script.async = false
    if (!script.hasAttribute('src')) {
      runInlineModule(script, insert)
      return
    }
  }

  const waitsForDownload =
    isJavaScript(script.type) && !!script.getAttribute('src') && !script.hasAttribute('async') && !script.noModule
  const replayPageEvents = captureLatePageEvents(() => document.currentScript === script)
  try {
    if (waitsForDownload) {
      script.async = false
      await new Promise<void>(resolve => {
        script.addEventListener('load', () => resolve(), { once: true })
        script.addEventListener('error', () => resolve(), { once: true })
        insert()
      })
    } else {
      insert()
    }
  } finally {
    replayPageEvents()
  }
}

const installCompatibility = async () => {
  for (const src of ['/jquery-3.5.1.min.js', bootstrapSrc]) {
    const script = document.createElement('script')
    script.src = src
    if (src === bootstrapSrc) {
      script.integrity = bootstrapIntegrity
      script.crossOrigin = 'anonymous'
    }
    await runScript(script, () => document.body.append(script))
  }

  const legacyWindow = window as Window & {
    jQuery?: Parameters<typeof createLegacyApp>[0]
    App?: ReturnType<typeof createLegacyApp>
  }
  const $ = legacyWindow.jQuery
  if ($) {
    const { default: installFancybox } = await import('fancybox')
    installFancybox($)
    const app = createLegacyApp($)
    legacyWindow.App = {
      ...app,
      customModal: element => app.customModal($(element).addClass('homepage-custom-modal')),
    }
  }
}

const installCodeSlot = async (slot: HTMLElement) => {
  const sources = slot.querySelectorAll<HTMLScriptElement>(`script[type="${INERT_HOMEPAGE_SCRIPT}"]`)
  for (const source of Array.from(sources)) {
    const script = document.createElement('script')
    for (const { name, value } of Array.from(source.attributes)) {
      if (name === 'data-homepage-script-type') script.type = value
      else if (name !== 'type' && name !== 'data-homepage-script-code') script.setAttribute(name, value)
    }
    script.textContent = source.getAttribute('data-homepage-script-code') ?? source.textContent
    await runScript(script, () => source.replaceWith(script))
  }
}

export const installHomepageConsentCode = (key: 'analytics' | 'ads', code?: string | null) => {
  const cookie = key === 'analytics' ? ANALYTICS_COOKIE : ADS_COOKIE
  if (!code || !document.cookie.split('; ').includes(`${cookie}=true`) || !markCustomCodeInstalled(key, code)) return

  enqueue(async () => {
    const markup = code.trimStart().startsWith('<') ? code : '<script></script>'
    const fragment = new DOMParser().parseFromString(markup, 'text/html')
    if (markup !== code) fragment.querySelector('script').textContent = code

    for (const node of Array.from(fragment.querySelectorAll('script, style, link[rel="stylesheet"]'))) {
      if (node instanceof HTMLScriptElement) {
        const script = document.createElement('script')
        for (const { name, value } of Array.from(node.attributes)) script.setAttribute(name, value)
        script.textContent = node.textContent
        await runScript(script, () => document.body.append(script))
      } else {
        document.head.append(node)
      }
    }
  })
}

export default function HomepageCustomCode({
  siteCode,
  homepageCode,
  analytics,
  ads,
}: {
  siteCode?: PreparedHomepageCode | null
  homepageCode?: PreparedHomepageCode | null
  analytics?: string
  ads?: string
}) {
  const siteSlot = useRef<HTMLDivElement>(null)
  const homepageSlot = useRef<HTMLDivElement>(null)

  useEffect(() => {
    if (markCustomCodeInstalled('homepage-compatibility-scripts', 'legacy')) enqueue(installCompatibility)

    for (const [snippet, slot] of [
      [siteCode, siteSlot.current],
      [homepageCode, homepageSlot.current],
    ] as const) {
      if (snippet && slot && markCustomCodeInstalled(slot.id, snippet.code)) enqueue(() => installCodeSlot(slot))
    }

    installHomepageConsentCode('analytics', analytics)
    installHomepageConsentCode('ads', ads)
  }, [siteCode, homepageCode, analytics, ads])

  return (
    <>
      {siteCode && (
        <div
          id="homepage-site-code"
          className="homepage-custom-html"
          ref={siteSlot}
          dangerouslySetInnerHTML={{ __html: siteCode.markup }}
        />
      )}
      {homepageCode && (
        <div
          id="homepage-custom-code"
          className="homepage-custom-html"
          ref={homepageSlot}
          dangerouslySetInnerHTML={{ __html: homepageCode.markup }}
        />
      )}
    </>
  )
}
