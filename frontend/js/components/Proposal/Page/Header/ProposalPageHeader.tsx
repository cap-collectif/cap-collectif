import { Box, Button, CapUIIcon, CapUIIconSize, Flex, Icon, Link, Skeleton, Text } from '@cap-collectif/ui'
import { useDisclosure } from '@liinkiing/react-hooks'
import convertIconToDs from '@shared/utils/convertIconToDs'
import moment from 'moment'
import React from 'react'
import { FormattedDate, FormattedMessage, useIntl } from 'react-intl'
import { connect, useSelector } from 'react-redux'
import { createFragmentContainer, graphql } from 'react-relay'
import { useLocation, useParams } from 'react-router-dom'
import styled from 'styled-components'
import UserAvatar from '~/components/User/UserAvatar'
import { getBaseUrl } from '~/config'
import type { GlobalState } from '~/types'
import colors from '~/utils/colors'
import { bootstrapGrid, mediaQueryMobile } from '~/utils/sizes'
import type { ProposalPageHeader_proposal$data } from '~relay/ProposalPageHeader_proposal.graphql'
import type { ProposalPageHeader_step$data } from '~relay/ProposalPageHeader_step.graphql'
import type { ProposalPageHeader_viewer$data } from '~relay/ProposalPageHeader_viewer.graphql'
import ProposalPageHeaderButtons from './ProposalPageHeaderButtons'
import { getProposalAuthorDisplayName } from '~/utils/proposalAuthor'
import { isInterpellationContextFromProposal } from '~/utils/interpellationLabelHelper'
import {
  getContributionObjectTypeTranslationKey,
  isProposalLikeObjectType,
} from '@shared/constants/proposalStepObjectType'
import CategoryBackground from '~/components/Ui/Medias/CategoryBackground'
import { getBaseLocale, getBaseUrlFromStepUrl } from '~/utils/router'
import ModalProposalIllustration from '~/components/Proposal/Page/Header/ModalProposalIllustration'
import Image from '~ui/Primitives/Image'
import useIsMobile from '@shared/hooks/useIsMobile'
import DefaultImage from '~/components/Ui/Medias/DefaultImage'

type Props = {
  title: string | null | undefined
  proposal: ProposalPageHeader_proposal$data
  viewer: ProposalPageHeader_viewer$data | null | undefined
  step: ProposalPageHeader_step$data | null | undefined
  hasAnalysingButton?: boolean
  onAnalysisClick?: () => void
  shouldDisplayPictures: boolean
  platformLocale: string
  triggerRequirementsModal: (voteId: string) => void
}
const Header = styled.header`
  border-bottom: 1px solid ${colors.lightGray};
  padding-bottom: 30px;
  background-color: ${colors.white};

  > div {
    width: 100%;
    max-width: 950px;
    margin: auto;
    background-color: ${colors.white};
    padding-top: 25px;

    > .default-header {
      border-radius: 20px;
      overflow: hidden;
      height: 310px;
      position: relative;

      > svg {
        position: absolute;
        left: calc(50% - 32px);
        top: calc(50% - 32px);
        z-index: 2;
      }

      #background {
        position: initial;
        height: 100%;
      }
    }

    @media (max-width: ${mediaQueryMobile.maxWidth}) {
      padding-top: 0;

      > .default-header {
        border-radius: 0;
      }

      #background {
        margin-left: -10%;
      }
    }
  }
`
const Cover = styled(Image)`
  width: 100%;
  height: 310px;
  border-radius: 6px;
  object-fit: cover;

  @media (max-width: ${mediaQueryMobile.maxWidth}) {
    border-radius: 0;
  }
`
const Informations = styled.div`
  margin: 15px;

  @media (min-width: ${bootstrapGrid.mdMin}px) {
    max-width: 587px;
    margin: 0;
    margin-top: 15px;
  }

  h1 {
    font-size: 30px;
    font-weight: 600;
    margin-bottom: 20px;
    color: ${colors.darkText};
    word-break: break-word;
  }
`
const About = styled.div`
  margin-left: 5px;

  div:first-child {
    font-weight: 600;
  }
`
const HeaderActions = styled.div`
  z-index: 3;
  position: absolute;
  margin: 20px;
  display: flex;
  justify-content: space-between;
  width: 910px;
  max-width: calc(100% - 20px);

  > a,
  #side-analysis-open-button {
    text-decoration: none;
    background: #fff;
    display: flex;
    align-items: center;
    padding: 3px 15px;
    border-radius: 20px;
    box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.3);
    border: none;
    color: ${colors.primaryColor};
    height: 29px;
    span {
      margin-left: 5px;
    }
  }

  @media (max-width: ${mediaQueryMobile.maxWidth}) {
    width: 200px;

    span {
      display: none;
    }

    > a,
    #side-analysis-open-button {
      padding: 3px 10px;
    }
  }
`

