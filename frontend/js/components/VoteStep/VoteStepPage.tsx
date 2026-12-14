import { Box, Flex } from '@cap-collectif/ui'
import * as React from 'react'
import { useLocation } from 'react-router-dom'
import useIsMobile from '~/utils/hooks/useIsMobile'
import VoteStepPageWebLayout from './VoteStepPageWebLayout'
import VoteStepPageMobileLayout from './VoteStepPageMobileLayout'
import { VoteStepContextProvider } from '~/components/VoteStep/Context/VoteStepContext'
import { useWindowWidth } from '~/utils/hooks/useWindowWidth'
import { VoteStepPageQuery } from '~relay/VoteStepPageQuery.graphql'
import { graphql, useLazyLoadQuery } from 'react-relay'
import { useSelector } from 'react-redux'
import ProposalStepPage from '~/components/Page/ProposalStepPage'
import { ProjectTrash } from '~/startup/ProjectStepPageAppTrash'
import VoteStepPageDescription from './VoteStepPageDescription'
import CookieMonster from '@shared/utils/CookieMonster'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { dispatchNavBarEvent } from '@shared/navbar/NavBar.utils'
import { useIntl } from 'react-intl'
import { useUrlToast } from '~/utils/hooks/useUrlToast'
import type { State } from '~/types'
import UnpublishedProposalListView from '~/components/Proposal/List/UnpublishedProposalListView'

type Props = {
  stepId: string
  projectId: string
  isMapView: boolean
  showTrash: boolean
  projectSlug: string
}

type PendingProposalListProps = {
  step: any
  viewer?: any
  participant?: any
  emailToken?: string | null
}

export const PendingProposalList = ({
  step,
  viewer,
  participant,
  emailToken,
}: PendingProposalListProps) => {
  return (
    <Box width="100%" maxWidth="1200px" px={4} pt={6}>
      <UnpublishedProposalListView step={step} viewer={viewer} participant={participant} emailToken={emailToken} />
    </Box>
  )
}

const QUERY = graphql`
query VoteStepPageQuery($stepId: ID!, $token: String, $emailToken: String, $isAuthenticated: Boolean!) {
    ...VoteStepPageWebLayout_query
      @arguments(stepId: $stepId, participantToken: $token, isAuthenticated: $isAuthenticated)
    ...VoteStepPageMobileLayout_query
      @arguments(stepId: $stepId, participantToken: $token, isAuthenticated: $isAuthenticated)
    step: node(id: $stepId) {
      ... on ProposalStep {
        ...UnpublishedProposalListView_step @arguments(participantToken: $token, emailToken: $emailToken)
        __typename
        voteType
        form {
          contribuable
          isMapViewEnabled
        }
        body
        viewerVotes(orderBy: { field: POSITION, direction: ASC }, token: $token) {
          totalCount
          edges {
            node {
              ... on ProposalVote {
                anonymous
              }
            }
          }
        }
        project {
          title
          url
          firstCollectStep {
            form {
              isMapViewEnabled
            }
          }
          isProposalStepSplitViewEnabled
        }
        label
        title
        timeRange {
          startAt
          endAt
        }
      }
    }
    viewer @include(if: $isAuthenticated) {
      ...UnpublishedProposalListView_viewer @arguments(stepId: $stepId)
    }
    participant(token: $token) @skip(if: $isAuthenticated) {
      ...ProposalList_participant @arguments(stepId: $stepId)
    }
  }
`

export const VoteStepPage = ({ stepId, isMapView, showTrash, projectSlug }: Props) => {
  useUrlToast()
  const isMobile = useIsMobile()
  const { width } = useWindowWidth()
  const intl = useIntl()
  const { state } = useLocation<{ stepId?: string }>()
  const emailToken = new URLSearchParams(window.location.search).get('token')
  const disableDesktopMapView = width > 767 && width < 1133
  const step: string = state?.stepId || stepId
  const isAuthenticated = useSelector((state: State) => state.user.user !== null)
  const new_new_vote_step = useFeatureFlag('new_new_vote_step')

  const data = useLazyLoadQuery<VoteStepPageQuery>(QUERY, {
    stepId: step,
    token: CookieMonster.getParticipantCookie(),
    emailToken,
    isAuthenticated,
  })

  const hasMapView =
    data.step.__typename === 'CollectStep'
      ? data.step.form?.isMapViewEnabled
      : data.step?.project?.firstCollectStep?.form?.isMapViewEnabled

  const forceOldView = !data.step.project.isProposalStepSplitViewEnabled

  const isParticipationAnonymous =
    !data.step.viewerVotes.totalCount ||
    data.step.viewerVotes?.edges.filter(e => !!e?.node).every(({ node }) => !!node.anonymous)

  React.useEffect(() => {
    const html = document.querySelector('html')
    // The new vote step no longer displays the vote bar
    if (html && (!forceOldView || new_new_vote_step)) html.classList.remove('has-vote-widget')
    else if (html) html.classList.add('has-vote-widget')
  }, [step, forceOldView, new_new_vote_step])

  React.useEffect(() => {
    dispatchNavBarEvent('set-breadcrumb', [
      { title: intl.formatMessage({ id: 'navbar.homepage' }), href: '/' },
      { title: intl.formatMessage({ id: 'global.project.label' }), href: '/projects', showOnMobile: true },
      { title: data?.step?.project?.title, href: data?.step?.project?.url || '' },
      { title: data?.step?.label, href: '' },
    ])
  }, [data, intl])

  // For now, we don't handle vote threshold and other step types
  if (forceOldView) {
    return (
      <>
        <section className="section--alt">
          <div className="container">
            {/** @ts-ignore TODO: typescript on redux connect */}
            <ProposalStepPage stepId={step} projectId={step} />
          </div>
        </section>
        <ProjectTrash projectSlug={projectSlug} showTrash={showTrash} />
      </>
    )
  }

  return (
    <>
      <VoteStepContextProvider
        hasMapView={hasMapView}
        isMapView={hasMapView && isMapView && !disableDesktopMapView}
        isParticipationAnonymous={isParticipationAnonymous}
      >
        <Flex
          direction="column"
          position="relative"
          mt={6}
          alignItems="center"
          bg="neutral-gray.100"
          id={`vote-step-page-${step}`}
        >
          <PendingProposalList
            step={data.step}
            viewer={data.viewer}
            participant={data.participant}
            emailToken={emailToken}
          />
          {isMobile ? (
            <VoteStepPageMobileLayout stepId={step} isMapView={isMapView} query={data} />
          ) : (
            <>
              <VoteStepPageDescription
                title={data.step.title}
                body={data.step.body as string}
                timeRange={data.step.timeRange}
              />
              <VoteStepPageWebLayout
                stepId={step}
                isMapView={isMapView}
                query={data}
                disableMapView={disableDesktopMapView}
              />
            </>
          )}
        </Flex>
      </VoteStepContextProvider>
    </>
  )
}

// @ts-ignore
export default VoteStepPage
