import { CapUIFontWeight, Flex, Heading } from '@cap-collectif/ui'
import WYSIWYGRender from '@shared/form/WYSIWYGRender'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { isPredefinedTraductionKey, translateContent } from '@shared/utils/contentTranslator'
import { pxToRem } from '@shared/utils/pxToRem'
import * as React from 'react'
import { FormattedMessage, useIntl } from 'react-intl'
import { createFragmentContainer, graphql } from 'react-relay'
import { Link, useParams } from 'react-router-dom'
import Truncate from 'react-truncate'
import { getBaseUrl } from '~/config'
import { getBaseUrlFromProposalUrl } from '~/utils/router'
import { isTrashedContentHidden } from '~/utils/trashedContent'
import type { ProposalPreviewBody_proposal } from '~relay/ProposalPreviewBody_proposal.graphql'
import type { ProposalPreviewBody_step } from '~relay/ProposalPreviewBody_step.graphql'
import type { ProposalPreviewBody_viewer } from '~relay/ProposalPreviewBody_viewer.graphql'
import Card from '../../Ui/Card/Card'
import Tag from '../../Ui/Labels/Tag'
import TagsList from '../../Ui/List/TagsList'
import ProposalDetailEstimation from '../Detail/ProposalDetailEstimation'
import ProposalDetailLikers from '../Detail/ProposalDetailLikers'
import ProposalFollowButton from '../Follow/ProposalFollowButton'
import ProposalVoteThresholdProgressBar from '../Vote/ProposalVoteThresholdProgressBar'
import ProposalPreviewUser from './ProposalPreviewUser'
import ProposalPreviewVote from './ProposalPreviewVote'

type Props = {
  proposal: ProposalPreviewBody_proposal
  step: ProposalPreviewBody_step | null | undefined
  viewer: ProposalPreviewBody_viewer | null | undefined
  participant: ProposalPreviewBody_participant | null | undefined
  emailToken?: string | null
  isSPA?: boolean
}

const Route = ({
  proposal,
  step,
  emailToken,
}: {
  proposal: ProposalPreviewBody_proposal
  step: ProposalPreviewBody_step | null | undefined
  emailToken?: string | null
}) => {
  // @ts-ignore legacy won't be fixed
  const { projectSlug } = useParams()
  const url = getBaseUrlFromProposalUrl(proposal.url)
  return (
    <Link
      to={{
        pathname: `/project/${projectSlug || ''}/${url}/${proposal.slug}`,
        ...(emailToken ? { search: `?token=${encodeURIComponent(emailToken)}` } : {}),
        state: {
          currentVotableStepId: proposal.currentVotableStep?.id,
          stepUrl: step?.url.replace(getBaseUrl(), ''),
          stepId: step?.id,
        },
      }}
    >
      <Card.Title tagName="h4">
        <Truncate lines={3}>{translateContent(proposal.title)}</Truncate>
      </Card.Title>
    </Link>
  )
}

const renderProposalTitle = (
  proposal: ProposalPreviewBody_proposal,
  step: ProposalPreviewBody_step | null | undefined,
  emailToken?: string | null,
  isSPA?: boolean,
) => {
  const proposalUrl = emailToken
    ? `${proposal.url}${proposal.url.includes('?') ? '&' : '?'}token=${encodeURIComponent(emailToken)}`
    : proposal.url

  return isSPA ? (
    <Route proposal={proposal} step={step} emailToken={emailToken} />
  ) : (
    <a href={proposalUrl}>
      <Card.Title tagName="h4">
        <Truncate lines={3}>{translateContent(proposal.title)}</Truncate>
      </Card.Title>
    </a>
  )
}

