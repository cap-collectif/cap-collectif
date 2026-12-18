/*eslint-disable */
// @ts-nocheck
import 'core-js/es/object'
import * as moment from 'moment'
import 'moment-timezone'
import React from 'react'
import ReactDOM from 'react-dom'
import { shouldPolyfill } from '@formatjs/intl-pluralrules/should-polyfill'
import { shouldPolyfill as relativeShouldPolyfill } from '@formatjs/intl-relativetimeformat/should-polyfill'
import { isSafari } from '~/config'
import createLegacyApp from './legacyApp'

if (process.env.NODE_ENV === 'development') {
  if (new URLSearchParams(window.location.search).get('axe')) {
    global.axe(React, ReactDOM, 1000)
  }
}

// When chunk is not loaded
window.addEventListener('error', e => {
  if (/Loading chunk [\d]+ failed/.test(e.message)) {
    window.location.reload(true)
  }
})

/* ## MOMENT ## */
// Use window.locale to set the current locale data
const { locale, timeZone } = window

if (locale) {
  let localeMoment = null

  switch (locale) {
    case 'en-GB':
    case 'eu-EU':
      localeMoment = 'en-gb'
      break

    case 'de-DE':
      localeMoment = 'de'
      break

    case 'es-ES':
      localeMoment = 'es'
      break

    case 'nl-NL':
      localeMoment = 'nl'
      break

    case 'sv-SE':
      localeMoment = 'sv'
      break

    case 'fr-FR':
    case 'oc-OC':
    default:
      localeMoment = 'fr'
      break
  }

  // Quick way to detect IE11 as it also needs Intl polyfills
  if (!Intl.PluralRules) {
    require('moment/locale/fr')

    require('moment/locale/nl')

    require('moment/locale/en-gb')

    require('moment/locale/es')

    require('moment/locale/de')

    moment.locale(localeMoment)
    moment.tz.setDefault(timeZone)
  } else {
    import(`moment/locale/${localeMoment}`).then(() => {
      moment.locale(localeMoment)
      moment.tz.setDefault(timeZone)
    })
  }
}

window.__SERVER__ = false

// Sometimes an iframe import babel-polyfill (eg: typeform)
// This trick avoid multiple babel-polyfill loaded
if (!global._babelPolyfill) {
  require('babel-polyfill')
}

const config = require('./config').default

global.Cookies = require('js-cookie')

require('fancybox')($)

require('./modernizr')

require('es6-promise')

if (!global.fetch) {
  require('whatwg-fetch')
}

if (!Modernizr.intl) {
  require('./browserUpdate')
}

if (isSafari) {
  // polyfill for IntersectionObserver
  require('intersection-observer')
}

global.cookieMonster = require('@shared/utils/CookieMonster').default

async function polyfill(locale: string) {
  if (!shouldPolyfill(locale)) {
    return
  }

  // Load the polyfill 1st BEFORE loading data
  await import('@formatjs/intl-pluralrules/polyfill')

  switch (locale) {
    case 'en-GB':
    case 'eu-EU':
      await import('@formatjs/intl-pluralrules/locale-data/en')
      break

    case 'de-DE':
      await import('@formatjs/intl-pluralrules/locale-data/de')
      break

    case 'es-ES':
      await import('@formatjs/intl-pluralrules/locale-data/es')
      break

    case 'nl-NL':
      await import('@formatjs/intl-pluralrules/locale-data/nl')
      break

    case 'sv-SE':
      await import('@formatjs/intl-pluralrules/locale-data/sv')
      break

    case 'fr-FR':
    case 'oc-OC':
    default:
      await import('@formatjs/intl-pluralrules/locale-data/fr')
      break
  }
}

// react-intl@3.x polyfills for iNtErNeT eXpLoReR 11
if (!Intl.PluralRules) {
  polyfill(locale)
    .then((accepted, rejected) => {
      console.log('intl-pluralrules imported')
    })
    .catch(error => console.error('intl-pluralrules', error))
}

async function relativePolyfill(locale: string) {
  if (!relativeShouldPolyfill(locale)) {
    return
  }

  // Load the polyfill 1st BEFORE loading data
  await import('@formatjs/intl-relativetimeformat/polyfill')

  switch (locale) {
    case 'en-GB':
    case 'eu-EU':
      await import('@formatjs/intl-relativetimeformat/locale-data/en')
      break

    case 'de-DE':
      await import('@formatjs/intl-relativetimeformat/locale-data/de')
      break

    case 'es-ES':
      await import('@formatjs/intl-relativetimeformat/locale-data/es')
      break

    case 'nl-NL':
      await import('@formatjs/intl-relativetimeformat/locale-data/nl')
      break

    case 'sv-SE':
      await import('@formatjs/intl-relativetimeformat/locale-data/sv')
      break

    case 'fr-FR':
    case 'oc-OC':
    default:
      await import('@formatjs/intl-relativetimeformat/locale-data/fr')
      break
  }
}

if (!Intl.RelativeTimeFormat) {
  relativePolyfill(locale)
    .then((accepted, rejected) => {
      console.log('intl-relativetimeformat imported')
    })
    .catch(error => console.error('intl-relativetimeformat', error))
}

global.App = createLegacyApp(jQuery)
