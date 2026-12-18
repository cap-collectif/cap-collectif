import React, { useEffect } from 'react'
import { Box, CapUIFontSize, Flex, Text, toast, useMultiStepModal } from '@cap-collectif/ui'
import { useIntl } from 'react-intl'
import ModalLayout from './ModalLayout'
import { useValidateContributionMutation } from './mutations/ValidateContributionMutation'
import CookieMonster from '@shared/utils/CookieMonster'
import { mutationErrorToast } from '@shared/utils/mutation-error-toast'
import { fakeTimer } from './utils/timer'
import ReplyValidationSVG from './assets/ReplyValidationSVG'
import VoteValidationSVG from './assets/VoteValidationSVG'
import { useParticipationWorkflow } from './ParticipationWorkflowContext'
import { CenteredLogoLayout } from './ModalLayoutHeader'
import { buildToastUrl } from './utils/buildToastUrl'
import { getProposalSuccessMessage } from './utils/getProposalSuccessMessage'

type Props = {
  contributionId: string
}

const ContributionValidationModal: React.FC<Props> = ({ contributionId }) => {
  const intl = useIntl()
  const token = CookieMonster.getParticipantCookie()
  const { commit } = useValidateContributionMutation()
  const { contributionTypeName, returnUrl, setSuccessMessage } = useParticipationWorkflow()
  const { totalSteps, currentStep, goToNextStep } = useMultiStepModal()

  const hasNextStep = totalSteps > currentStep + 1

  const config = {
    Reply: {
      title: intl.formatMessage({ id: 'participation-workflow.send_answers' }),
      info: intl.formatMessage({ id: 'participation-workflow.no_fault' }),
      svg: <ReplyValidationSVG />,
      successTranslationKey: 'your-participation-is-confirmed',
    },
    ProposalVote: {
      title: intl.formatMessage({ id: 'vote-validation-workflow' }),
      info: intl.formatMessage({ id: 'it-is-a-good-choice' }),
      svg: <VoteValidationSVG />,
      successTranslationKey: 'your-participation-is-confirmed',
    },
    Proposal: {
      title: intl.formatMessage({ id: 'participation-workflow.validation' }),
      info: intl.formatMessage({ id: 'it-is-a-good-choice' }),
      svg: <ReplyValidationSVG />,
      successTranslationKey: 'your-participation-is-confirmed',
    },
    VocalContribution: {
      title: intl.formatMessage({ id: 'participation-workflow.validation' }),
      info: intl.formatMessage({ id: 'participation-workflow.no_fault' }),
      svg: <ReplyValidationSVG />,
      successTranslationKey: 'your-participation-is-confirmed',
    },
  }

  const { title, info, svg: SVG, successTranslationKey } = config[contributionTypeName]

  useEffect(() => {
    const input = {
      contributionId,
      token,
    }

    commit({
      variables: {
        input,
      },
      onCompleted: async (response, errors) => {
        if (errors && errors.length > 0) {
          for (const error of errors) {
            if (error.message === 'Step closed') {
              toast({
                variant: 'danger',
                content: intl.formatMessage({ id: 'error-contribution-validation' }),
              })
              setTimeout(() => {
                window.location.href = '/'
              }, 1000)
              return
            }
          }
          return mutationErrorToast(intl)
        }

        const successMessage = getProposalSuccessMessage(
          response?.validateContribution?.proposal,
          successTranslationKey,
        )
        setSuccessMessage(successMessage)

        await fakeTimer(800)

        if (hasNextStep) {
          goToNextStep()
          return
        }

        window.location.href = buildToastUrl(returnUrl ?? response?.validateContribution?.redirectUrl, {
          variant: 'success',
          message: successMessage,
        })
      },
      onError: () => {
        return mutationErrorToast(intl)
      },
    })
  }, [
    commit,
    intl,
    contributionId,
    token,
    currentStep,
    successTranslationKey,
    hasNextStep,
    goToNextStep,
    returnUrl,
    setSuccessMessage,
  ])

  return (
    <ModalLayout
      title={''}
      info={''}
      hideGoBackArrow
      onClose={() => {}}
      header={({ logo }) => <CenteredLogoLayout logo={logo} />}
    >
      <Flex width="100%" justifyContent="center" order={[-1, 0]}>
        {SVG}
      </Flex>
      <Box
        mb={4}
        width="100%"
        fontSize={[CapUIFontSize.Headline, CapUIFontSize.DisplaySmall]}
        textAlign="center"
        fontWeight={[600, 400]}
        color="neutral-gray.900"
      >
        {title}
      </Box>
      <Text
        sx={{ marginBottom: '16px !important' }}
        textAlign={['left', 'center']}
        color="neutral-gray.700"
        fontSize={CapUIFontSize.BodyRegular}
        lineHeight="normal"
      >
        {info}
      </Text>
    </ModalLayout>
  )
}

export default ContributionValidationModal
