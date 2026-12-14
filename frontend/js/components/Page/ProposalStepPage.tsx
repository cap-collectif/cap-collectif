import * as React from 'react'
import { connect } from 'react-redux'
import { Row } from 'react-bootstrap'
import { useLocation } from 'react-router-dom'
import { QueryRenderer, graphql } from 'react-relay'
import { useIntl } from 'react-intl'
import { insertCustomCode } from '~/utils/customCode'
import ProposalListFilters from '../Proposal/List/ProposalListFilters'
import UnpublishedProposalListView from '../Proposal/List/UnpublishedProposalListView'
import DraftProposalList from '../Proposal/List/DraftProposalList'
import Loader from '../Ui/FeedbacksIndicators/Loader'
import ProposalStepPageHeader from './ProposalStepPageHeader'
import StepPageHeader from '../Steps/Page/StepPageHeader/StepPageHeader'
import environment, { graphqlError } from '../../createRelayEnvironment'
import ProposalListView, { queryVariables } from '../Proposal/List/ProposalListView'
import type { Dispatch, FeatureToggles, State } from '../../types'
import type { ProposalStepPageQuery$data, ProposalStepPageQuery$variables } from '~relay/ProposalStepPageQuery.graphql'
import config from '../../config'
import { formatGeoJsons } from '~/utils/geojson'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import StepEvents from '../Steps/StepEvents'
import ProposalVoteBasketWidget from '../Proposal/Vote/ProposalVoteBasketWidget'
import CookieMonster from '@shared/utils/CookieMonster'
import MediatorAddVotesLink from './MediatorAddVotesLink'
import { dispatchNavBarEvent } from '@shared/navbar/NavBar.utils'
import { useUrlToast } from '~/utils/hooks/useUrlToast'
import ParticipationWorkflow, { CONTRIBUTION_ID_URL_PARAM } from '../ParticipationWorkflow/ParticipationWorkflow'

