import { useDisclosure, useResize } from '@liinkiing/react-hooks'
import { ICON_NAME } from '@shared/ui/LegacyIcons/Icon'
import debounce from 'lodash/debounce'
import React, { useState } from 'react'
import { Glyphicon, InputGroup } from 'react-bootstrap'
import { FormattedMessage, injectIntl, useIntl } from 'react-intl'
import { connect } from 'react-redux'
import { createFragmentContainer, graphql } from 'react-relay'
import { Field, formValueSelector, reduxForm } from 'redux-form'
import component from '~/components/Form/Field'
import ProposalRevisionPanel from '~/components/Proposal/Analysis/ProposalRevisionPanel'
import { TYPE_FORM } from '~/constants/FormConstants'
import ChangeProposalAssessmentMutation from '~/mutations/ChangeProposalAssessmentMutation'
import EvaluateProposalAssessmentMutation from '~/mutations/EvaluateProposalAssessmentMutation'
import ProposalRevision from '~/shared/ProposalRevision/ProposalRevision'
import { RevisionButton } from '~/shared/ProposalRevision/styles'
import type { Dispatch, GlobalState } from '~/types'
import colors from '~/utils/colors'
import { bootstrapGrid } from '~/utils/sizes'
import type { ProposalAssessmentFormPanel_proposal$data } from '~relay/ProposalAssessmentFormPanel_proposal.graphql'
import { AnalysisForm, ValidateButton, Validation } from './ProposalAnalysisFormPanel'
import { getStatus } from './ProposalAnalysisPanel'
import ProposalAnalysisStatusLabel from './ProposalAnalysisStatusLabel'
import { getLabelData, IN_PROGRESS_KEY, TODO_KEY } from './ProposalAnalysisUserRow'
import ProposalAssessmentConfirmModal from './ProposalAssessmentConfirmModal'
import './ProposalFormSwitcher'
import type { SubmittingState } from './ProposalFormSwitcher'
import { Tooltip } from '@cap-collectif/ui'

type Decision = 'FAVOURABLE' | 'UNFAVOURABLE'

type Props = ReduxFormFormProps & {
  proposal: ProposalAssessmentFormPanel_proposal$data
  disabled?: boolean
  initialStatus: Decision
  proposalRevisionsEnabled: boolean
  onValidate: (arg0: SubmittingState, arg1?: boolean | null) => void
  invalidEstimate?: boolean
  costEstimationEnabled: boolean
}
export type FormValues = {
  body: string
  estimatedCost: number | null
  officialResponse: string
  status: Decision
}

const submitAssessment = async (
  values: FormValues,
  { proposal, onValidate, costEstimationEnabled }: Props,
  final: boolean,
) => {
  const negativeCost = values.estimatedCost != null && values.estimatedCost < 0
  if (costEstimationEnabled && negativeCost) {
    onValidate('ERROR', false)
    return
  }

  onValidate(final ? 'SAVING' : 'DRAFT_SAVING')
  const input = {
    proposalId: proposal.id,
    body: values.body,
    // Treat a legacy negative amount as unset when the supervisor cannot correct it.
    estimatedCost: negativeCost ? null : values.estimatedCost,
    officialResponse: values.officialResponse,
  }

  try {
    const payload = final
      ? (
          await EvaluateProposalAssessmentMutation.commit({
            input: { ...input, decision: values.status, officialResponse: values.officialResponse || '' },
          })
        )?.evaluateProposalAssessment
      : (await ChangeProposalAssessmentMutation.commit({ input }))?.changeProposalAssessment

    if (payload?.errorCode || !payload?.assessment) {
      onValidate(payload?.errorCode === 'INTERNAL_ERROR' ? 'ERROR_SERVER' : 'ERROR', false)
      return
    }
  } catch {
    onValidate('ERROR_SERVER', false)
    return
  }

  onValidate(final ? 'SAVED' : 'DRAFT_SAVED', final)
}

