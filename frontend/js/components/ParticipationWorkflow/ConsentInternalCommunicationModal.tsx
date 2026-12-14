import React from 'react'
import ModalLayout from '~/components/ParticipationWorkflow/ModalLayout'
import { Box, Button, CapUIFontSize, Flex, Link, Text } from '@cap-collectif/ui'
import { useIntl } from 'react-intl'
import { useFormContext } from 'react-hook-form'
import { mutationErrorToast } from '~/components/Utils/MutationErrorToast'
import { useParticipationWorkflow } from '~/components/ParticipationWorkflow/ParticipationWorkflowContext'
import CookieMonster from '@shared/utils/CookieMonster'
import BirdNotificationSVG from '~/components/ParticipationWorkflow/assets/BirdNotificationSVG'
import { useUpdateParticipantMutation } from '~/mutations/UpdateParticipantMutation'
import { useUpdateProfilePersonalDataMutation } from '~/mutations/UpdateProfilePersonalDataMutation'
import { useSelector } from 'react-redux'
import type { GlobalState } from '~/types'
import { CenteredLogoLayout } from '~/components/ParticipationWorkflow/ModalLayoutHeader'
import useIsMobile from '@shared/hooks/useIsMobile'
import { buildToastUrl } from '~/components/ParticipationWorkflow/utils/buildToastUrl'

type FormValues = {
  email: string
}

const ConsentInternalCommunicationModal = () => {
  const { contributionUrl, successMessage } = useParticipationWorkflow()
  const intl = useIntl()

  const [isAuthenticated, linkColor] = useSelector((state: GlobalState) => {
    return [!!state.user.user, state.default.parameters['color.link.default']]
  })

  const updateParticipantMutation = useUpdateParticipantMutation()
  const updateProfilePersonalDataMutation = useUpdateProfilePersonalDataMutation()

  const isLoading = updateParticipantMutation.isLoading || updateProfilePersonalDataMutation.isLoading

  const { handleSubmit } = useFormContext<FormValues>()

  const isMobile = useIsMobile()

  const getRedirectUrl = () => {
    return buildToastUrl(contributionUrl, {
      variant: 'success',
      message: successMessage,
    })
  }
  const redirectUrl = getRedirectUrl()

  const redirectOnSubscribtion = () => {
    window.location.href = buildToastUrl(contributionUrl, {
      variant: 'success',
      message:
        successMessage === 'your-participation-is-confirmed'
          ? 'thank-you-you-are-subscribed-to-newsletter'
          : successMessage,
    })
  }

  const updateUser = () => {
    const input = {
      consentInternalCommunication: true,
    }
    updateProfilePersonalDataMutation.commit({
      variables: {
        input,
      },
      onCompleted: async (response, errors) => {
        if (errors && errors.length > 0) {
          return mutationErrorToast(intl)
        }
        redirectOnSubscribtion()
      },
      onError: () => {
        return mutationErrorToast(intl)
      },
    })
  }

  const updateParticipant = () => {
    const input = {
      consentInternalCommunication: true,
      token: CookieMonster.getParticipantCookie(),
    }
    updateParticipantMutation.commit({
      variables: {
        input,
      },
      onCompleted: (response, errors) => {
        if (errors && errors.length > 0) {
          return mutationErrorToast(intl)
        }
        redirectOnSubscribtion()
      },
      onError: () => {
        return mutationErrorToast(intl)
      },
    })
  }

  const onSubmit = () => {
    if (isAuthenticated) {
      updateUser()
      return
    }
    updateParticipant()
  }

  return (
    <>
      <ModalLayout
        onClose={() => {}}
        title=""
        info=""
        header={({ logo }) => <CenteredLogoLayout logo={logo} />}
        showConfetti
      >
        <BirdNotificationSVG />
        <Box mt="38px">
          <Text
            color="neutral-gray.900"
            fontWeight={600}
            textAlign={isMobile ? 'left' : 'center'}
            fontSize={CapUIFontSize.Headline}
          >
            {intl.formatMessage({
              id:
                successMessage === 'your-participation-is-confirmed'
                  ? 'vote_step.participation_validated'
                  : successMessage,
            })}
          </Text>
          <Text color="neutral-gray.700" fontSize={CapUIFontSize.BodySmall} mt={1} lineHeight="s">
            {intl.formatMessage({ id: 'participation-workflow.consent_internal_communication.helpText' })}
          </Text>
          <Box as="form" width="100%" mt={4} onSubmit={handleSubmit(onSubmit)}>
            <Button variantSize="big" justifyContent="center" width="100%" type="submit" isLoading={isLoading}>
              {intl.formatMessage({ id: 'participation-workflow.yes' })}
            </Button>
            <Flex justifyContent="center" alignItems="center" mt={4}>
              <Link href={redirectUrl} color={linkColor}>
                {intl.formatMessage({ id: 'back-to-platform' })}
              </Link>
            </Flex>
          </Box>
        </Box>
      </ModalLayout>
    </>
  )
}

export default ConsentInternalCommunicationModal
