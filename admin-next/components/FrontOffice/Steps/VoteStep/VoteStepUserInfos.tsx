import {
  Box,
  Button,
  CapUIFontSize,
  CapUIFontWeight,
  CapUIIcon,
  CapUIIconSize,
  CapUIModalSize,
  CircularStep,
  Flex,
  Heading,
  Icon,
  Modal,
  useTheme,
} from '@cap-collectif/ui'
import VotesPopup from '@components/FrontOffice/Steps/VoteStep/VotesPopup/VotesPopup'
import {
  ProposalStepVoteTypeValue,
  VoteStepUserInfos_proposalStep$key,
} from '@relay/VoteStepUserInfos_proposalStep.graphql'
import { getContributionObjectTypeTranslationKey } from '@shared/constants/proposalStepObjectType'
import WYSIWYGRender from '@shared/form/WYSIWYGRender'
import useIsMobile from '@shared/hooks/useIsMobile'
import useIsTablet from '@shared/hooks/useIsTablet'
import { getVoteAction, VoteAction } from '@shared/utils/getVoteAction'
import { getVoteButtonIcon } from '@shared/utils/getVoteButtonIcon'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { FC, useRef, useState } from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import { getTitleValue } from './VoteStepUserInfos.utils'

export type StepUserVotesType =
  | 'minMaxRanking'
  | 'minMax'
  | 'min'
  | 'max'
  | 'budget'
  | 'budgetMinMax'
  | 'threshold'
  | 'simple'
  | 'maxRanking'

const deriveTypeFromVoteTypes = (
  voteTypes: ReadonlyArray<ProposalStepVoteTypeValue>,
  votesMin: number | null | undefined,
): StepUserVotesType => {
  const has = (v: ProposalStepVoteTypeValue) => voteTypes.includes(v)
  const hasMin = has('MIN') && votesMin !== null && votesMin !== undefined && votesMin > 1

  if (has('RANKING')) return hasMin && has('MAX') ? 'minMaxRanking' : 'maxRanking'
  if (has('BUDGET')) return hasMin || has('MAX') ? 'budgetMinMax' : 'budget'
  if (hasMin && has('MAX')) return 'minMax'
  if (hasMin) return 'min'
  if (has('MAX')) return 'max'
  if (has('THRESHOLD')) return 'threshold'
  return 'simple'
}

type TitleKey = 'proposals' | 'proposal-number' | 'validated' | 'ended'
// Keys for new translations: 'vote-more', 'vote-others', 'thanks', 'budget-ended'
type DescKey =
  | 'default'
  | 'budget'
  | 'budget-ended'
  | 'threshold'
  | 'votes-validated'
  | 'vote-more'
  | 'vote-others'
  | 'thanks'

type VoteTypeConfig = {
  buttonKey: 'ranking' | 'votes'
  showCircularProgress: boolean
  getTitleKey: (isEnded: boolean, isValidated: boolean) => TitleKey
  // Returns null when no description should be shown
  getDescKey: (isEnded: boolean, isValidated: boolean, voteProgress: number) => DescKey | null
}