const AvatarPlaceholder = () => (
  <Flex direction="row" align="center">
    <Skeleton.Circle mb={1} size="45px" />
    <Box ml={4}>
      <Skeleton.Text size="sm" mb={2} width="115px" />
      <Skeleton.Text size="sm" width="200px" />
    </Box>
  </Flex>
)

type ProposalBackNavigation = {
  returnUrl: string
  comesFromParticipationWorkflow: boolean
}

/**
 * Build a safe return URL for the proposal page.
 *
 * ProposalStepPage opens the participation workflow when `workflow` and
 * `contributionId` are present. The requirements URL can also survive in the
 * referrer after a participant submits a proposal. Neither must be used as a
 * return URL. Other query parameters and the hash are preserved.
 */
export const prepareProposalBackNavigation = (rawReturnUrl?: string | null): ProposalBackNavigation => {
  if (!rawReturnUrl) {
    return { returnUrl: '', comesFromParticipationWorkflow: false }
  }

  const parsedReturnUrl = new URL(rawReturnUrl, window.location.origin)
  // The project trash is not a step. Fall back to the form's collect step.
  if (/\/projects\/[^/]+\/trashed\/?$/.test(parsedReturnUrl.pathname)) {
    return { returnUrl: '', comesFromParticipationWorkflow: false }
  }

  const isRequirementsWorkflowUrl = parsedReturnUrl.pathname.startsWith('/requirements/step/')
  const comesFromParticipationWorkflow =
    isRequirementsWorkflowUrl ||
    parsedReturnUrl.searchParams.has('workflow') ||
    parsedReturnUrl.searchParams.has('contributionId')

  if (!comesFromParticipationWorkflow) {
    return { returnUrl: rawReturnUrl, comesFromParticipationWorkflow }
  }

  if (isRequirementsWorkflowUrl) {
    return { returnUrl: '', comesFromParticipationWorkflow }
  }

  parsedReturnUrl.searchParams.delete('workflow')
  parsedReturnUrl.searchParams.delete('contributionId')

  // URL.toString() would include window.location.origin, while getBaseUrlFromStepUrl expects a relative URL.
  return {
    returnUrl: `${parsedReturnUrl.pathname}${parsedReturnUrl.search}${parsedReturnUrl.hash}`,
    comesFromParticipationWorkflow,
  }
}

const BackUrl = ({
  originStepUrl,
  defaultStepUrl,
  tradKeyToBack,
  platformLocale,
}: {
  originStepUrl?: string | null | undefined
  defaultStepUrl: string
  tradKeyToBack: string | null | undefined
  stepId?: string
  platformLocale: string
  currentVotableStep?: string | null | undefined
}) => {
  const rawReturnUrl = originStepUrl || defaultStepUrl
  const { returnUrl, comesFromParticipationWorkflow } = prepareProposalBackNavigation(rawReturnUrl)
  const url = getBaseUrlFromStepUrl(returnUrl || defaultStepUrl)
  const currentLanguage = useSelector((state: GlobalState) => state.language.currentLanguage)
  const baseUrl = getBaseLocale(currentLanguage, platformLocale)
  const { projectSlug } = useParams<{ projectSlug?: string }>()

  const fullUrl = `${baseUrl}/project${!baseUrl ? `/${projectSlug || ''}` : ''}/${url}`

  const { linkColor, linkColorHover } = useSelector((state: GlobalState) => {
    return {
      linkColor: state.default.parameters['color.link.default'],
      linkColorHover: state.default.parameters['color.link.hover'],
    }
  })

  const handleGoBack = () => {
    const isMobile = /Mobi|Android|iPhone/i.test(navigator.userAgent) || window.innerWidth < 768
    const useBrowserHistoryBack =
      isMobile && !!returnUrl && window.history.length > 1 && !comesFromParticipationWorkflow

    if (useBrowserHistoryBack) {
      window.history.back()
    } else {
      window.location.href = fullUrl
    }
  }

  return (
    <Link
      onClick={handleGoBack}
      sx={{
        cursor: 'pointer',
        textDecorationColor: linkColor,
        '&:hover': {
          textDecorationColor: linkColorHover,
          svg: {
            color: linkColorHover,
          },
          p: {
            color: linkColorHover,
            textDecorationColor: linkColorHover,
          },
        },
      }}
    >
      <Icon name={CapUIIcon.ArrowLeftO} size={CapUIIconSize.Sm} color={linkColor} />
      {tradKeyToBack && (
        <Text color={linkColor}>
          <FormattedMessage id={tradKeyToBack} />
        </Text>
      )}
    </Link>
  )
}