type OwnProps = {
  stepId: string
  projectId: string
}
type StateProps = {
  filters: Record<string, any>
  order: string | null | undefined
  terms: string | null | undefined
  isAuthenticated: boolean
  features: FeatureToggles
  dispatch: Dispatch
}
type Props = OwnProps & StateProps
type RenderedProps = ProposalStepPageQuery$data & {
  count: number
  isAuthenticated: boolean
  features: FeatureToggles
  projectId?: string
  emailToken?: string | null
}
export const ProposalStepPageRendered = (props: RenderedProps) => {
  const url = new URL(window.location.href)
  const { viewer, isAuthenticated, features, step, count, participant, emailToken } = props
  const [displayMode, setDisplayMode] = React.useState(step?.mainView)
  const intl = useIntl()
  const calendar = useFeatureFlag('calendar')
  const new_project_page = useFeatureFlag('new_project_page')
  const new_new_vote_step = useFeatureFlag('new_new_vote_step')

  // The new vote step no longer displays the vote bar
  const showVotesWidget = !new_new_vote_step && step && step.slug && step.votable && step.state === 'OPENED'
  React.useEffect(() => {
    if (!displayMode && step?.mainView) setDisplayMode(step?.mainView)
  }, [displayMode, setDisplayMode, step])
  React.useEffect(() => {
    insertCustomCode(step?.customCode) // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [step?.id])

  useUrlToast()

  React.useEffect(() => {
    dispatchNavBarEvent('set-breadcrumb', [
      { title: intl.formatMessage({ id: 'navbar.homepage' }), href: '/' },
      { title: intl.formatMessage({ id: 'global.project.label' }), href: '/projects', showOnMobile: true },
      { title: step?.project?.title, href: step?.project?.url || '' },
      { title: step?.label, href: '' },
    ])
  }, [step, intl])

  if (!step) {
    return graphqlError
  }

  const { form } = step
  if (!form) return null
  let geoJsons = []

  if (features.display_map && form.districts) {
    geoJsons = formatGeoJsons(form.districts)
  }

  const relatedMediatorProjectId = viewer?.projectsMediator?.edges?.find(edge => edge.node.id === props.projectId)?.node
    ?.id

  // Move this up cause several ProposalCreate or EditModal ?
  const contributionId = url.searchParams.get(CONTRIBUTION_ID_URL_PARAM)
  const showRequirementsModal = url.searchParams.has('workflow') && !!contributionId;
  if (showRequirementsModal) return <ParticipationWorkflow stepId={step.id} contributionId={contributionId} />

  return (
    <>
      {showVotesWidget && <ProposalVoteBasketWidget step={step} viewer={viewer} participant={participant} />}
      <div className="ProposalStepPage-rendered" id={`proposalsStep-${step.id || ''}`}>
        {step.eventCount?.totalCount && calendar ? <StepEvents step={step} /> : null}
        {step.state === 'CLOSED' ? ( // We keep for now these "old style" alerts
          <div className="alert alert-info alert-dismissible block" role="alert">
            <p>
              <strong>
                {intl.formatMessage({
                  id: 'step.selection.alert.ended.title',
                })}
              </strong>{' '}
              {intl.formatMessage({
                id: 'thank.for.contribution',
              })}
            </p>
          </div>
        ) : null}
        {step.state === 'FUTURE' ? (
          <div className="alert alert-info alert-dismissible block" role="alert">
            <p>
              <strong>
                {intl.formatMessage({
                  id: 'step.collect.alert.future.title',
                })}
              </strong>{' '}
              {intl.formatMessage(
                {
                  id: 'step.start.future',
                },
                {
                  date: intl.formatDate(step.timeRange?.startAt),
                },
              )}
            </p>
          </div>
        ) : null}
        {!new_project_page && <StepPageHeader step={step} />}
        {isAuthenticated && step.kind === 'collect' && <DraftProposalList step={step} />}
        {(isAuthenticated || participant || (typeof window !== 'undefined' && new URLSearchParams(window.location.search).has('token'))) && (
          <UnpublishedProposalListView step={step} viewer={viewer} participant={participant} emailToken={emailToken} />
        )}
        {relatedMediatorProjectId && step.votable && step.state === 'OPENED' ? (
          <MediatorAddVotesLink projectId={relatedMediatorProjectId} />
        ) : null}
        <ProposalStepPageHeader
          step={step}
          displayMode={displayMode}
          contributorConsentPrivacyPolicy={viewer?.consentPrivacyPolicy || participant?.consentPrivacyPolicy}
        />
        <ProposalListFilters step={step} setDisplayMode={setDisplayMode} displayMode={displayMode} />
        <ProposalListView
          participant={participant}
          displayMap={features.display_map}
          geoJsons={geoJsons}
          step={step}
          count={count}
          displayMode={displayMode}
          viewer={viewer || null}
          contributorConsentPrivacyPolicy={viewer?.consentPrivacyPolicy || participant?.consentPrivacyPolicy}
          defaultMapOptions={{
            center: {
              lat: form.mapCenter?.lat || 48.8586047,
              lng: form.mapCenter?.lng || 2.3137325,
            },
            zoom: form.zoomMap || 10,
          }}
        />
      </div>
    </>
  )
}

const ProposalStepPage = ({ stepId, isAuthenticated, features, filters, order, projectId }: Props) => {
  const { state } = useLocation()
  const initialRenderVars = {
    term: '',
    ...queryVariables(filters, order),
  }
  const token = CookieMonster.getParticipantCookie()
  const emailToken = typeof window === 'undefined' ? null : new URLSearchParams(window.location.search).get('token')
  return (
    <div className="proposal__step-page">
      <QueryRenderer
        fetchPolicy="store-and-network"
        environment={environment as any}
        query={graphql`
          query ProposalStepPageQuery(
            $stepId: ID!
            $cursor: String
            $orderBy: [ProposalOrder]
            $isAuthenticated: Boolean!
            $count: Int
            $term: String
            $district: ID
            $category: ID
            $status: ID
            $theme: ID
            $userType: ID
            $isMapDisplay: Boolean!
            $token: String
            $emailToken: String
            $state: ProposalsState
          ) {
            participant(token: $token) @skip(if: $isAuthenticated) {
              consentPrivacyPolicy
              ...ProposalList_participant @arguments(stepId: $stepId)
              ...ProposalVoteBasketWidget_participant @arguments(stepId: $stepId)
              ...ProposalListView_participant @arguments(stepId: $stepId)
            }
            viewer @include(if: $isAuthenticated) {
              consentPrivacyPolicy
              ...ProposalListView_viewer @arguments(stepId: $stepId)
              ...UnpublishedProposalListView_viewer @arguments(stepId: $stepId)
              ...ProposalVoteBasketWidget_viewer @arguments(stepId: $stepId)
              projectsMediator {
                edges {
                  node {
                    id
                  }
                }
              }
            }
            step: node(id: $stepId) {
              ... on ProposalStep {
                title
                label
                customCode
                id
                eventCount: events(orderBy: { field: START_AT, direction: DESC }) {
                  totalCount
                }
                ...ProposalVoteBasketWidget_step @arguments(token: $token)
                defaultSort
                voteType
                state
                project {
                  title
                  url
                }
                slug
                votable
                statuses {
                  id
                  name
                }
                timeRange {
                  startAt
                }
                form {
                  mapCenter {
                    lat
                    lng
                  }
                  zoomMap
                  districts(order: ALPHABETICAL) @include(if: $isMapDisplay) {
                    displayedOnMap
                    geojson
                    id
                    border {
                      id
                      enabled
                      color
                      opacity
                      size
                    }
                    background {
                      id
                      enabled
                      color
                      opacity
                      size
                    }
                  }
                }
                kind
                ...ProposalsDisplayMap_step
                ...StepPageHeader_step @arguments(token: $token)
                ...ProposalListFilters_step
                ...ProposalListView_step
                ...UnpublishedProposalListView_step @arguments(participantToken: $token, emailToken: $emailToken)
                ...ProposalStepPageHeader_step
                ...StepEvents_step
                ... on CollectStep {
                  private
                  mainView
                  ...DraftProposalList_step @arguments(isAuthenticated: $isAuthenticated)
                }
                ... on SelectionStep {
                  mainView
                }
              }
            }
          }
        `}
        variables={
          {
            stepId: state?.stepId || stepId,
            isAuthenticated,
            count: config.isMobile ? 10 : 50,
            cursor: null,
            ...initialRenderVars,
            isMapDisplay: features.display_map || false,
            token,
            emailToken,
          } as ProposalStepPageQuery$variables
        }
        render={({
          error,
          props,
        }: ReactRelayReadyState & {
          props: ProposalStepPageQuery$data | null | undefined
        }) => {
          if (error) {
            return graphqlError
          }

          if (props) {
            return (
              <ProposalStepPageRendered
                {...props}
                count={50}
                isAuthenticated={isAuthenticated}
                features={features}
                projectId={projectId}
                emailToken={emailToken}
              />
            )
          }

          return (
            <Row>
              <Loader />
            </Row>
          )
        }}
      />
    </div>
  )
}

const mapStateToProps = (state: State) => {
  const urlSearch = new URLSearchParams(window.location.search)
  const filters = Object.entries(state.proposal.filters).reduce((acc, [key, value]) => {
    if (urlSearch.get(key)) {
      acc[key] = urlSearch.get(key)
    } else {
      acc[key] = value
    }
    return acc
  }, {})

  return {
    isAuthenticated: state.user.user !== null,
    filters: filters || {},
    terms: state.proposal.terms,
    order: state.proposal.order,
    features: state.default.features,
  }
}

// @ts-ignore
export default connect<Props, OwnProps>(mapStateToProps)(ProposalStepPage)