const VOTE_TYPE_CONFIG: Record<StepUserVotesType, VoteTypeConfig> = {
  simple: {
    buttonKey: 'votes',
    showCircularProgress: false,
    getTitleKey: () => 'proposals',
    getDescKey: (_, __, p) => (p > 0 ? 'votes-validated' : null),
  },
  threshold: {
    buttonKey: 'votes',
    showCircularProgress: false,
    getTitleKey: () => 'proposals',
    getDescKey: () => 'threshold',
  },
  budget: {
    buttonKey: 'votes',
    showCircularProgress: true,
    getTitleKey: () => 'proposals',
    getDescKey: () => 'budget',
  },
  min: {
    buttonKey: 'votes',
    showCircularProgress: true,
    getTitleKey: (_, v) => (v ? 'validated' : 'proposal-number'),
    getDescKey: (_, v) => (v ? 'vote-others' : 'default'),
  },
  max: {
    buttonKey: 'votes',
    showCircularProgress: true,
    getTitleKey: e => (e ? 'ended' : 'proposal-number'),
    getDescKey: (e, _, p) => (e ? 'thanks' : p > 0 ? 'votes-validated' : null),
  },
  budgetMinMax: {
    buttonKey: 'votes',
    showCircularProgress: true,
    getTitleKey: (e, v) => (e ? 'ended' : v ? 'validated' : 'proposal-number'),
    getDescKey: (_, v) => (v ? 'budget-ended' : 'budget'),
  },
  minMax: {
    buttonKey: 'votes',
    showCircularProgress: true,
    getTitleKey: (e, v) => (e ? 'ended' : v ? 'validated' : 'proposal-number'),
    getDescKey: (e, v) => (e ? 'thanks' : v ? 'vote-more' : 'default'),
  },
  maxRanking: {
    buttonKey: 'ranking',
    showCircularProgress: true,
    getTitleKey: e => (e ? 'ended' : 'proposal-number'),
    getDescKey: (e, _, p) => (e ? 'thanks' : p > 0 ? 'votes-validated' : null),
  },
  minMaxRanking: {
    buttonKey: 'ranking',
    showCircularProgress: true,
    getTitleKey: (e, v) => (e ? 'ended' : v ? 'validated' : 'proposal-number'),
    getDescKey: (e, v) => (e ? 'thanks' : v ? 'vote-more' : 'default'),
  },
}

type AlternativeTerminology = {
  // Namespace of the `proposal.step.user.<namespace>.infos.*` translation keys
  namespace: 'supports' | 'signatures'
  // Description keys with a dedicated translation; the others fall back to the votes namespace
  descKeys: Partial<Record<DescKey, string>>
  helpLabelId: string
}

// Terminologies replacing "vote" wording, keyed by ActionButtonLabel
const ALTERNATIVE_TERMINOLOGIES: Record<Exclude<VoteAction, 'VOTE'>, AlternativeTerminology> = {
  SUPPORT: {
    namespace: 'supports',
    descKeys: {
      threshold: 'threshold',
      'votes-validated': 'supports-validated',
      'vote-more': 'support-more',
      'vote-others': 'support-others',
      'budget-ended': 'budget-ended',
    },
    helpLabelId: 'front.proposal.supports-popup.help',
  },
  SIGN: {
    namespace: 'signatures',
    descKeys: {
      threshold: 'threshold',
      'votes-validated': 'signatures-validated',
      'vote-more': 'sign-more',
      'vote-others': 'sign-others',
      'budget-ended': 'budget-ended',
    },
    helpLabelId: 'front.proposal.signatures-popup.help',
  },
}

interface Props {
  step: VoteStepUserInfos_proposalStep$key
}

const FRAGMENT = graphql`
  fragment VoteStepUserInfos_proposalStep on ProposalStep {
    ...VotesPopup_proposalStep
    budget
    votesLimit
    votesMin
    votesHelpText
    voteThreshold
    voteTypes
    actionButtonLabel
    voteButtonIcon
    form {
      objectType
    }
    viewerVotes {
      totalCount
      edges {
        node {
          proposal {
            estimation
          }
        }
      }
    }
  }
`

