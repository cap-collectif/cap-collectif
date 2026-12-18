import { CapUIModalSize, MultiStepModal, clearToasts } from '@cap-collectif/ui'
import * as React from 'react'
import PhoneRequirementModal from './PhoneRequirementModal'
import PhoneConfirmationModal from './PhoneConfirmationModal'
import BirthdayRequirementModal from './BirthdayRequirementModal'
import AddressRequirementModal from './AddressRequirementModal'
import NamesRequirementModal from './NamesRequirementModal'
import { graphql, useLazyLoadQuery } from 'react-relay'
import type {
  ParticipationWorkflowModalQuery,
  ParticipationWorkflowModalQuery$variables,
} from '@relay/ParticipationWorkflowModalQuery.graphql'
import CookieMonster from '@shared/utils/CookieMonster'
import ContributionValidationModal from './ContributionValidationModal'
import CheckboxesRequirementModal from './CheckboxesRequirementModal'
import FranceConnectRequirementModal from './FranceConnectRequirementModal'
import CaptchaModal from './CaptchaModal'
import { ParticipationWorkflowContextProvider } from './ParticipationWorkflowContext'
import ZipCodeRequirementModal from './ZipCodeRequirementModal'
import { FormProvider, useForm } from 'react-hook-form'
import { AddressComplete } from '@cap-collectif/form'
import EmailParticipantForm from './EmailParticipantForm'
import EmailParticipantCheckEmail from './EmailParticipantCheckEmail'
import LoginChoices from './LoginChoices'
import EmailAccountLoginForm from './EmailAccountLoginForm'
import EmailAccountLoginSSOForm from './EmailAccountLoginSSOForm'
import EmailMagicLinkForm from './EmailMagicLinkForm'
import EmailMagicLinkCheckEmail from './EmailMagicLinkCheckEmail'
import EmailParticipantCaptcha from './EmailParticipantCaptcha'
import EmailMagicLinkCaptcha from './EmailMagicLinkCaptcha'
import ModalSkeleton from './ModalSkeleton'
import { useIntl } from 'react-intl'
import ConsentInternalCommunicationEmailModal from './ConsentInternalCommunicationEmailModal'
import ConsentInternalCommunicationModal from './ConsentInternalCommunicationModal'
import { useEffect } from 'react'
import { onUnload } from './utils/onUnload'
import IdentificationCodeRequirementModal from './IdentificationCodeRequirementModal'
import ConsentPrivacyPolicyRequirementModal from './ConsentPrivacyPolicyRequirementModal'
import moment from 'moment'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import { buildToastUrl } from './utils/buildToastUrl'
import { getProposalSuccessMessage } from './utils/getProposalSuccessMessage'
import UsernameRequirementModal from './UsernameRequirementModal'
import MediaRequirementModal from './MediaRequirementModal'
import { ensureGlobalId } from '@shared/utils/fromGlobalId'

type Props = {
  stepId: string
  contributionId: string
  returnUrl?: string
  homepageVariables?: ParticipationWorkflowModalQuery$variables
}

export type FormValues = {
  usageFirstname: string
  usageLastname: string
  firstname: string
  lastname: string
  countryCode: string
  phone: string
  code: string
  address: string
  realAddress: AddressComplete
  birthday: moment.Moment
  zipCode: string
  checkboxes: {
    [requirementId: string]: boolean
  }
  userIdentificationCode: string
  username: string
  media: { id: string; url: string }
  consentPrivacyPolicy: boolean
}

