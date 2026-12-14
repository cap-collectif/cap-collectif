import type { AddressComplete } from '@cap-collectif/form'
import {
  Box,
  Button,
  ButtonGroup,
  CapUIFontSize,
  CapUIIcon,
  CapUIIconSize,
  CapUILineHeight,
  CapUIModalSize,
  Flex,
  Heading,
  Icon,
  Modal,
  Text,
} from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import { yupResolver } from '@hookform/resolvers/yup'
import ChangeProposalContentMutation from '@mutations/ChangeProposalContentMutation'
import CreateProposalMutation from '@mutations/CreateProposalMutation'
import { ProposalFormModalThemesQuery } from '@relay/ProposalFormModalThemesQuery.graphql'
import { getContributionObjectTypeTranslationKey } from '@shared/constants/proposalStepObjectType'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import useIsMobile from '@shared/hooks/useIsMobile'
import { openChartModal } from '@shared/register/ChartModal'
import CookieMonster from '@shared/utils/CookieMonster'
import { getProposalSuccessMessage } from '@components/ParticipationWorkflow/utils/getProposalSuccessMessage'
import { isResponseValueEmpty } from '@shared/utils/isResponseValueEmpty'
import { isWYSIWYGContentEmpty } from '@shared/utils/isWYSIWYGContentEmpty'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import { findDistrictAt } from '@utils/geojson'
import { environment } from '@utils/relay-environement'
import * as React from 'react'
import { FormProvider, useForm, useWatch } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { fetchQuery, graphql, useFragment, useLazyLoadQuery } from 'react-relay'
import { buildVoteStepQueryVariables, VOTE_STEP_POST_CREATE_REFRESH_QUERY } from '../VoteStep.queries'
import { SubmitButtonType } from '../VoteStep.type'
import ExternalLinks from './ExternalLinks'
import {
  AddressInput,
  CategoryInput,
  DescriptionInput,
  DistrictInput,
  IllustrationInput,
  SummaryInput,
  ThemeInput,
  TitleInput,
} from './Inputs'
import { CreateModeProps, EditModeProps, FormValues } from './ProposalFormModal.type'
import QuestionField from './Questions/QuestionField'
import {
  createProposalSchema,
  getAvailableQuestionIds,
  getChoiceLabelById,
  parseResponseValue,
  validateCheckboxRules,
} from './utils'

const THEMES_QUERY = graphql`
  query ProposalFormModalThemesQuery {
    themes {
      id
      title
    }
    defaultLocale {
      code
    }
  }
`

const PROPOSAL_FORM_FRAGMENT = graphql`
  fragment ProposalFormModal_proposalForm on ProposalForm {
    id
    description
    objectType
    usingDescription
    descriptionMandatory
    descriptionHelpText
    usingSummary
    summaryHelpText
    usingThemes
    themeMandatory
    themeHelpText
    usingCategories
    categoryMandatory
    categoryHelpText
    usingAddress
    addressHelpText
    proposalInAZoneRequired
    mapCenter {
      lat
      lng
    }
    usingDistrict
    districtMandatory
    districtHelpText
    usingIllustration
    illustrationHelpText
    titleHelpText
    suggestingSimilarProposals
    usingWebPage
    usingFacebook
    usingTwitter
    usingInstagram
    usingYoutube
    usingLinkedIn
    categories(order: ALPHABETICAL) {
      id
      name
      color
      icon
    }
    districts(order: ALPHABETICAL) {
      id
      name
      geojson
      displayedOnMap
      border {
        color
        opacity
        size
      }
      background {
        color
        opacity
        size
      }
    }
    questions {
      id
      title
      type
      required
      helpText
      description
      alwaysJumpDestinationQuestion {
        id
      }
      jumps {
        id
        destination {
          id
        }
        conditions {
          id
          operator
          question {
            id
          }
          value {
            id
            title
          }
        }
      }
      ... on SimpleQuestion {
        isRangeBetween
        rangeMin
        rangeMax
      }
      ... on MultipleChoiceQuestion {
        isOtherAllowed
        groupedResponsesEnabled
        responseColorsDisabled
        validationRule {
          type
          number
        }
        choices(allowRandomize: true) {
          edges {
            node {
              id
              title
              description
              color
              image {
                id
                url
              }
            }
          }
        }
      }
    }
  }
`