const VoteStepUserInfos: FC<Props> = ({ step: stepKey }) => {
  const step = useFragment(FRAGMENT, stepKey)
  const objectType = getContributionObjectTypeTranslationKey(step.form?.objectType)
  const intl = useIntl()
  const isMobile = useIsMobile()
  const isTablet = useIsTablet()
  const isTabletOrSmaller = isMobile || isTablet
  const { colors } = useTheme()
  const [isVotePopupOpen, setIsVotePopupOpen] = useState(false)
  // Height of the closed block, kept while the open block overlays the page so the content below does not move
  const [closedHeight, setClosedHeight] = useState<number | null>(null)
  const blockRef = useRef<HTMLDivElement>(null)

  const toggleVotePopup = () => {
    if (!isVotePopupOpen) setClosedHeight(blockRef.current?.offsetHeight ?? null)
    setIsVotePopupOpen(!isVotePopupOpen)
  }

  const type = deriveTypeFromVoteTypes(step.voteTypes, step.votesMin)
  const { buttonKey, showCircularProgress, getTitleKey, getDescKey } = VOTE_TYPE_CONFIG[type]
  const voteAction = getVoteAction(step.actionButtonLabel)
  const terminology = voteAction === 'VOTE' ? null : ALTERNATIVE_TERMINOLOGIES[voteAction]

  const currentBudget = step.viewerVotes.edges.reduce((acc, edge) => acc + edge.node.proposal.estimation, 0)
  const voteProgress = step.viewerVotes.totalCount

  // Circular progress always uses budget for budget-based types
  const isBudgetBased = type === 'budget' || type === 'budgetMinMax'
  const circularProgress = isBudgetBased ? currentBudget : voteProgress
  const circularLimit = isBudgetBased ? step.budget ?? 0 : step.votesLimit ?? step.votesMin ?? 0

  const voteIcon = getVoteButtonIcon(step.voteButtonIcon)

  // isEnded: budget exhausted for `budget`, proposals maxed out for `budgetMinMax` and others
  const endedProgress = type === 'budget' ? currentBudget : voteProgress
  const endedLimit = type === 'budget' ? step.budget ?? 0 : step.votesLimit ?? step.votesMin ?? 0
  const isEnded = endedLimit > 0 && endedProgress === endedLimit
  const isValidated = step.votesMin !== null && voteProgress >= step.votesMin

  const titleKey = getTitleKey(isEnded, isValidated)
  const descKey = getDescKey(isEnded, isValidated, voteProgress)
  const terminologyDescKey = terminology && descKey ? terminology.descKeys[descKey] : undefined
  const descNamespace = terminology && terminologyDescKey ? terminology.namespace : 'votes'
  const buttonNamespace = terminology?.namespace ?? 'votes'
  const displayButtonKey = terminology && buttonKey === 'votes' ? terminology.namespace : buttonKey
  const helpLabelId = terminology?.helpLabelId ?? 'front.proposal.votes-popup.help'
  // Messages naming the contributions use the object type chosen in the form (e.g. "petitions"),
  // whatever the action of the button (vote, support or sign)
  const titleTranslationKey =
    titleKey === 'proposals' || titleKey === 'proposal-number'
      ? `front.contribution.${objectType}.${buttonNamespace}.title.${titleKey}`
      : `proposal.step.user.votes.infos.title.${titleKey}`
  const descTranslationKey =
    descKey === 'vote-more' || descKey === 'vote-others'
      ? `front.contribution.${objectType}.${buttonNamespace}.desc.${terminologyDescKey ?? descKey}`
      : `proposal.step.user.${descNamespace}.infos.desc.${terminologyDescKey ?? descKey}`
  const hasVotesHelpText = !isWYSIWYGContentEmpty(step.votesHelpText)

  // Remaining votes/budget toward the next milestone, used by `proposal-number` title
  const titleValue = getTitleValue(type, isValidated, step.votesMin, step.votesLimit, voteProgress)

  // n value passed to the description translation
  const descriptionValue = (() => {
    switch (descKey) {
      case 'budget':
      case 'budget-ended':
        return (step.budget ?? 0) - currentBudget
      case 'votes-validated':
        return voteProgress
      case 'vote-more':
        return (step.votesLimit ?? 0) - voteProgress
      case 'threshold':
        return step.voteThreshold ?? 0
      default:
        return undefined
    }
  })()

  const progress = circularLimit > 0 ? Math.min(100, (100 * circularProgress) / circularLimit) : 0
  // Mobile: size S block (64px high, 48px indicator), title and description on one line each
  const mobileSingleLine = isMobile
    ? { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' as const }
    : undefined

  return (
    // Flex container: the closed block stretches to the height given by its parent
    <Flex
      id="vote-step-user-infos-container"
      position="relative"
      width="100%"
      minHeight={isVotePopupOpen && closedHeight ? `${closedHeight}px` : undefined}
    >
      <Box
        ref={blockRef}
        id="vote-step-user-infos"
        boxShadow={isVotePopupOpen ? 'medium' : 'none'}
        backgroundColor="white"
        borderRadius="xs"
        position={isVotePopupOpen ? 'absolute' : 'relative'}
        px="md"
        py={isMobile ? 'xs' : 'md'}
        width="100%"
        maxHeight="calc(100vh - 48px)"
        display="flex"
        flexDirection="column"
        gap="lg"
        zIndex={1}
      >
        <Flex gap="md" alignItems={isMobile ? 'center' : 'flex-start'}>
          {showCircularProgress ? (
            <CircularStep
              id="vote-step-user-infos-indicator"
              icon={voteIcon}
              progress={progress}
              variantSize={isTabletOrSmaller ? 'small' : 'medium'}
            />
          ) : (
            <Icon
              id="vote-step-user-infos-indicator"
              name={voteIcon}
              color="primary.base"
              size={isTablet ? CapUIIconSize.Lg : CapUIIconSize.Xl}
            />
          )}
          <Box
            color="text.primary"
            fontSize={isMobile ? CapUIFontSize.BodyRegular : CapUIFontSize.BodyLarge}
            flex="1"
            minWidth={0}
            // Flex column: an inline button would add 1px below it
            display="flex"
            flexDirection="column"
            // Leaves room for the help button, absolutely positioned at the top right
            pr={isMobile && hasVotesHelpText ? 'xl' : undefined}
          >
            <Box id="vote-step-user-infos-title" fontWeight={CapUIFontWeight.Semibold} sx={mobileSingleLine}>
              {intl.formatMessage({ id: titleTranslationKey }, { n: titleValue })}
            </Box>
            {descKey && (
              <Box id="vote-step-user-infos-description" as="p" sx={mobileSingleLine}>
                {intl.formatMessage(
                  { id: descTranslationKey },
                  { n: descriptionValue, v: (step.votesLimit ?? 0) - voteProgress },
                )}
              </Box>
            )}
            {!isMobile && (
              <Button
                id="change-to-votes-view"
                variantSize="small"
                variant="tertiary"
                paddingLeft="0"
                paddingTop="0"
                paddingBottom="0"
                alignSelf="flex-start"
                rightIcon={isVotePopupOpen ? CapUIIcon.ArrowUpO : CapUIIcon.ArrowDownO}
                onClick={toggleVotePopup}
              >
                {intl.formatMessage({
                  id: isVotePopupOpen
                    ? `proposal.step.user.${buttonNamespace}.infos.btn.hide`
                    : `proposal.step.user.${buttonNamespace}.infos.btn.${displayButtonKey}`,
                })}
              </Button>
            )}
          </Box>
        </Flex>
        {isVotePopupOpen && (
          <Box id="vote-step-user-infos-votes" overflow="auto">
            <VotesPopup step={step} />
          </Box>
        )}
        {hasVotesHelpText && (
          <Box
            alignSelf="flex-start"
            position="absolute"
            top={isMobile ? '0px' : '9px'}
            right={isMobile ? '0px' : '7px'}
          >
            <Modal
              disclosure={
                <Button id="vote-step-user-infos-help-button" variant="tertiary" variantSize="small">
                  <Icon name={CapUIIcon.Info} color="primary.base" />
                </Button>
              }
              hideCloseButton={false}
              size={CapUIModalSize.Md}
              ariaLabel={intl.formatMessage({ id: helpLabelId })}
            >
              {({ hide }) => (
                <>
                  <Modal.Header closeIconLabel={intl.formatMessage({ id: 'global.close' })}>
                    <Heading as="h2" color={`${colors.text.secondary}!important`}>
                      {/* Needs !important otherwise it's overridden by the default color u_U */}
                      {intl.formatMessage({ id: helpLabelId })}
                    </Heading>
                  </Modal.Header>
                  <Modal.Body>
                    <WYSIWYGRender value={step.votesHelpText} />
                  </Modal.Body>
                  <Modal.Footer>
                    <Button variantSize="big" onClick={hide}>
                      {intl.formatMessage({ id: 'global.close' })}
                    </Button>
                  </Modal.Footer>
                </>
              )}
            </Modal>
          </Box>
        )}
      </Box>
    </Flex>
  )
}

export default VoteStepUserInfos