export const QUERY = graphql`
  query ParticipationWorkflowModalQuery(
    $stepId: ID!
    $participantToken: String
    $isAuthenticated: Boolean!
    $contributionId: ID!
    $homepageVoice: Boolean!
  ) {
    ...EmailMagicLinkCheckEmail_query
    ...EmailParticipantCheckEmail_query
    siteColors {
      ...EmailAccountLoginSSOForm_colors
    }
    step: node(id: $stepId) {
      ... on QuestionnaireStep {
        url
      }
      ... on SelectionStep {
        url
      }
      ... on CollectStep {
        url
      }
      ... on RequirementStep {
        requirements {
          edges {
            node {
              __typename
              id
              optional
              viewerHasAnswered @include(if: $isAuthenticated)
              participantHasAnswered(token: $participantToken)
              ... on EmailVerifiedRequirement {
                viewerValue @include(if: $isAuthenticated)
                participantValue(token: $participantToken)
              }
              ... on DataCollectedByFranceConnectRequirement {
                viewerIsCollectedByFranceConnect @include(if: $isAuthenticated)
              }
              ... on UsageFirstnameRequirement {
                viewerValue @include(if: $isAuthenticated)
                participantValue(token: $participantToken)
              }
              ... on UsageLastnameRequirement {
                viewerValue @include(if: $isAuthenticated)
                participantValue(token: $participantToken)
              }
              ... on FirstnameRequirement {
                viewerValue @include(if: $isAuthenticated)
                participantValue(token: $participantToken)
              }
              ... on LastnameRequirement {
                viewerValue @include(if: $isAuthenticated)
                participantValue(token: $participantToken)
              }
              ... on PhoneRequirement {
                viewerValue @include(if: $isAuthenticated)
                participantValue(token: $participantToken)
              }
              ... on IdentificationCodeRequirement {
                viewerValue @include(if: $isAuthenticated)
                participantValue(token: $participantToken)
              }
              ... on CheckboxRequirement {
                id
                label
              }
              viewerMeetsTheRequirement @include(if: $isAuthenticated)
              participantMeetsTheRequirement(token: $participantToken)
            }
          }
        }
      }
    }
    vocalContribution: homepageVocalContribution(id: $contributionId, participantToken: $participantToken)
      @include(if: $homepageVoice) {
      __typename
      completionStatus
    }
    contribution: node(id: $contributionId) @skip(if: $homepageVoice) {
      __typename
      ... on Reply {
        url
        requirementsUrl
        completionStatus
      }
      ... on ProposalVote {
        step {
          url
        }
        requirementsUrl
        completionStatus
      }
      ... on Proposal {
        url
        requirementsUrl
        completionStatus
        publicationStatus
        form {
          objectType
        }
      }
    }
    siteImage(keyname: "image.logo") {
      media {
        url
        width
        height
      }
    }
    viewer @include(if: $isAuthenticated) {
      consentInternalCommunication
      email
      username
      media {
        id
      }
    }
    participant(token: $participantToken) {
      consentInternalCommunication
      email
      username
      media {
        id
      }
    }
  }
`

const getParticipantToken = (): string | null => {
  const encodedToken = CookieMonster.getParticipantCookie()
  return encodedToken ? window.atob(encodedToken) : null
}