const PROPOSAL_FRAGMENT = graphql`
  fragment ProposalFormModal_proposal on Proposal {
    id
    title
    body
    summary
    publicationStatus
    category {
      id
    }
    district {
      id
    }
    theme {
      id
    }
    address {
      json
      formatted
    }
    media {
      id
      name
      url
    }
    responses {
      ... on ValueResponse {
        question {
          id
        }
        value
      }
      ... on MediaResponse {
        question {
          id
        }
        medias {
          id
          name
          url
        }
      }
    }
    webPageUrl
    facebookUrl
    twitterUrl
    instagramUrl
    youtubeUrl
    linkedInUrl
  }
`

type Props = CreateModeProps | EditModeProps

const ProposalFormModal: React.FC<Props> = props => {
  const { mode, proposalForm: proposalFormKey } = props
  const initialPosition = mode === 'create' ? props.initialPosition : null
  const intl = useIntl()
  const isMobile = useIsMobile()
  const { viewerSession } = useAppContext()
  const canSaveDraft = !!viewerSession?.id
  const proposalForm = useFragment(PROPOSAL_FORM_FRAGMENT, proposalFormKey)
  const proposal = useFragment(PROPOSAL_FRAGMENT, mode === 'edit' ? props.proposal : null)
  const addressJsonRef = React.useRef<AddressComplete | null>(null)
  const createdProposalIdRef = React.useRef<string | null>(null)
  const [selectedAddress, setSelectedAddress] = React.useState<AddressComplete | null>(null)
  const submitButtonRef = React.useRef<SubmitButtonType | null>(null)
  const participantToken = viewerSession ? undefined : CookieMonster.getParticipantCookie()
  const emailToken = React.useMemo(
    () =>
      typeof window === 'undefined' ? undefined : new URLSearchParams(window.location.search).get('token') ?? undefined,
    [],
  )

  // Initialize addressJsonRef with existing address data when editing
  React.useEffect(() => {
    if (mode === 'edit' && proposal?.address?.json) {
      try {
        const addressArray = JSON.parse(proposal.address.json)
        if (Array.isArray(addressArray) && addressArray.length > 0) {
          addressJsonRef.current = addressArray[0]
          setSelectedAddress(addressArray[0])
        }
      } catch (err) {
        // Invalid JSON, ignore
      }
    }
  }, [mode, proposal?.address?.json])
  const themesEnabled = useFeatureFlag('themes')
  const themesData = useLazyLoadQuery<ProposalFormModalThemesQuery>(
    THEMES_QUERY,
    {},
    { fetchPolicy: 'store-or-network' },
  )
  const themes = themesData?.themes ?? []
  const defaultLocale = themesData?.defaultLocale?.code ?? 'FR_FR'

  const defaultValues = React.useMemo(() => {
    if (mode === 'edit' && proposal) {
      const responsesMap = new Map()
      proposal.responses?.forEach((response: any) => {
        if (response.question?.id) {
          responsesMap.set(response.question.id, response)
        }
      })

      // Parse responses and collect "other" values
      const parsedResponses: { question: string; value: any }[] = []
      const otherValues: Record<string, string> = {}

      proposalForm.questions.forEach((question: any, idx: number) => {
        const parsed = parseResponseValue(responsesMap.get(question.id), question)
        parsedResponses.push({
          question: question.id,
          value: parsed.value,
        })
        if (parsed.otherValue) {
          otherValues[`responses.${idx}.value-other-value`] = parsed.otherValue
        }
      })

      return {
        title: proposal.title || '',
        summary: proposal.summary || '',
        body: proposal.body || '',
        theme: proposal.theme?.id || '',
        category: proposal.category?.id || '',
        district: proposal.district?.id || '',
        address: proposal.address?.formatted || '',
        media: proposal.media ? { id: proposal.media.id, url: proposal.media.url } : null,
        responses: parsedResponses,
        webPageUrl: proposal.webPageUrl || '',
        facebookUrl: proposal.facebookUrl || '',
        twitterUrl: proposal.twitterUrl || '',
        instagramUrl: proposal.instagramUrl || '',
        youtubeUrl: proposal.youtubeUrl || '',
        linkedInUrl: proposal.linkedInUrl || '',
        ...otherValues,
      }
    }

    // Create mode: empty defaults
    return {
      title: '',
      summary: '',
      body: '',
      theme: '',
      category: '',
      district: '',
      address: '',
      media: null,
      responses: proposalForm.questions.map((question: any) => ({
        question: question.id,
        value: null,
      })),
      webPageUrl: '',
      facebookUrl: '',
      twitterUrl: '',
      instagramUrl: '',
      youtubeUrl: '',
      linkedInUrl: '',
    }
  }, [mode, proposal, proposalForm.questions])

  const methods = useForm<FormValues>({
    mode: 'onChange',
    defaultValues,
    resolver: yupResolver(createProposalSchema(proposalForm, intl, () => addressJsonRef.current)),
  })

  const {
    control,
    handleSubmit,
    reset,
    getValues,
    setValue,
    setError,
    formState: { isSubmitting },
  } = methods

  const handleAddressChange = (address: AddressComplete | null) => {
    addressJsonRef.current = address
    setSelectedAddress(address)

    if (proposalForm.usingDistrict) {
      const district = findDistrictAt(proposalForm.districts, address?.geometry?.location)
      if (district || proposalForm.proposalInAZoneRequired) {
        setValue('district', district ?? '', { shouldValidate: true })
      }
    }
  }

  const resetProposalForm = () => {
    reset()
    if (mode === 'create') {
      addressJsonRef.current = null
      setSelectedAddress(null)
    }
  }

  const watchedResponses = useWatch({ control, name: 'responses' })
  const selectedCategoryId = useWatch({ control, name: 'category' })

  const availableQuestionIds = React.useMemo(
    () => getAvailableQuestionIds(proposalForm.questions, watchedResponses || []),
    [proposalForm.questions, watchedResponses],
  )

  const validateRequiredQuestions = (data: FormValues): boolean => {
    let isValid = true
    const errorMessage = intl.formatMessage({ id: 'fill-field' })

    proposalForm.questions.forEach((question: any, idx: number) => {
      if (!question.required) return
      if (!availableQuestionIds.has(question.id)) return

      const value = data.responses[idx]?.value

      const isEmpty =
        value === null ||
        value === undefined ||
        value === '' ||
        (Array.isArray(value) && value.length === 0) ||
        isWYSIWYGContentEmpty(value as string)

      if (isEmpty) {
        const fieldName = `responses.${idx}.value` as any
        setValue(fieldName, value, { shouldTouch: true })
        setError(fieldName, { type: 'manual', message: errorMessage })
        isValid = false
      }
    })

    return isValid
  }

  const scrollToFirstError = () => {
    // Wait for React to render the errors (aria-invalid) set just before: an animation frame can come too early
    setTimeout(() => {
      const dialog = document.querySelector('[role="dialog"]')
      const firstError =
        (dialog?.querySelector('[aria-invalid="true"]') as HTMLElement) ??
        (document.querySelector('[aria-invalid="true"]') as HTMLElement)
      if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' })
        // The focus on the first invalid field also makes screen readers announce its error message
        firstError.focus({ preventScroll: true })
      }
    }, 100)
  }

  const touchErrorFields = () => {
    // formState.errors is the state of the last render, still empty right after trigger(): read the live field
    // states instead, otherwise untouched invalid fields never display their error (mode onChange)
    Object.keys(getValues()).forEach(key => {
      if (key === 'responses') return
      const { error } = methods.getFieldState(key as any)
      if (!error) return
      setValue(key as any, getValues(key as any), { shouldTouch: true })
      if (error.message) {
        setError(key as any, { type: 'manual', message: error.message as string })
      }
    })
  }

  const handleSaveAsDraft = async (hide?: () => void) => {
    const data = getValues() as FormValues
    const requiredMessage = intl.formatMessage({ id: 'fill-field' })

    // For drafts, only validate the title (minimum required)
    if (!data.title || data.title.trim() === '') {
      setValue('title', data.title, { shouldTouch: true })
      setError('title', { type: 'manual', message: requiredMessage })
      return
    }

    await onSubmit(data, true, hide)
  }

  const validateCheckboxQuestions = (data: FormValues): boolean => {
    // Build responses with other values for validation
    const responsesWithOther = data.responses.map((response, idx) => ({
      ...response,
      'value-other-value': getValues(`responses.${idx}.value-other-value` as any) as string | undefined,
    }))

    const checkboxErrors = validateCheckboxRules(proposalForm.questions, responsesWithOther, availableQuestionIds, intl)

    checkboxErrors.forEach(error => {
      // Touch the field so the error is displayed (FormControl checks touched state in onChange mode)
      setValue(error.fieldName as any, getValues(error.fieldName as any), { shouldTouch: true })
      setError(error.fieldName as any, { type: 'manual', message: error.message })
    })

    return checkboxErrors.length === 0
  }

  const handlePublish = async (hide?: () => void) => {
    if (proposalForm.usingAddress) setValue('address', getValues('address'), { shouldTouch: true })
    const isSchemaValid = await methods.trigger()
    if (!isSchemaValid) touchErrorFields()
    const data = getValues() as FormValues
    const areRequiredValid = validateRequiredQuestions(data)
    const areCheckboxRulesValid = validateCheckboxQuestions(data)
    if (!isSchemaValid || !areRequiredValid || !areCheckboxRulesValid) {
      scrollToFirstError()
      return
    }
    handleSubmit(validData => onSubmit(validData, false, hide))()
  }

  const onSubmit = async (data: FormValues, isDraft = false, hide?: () => void) => {
    try {
      const formattedResponses = data.responses
        .filter(response => {
          if (!availableQuestionIds.has(response.question)) return false
          // For drafts, only send responses that have actual values
          // For publish, also include required questions (validation ensures they have values)
          if (isResponseValueEmpty(response.value)) {
            return false
          }
          return true
        })
        .map(response => {
          const question = proposalForm.questions.find((q: any) => q.id === response.question)

          if (question?.type === 'medias') {
            let medias: string[] = []
            if (Array.isArray(response.value)) {
              medias = response.value.map((media: any) => (typeof media === 'object' ? media.id : media))
            } else if (response.value && typeof response.value === 'object' && 'id' in response.value) {
              medias = [(response.value as any).id]
            }
            return {
              question: response.question,
              medias,
            }
          }

          let formattedValue = response.value

          // Handle select questions - need to convert ID to label
          if (question?.type === 'select' && typeof formattedValue === 'string') {
            const label = getChoiceLabelById(question, formattedValue)
            return {
              question: response.question,
              value: label || formattedValue,
            }
          }

          // Handle radio questions - single choice, format as { labels: [label], other: value }
          if (question?.type === 'radio' && typeof formattedValue === 'string') {
            const questionIdx = proposalForm.questions.findIndex((q: any) => q.id === question.id)
            const otherValue = getValues(`responses.${questionIdx}.value-other-value` as any) as string | undefined
            if (formattedValue === 'other') {
              return {
                question: response.question,
                value: JSON.stringify({ labels: [], other: otherValue || null }),
              }
            }
            const label = getChoiceLabelById(question, formattedValue)
            return {
              question: response.question,
              value: JSON.stringify({ labels: label ? [label] : [], other: null }),
            }
          }

          // Handle checkbox questions - multiple choices, format as { labels: [...], other: value }
          if (question?.type === 'checkbox' && Array.isArray(formattedValue)) {
            const questionIdx = proposalForm.questions.findIndex((q: any) => q.id === question.id)
            const otherValue = getValues(`responses.${questionIdx}.value-other-value` as any) as string | undefined
            const hasOther = formattedValue.includes('other')
            const labels = formattedValue
              .filter((id: string) => id !== 'other')
              .map((id: string) => getChoiceLabelById(question, id))
              .filter(Boolean) as string[]
            return {
              question: response.question,
              value: JSON.stringify({ labels, other: hasOther ? otherValue || null : null }),
            }
          }

          // Handle button questions - format as { labels: [label], other: null }
          if (question?.type === 'button' && typeof formattedValue === 'string') {
            const label = getChoiceLabelById(question, formattedValue)
            return {
              question: response.question,
              value: JSON.stringify({ labels: label ? [label] : [], other: null }),
            }
          }

          // Handle ranking questions - format as { labels: [...], other: null }
          if (question?.type === 'ranking' && Array.isArray(formattedValue)) {
            const labels = formattedValue
              .map((id: string) => getChoiceLabelById(question, id))
              .filter(Boolean) as string[]
            return {
              question: response.question,
              value: JSON.stringify({ labels, other: null }),
            }
          }

          if (typeof formattedValue === 'object' && formattedValue !== null && 'value' in formattedValue) {
            formattedValue = (formattedValue as { value: string }).value
          }

          return {
            question: response.question,
            value: formattedValue,
          }
        })

      const formattedAddress = addressJsonRef.current ? JSON.stringify([addressJsonRef.current]) : null

      const input = {
        draft: isDraft,
        title: data.title,
        ...(!isWYSIWYGContentEmpty(data.body) && { body: data.body }),
        ...(data.summary && { summary: data.summary }),
        ...(data.theme && { theme: data.theme }),
        ...(data.category && { category: data.category }),
        ...(data.district && { district: data.district }),
        ...(formattedAddress && { address: formattedAddress }),
        ...(data.media && { media: data.media.id }),
        ...(formattedResponses.length > 0 && { responses: formattedResponses }),
        ...(data.webPageUrl && { webPageUrl: data.webPageUrl }),
        ...(data.facebookUrl && { facebookUrl: data.facebookUrl }),
        ...(data.twitterUrl && { twitterUrl: data.twitterUrl }),
        ...(data.instagramUrl && { instagramUrl: data.instagramUrl }),
        ...(data.youtubeUrl && { youtubeUrl: data.youtubeUrl }),
        ...(data.linkedInUrl && { linkedInUrl: data.linkedInUrl }),
      }

      if (mode === 'edit' && proposal) {
        const editModeInput = {
          id: proposal.id,
          ...input,
          ...(participantToken && { participantToken }),
          ...(emailToken && { emailToken }),
        }

        const response = await ChangeProposalContentMutation.commit({
          variables: { input: editModeInput },
          stepId: props.stepId,
          wasDraft: proposal.publicationStatus === 'DRAFT',
        })

        if (response.changeProposalContent?.proposal) {
          successToast(
            intl.formatMessage(
              {
                id:
                  proposal.publicationStatus === 'DRAFT' && !isDraft
                    ? getProposalSuccessMessage(
                        {
                          publicationStatus: response.changeProposalContent.proposal.publicationStatus,
                          form: proposalForm,
                        },
                        `front.contribution.${getContributionObjectTypeTranslationKey(
                          proposalForm.objectType,
                        )}.published-successfully`,
                      )
                    : `front.contribution.${getContributionObjectTypeTranslationKey(proposalForm.objectType)}.${
                        isDraft ? 'draft-saved' : 'published-successfully'
                      }`,
              },
              { title: response.changeProposalContent.proposal.title },
            ),
          )
          window.dispatchEvent(new Event('proposal-personal-list-refresh'))
          props.onClose()
        }
      } else {
        const onWorkflowTrigger = mode === 'create' ? props.onWorkflowTrigger : undefined
        const createModeInput = {
          proposalFormId: proposalForm.id,
          ...input,
          ...(participantToken && { participantToken }),
        }
        const shouldRefetchAnonymousPublishedProposal = viewerSession === null && !isDraft
        const response = await CreateProposalMutation.commit({
          variables: {
            input: createModeInput,
            stepId: props.stepId,
            isAuthenticated: viewerSession != null,
          },
          stepId: props.stepId,
        })

        if (response.createProposal.userErrors?.length > 0) {
          return mutationErrorToast(intl)
        }

        const createProposal = response.createProposal

        if (createProposal?.proposal) {
          if (viewerSession === null && createProposal.participantToken) {
            CookieMonster.addParticipantCookie(createProposal.participantToken)
          }

          if (createProposal.shouldTriggerWorkflow && createProposal.proposalId?.id) {
            onWorkflowTrigger?.(createProposal.proposalId.id)
            return
          }

          if (shouldRefetchAnonymousPublishedProposal && typeof window !== 'undefined') {
            const searchParams = new URLSearchParams(window.location.search)

            await fetchQuery(
              environment as any,
              VOTE_STEP_POST_CREATE_REFRESH_QUERY,
              buildVoteStepQueryVariables({
                stepId: props.stepId,
                isAuthenticated: false,
                searchParams: {
                  sort: searchParams.get('sort'),
                  category: searchParams.get('category'),
                  theme: searchParams.get('theme'),
                  status: searchParams.get('status'),
                  state: searchParams.get('state'),
                  userType: searchParams.get('userType'),
                  district: searchParams.get('district'),
                  term: searchParams.get('term'),
                  latlngBounds: searchParams.get('latlngBounds'),
                },
              }),
              { fetchPolicy: 'network-only' },
            ).toPromise()
          }

          if (createProposal.proposal.publicationStatus === 'MODERATED') {
            window.dispatchEvent(new Event('proposal-personal-list-refresh'))
          }

          const selectCreatedProposal = () =>
            window.dispatchEvent(new CustomEvent('proposal-selected', { detail: createProposal.proposalId?.id }))

          if (createProposal.proposal.publicationStatus === 'PUBLISHED' && createProposal.proposalId?.id) {
            if (isMobile) {
              createdProposalIdRef.current = createProposal.proposalId.id
            } else {
              requestAnimationFrame(selectCreatedProposal)
            }
          }

          successToast(
            intl.formatMessage(
              {
                id: getProposalSuccessMessage(
                  { publicationStatus: createProposal.proposal.publicationStatus, form: proposalForm },
                  `front.contribution.${getContributionObjectTypeTranslationKey(proposalForm.objectType)}.${
                    isDraft ? 'draft-saved' : 'created-successfully'
                  }`,
                ),
              },
              { title: createProposal.proposal.title },
            ),
          )
          resetProposalForm()
          hide?.()
        }
      }
    } catch (error) {
      mutationErrorToast(intl)
    }
  }

  const renderFormContent = (hide?: () => void) => (
    <FormProvider {...methods}>
      <Modal.Header closeIconLabel={intl.formatMessage({ id: 'global.close' })}>
        <Heading>
          {intl.formatMessage({
            id:
              mode === 'edit'
                ? 'global.edit'
                : `front.contribution.${getContributionObjectTypeTranslationKey(proposalForm.objectType)}.add`,
          })}
        </Heading>
      </Modal.Header>
      <Modal.Body pt={4}>
        {/* position relative: containing block of the visually hidden (sr-only, absolute) texts, otherwise they
            overflow the outer modal and add a second scrollbar */}
        <Flex as="form" id="proposal-form" direction="column" gap={4} position="relative">
          {/* Explains the convention to screen reader users: the optional fields have a "(facultatif)" mention */}
          <p className="sr-only">{intl.formatMessage({ id: 'form.fields_mandatory_without_mention' })}</p>
          <TitleInput
            control={control}
            objectType={proposalForm.objectType}
            titleHelpText={proposalForm.titleHelpText}
            proposalFormId={proposalForm.id}
            suggestingSimilarProposals={proposalForm.suggestingSimilarProposals}
          />

          {proposalForm.usingSummary && (
            <SummaryInput control={control} summaryHelpText={proposalForm.summaryHelpText} />
          )}

          {/* Themes */}
          {themesEnabled && proposalForm.usingThemes && themes.length > 0 && (
            <ThemeInput
              control={control}
              themes={themes}
              themeHelpText={proposalForm.themeHelpText}
              themeMandatory={proposalForm.themeMandatory}
            />
          )}

          {proposalForm.usingCategories && proposalForm.categories.length > 0 && (
            <CategoryInput
              control={control}
              categories={proposalForm.categories}
              categoryHelpText={proposalForm.categoryHelpText}
              categoryMandatory={proposalForm.categoryMandatory}
            />
          )}

          {proposalForm.usingAddress && (
            <AddressInput
              control={control}
              addressHelpText={proposalForm.addressHelpText}
              showLocateButton={mode === 'create' || proposal?.publicationStatus === 'DRAFT'}
              onAddressChange={handleAddressChange}
              currentAddress={selectedAddress}
              initialPosition={initialPosition}
              category={proposalForm.categories.find(category => category.id === selectedCategoryId)}
              mapCenter={proposalForm.mapCenter}
              proposalInAZoneRequired={proposalForm.usingDistrict && proposalForm.proposalInAZoneRequired}
              districts={proposalForm.districts}
            />
          )}

          {proposalForm.usingDistrict && proposalForm.districts.length > 0 && (
            <DistrictInput
              control={control}
              districts={proposalForm.districts}
              districtHelpText={proposalForm.districtHelpText}
              districtMandatory={proposalForm.districtMandatory}
            />
          )}

          {proposalForm.usingDescription && (
            <DescriptionInput
              control={control}
              descriptionMandatory={proposalForm.descriptionMandatory}
              descriptionHelpText={proposalForm.descriptionHelpText}
              defaultLocale={defaultLocale}
            />
          )}

          {proposalForm.usingIllustration && (
            <IllustrationInput control={control} illustrationHelpText={proposalForm.illustrationHelpText} />
          )}

          {/* Questions */}
          {proposalForm.questions.map((question: any, idx: number) => {
            if (!availableQuestionIds.has(question.id)) {
              return null
            }

            return (
              <QuestionField
                key={question.id}
                question={question}
                id={`proposal-form-responses${idx}`}
                name={`responses.${idx}.value`}
                control={control}
                defaultLocale={defaultLocale}
              />
            )
          })}

          {/* Social Media / External Links */}
          <ExternalLinks
            usingWebPage={proposalForm.usingWebPage}
            usingFacebook={proposalForm.usingFacebook}
            usingTwitter={proposalForm.usingTwitter}
            usingInstagram={proposalForm.usingInstagram}
            usingYoutube={proposalForm.usingYoutube}
            usingLinkedIn={proposalForm.usingLinkedIn}
          />
        </Flex>
      </Modal.Body>
      <Modal.Footer>
        <Flex direction="column" gap={2} align="flex-end">
          <ButtonGroup direction={['column', 'row']} width={['100%', 'auto']}>
            {canSaveDraft ? (
              <Button
                type="button"
                variantSize="big"
                variant="secondary"
                isLoading={isSubmitting && submitButtonRef.current === 'save-as-draft'}
                id="confirm-proposal-create-as-draft"
                onClick={() => {
                  submitButtonRef.current = 'save-as-draft'
                  handleSaveAsDraft(hide)
                }}
              >
                {intl.formatMessage({ id: 'global.save_as_draft' })}
              </Button>
            ) : null}

            <Button
              type="button"
              variantSize="big"
              variant="primary"
              width={['100%', 'auto']}
              isLoading={isSubmitting && submitButtonRef.current === 'publish'}
              id="confirm-proposal-create"
              onClick={() => {
                submitButtonRef.current = 'publish'
                handlePublish(hide)
              }}
            >
              {intl.formatMessage({
                id:
                  mode === 'edit'
                    ? 'global.publish'
                    : `front.contribution.${getContributionObjectTypeTranslationKey(proposalForm.objectType)}.submit`,
              })}
            </Button>
          </ButtonGroup>

          {mode === 'create' && !viewerSession?.id ? (
            <Text fontSize="sm">
              {intl.formatMessage(
                { id: 'by-participating-i-accept-the-chart' },
                {
                  chartLink: (
                    <Box
                      as="button"
                      type="button"
                      fontSize="sm"
                      onClick={() => dispatchEvent(new Event(openChartModal))}
                    >
                      <Text as="span" fontWeight={600} sx={{ textDecoration: 'underline' }}>
                        {intl.formatMessage({ id: 'the-charter' })}
                      </Text>
                    </Box>
                  ),
                },
              )}
            </Text>
          ) : null}
        </Flex>
      </Modal.Footer>
    </FormProvider>
  )

  if (mode === 'edit') {
    return (
      <Modal
        show
        ariaLabel={intl.formatMessage({ id: 'global.edit' })}
        size={isMobile ? CapUIModalSize.Fullscreen : CapUIModalSize.Xl}
        alwaysOpenInPortal
        onClose={props.onClose}
        hideOnClickOutside={false}
        fullSizeOnMobile
      >
        {renderFormContent()}
      </Modal>
    )
  }

  const handleMobileOpen = () => {
    props.onButtonClick?.()
  }

  const handleMobileClose = () => {
    resetProposalForm()
    const createdProposalId = createdProposalIdRef.current
    createdProposalIdRef.current = null

    if (createdProposalId) {
      const selectCreatedProposal = () => {
        if (document.body.style.position === 'fixed') {
          window.requestAnimationFrame(selectCreatedProposal)
          return
        }

        window.dispatchEvent(new CustomEvent('proposal-selected', { detail: createdProposalId }))
      }

      window.requestAnimationFrame(selectCreatedProposal)
    }
  }

  if (isMobile) {
    return (
      <Modal
        disclosure={
          <Button
            variant={'tertiary'}
            id="add-proposal"
            flexDirection="column"
            flex="1 0 0"
            onClick={handleMobileOpen}
            disabled={props.disabled}
          >
            <Icon name={CapUIIcon.Add} size={CapUIIconSize.Md} />
            <Box
              as="span"
              fontSize={CapUIFontSize.BodySmall}
              lineHeight={CapUILineHeight.S}
              sx={{ whiteSpace: 'nowrap' }}
            >
              {intl.formatMessage({ id: 'global.collect' })}
            </Box>
          </Button>
        }
        ariaLabel={intl.formatMessage({
          id: `front.contribution.${getContributionObjectTypeTranslationKey(proposalForm.objectType)}.submit`,
        })}
        size={CapUIModalSize.Fullscreen}
        onClose={handleMobileClose}
        fullSizeOnMobile
        alwaysOpenInPortal
        hideOnClickOutside={false}
        zIndex={2001}
      >
        {({ hide }) => renderFormContent(hide)}
      </Modal>
    )
  }

  return (
    <Modal
      disclosure={
        <Button id="add-proposal" disabled={props.disabled} flex="none" variant="primary" leftIcon={CapUIIcon.Add}>
          {intl.formatMessage({
            id: `front.contribution.${getContributionObjectTypeTranslationKey(proposalForm.objectType)}.submit`,
          })}
        </Button>
      }
      ariaLabel={intl.formatMessage({
        id: `front.contribution.${getContributionObjectTypeTranslationKey(proposalForm.objectType)}.submit`,
      })}
      size={CapUIModalSize.Xl}
      alwaysOpenInPortal
      onClose={resetProposalForm}
      hideOnClickOutside={false}
    >
      {({ hide }) => renderFormContent(hide)}
    </Modal>
  )
}

export default ProposalFormModal