export const ProposalPageHeader = ({
  proposal,
  step,
  viewer,
  hasAnalysingButton,
  onAnalysisClick,
  shouldDisplayPictures,
  platformLocale,
  triggerRequirementsModal,
}: Props) => {
  const isMobile = useIsMobile()
  const isTrashedContentHidden = proposal?.trashed && proposal?.trashedStatus === 'INVISIBLE'
  const date = proposal?.publishedAt ? proposal?.publishedAt : proposal?.createdAt
  const icon = shouldDisplayPictures ? proposal?.category?.icon : null
  const color = shouldDisplayPictures ? proposal?.category?.color || '#1E88E5' : '#C4C4C4'
  const { isOpen, onOpen, onClose } = useDisclosure(false)
  const intl = useIntl()
  const { state } = useLocation<{ stepUrl?: string; stepId?: string; from?: string }>()
  const createdDate = (
    <FormattedDate
      value={moment(date) as unknown as Date}
      day="numeric"
      month="long"
      year="numeric"
      hour="numeric"
      minute="numeric"
    />
  )
  const modified = moment(proposal?.updatedAt).diff(proposal?.createdAt, 'seconds') > 1

  const getGoBackButtonLabel = () => {
    // The page renders before the query resolves: wait for the object type to avoid a label flash.
    if (!proposal) return null

    return isProposalLikeObjectType(proposal.form.objectType) && isInterpellationContextFromProposal(proposal)
      ? 'interpellation.back'
      : `front.contribution.${getContributionObjectTypeTranslationKey(proposal.form.objectType)}.back`
  }

  const proposalIllustrationInitialValues = {
    media: proposal?.media || null,
  }

  const getGoBackUrl = (): string => {
    const lastStepContainingProposalUrl = proposal?.lastStepContainingProposal?.url
    const baseUrl = getBaseUrl()

    // 1- If the user comes from the "my votes" view, we redirect them to the last step the proposal is in
    const comesFromVotesView =
      (state?.from && state.from?.includes('view=votes')) ||
      (document?.referrer && document.referrer.includes('view=votes'))
    if (comesFromVotesView && lastStepContainingProposalUrl) {
      return lastStepContainingProposalUrl.replace(baseUrl, '') || ''
    }

    // 2- If the user comes from a step, the link should redirect there
    // this works for the new vote step ("vue IDF")
    if (state?.from) {
      return state.from.replace(baseUrl, '')
    }

    // 3- Check document.referrer, but only if it points to a valid step page
    if (document.referrer) {
      const referrerPath = document.referrer.replace(baseUrl, '')
      const currentPath = window.location.pathname
      // Only use referrer if it's not the current page
      const isCurrentPage = referrerPath === currentPath || referrerPath === currentPath + window.location.search
      if (!isCurrentPage && referrerPath) {
        return referrerPath
      }
    }

    // 4- Fallback: redirect to the last step the proposal is in
    if (lastStepContainingProposalUrl) {
      return lastStepContainingProposalUrl.replace(baseUrl, '')
    }

    return ''
  }

  return (
    <Header id="ProposalPageHeader">
      <div>
        <HeaderActions>
          <BackUrl
            currentVotableStep={proposal?.currentVotableStep?.slug}
            originStepUrl={getGoBackUrl()}
            defaultStepUrl={proposal?.form?.step?.url?.replace(getBaseUrl(), '') || ''}
            tradKeyToBack={getGoBackButtonLabel()}
            platformLocale={platformLocale}
          />
          <div>
            {!isTrashedContentHidden && hasAnalysingButton && (
              <button type="button" id="side-analysis-open-button" onClick={onAnalysisClick}>
                <Icon name={CapUIIcon.PieChart} size={CapUIIconSize.Sm} color="primary.base" />
                {intl.formatMessage({
                  id: 'panel.analysis.subtitle',
                })}
              </button>
            )}
            {!isTrashedContentHidden &&
              proposal?.form?.usingIllustration &&
              proposal.author.isViewer &&
              proposal.form.step &&
              proposal.form.step.state === 'CLOSED' && (
                <>
                  <Button
                    id="edit-illustration"
                    onClick={onOpen}
                    variant="secondary"
                    variantColor="primary"
                    variantSize="small"
                    leftIcon={CapUIIcon.PictureO}
                  >
                    {intl.formatMessage({
                      id: 'edit-image',
                    })}
                  </Button>
                  <ModalProposalIllustration
                    show={isOpen}
                    initialValues={proposalIllustrationInitialValues}
                    onClose={onClose}
                    proposalId={proposal.id}
                  />
                </>
              )}
          </div>
        </HeaderActions>
        {isTrashedContentHidden ? (
          <div className="default-header">
            <DefaultImage>
              <span />
            </DefaultImage>
          </div>
        ) : proposal?.media?.url || proposal?.category?.categoryImage?.image?.url ? (
          <Cover src={proposal?.media?.url || proposal?.category?.categoryImage?.image?.url} alt="" loading="eager" />
        ) : (
          <div className="default-header">
            {icon && (
              <Icon
                name={convertIconToDs(icon)}
                size={CapUIIconSize.Xxl}
                color={colors.white}
                sx={{ scale: ['1', '2', '4'] }}
                aria-hidden
                focusable={false}
              />
            )}
            <CategoryBackground color={color} viewBox={isMobile ? '0 0 75 75' : '0 0 230 75'} />
          </div>
        )}
        <Informations>
          {!isTrashedContentHidden && <h1>{proposal?.title}</h1>}
          <Skeleton placeholder={<AvatarPlaceholder />} isLoaded={proposal !== null}>
            <Flex direction="row">
              {!isTrashedContentHidden && (
                <UserAvatar
                  user={proposal?.author}
                  aria-describedby="proposal_author"
                  role="img"
                  aria-label={intl.formatMessage({ id: 'global.project_carrier' })}
                />
              )}
              <About>
                <div id="proposal_author">
                  {isTrashedContentHidden && !proposal?.author?.username ? (
                    <FormattedMessage id="global.anonymous" />
                  ) : (
                    getProposalAuthorDisplayName(proposal?.author)
                  )}
                </div>
                <div>
                  {createdDate}
                  {modified && (
                    <span>
                      {' • '}
                      <FormattedMessage id="proposal_form.notifications_comment.on_update" />
                    </span>
                  )}
                </div>
              </About>
            </Flex>
          </Skeleton>
        </Informations>
        {!isTrashedContentHidden && (
          <ProposalPageHeaderButtons
            proposal={proposal}
            step={step}
            viewer={viewer}
            triggerRequirementsModal={triggerRequirementsModal}
          />
        )}
      </div>
    </Header>
  )
}

