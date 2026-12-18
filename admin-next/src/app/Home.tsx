'use client'

import type { HomepageEmailConfirmationMutation } from '@relay/HomepageEmailConfirmationMutation.graphql'
import type { homepageShellQuery$data } from '@relay/homepageShellQuery.graphql'
import { CookieConsentScriptProvider } from '@components/FrontOffice/Cookies/CookieManager'
import { ImageOriginContext } from '@shared/ui/Image'
import { ProjectCardContent } from '@shared/projectCard/ProjectCard'
import { pageHomePageMetadataQuery$data } from '@relay/pageHomePageMetadataQuery.graphql'
import workflowQuery from '@relay/ParticipationWorkflowModalQuery.graphql'
import getEnvironment, { createRelayEnvironment } from '@utils/relay-environement'
import unescape from 'lodash/unescape'
export { default as HomepageShareButtons } from '@components/FrontOffice/SocialNetworks/ShareButtons'
import executeFunction from 'network/executeFunction'
import { ReactNode, useContext, useMemo, useState } from 'react'
import { useIntl } from 'react-intl'
import { graphql, RelayEnvironmentProvider, useMutation } from 'react-relay'
import { createOperationDescriptor, getRequest, GraphQLResponse, Network } from 'relay-runtime'
import MainLayout from './MainLayout'
import { HomepageLayoutContext } from './Providers'
import type { PreparedHomepageCode } from './server/homepage-custom-code'
import type { HomepageVoiceWorkflow } from './server/homepage-voice-workflow'
import HomepageCustomCode, { installHomepageConsentCode } from './HomepageCustomCode'

const SHELL_STORE_QUERY = graphql`
  query HomeShellStoreQuery {
    ...homepageShell_store
  }
`

const mutationNetwork = Network.create((operation, variables, cacheConfig, uploadables) => {
  if (operation.operationKind !== 'mutation') throw new Error(`Missing homepage server data for ${operation.name}`)
  return executeFunction(operation, variables, cacheConfig, uploadables) as Promise<GraphQLResponse>
})

export type HomepageSectionData = pageHomePageMetadataQuery$data['displayableHomePageSections'][number]

const RESEND_CONFIRMATION = graphql`
  mutation HomepageEmailConfirmationMutation {
    resendEmailConfirmation {
      errorCode
    }
  }
`

export function HomepageEmailConfirmation({ email }: { email: string }) {
  const intl = useIntl()
  const [resend, sending] = useMutation<HomepageEmailConfirmationMutation>(RESEND_CONFIRMATION)
  const [sent, setSent] = useState(false)
  const label = sent ? 'user.confirm.sent' : sending ? 'user.confirm.sending' : 'user.confirm.resend'

  return (
    <div id="alert-email-not-confirmed" className="alert alert-warning mb-0" role="alert">
      <div className="container">
        <div className="col-md-7">
          {intl.formatMessage(
            { id: 'email-address-confirmation-banner-message' },
            { emailAddress: email, b: chunks => <b>{chunks}</b> },
          )}{' '}
          <a href="https://aide-utilisateurs.helpscoutdocs.com/article/347-pourquoi-dois-je-confirmer-mon-adresse-electronique">
            {intl.formatMessage({ id: 'cnil.learn' })}
          </a>
        </div>
        <div className="col-md-5">
          <button
            type="button"
            className="btn btn-primary"
            disabled={sent || sending}
            onClick={() => resend({ variables: {}, onCompleted: () => setSent(true), onError: () => setSent(true) })}
          >
            {intl.formatMessage({ id: label })}
          </button>{' '}
          <a className="btn btn-default" href="/profile/edit-profile#account">
            {intl.formatMessage({ id: 'user.confirm.update' })}
          </a>
        </div>
      </div>
    </div>
  )
}

export function HomepageProjects({ section, url }: { section: HomepageSectionData; url: string }) {
  const intl = useIntl()
  const { nodes, showAll } = section.projectCards

  return (
    <section id="projects" className="section--custom">
      <div className="container">
        {section.title && <h2 className="h2">{section.title}</h2>}
        {section.teaser && <p className="block">{section.teaser}</p>}
        {section.body && <div dangerouslySetInnerHTML={{ __html: section.body }} />}
        <div className="row homepage-card-grid">
          {nodes.map(project => (
            <ProjectCardContent key={project.id} project={project} title={unescape(project.title)} />
          ))}
          {nodes.length === 0 && intl.formatMessage({ id: 'project.none' })}
        </div>
        {showAll && (
          <div className="homepage-section-links">
            <a href={url} className="btn btn-primary btn--outline see-more-projects-button">
              {intl.formatMessage({ id: 'project.see_all' })}
            </a>
          </div>
        )}
      </div>
    </section>
  )
}

export function HomepageNotices({ notices = {} }: { notices?: Record<string, string[]> }) {
  const [dismissed, setDismissed] = useState<string[]>([])
  const intl = useIntl()

  return (
    <div id="symfony-flash-messages">
      {Object.entries(notices).flatMap(([type, messages]) =>
        messages.map((message, index) => {
          const key = `${type}-${index}`
          if (dismissed.includes(key)) return null

          return (
            <div
              key={key}
              className={`alert alert-${type} alert-dismissible flash-notif alert--no-radius`}
              role="alert"
            >
              <button
                type="button"
                className="close"
                aria-label={intl.formatMessage({ id: 'global.close' })}
                onClick={() => setDismissed(previous => [...previous, key])}
              >
                ×
              </button>
              <span>{message}</span>
            </div>
          )
        }),
      )}
    </div>
  )
}

export const Home = ({
  children,
  currentUrl,
  workflow,
  siteCode,
  homepageCode,
  initialLocaleCookie,
  preferredLocale,
  localeLabels,
}: {
  children: ReactNode
  currentUrl: string
  workflow?: HomepageVoiceWorkflow
  siteCode?: PreparedHomepageCode | null
  homepageCode?: PreparedHomepageCode | null
  initialLocaleCookie: string | null
  preferredLocale?: string | null
  localeLabels: Record<string, string>
}) => {
  const { featureFlags, SSRData } = useContext(HomepageLayoutContext)
  const environment = useMemo(() => {
    const relay = getEnvironment(featureFlags, createRelayEnvironment(mutationNetwork))

    relay.commitPayload(createOperationDescriptor(getRequest(SHELL_STORE_QUERY), {}), SSRData)
    if (workflow) {
      relay.commitPayload(createOperationDescriptor(getRequest(workflowQuery), workflow.variables), workflow.data)
    }

    return relay
  }, [featureFlags, SSRData, workflow])

  return (
    <RelayEnvironmentProvider environment={environment}>
      <ImageOriginContext.Provider value={new URL(currentUrl).origin}>
        <div id="app-wrapper">
          <CookieConsentScriptProvider value={installHomepageConsentCode}>
            <MainLayout
              SSRData={SSRData}
              currentUrl={currentUrl}
              initialLocaleCookie={initialLocaleCookie}
              preferredLocale={preferredLocale}
              homepageShell={SSRData as homepageShellQuery$data}
              localeLabels={localeLabels}
            >
              {children}
            </MainLayout>
          </CookieConsentScriptProvider>
          <HomepageCustomCode
            siteCode={siteCode}
            homepageCode={homepageCode}
            analytics={SSRData.analytics?.value}
            ads={SSRData.ads?.value}
          />
        </div>
      </ImageOriginContext.Provider>
    </RelayEnvironmentProvider>
  )
}

export default Home