const ParticipationWorkflowModal: React.FC<Props> = ({ stepId, contributionId, returnUrl, homepageVariables }) => {
  const { viewerSession } = useAppContext()
  const isAuthenticated = homepageVariables?.isAuthenticated ?? !!viewerSession?.id
  const contributionGlobalId = homepageVariables?.contributionId ?? ensureGlobalId('AbstractVote', contributionId)
  const query = useLazyLoadQuery<ParticipationWorkflowModalQuery>(
    QUERY,
    homepageVariables ?? {
      homepageVoice: false,
      stepId,
      participantToken: getParticipantToken(),
      isAuthenticated,
      contributionId: contributionGlobalId,
    },
    homepageVariables ? { fetchPolicy: 'store-only' } : { fetchPolicy: 'network-only' },
  )

  const viewer = query?.viewer ?? null
  const participant = query?.participant ?? null
  const [validatedSuccessMessage, setSuccessMessage] = React.useState<string | null>(null)
  const [username, setUsername] = React.useState(participant?.username || viewer?.username)

  const intl = useIntl()

  const { step, siteColors, contribution, siteImage, vocalContribution } = query

  const logo = siteImage?.media ?? null
  const giveUpUrl = returnUrl ?? step?.url ?? ''
  const successMessage =
    validatedSuccessMessage ??
    getProposalSuccessMessage(
      contribution?.__typename === 'Proposal' ? contribution : null,
      'your-participation-is-confirmed',
    )
  const contributionTypeName = vocalContribution?.__typename ?? (contribution?.__typename as string)
  const contributionUrl =
    returnUrl ?? (contribution?.__typename === 'Proposal' && contribution.url ? contribution.url : step?.url ?? '/')
  const requirementsUrl = homepageVariables
    ? window.location.href
    : contribution?.__typename !== '%other'
    ? (contribution?.requirementsUrl as string)
    : ''

  useEffect(() => {
    clearToasts()

    // dirty way to remove it like this but no other choice if we want to keep it in ReplyForm, it could be handled differently when reply form will be merged into workflow
    window.removeEventListener('beforeunload', onUnload)
  }, [])

  const requirements = step?.requirements?.edges?.map(edge => edge.node).map(node => node) ?? []
  const hasMissingMandatoryInformation = requirements.some(
    requirement =>
      !requirement.optional &&
      !(isAuthenticated ? requirement.viewerMeetsTheRequirement : requirement.participantMeetsTheRequirement),
  )
  const completionStatus =
    vocalContribution?.completionStatus ??
    (contribution?.__typename !== '%other' ? contribution?.completionStatus : null)
  const shouldAskOptionalInformation =
    hasMissingMandatoryInformation ||
    (!isAuthenticated && contribution?.__typename !== '%other' && completionStatus !== 'COMPLETED')
  let filteredRequirements = requirements.map(requirement => {
    return {
      ...requirement,
      isMeetingTheRequirement: requirement.optional
        ? !shouldAskOptionalInformation ||
          (isAuthenticated ? requirement.viewerHasAnswered : requirement.participantHasAnswered)
        : isAuthenticated
        ? requirement.viewerMeetsTheRequirement
        : requirement.participantMeetsTheRequirement,
      viewerMeetsTheRequirement: undefined,
      participantMeetsTheRequirement: undefined,
    }
  })

  const firstnameRequirement = filteredRequirements.find(
    requirement => requirement.__typename === 'FirstnameRequirement',
  )
  const lastnameRequirement = filteredRequirements.find(requirement => requirement.__typename === 'LastnameRequirement')
  const usageFirstnameRequirement = filteredRequirements.find(r => r.__typename === 'UsageFirstnameRequirement')
  const usageLastnameRequirement = filteredRequirements.find(r => r.__typename === 'UsageLastnameRequirement')
  const showNames =
    (usageFirstnameRequirement && !usageFirstnameRequirement.isMeetingTheRequirement) ||
    (usageLastnameRequirement && !usageLastnameRequirement.isMeetingTheRequirement) ||
    (firstnameRequirement && !firstnameRequirement.isMeetingTheRequirement) ||
    (lastnameRequirement && !lastnameRequirement.isMeetingTheRequirement)

  filteredRequirements = filteredRequirements.filter(
    requirement =>
      ['FirstnameRequirement', 'LastnameRequirement', 'UsageFirstnameRequirement', 'UsageLastnameRequirement'].includes(
        requirement.__typename,
      ) === false,
  )
  if (showNames) {
    const index = requirements.findIndex(requirement =>
      ['FirstnameRequirement', 'LastnameRequirement'].includes(requirement.__typename),
    )
    filteredRequirements.splice(index, 0, {
      id: '',
      viewerHasAnswered: undefined,
      participantHasAnswered: false,
      optional: false,
      __typename: 'NamesRequirement',
      participantMeetsTheRequirement: undefined,
      viewerMeetsTheRequirement: undefined,
      isMeetingTheRequirement: false,
    })
  }

  const checkboxes = filteredRequirements.filter(
    r => r.__typename === 'CheckboxRequirement' && r.isMeetingTheRequirement === false,
  )
  if (checkboxes.length > 0) {
    filteredRequirements = filteredRequirements.filter(r => r.__typename !== 'CheckboxRequirement')
    const index = requirements.findIndex(r => r.__typename === 'CheckboxRequirement')
    filteredRequirements.splice(index, 0, {
      id: '',
      viewerHasAnswered: undefined,
      participantHasAnswered: false,
      optional: false,
      __typename: 'CheckboxesRequirement',
      participantMeetsTheRequirement: undefined,
      viewerMeetsTheRequirement: undefined,
      isMeetingTheRequirement: false,
    })
  }

  const phoneRequirement = filteredRequirements.find(r => r.__typename === 'PhoneRequirement')
  const phoneVerifiedRequirement = filteredRequirements.find(r => r.__typename === 'PhoneVerifiedRequirement')
  const emailRequirement = filteredRequirements.find(r => r.__typename === 'EmailVerifiedRequirement')
  const ssoRequirement = filteredRequirements.find(r => r.__typename === 'SSORequirement')
  const fcRequirement = filteredRequirements.find(r => r.__typename === 'FranceConnectRequirement')

  filteredRequirements = filteredRequirements.filter(r => {
    // in case there is phoneVerifiedRequirement required we always show phoneRequirement since it is responsible for sending the code
    if (
      r.__typename === 'PhoneRequirement' &&
      phoneVerifiedRequirement &&
      phoneVerifiedRequirement.isMeetingTheRequirement === false
    ) {
      return true
    }

    return r.isMeetingTheRequirement === false
  })

  const convertPhone = (phone: string) => {
    if (!phone) {
      return ''
    }

    return phone.replace('+33', '0')
  }

  const birthdayRequirement = requirements.find(r => r.__typename === 'DateOfBirthRequirement')
  const defaultValues = {
    usageFirstname: isAuthenticated
      ? usageFirstnameRequirement?.viewerValue
      : usageFirstnameRequirement?.participantValue,
    usageLastname: isAuthenticated ? usageLastnameRequirement?.viewerValue : usageLastnameRequirement?.participantValue,
    firstname: isAuthenticated ? firstnameRequirement?.viewerValue : firstnameRequirement?.participantValue,
    lastname: isAuthenticated ? lastnameRequirement?.viewerValue : lastnameRequirement?.participantValue,
    phone: isAuthenticated
      ? convertPhone(phoneRequirement?.viewerValue)
      : convertPhone(phoneRequirement?.participantValue),
    birthday: birthdayRequirement?.optional ? null : moment('2000-01-01 00:00:00', 'YYYY-MM-DD HH:mm:ss'),
    countryCode: '+33',
  }

  const formMethods = useForm<FormValues>({
    defaultValues,
    mode: 'onBlur',
  })
  const [captchaError, setCaptchaError] = React.useState<string | null>(null)
  const [captchaStepIndex, setCaptchaStepIndex] = React.useState<number | null>(null)

  const isMeetingEmailRequirement = emailRequirement?.isMeetingTheRequirement ?? false
  const isMeetingSSORequirement = ssoRequirement?.isMeetingTheRequirement ?? false
  const isMeetingFcRequirement = fcRequirement?.isMeetingTheRequirement ?? false

  const phonesRequirements = filteredRequirements.filter(r =>
    ['PhoneRequirement', 'PhoneVerifiedRequirement'].includes(r.__typename),
  )
  const hasPhoneVerifiedRequirement = phonesRequirements.some(r => r.__typename === 'PhoneVerifiedRequirement')
  const hasOnlyPhoneRequirement = phonesRequirements.length === 1

  filteredRequirements = filteredRequirements.filter(
    r => !['PhoneRequirement', 'PhoneVerifiedRequirement'].includes(r.__typename),
  )

  const hasMetAllRequirements = filteredRequirements.length === 0 && completionStatus === 'COMPLETED'
  const email = viewer?.email ?? participant?.email
  const consentInternalCommunication = viewer?.consentInternalCommunication ?? participant?.consentInternalCommunication

  if (!homepageVariables && !contribution && step?.url) {
    window.location.href = buildToastUrl(step.url, {
      variant: 'danger',
      message: 'participant-already-contributed-title',
    })
    return <ModalSkeleton />
  }

  if (!step) {
    return null
  }

  const showUsername = !participant?.username && !viewer?.username && contributionTypeName === 'Proposal'
  const shouldShowMedia = !participant?.media && !viewer?.media && contributionTypeName === 'Proposal'

  return (
    <ParticipationWorkflowContextProvider
      value={{
        stepId,
        contributionUrl,
        giveUpUrl,
        logo,
        requirementsUrl,
        optionalRequirements: requirements.filter(
          r => r.optional && !(isAuthenticated ? r.viewerHasAnswered : r.participantHasAnswered),
        ),
        contributionId: contributionGlobalId,
        contributionTypeName,
        successMessage,
        setSuccessMessage,
        returnUrl,
        captchaError,
        setCaptchaError,
        captchaStepIndex,
        setCaptchaStepIndex,
      }}
    >
      <FormProvider {...formMethods}>
        <MultiStepModal
          hideOnClickOutside={false}
          ariaLabel={intl.formatMessage({ id: 'participation-workflow.requirements' })}
          size={CapUIModalSize.Fullscreen}
          smoothWorkflow
          hideCloseButton
          onClose={() => {}}
          show
          fullSizeOnMobile
          alwaysOpenInPortal
        >
          {fcRequirement && !isMeetingFcRequirement && <FranceConnectRequirementModal />}
          {ssoRequirement && !isMeetingSSORequirement && (
            <EmailAccountLoginSSOForm
              colors={siteColors}
              modalTitle={intl.formatMessage({ id: 'please-identify-with-our-sso' })}
            />
          )}
          {emailRequirement && !isMeetingEmailRequirement && <EmailParticipantForm hideGoBackArrow />}
          {emailRequirement && !isMeetingEmailRequirement && <EmailParticipantCaptcha />}
          {emailRequirement && !isMeetingEmailRequirement && <EmailParticipantCheckEmail query={query} />}
          {emailRequirement && !isMeetingEmailRequirement && (
            <EmailAccountLoginForm>
              <LoginChoices selected="ACCOUNT_LOGIN_FORM" />
            </EmailAccountLoginForm>
          )}
          {emailRequirement && !isMeetingEmailRequirement && (
            <FranceConnectRequirementModal>
              <LoginChoices selected="ACCOUNT_LOGIN_FRANCE_CONNECT_FORM" />
            </FranceConnectRequirementModal>
          )}
          {emailRequirement && !isMeetingEmailRequirement && (
            <EmailAccountLoginSSOForm colors={siteColors}>
              <LoginChoices selected="ACCOUNT_LOGIN_SSO_FORM" />
            </EmailAccountLoginSSOForm>
          )}
          {emailRequirement && !isMeetingEmailRequirement && <EmailMagicLinkForm />}
          {emailRequirement && !isMeetingEmailRequirement && <EmailMagicLinkCaptcha />}
          {emailRequirement && !isMeetingEmailRequirement && <EmailMagicLinkCheckEmail query={query} />}
          {showUsername && <UsernameRequirementModal onSuccess={setUsername} hideGoBackArrow />}
          {shouldShowMedia && <MediaRequirementModal username={username} />}
          {phonesRequirements.map((requirement, index) => {
            const { __typename } = requirement
            if (__typename === 'PhoneRequirement') {
              return (
                <PhoneRequirementModal
                  key={__typename}
                  hideGoBackArrow={index === 0 || !hasOnlyPhoneRequirement}
                  isPhoneVerifiedRequired={hasPhoneVerifiedRequirement}
                />
              )
            }
            if (__typename === 'PhoneVerifiedRequirement') {
              return <PhoneConfirmationModal key={__typename} />
            }
          })}
          {filteredRequirements.map((requirement, index) => {
            const { __typename } = requirement
            const hideGoBackArrow = index === 0 && !hasOnlyPhoneRequirement
            if (__typename === 'ConsentPrivacyPolicyRequirement') {
              return <ConsentPrivacyPolicyRequirementModal key={__typename} hideGoBackArrow={hideGoBackArrow} />
            }
            if (__typename === 'NamesRequirement') {
              return (
                <NamesRequirementModal
                  key={__typename}
                  hideGoBackArrow={hideGoBackArrow}
                  showUsageFirstname={!!usageFirstnameRequirement && !usageFirstnameRequirement.isMeetingTheRequirement}
                  showUsageLastname={!!usageLastnameRequirement && !usageLastnameRequirement.isMeetingTheRequirement}
                  firstnameReadOnly={!!firstnameRequirement?.viewerIsCollectedByFranceConnect}
                  lastnameReadOnly={!!lastnameRequirement?.viewerIsCollectedByFranceConnect}
                  showFirstname={
                    !!firstnameRequirement &&
                    (!firstnameRequirement.optional || !firstnameRequirement.isMeetingTheRequirement)
                  }
                  firstnameOptional={firstnameRequirement?.optional}
                  showLastname={
                    !!lastnameRequirement &&
                    (!lastnameRequirement.optional || !lastnameRequirement.isMeetingTheRequirement)
                  }
                  lastnameOptional={lastnameRequirement?.optional}
                />
              )
            }
            if (__typename === 'PostalAddressRequirement') {
              return (
                <AddressRequirementModal
                  key={__typename}
                  hideGoBackArrow={hideGoBackArrow}
                  optional={requirement.optional}
                />
              )
            }
            if (__typename === 'DateOfBirthRequirement') {
              return (
                <BirthdayRequirementModal
                  key={__typename}
                  hideGoBackArrow={hideGoBackArrow}
                  optional={requirement.optional}
                />
              )
            }
            if (__typename === 'IdentificationCodeRequirement') {
              return <IdentificationCodeRequirementModal key={__typename} hideGoBackArrow={hideGoBackArrow} />
            }
            if (__typename === 'CheckboxesRequirement') {
              return (
                <CheckboxesRequirementModal
                  key={__typename}
                  checkboxes={checkboxes}
                  hideGoBackArrow={hideGoBackArrow}
                />
              )
            }
            if (__typename === 'FranceConnectRequirement') {
              return <FranceConnectRequirementModal key={__typename} hideGoBackArrow={hideGoBackArrow} />
            }
            if (__typename === 'ZipCodeRequirement') {
              return (
                <ZipCodeRequirementModal
                  key={__typename}
                  hideGoBackArrow={hideGoBackArrow}
                  optional={requirement.optional}
                />
              )
            }
            if (__typename === 'FranceConnectRequirement') {
              return <FranceConnectRequirementModal key={__typename} hideGoBackArrow={hideGoBackArrow} />
            }
          })}
          {!emailRequirement && !isAuthenticated && !hasMetAllRequirements && <CaptchaModal />}
          {!hasMetAllRequirements && <ContributionValidationModal contributionId={contributionGlobalId} />}
          {!email && !consentInternalCommunication && <ConsentInternalCommunicationEmailModal />}
          {email && !consentInternalCommunication && <ConsentInternalCommunicationModal />}
          {/* Uncomment when registration is implemented */}
          {/*{*/}
          {/*  (!isAuthenticated && emailRequirement && isMeetingEmailRequirement && consentInternalCommunication) && (*/}
          {/*    <CreateAccountModal email={emailRequirement.participantValue} />*/}
          {/*  )*/}
          {/*}*/}
        </MultiStepModal>
      </FormProvider>
    </ParticipationWorkflowContextProvider>
  )
}
export default ParticipationWorkflowModal
