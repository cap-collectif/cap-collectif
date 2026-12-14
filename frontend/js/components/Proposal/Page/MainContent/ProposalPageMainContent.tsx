import * as React from 'react'
import { graphql, createFragmentContainer } from 'react-relay'

import styled from 'styled-components'
import type { ProposalPageMainContent_proposal } from '~relay/ProposalPageMainContent_proposal.graphql'
import ProposalPageFusionInformations from './ProposalPageFusionInformations'
import ProposalPageDescription from './ProposalPageDescription'
import ProposalDraftAlert from '../ProposalDraftAlert'
import ProposalPageLocalisation from './ProposalPageLocalisation'
import ProposalPageNews from './ProposalPageNews'
import ProposalPageDiscussions from './ProposalPageDiscussions'
import ProposalPageOfficialAnswer from './ProposalPageOfficialAnswer'
import ProposalPageCustomSections from './ProposalPageCustomSections'
import ProposalPageMainAside from './ProposalPageMainAside'
import { bootstrapGrid } from '~/utils/sizes'
type Props = {
  readonly proposal: ProposalPageMainContent_proposal | null | undefined
  goToBlog: () => void
  isAnalysing: boolean
}
const ProposalPageMainContentContainer = styled.div`
  width: 100%;
  min-height: auto;
  @media (min-width: ${bootstrapGrid.mdMin}px) {
    max-width: 587px;
  }

  > .Card {
    margin: 15px;
    @media (min-width: ${bootstrapGrid.mdMin}px) {
      margin: 0;
      margin-bottom: 30px;
    }
  }
`
export const ProposalPageMainContent = ({ proposal, goToBlog, isAnalysing }: Props) => {
  const isTrashedContentHidden = proposal?.trashed && proposal?.trashedStatus === 'INVISIBLE'

  return (
    <ProposalPageMainContentContainer id={proposal ? 'ProposalPageMainContent' : 'ProposalPageMainContentLoading'}>
      {!isTrashedContentHidden && (
        <>
          <ProposalPageFusionInformations proposal={proposal} />
          <ProposalPageOfficialAnswer proposal={proposal} />
          <ProposalDraftAlert proposal={proposal} display="moderation" mb={6} />
          <ProposalPageDescription proposal={proposal} />
          <ProposalPageLocalisation proposal={proposal} />
          <ProposalPageCustomSections proposal={proposal} />
          {proposal && <ProposalPageMainAside proposal={proposal} display={isAnalysing} />}
          <ProposalPageNews proposal={proposal} goToBlog={goToBlog} />
          <ProposalPageDiscussions proposal={proposal} />
        </>
      )}
    </ProposalPageMainContentContainer>
  )
}
export default createFragmentContainer(ProposalPageMainContent, {
  proposal: graphql`
    fragment ProposalPageMainContent_proposal on Proposal
    @argumentDefinitions(isAuthenticated: { type: "Boolean!" }, token: { type: "String" }) {
      trashed
      trashedStatus
      ...ProposalPageFusionInformations_proposal
      ...ProposalPageOfficialAnswer_proposal
      ...ProposalDraftAlert_proposal
      ...ProposalPageDescription_proposal
      ...ProposalPageLocalisation_proposal
      ...ProposalPageCustomSections_proposal
      ...ProposalPageMainAside_proposal @arguments(stepId: $stepId, isAuthenticated: $isAuthenticated)
      ...ProposalPageNews_proposal @arguments(isAuthenticated: $isAuthenticated)
      ...ProposalPageDiscussions_proposal
      ...ProposalVoteButtonWrapperFragment_proposal
        @arguments(stepId: $stepId, isAuthenticated: $isAuthenticated, token: $token)
      ...ProposalPageComments_proposal
      ...ProposalReportButton_proposal @arguments(isAuthenticated: $isAuthenticated)
    }
  `,
})