export const ProposalPreviewBody = ({ proposal, step, viewer, participant, emailToken, isSPA }: Props) => {
  const intl = useIntl()
  const themesEnabled = useFeatureFlag('themes')
  const districtsEnabled = useFeatureFlag('districts')
  const isContentHidden = isTrashedContentHidden(proposal)
  const summary =
    proposal.summaryOrBodyExcerpt && isPredefinedTraductionKey(proposal.summaryOrBodyExcerpt)
      ? intl.formatMessage({
          id: proposal.summaryOrBodyExcerpt,
        })
      : proposal.summaryOrBodyExcerpt
  const showThemes = true
  return (
    <Card.Body>
      <div className="flex-1">
        <ProposalPreviewUser proposal={proposal} />
        <hr />
        {isContentHidden ? (
          <Heading as="h4" fontSize={pxToRem(16)} fontWeight={CapUIFontWeight.Semibold} lineHeight="1.2" m={0} mb={2}>
            <FormattedMessage id="proposal.show.trashed.contentDeleted" />
          </Heading>
        ) : (
          <React.Fragment>
            {renderProposalTitle(proposal, step, emailToken, isSPA)}
            <p className="excerpt small">
              <WYSIWYGRender value={summary} />
            </p>
          </React.Fragment>
        )}
        {!isContentHidden && (
          <TagsList>
            {themesEnabled && showThemes && proposal.theme && (
              <Tag icon="cap cap-tag-1-1 icon--blue">{proposal.theme.title}</Tag>
            )}
            {proposal.category && <Tag icon="cap cap-tag-1-1 icon--blue">{proposal.category.name}</Tag>}
            {districtsEnabled && proposal.district && (
              <Tag icon="cap cap-marker-1-1 icon--blue">{proposal.district.name}</Tag>
            )}
            {step && (
              <ProposalDetailEstimation showNullEstimation={step && step.voteType === 'BUDGET'} proposal={proposal} />
            )}

            <ProposalDetailLikers proposal={proposal} />
          </TagsList>
        )}
      </div>
      {!isContentHidden && (
        <>
          <Flex className="proposal__buttons mt-15">
            {step &&
              proposal.currentVotableStep &&
              step.id === proposal.currentVotableStep.id &&
              !proposal.isArchived && <ProposalPreviewVote step={step} viewer={viewer} proposal={proposal} participant={participant} />}
            {step && step.project && step.project.opinionCanBeFollowed ? (
              <ProposalFollowButton proposal={proposal} isAuthenticated={!!viewer} />
            ) : null}
          </Flex>
          {step &&
            step.canDisplayBallot &&
            step.voteThreshold !== null &&
            typeof step.voteThreshold !== 'undefined' &&
            step.voteThreshold > 0 && (
              <div
                style={{
                  marginTop: '20px',
                }}
              >
                <ProposalVoteThresholdProgressBar
                  proposal={proposal}
                  step={step}
                  showPoints={(proposal.currentVotableStep && proposal.currentVotableStep.votesRanking) || false}
                />
              </div>
            )}
        </>
      )}
    </Card.Body>
  )
}
export default createFragmentContainer(ProposalPreviewBody, {
  viewer: graphql`
    fragment ProposalPreviewBody_viewer on User @argumentDefinitions(stepId: { type: "ID!" }) {
      ...ProposalPreviewVote_viewer @arguments(stepId: $stepId)
    }
  `,
  participant: graphql`
    fragment ProposalPreviewBody_participant on Participant @argumentDefinitions(stepId: { type: "ID!" }) {
      ...ProposalPreviewVote_participant @arguments(stepId: $stepId)
    }
  `,
  proposal: graphql`
    fragment ProposalPreviewBody_proposal on Proposal
    @argumentDefinitions(
      isAuthenticated: { type: "Boolean!" }
      isProfileView: { type: "Boolean", defaultValue: false }
      stepId: { type: "ID!" }
      token: { type: "String" }
    ) {
      isArchived
      id
      slug
      currentVotableStep {
        id
      }
      title
      trashed
      trashedStatus
      url
      summaryOrBodyExcerpt
      form {
        objectType
      }
      media {
        url
        name
      }
      district {
        name
      }
      theme {
        title
      }
      category {
        name
      }
      ...ProposalPreviewUser_proposal
      ...ProposalPreviewVote_proposal
        @arguments(isAuthenticated: $isAuthenticated, stepId: $stepId, token: $token)
        @skip(if: $isProfileView)
      ...ProposalDetailEstimation_proposal
      ...ProposalDetailLikers_proposal
      ...ProposalVoteThresholdProgressBar_proposal @skip(if: $isProfileView)
      currentVotableStep @skip(if: $isProfileView) {
        id
        votesRanking
      }
      ...ProposalFollowButton_proposal @arguments(isAuthenticated: $isAuthenticated)
    }
  `,
  step: graphql`
    fragment ProposalPreviewBody_step on ProposalStep {
      id
      ...ProposalPreviewVote_step @arguments(isAuthenticated: $isAuthenticated, token: $token)
      ...ProposalVoteThresholdProgressBar_step
      voteThreshold
      url
      canDisplayBallot
      voteType
      project {
        opinionCanBeFollowed
      }
    }
  `,
})