const mapStateToProps = (state: GlobalState) => ({
  shouldDisplayPictures: state.default.features.display_pictures_in_depository_proposals_list,
})

// @ts-ignore
const container = connect(mapStateToProps)(ProposalPageHeader)
export default createFragmentContainer(container, {
  viewer: graphql`
    fragment ProposalPageHeader_viewer on User
    @argumentDefinitions(hasVotableStep: { type: "Boolean", defaultValue: true }) {
      ...ProposalPageHeaderButtons_viewer @arguments(stepId: $stepId, hasVotableStep: $hasVotableStep)
    }
  `,
  step: graphql`
    fragment ProposalPageHeader_step on ProposalStep
    @argumentDefinitions(isAuthenticated: { type: "Boolean!" }, token: { type: "String" }) {
      ...ProposalPageHeaderButtons_step @arguments(isAuthenticated: $isAuthenticated, token: $token)
    }
  `,
  proposal: graphql`
    fragment ProposalPageHeader_proposal on Proposal
    @argumentDefinitions(
      isAuthenticated: { type: "Boolean!" }
      proposalRevisionsEnabled: { type: "Boolean!" }
      token: { type: "String" }
      emailToken: { type: "String" }
    ) {
      id
      trashed
      trashedStatus
      ...TrashedMessage_contribution
      ...UnpublishedLabel_publishable
      ...ProposalPageHeaderButtons_proposal
        @arguments(
          isAuthenticated: $isAuthenticated
          proposalRevisionsEnabled: $proposalRevisionsEnabled
          token: $token
          emailToken: $emailToken
        )
      title
      media {
        url
      }
      category {
        icon
        color
        categoryImage {
          image {
            url
          }
        }
      }
      author {
        username
        displayName
        ...UserAvatar_user
        ... on User {
          isViewer @include(if: $isAuthenticated)
        }
      }
      createdAt
      publishedAt
      updatedAt
      url
      form {
        objectType
        usingIllustration
        step {
          url
          state
        }
      }
      project {
        title
        ...ProjectHeaderIdf_project
      }
      lastStepContainingProposal {
        url
      }
      currentVotableStep {
        slug
      }
      ...interpellationLabelHelper_proposal @relay(mask: false)
    }
  `,
})
