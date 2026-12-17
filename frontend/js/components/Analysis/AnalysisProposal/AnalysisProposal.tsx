import * as React from 'react'
import { createFragmentContainer, graphql } from 'react-relay'
import { FormattedDate, useIntl } from 'react-intl'
import moment from 'moment'
import { Box, Icon as CapIcon, CapUIIcon, CapUIIconSize } from '@cap-collectif/ui'
import type { AnalysisProposal_proposal } from '~relay/AnalysisProposal_proposal.graphql'
import AnalysisProposalContainer, {
  ProposalTag,
  ProposalListRowInformations,
  ProposalInformationsContainer,
  ProposalListRowHeader,
  StateTag,
  ActionContainer,
} from '~/components/Analysis/AnalysisProposal/AnalysisProposal.style'
import { AnalysisProposalListRowMeta } from '~ui/Analysis/common.style'
import type {
  ProposalsCategoryValues,
  ProposalsDistrictValues,
  ProposalsThemeValues,
} from '~/components/Analysis/AnalysisProjectPage/AnalysisProjectPage.reducer'
import Icon, { ICON_NAME } from '@shared/ui/LegacyIcons/Icon'
import colors, { styleGuideColors } from '~/utils/colors'
import { pxToRem } from '~/utils/styles/mixins'
import { TagContainer } from '~ui/Labels/Tag'
import Tooltip from '~ds/Tooltip/Tooltip'
import Text from '~ui/Primitives/Text'
import Flex from '~ui/Primitives/Layout/Flex'
import { getProposalAuthorDisplayName } from '~/utils/proposalAuthor'
type Props = {
  proposal: AnalysisProposal_proposal
  isVoteRanking?: boolean
  isVotable?: boolean
  points?: number
  votes?: number
  children: JSX.Element | JSX.Element[] | string
  dispatch: (arg0: any) => void
  hasThemeEnabled: boolean
  hasStateTag?: boolean
  hasRegroupTag?: boolean
  isAdminView?: boolean
  proposalSelected?: string | null | undefined
  canContactAuthor?: boolean
  nbrOfMessagesSentToAuthor?: number
  setProposalModalDelete?: (proposal: AnalysisProposal_proposal) => void
  setProposalSelected?: (proposalId: string | null | undefined) => void
}