export const createAssessmentHandlers = () => {
  // A draft already in flight must finish before the final assessment is saved.
  let pending = Promise.resolve()
  const save = (values: FormValues, props: Props, final: boolean) => {
    pending = pending.then(() => submitAssessment(values, props, final))
    return pending
  }

  const onChange = debounce((values: FormValues, dispatch: Dispatch, props: Props) => {
    const state = props.proposal.assessment?.state
    if (props.submitting || (state && state !== 'IN_PROGRESS')) return
    return save(values, props, false)
  }, 1000)

  const onSubmit = (values: FormValues, dispatch: Dispatch, props: Props) => {
    onChange.cancel()
    return save(values, props, true)
  }

  return { onChange, onSubmit }
}

const formName = 'proposal-assessment-form'
export const ProposalAssessmentFormPanel = ({
  handleSubmit,
  submitting,
  initialStatus,
  invalidEstimate,
  costEstimationEnabled,
  disabled,
  proposal,
  proposalRevisionsEnabled,
}: Props) => {
  const intl = useIntl()
  const [status, setStatus] = useState(initialStatus)
  const { width } = useResize()
  const isLarge = width < bootstrapGrid.mdMax
  const { isOpen, onOpen, onClose } = useDisclosure(false)

  const hasOngoingAnalysis = proposal?.analysts.some(analyst => {
    const status = proposal?.analyses?.find(a => a.analyst?.id === analyst?.id)
    const label = getLabelData(getStatus(status?.state, proposal))?.text
    return label === IN_PROGRESS_KEY || label === TODO_KEY
  })

  const hasEmail = !!proposal.authorEmail
  // React 18 forwards inert as a string attribute, including for the rich text editor.
  const interactionAttributes: Record<string, string> = submitting ? { inert: '' } : {}

  return (
    <>
      {isOpen ? (
        <ProposalAssessmentConfirmModal
          onClose={onClose}
          onSubmit={() => {
            onClose()
            handleSubmit()
          }}
        />
      ) : null}
      <form id={formName} {...interactionAttributes}>
        {proposalRevisionsEnabled && <ProposalRevisionPanel proposal={proposal} />}
        <AnalysisForm>
          <Field
            name="body"
            component={component}
            type="textarea"
            id="proposalAssessment-boddy"
            autoComplete="off"
            label={<FormattedMessage id="admin.fields.comment_vote.comment" />}
          />

          {costEstimationEnabled && (
            <>
              <label className="mb-15">
                <FormattedMessage id="proposal.estimation" />
              </label>
              <InputGroup
                className="form-fields mb-10"
                bsClass="input-group"
                style={{
                  zIndex: '1',
                }}
              >
                <InputGroup.Addon>
                  <Glyphicon glyph="euro" />
                </InputGroup.Addon>
                <Field
                  component={component}
                  type="number"
                  min={0}
                  id="proposalAssessment-estimatedCost"
                  name="estimatedCost"
                  normalize={val => (val === '' || val == null ? null : parseFloat(val))}
                />
              </InputGroup>
              {invalidEstimate && (
                <span role="alert" className="text-danger">
                  <FormattedMessage id="proposal.estimation" /> ≥ 0 €
                </span>
              )}
            </>
          )}

          <Field
            type="editor-ds"
            name="officialResponse"
            id="proposalAssessment-officialResponse"
            label={<FormattedMessage id="official.reply.draft" />}
            component={component}
          />
        </AnalysisForm>
        {/* @ts-ignore: legacy, won't be fixed */}
        <Validation isLarge={isLarge}>
          <Field
            onChange={() => setStatus('FAVOURABLE')}
            typeForm={TYPE_FORM.QUESTIONNAIRE}
            disabled={disabled}
            label={<FormattedMessage id="global.review" />}
            component={component}
            id="status-FAVOURABLE"
            name="status"
            type="radio"
            value="FAVOURABLE"
            radioChecked={status === true}
          >
            <ProposalAnalysisStatusLabel
              fontSize={14}
              iconSize={12}
              color={colors.lightGreen}
              iconName={ICON_NAME.favorable}
              text="global.favorable"
            />
          </Field>
          <Field
            onChange={() => setStatus('UNFAVOURABLE')}
            typeForm={TYPE_FORM.QUESTIONNAIRE}
            disabled={disabled}
            component={component}
            id="status-UNFAVOURABLE"
            name="status"
            type="radio"
            value="UNFAVOURABLE"
            radioChecked={status === false}
          >
            <ProposalAnalysisStatusLabel
              fontSize={14}
              iconSize={10}
              color={colors.dangerColor}
              iconName={ICON_NAME.unfavorable}
              text="global.filter-unfavourable"
            />
          </Field>
          <ValidateButton
            id="validate-proposal-assessment-button"
            disabled={
              disabled || submitting || (costEstimationEnabled && invalidEstimate) || (!status && !initialStatus)
            }
            type="button"
            onClick={() => {
              if (hasOngoingAnalysis) {
                onOpen()
                return
              } else {
                handleSubmit()
              }
            }}
          >
            <FormattedMessage id="validate" />
          </ValidateButton>
          {proposalRevisionsEnabled && (
            <ProposalRevision proposal={proposal} unstable__enableCapcoUiDs>
              {openModal =>
                hasEmail ? (
                  <RevisionButton onClick={openModal} id="proposal-analysis-revision" type="button">
                    <FormattedMessage id="request.author.review" />
                  </RevisionButton>
                ) : (
                  <Tooltip label={intl.formatMessage({ id: 'proposal.revision.impossible_email' })}>
                    <div>
                      <RevisionButton disabled id="proposal-analysis-revision" type="button">
                        <FormattedMessage id="request.author.review" />
                      </RevisionButton>
                    </div>
                  </Tooltip>
                )
              }
            </ProposalRevision>
          )}
        </Validation>
      </form>
    </>
  )
}

