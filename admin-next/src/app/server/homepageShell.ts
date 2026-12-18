/* eslint-disable relay/must-colocate-fragment-spreads */
import 'server-only'

import type { homepageShellQuery$data } from '@relay/homepageShellQuery.graphql'
import { cache } from 'react'
import { graphql } from 'relay-runtime'
import { getHomepageIdentity } from './homepage-context'
import { ssrGraphqlWithLocale } from './ssr-graphql-with-locale'

export const shellStoreFragment = graphql`
  fragment homepageShell_store on Query {
    ...RegistrationButton_query
    ...LoginButton_query
    ...ChartModal_query
    ...PrivacyModal_query
  }
`

const QUERY = graphql`
  query homepageShellQuery($isAuthenticated: Boolean!) {
    ...layout_data @relay(mask: false)
    ...NavBarMenu_site @relay(mask: false)
    ...homepageShell_store
    viewer @include(if: $isAuthenticated) {
      ...NavBarMenu_viewer @relay(mask: false)
    }
    title: siteParameter(keyname: "global.site.fullname") {
      value
    }
    description: siteParameter(keyname: "homepage.metadescription") {
      value
    }
    heroTitle: siteParameter(keyname: "homepage.jumbotron.title") {
      value
    }
    shareImage: siteImage(keyname: "homepage.picto") {
      media {
        url(format: "default_blockHeader")
      }
    }
  }
`

export const getHomepageShell = cache(async () => {
  const context = await getHomepageIdentity()

  return ssrGraphqlWithLocale<homepageShellQuery$data>(
    QUERY,
    { isAuthenticated: context?.isAuthenticated === true },
    { locale: context?.locale },
  )
})