const AnalysisProposal = ({
  proposal,
  votes = 0,
  points = 0,
  isVoteRanking = false,
  isVotable = false,
  dispatch,
  children,
  hasThemeEnabled,
  hasStateTag,
  hasRegroupTag,
  isAdminView,
  proposalSelected,
  setProposalModalDelete,
  setProposalSelected,
  canContactAuthor,
  nbrOfMessagesSentToAuthor,
}: Props) => {
  const isSelected = proposalSelected === proposal.id
  const hasActionDisplay = isSelected && isAdminView
  const isOpinion = proposal.form.objectType === 'OPINION'
  const isWaitingModeration = proposal.publicationStatus === 'MODERATED' && !proposal.isArchived
  const hasModerationDecision =
    proposal.moderatedAt && ['PUBLISHED', 'TRASHED', 'TRASHED_NOT_VISIBLE'].includes(proposal.publicationStatus)
  const showSubmissionDate =
    isAdminView && !proposal.draft && ((isWaitingModeration && !proposal.trashed) || hasModerationDecision)
  const intl = useIntl()
  const moderationDate = proposal.moderatedAt && new Date(proposal.moderatedAt)
  const formattedDate =
    moderationDate && intl.formatDate(moderationDate, { day: '2-digit', month: '2-digit', year: 'numeric' })
  const formattedTime = moderationDate && intl.formatTime(moderationDate, { hour: '2-digit', minute: '2-digit' })
  const dateMessage = intl.messages['on-date-at-time']
  const formattedModerationDate = !moderationDate
    ? null
    : typeof dateMessage === 'string' && dateMessage.includes('{date}') && /\{(?:heure|time)\}/.test(dateMessage)
    ? intl
        .formatMessage({ id: 'on-date-at-time' }, { date: formattedDate, heure: formattedTime, time: formattedTime })
        .replace(/&nbsp;/g, '\u00a0')
    : `${formattedDate} • ${formattedTime}`
  return (
    <AnalysisProposalContainer
      rowId={proposal.id}
      onFocus={() => (setProposalSelected ? setProposalSelected(proposal.id) : null)}
      onMouseOver={() => (setProposalSelected ? setProposalSelected(proposal.id) : null)}
      onBlur={() => (setProposalSelected ? setProposalSelected(null) : null)}
      onMouseLeave={() => (setProposalSelected ? setProposalSelected(null) : null)}
    >
      <ProposalInformationsContainer>
        <ProposalListRowHeader>
          {(proposal.draft || proposal.trashed || isWaitingModeration) && hasStateTag && (
            <StateTag>
              {intl.formatMessage({
                id: isWaitingModeration
                  ? 'admin.proposal.state.to-moderate'
                  : proposal.draft
                  ? 'admin.fields.proposal.draft'
                  : 'admin.fields.proposal.isTrashed',
              })}
            </StateTag>
          )}

          {proposal.hasBeenMerged && hasRegroupTag && (
            <StateTag className="merge-tag">
              {intl.formatMessage({
                id: 'badge.merged',
              })}
            </StateTag>
          )}

          <h2 className="d-flex align-items-center">
            {proposal.revisions && proposal.revisions.totalCount > 0 && (
              <Tooltip
                label={intl.formatMessage(
                  {
                    id: 'review.asked.by',
                  },
                  {
                    count: proposal.revisions.totalCount,
                    username: proposal.revisions.edges
                      ?.filter(Boolean)
                      .map(edge => edge.node)
                      .map(revision => revision.author.username)
                      .join(', '),
                  },
                )}
              >
                <Flex mr="10px">
                  <Icon name={ICON_NAME.information} size={pxToRem(14)} color={styleGuideColors.blue200} />
                </Flex>
              </Tooltip>
            )}
            <a href={isAdminView ? proposal?.adminUrl ?? proposal.url : proposal.url}>{proposal.title}</a>
          </h2>
        </ProposalListRowHeader>

        <ProposalListRowInformations>
          <p>
            #{proposal.reference} • {getProposalAuthorDisplayName(proposal.author)}
            {showSubmissionDate && (proposal.undraftAt || proposal.createdAt) && (
              <React.Fragment>
                {' '}
                • {intl.formatMessage({ id: 'admin.proposal.submitted-on' })}{' '}
                <FormattedDate
                  value={moment(proposal.undraftAt || proposal.createdAt)}
                  day="numeric"
                  month="long"
                  year="numeric"
                />
              </React.Fragment>
            )}
            {proposal.publishedAt && !isWaitingModeration && !showSubmissionDate && (
              <React.Fragment>
                {' '}
                •{' '}
                {intl.formatMessage({
                  id: isOpinion ? 'published-on' : 'submited_on',
                })}{' '}
                <FormattedDate value={moment(proposal.publishedAt)} day="numeric" month="long" year="numeric" />
              </React.Fragment>
            )}
          </p>
          {proposal.moderatedBy && proposal.moderatedAt && (
            <p>
              {hasModerationDecision && (
                <CapIcon
                  name={proposal.publicationStatus === 'PUBLISHED' ? CapUIIcon.Check : CapUIIcon.Trash}
                  size={CapUIIconSize.Sm}
                  color={proposal.publicationStatus === 'PUBLISHED' ? 'green.500' : 'gray.600'}
                  mr={1}
                  display="inline"
                  aria-hidden
                />
              )}
              {intl.formatMessage(
                { id: 'admin.proposal.moderation.decision-by' },
                {
                  decision:
                    proposal.publicationStatus === 'PUBLISHED'
                      ? 'published'
                      : proposal.publicationStatus === 'TRASHED'
                      ? 'trashed'
                      : proposal.publicationStatus === 'TRASHED_NOT_VISIBLE'
                      ? 'hidden'
                      : 'other',
                },
              )}{' '}
              {proposal.moderatedBy.username} {formattedModerationDate}
              {proposal.trashed && proposal.trashedReason && (
                <>
                  {' '}
                  · {intl.formatMessage({ id: 'admin.fields.reporting.body' })} : <em>{proposal.trashedReason}</em>
                </>
              )}
            </p>
          )}
          {proposal.trashed && proposal.trashedReason && !(proposal.moderatedBy && proposal.moderatedAt) && (
            <p>
              {intl.formatMessage({ id: 'admin.fields.reporting.body' })} : <em>{proposal.trashedReason}</em>
            </p>
          )}
        </ProposalListRowInformations>

        <AnalysisProposalListRowMeta>
          {proposal.district && (
            <ProposalTag
              title={proposal.district.name}
              size="10px"
              icon="cap cap-marker-1"
              onClick={() =>
                dispatch({
                  type: 'CHANGE_DISTRICT_FILTER',
                  payload: proposal.district?.id as any as ProposalsDistrictValues,
                })
              }
            >
              {proposal.district.name}
            </ProposalTag>
          )}

          {proposal.theme && hasThemeEnabled && (
            <ProposalTag
              title={proposal.theme.title}
              size="10px"
              onClick={() =>
                dispatch({
                  type: 'CHANGE_THEME_FILTER',
                  payload: proposal.theme?.id as any as ProposalsThemeValues,
                })
              }
            >
              <Icon name={ICON_NAME.bookmark2} size={10} className="mr-5" />
              {proposal.theme.title}
            </ProposalTag>
          )}

          {proposal.category && (
            <ProposalTag
              title={proposal.category.name}
              size="10px"
              icon="cap cap-tag-1"
              onClick={() =>
                dispatch({
                  type: 'CHANGE_CATEGORY_FILTER',
                  payload: proposal.category?.id as any as ProposalsCategoryValues,
                })
              }
            >
              {proposal.category.name}
            </ProposalTag>
          )}
          {isVotable && votes + proposal.paperVotesTotalCount > 0 && (
            <Tooltip
              label={
                <Box textAlign="center">
                  {votes > 0 && (
                    <Text marginBottom="0px !important">
                      {intl.formatMessage(
                        {
                          id: 'numeric-votes-count',
                        },
                        {
                          num: votes,
                        },
                      )}
                    </Text>
                  )}
                  {proposal.paperVotesTotalCount > 0 && (
                    <Text marginBottom="0px !important">
                      {intl.formatMessage(
                        {
                          id: 'paper-votes-count',
                        },
                        {
                          num: proposal.paperVotesTotalCount,
                        },
                      )}
                    </Text>
                  )}
                </Box>
              }
            >
              <TagContainer>
                <Icon color={colors.darkGray} size="14" name={ICON_NAME.like} />
                {intl.formatMessage(
                  {
                    id: 'votes-count',
                  },
                  {
                    num: votes + proposal.paperVotesTotalCount,
                  },
                )}
              </TagContainer>
            </Tooltip>
          )}
          {isVoteRanking && points + proposal.paperVotesTotalPointsCount > 0 && (
            <Tooltip
              label={
                <Box textAlign="center">
                  {points > 0 && (
                    <Text marginBottom="0px !important">
                      {intl.formatMessage(
                        {
                          id: 'numeric-points-count',
                        },
                        {
                          num: points,
                        },
                      )}
                    </Text>
                  )}
                  {proposal.paperVotesTotalPointsCount > 0 && (
                    <Text marginBottom="0px !important">
                      {intl.formatMessage(
                        {
                          id: 'paper-points-count',
                        },
                        {
                          num: proposal.paperVotesTotalPointsCount,
                        },
                      )}
                    </Text>
                  )}
                </Box>
              }
            >
              <TagContainer>
                <Icon color={colors.darkGray} size="14" name={ICON_NAME.trophy} />
                <span>{points + proposal.paperVotesTotalPointsCount}&nbsp;</span>
                {intl.formatMessage(
                  {
                    id: 'points-count',
                  },
                  {
                    num: points + proposal.paperVotesTotalPointsCount,
                  },
                )}
              </TagContainer>
            </Tooltip>
          )}
          {canContactAuthor === true && (
            <TagContainer title="proposal_stats_messages_received">
              <Icon color={colors.darkGray} size="14" name={ICON_NAME.message} />
              {intl.formatMessage(
                {
                  id: 'proposal.stats.messages.received',
                },
                {
                  num: nbrOfMessagesSentToAuthor,
                },
              )}
            </TagContainer>
          )}
        </AnalysisProposalListRowMeta>

        {hasActionDisplay && setProposalModalDelete && (
          <ActionContainer>
            <button
              type="button"
              onClick={() => {
                if (proposal?.adminUrl) {
                  window.open(proposal?.adminUrl, '_blank')
                }
              }}
            >
              {intl.formatMessage({
                id: 'global.edit',
              })}
            </button>

            <button
              type="button"
              onClick={() => {
                window.open(proposal.url, '_blank')
              }}
            >
              {intl.formatMessage({
                id: 'action_show',
              })}
            </button>

            {!proposal.trashed && (
              <button type="button" onClick={() => setProposalModalDelete(proposal)}>
                {intl.formatMessage({
                  id: 'move.contribution.to.trash',
                })}
              </button>
            )}
          </ActionContainer>
        )}
      </ProposalInformationsContainer>

      {children}
    </AnalysisProposalContainer>
  )
}

export default createFragmentContainer(AnalysisProposal, {
  proposal: graphql`
    fragment AnalysisProposal_proposal on Proposal
    @argumentDefinitions(
      isAdminView: { type: "Boolean!" }
      proposalRevisionsEnabled: { type: "Boolean!" }
      step: { type: "ID", defaultValue: null }
    ) {
      revisions(state: PENDING) @include(if: $proposalRevisionsEnabled) {
        totalCount
        edges {
          node {
            id
            author {
              username
            }
          }
        }
      }
      id
      title
      publishedAt
      createdAt
      undraftAt
      publicationStatus
      isArchived
      moderatedBy {
        username
      }
      moderatedAt
      trashedReason
      url
      adminUrl @include(if: $isAdminView)
      draft
      trashed
      reference(full: false)
      hasBeenMerged
      author {
        id
        username
        displayName
      }
      district {
        id
        name
      }
      category {
        id
        name
      }
      theme {
        id
        title
      }
      form {
        objectType
      }
      paperVotesTotalCount(stepId: $step)
      paperVotesTotalPointsCount(stepId: $step)
      canContactAuthor
      nbrOfMessagesSentToAuthor
      ...ModalDeleteProposal_proposal
    }
  `,
})