const mapStateToProps = (state: GlobalState, { proposal }: Props) => {
  const estimatedCost = formValueSelector(formName)(state, 'estimatedCost')
  const initialStatusValue = formValueSelector(formName)(state, 'status')
  return {
    invalidEstimate: estimatedCost != null && estimatedCost < 0,
    initialValues: {
      status: proposal.assessment?.state || null,
      estimatedCost: proposal.assessment?.estimatedCost ?? null,
      body: proposal.assessment?.body || null,
      officialResponse: proposal.assessment?.officialResponse || null,
    },
    proposalRevisionsEnabled: state.default.features.proposal_revisions ?? false,
    costEstimationEnabled: proposal.form?.analysisConfiguration?.costEstimationEnabled || false,
    initialStatus: initialStatusValue !== 'IN_PROGRESS' ? initialStatusValue : null,
    officialResponse: formValueSelector(formName)(state, 'officialResponse'),
  }
}

const form = reduxForm({ form: formName })(ProposalAssessmentFormPanel)
const makeMapStateToProps = () => {
  const handlers = createAssessmentHandlers()
  return (state: GlobalState, props: Props) => ({ ...mapStateToProps(state, props), ...handlers })
}
// @ts-ignore
const container = connect(makeMapStateToProps)(injectIntl(form))
export default createFragmentContainer(container, {
  proposal: graphql`
    fragment ProposalAssessmentFormPanel_proposal on Proposal
    @argumentDefinitions(proposalRevisionsEnabled: { type: "Boolean!" }) {
      id
      ...ProposalRevisionPanel_proposal @include(if: $proposalRevisionsEnabled)
      ...ProposalRevision_proposal @include(if: $proposalRevisionsEnabled)
      assessment {
        id
        state
        estimatedCost
        body
        officialResponse
      }
      decision {
        state
      }
      analyses {
        state
        analyst {
          id
        }
      }
      analysts {
        id
      }
      form {
        analysisConfiguration {
          costEstimationEnabled
        }
      }
      authorEmail
    }
  `,
})
