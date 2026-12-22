'use client'

import { useUrlToast } from '@hooks/useUrlToast'
import { pageProjectStepMetadataQuery$data } from '@relay/pageProjectStepMetadataQuery.graphql'
import { VoteStepQuery } from '@relay/VoteStepQuery.graphql'
import { VoteStepHeroQuery } from '@relay/VoteStepHeroQuery.graphql'
import { useNavBarContext } from '@shared/navbar/NavBar.context'
import { ANONYMOUS_AUTHENTICATED_WITH_CONFIRMED_PHONE } from '@shared/utils/cookies'
import { useCookies } from 'next-client-cookies'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { useLazyLoadQuery } from 'react-relay'
import { LeafletStyles } from 'src/app/styles'
import { buildVoteStepQueryVariables, VOTE_STEP_HERO_QUERY, VOTE_STEP_QUERY } from './VoteStep.queries'
import useVoteStepQueryFilters from './Filters/useVoteStepQueryFilters'
import VoteStepWebLayout from './VoteStepWebLayout'
import VoteStepHeroSection from './VoteStepHeroSection'
import VoteStepResultsAnnouncer from './VoteStepResultsAnnouncer'
import { VoteStepProjectHeroSkeleton, VoteStepWebLayoutSkeleton } from './VoteStepWebLayoutSkeleton'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'

export const VoteStepWeb: React.FC<{
  customCode?: string
  defaultSort?: string | null
  defaultState?: string | null
  hasMultipleSteps: boolean
  projectCustomCode?: string
  token: string
  stepId: string
}> = ({ stepId, customCode, defaultSort, defaultState, hasMultipleSteps, projectCustomCode }) => {
  const { viewerSession } = useAppContext()

  const { filters } = useVoteStepQueryFilters({ defaultSort, defaultState })
  // The map area is applied by the list itself: moving the map must not reload the whole step
  const { sort, category, theme, status, state, userType, district, term } = filters

  const variables = React.useMemo(
    () =>
      buildVoteStepQueryVariables({
        stepId,
        isAuthenticated: viewerSession !== null,
        searchParams: { sort, category, theme, status, state, userType, district, term },
      }) as VoteStepQuery['variables'],
    [stepId, viewerSession, sort, category, theme, status, state, userType, district, term],
  )
  const data = useLazyLoadQuery<VoteStepQuery>(VOTE_STEP_QUERY, variables)

  // The step is null when the viewer cannot see it: the server page already handles access denial.
  if (!data?.step) return null

  const { step } = data

  return (
    <VoteStepWebLayout
      step={step}
      customCode={customCode}
      hasMultipleSteps={hasMultipleSteps}
      projectCustomCode={projectCustomCode}
    />
  )
}

const VoteStepHero: React.FC<{ stepId: string }> = ({ stepId }) => {
  const data = useLazyLoadQuery<VoteStepHeroQuery>(VOTE_STEP_HERO_QUERY, { stepId })

  return data.step ? <VoteStepHeroSection step={data.step} /> : null
}

export const VoteStep: React.FC<{
  customCode?: string
  projectCustomCode?: string
  prefetchedStep: pageProjectStepMetadataQuery$data['step']
}> = ({ prefetchedStep, customCode, projectCustomCode }) => {
  useUrlToast()
  const { setBreadCrumbItems } = useNavBarContext()
  const { project, label, form, __typename, defaultSort, defaultState } = prefetchedStep
  const cookies = useCookies()
  const intl = useIntl()
  const token = cookies.get(ANONYMOUS_AUTHENTICATED_WITH_CONFIRMED_PHONE)
    ? JSON.parse(atob(cookies.get(ANONYMOUS_AUTHENTICATED_WITH_CONFIRMED_PHONE)))
    : null

  React.useEffect(() => {
    setBreadCrumbItems([
      { title: intl.formatMessage({ id: 'navbar.homepage' }), href: '/' },
      { title: intl.formatMessage({ id: 'global.project.label' }), href: '/projects', showOnMobile: true },
      { title: project.title, href: project.url || '' },
      { title: label, href: '' },
    ])
  }, [setBreadCrumbItems, intl, label, project])

  const hasMapView =
    __typename === 'CollectStep' ? form?.isMapViewEnabled : project?.firstCollectStep?.form?.isMapViewEnabled
  const hasMultipleSteps = (project?.steps?.length ?? 0) > 1

  return (
    <>
      {hasMapView ? <LeafletStyles /> : null}
      <React.Suspense fallback={<VoteStepProjectHeroSkeleton />}>
        <VoteStepHero stepId={prefetchedStep.id} />
      </React.Suspense>
      <VoteStepResultsAnnouncer>
        <React.Suspense
          fallback={<VoteStepWebLayoutSkeleton hasMapView={hasMapView} hasMultipleSteps={hasMultipleSteps} />}
        >
          <VoteStepWeb
            stepId={prefetchedStep.id}
            token={token}
            customCode={customCode}
            defaultSort={defaultSort}
            defaultState={defaultState}
            hasMultipleSteps={hasMultipleSteps}
            projectCustomCode={projectCustomCode}
          />
        </React.Suspense>
      </VoteStepResultsAnnouncer>
    </>
  )
}

export default VoteStep
