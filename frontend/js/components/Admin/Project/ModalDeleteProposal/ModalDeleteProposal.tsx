import * as React from 'react'
import { Button } from 'react-bootstrap'
import { Field, reduxForm, submit, SubmissionError } from 'redux-form'
import { createFragmentContainer, graphql } from 'react-relay'
import { FormattedMessage, injectIntl } from 'react-intl'
import type { IntlShape } from 'react-intl'
import Modal from '~ds/Modal/Modal'
import { Heading } from '@cap-collectif/ui'
import AlertForm from '~/components/Alert/AlertForm'
import CloseButton from '~/components/Form/CloseButton'
import toggle from '~/components/Form/Toggle'
import renderInput from '~/components/Form/Field'
import ChangeProposalPublicationStatusMutation from '~/mutations/ChangeProposalPublicationStatusMutation'
import { ModalDeleteProposalContainer } from './ModalDeleteProposal.style'
import Icon, { ICON_NAME } from '@shared/ui/LegacyIcons/Icon'
import colors from '~/utils/colors'
import type { ProjectAdminPageParameters } from '~/components/Admin/Project/ProjectAdminPage.reducer'
// @ts-ignore
import type { ModalDeleteProposal_proposal } from '~relay/ModalDeleteProposal_proposal.graphql'
import Tooltip from '~ds/Tooltip/Tooltip'
import Flex from '~ui/Primitives/Layout/Flex'
import { ProposalPublicationStatus } from '~relay/DeleteProposalMutation.graphql'

const formName = 'form-proposal-trash'
type Values = {
  isHidden?: boolean
  trashedReason?: string
}
type Props = ReduxFormFormProps & {
  proposal: ModalDeleteProposal_proposal
  parentConnectionId: string
  onClose: () => void
  show: boolean
  onSubmit: () => void
  parametersConnection: ProjectAdminPageParameters
  isAnalysis?: boolean
  intl: IntlShape
  onModerationConflict?: (proposalAdminUrl: string, conflict: { id: string; values?: Record<string, string> }) => void
  error?: string | { id: string; values?: Record<string, string> }
}

const isInitialModerationDecision = (proposal: Props['proposal']) =>
  proposal.requiresPriorModeration && proposal.publicationStatus === 'MODERATED' && proposal.moderatedAt === null

const onSubmit = async (
  values: Values,
  dispatch,
  { proposal, onClose, parametersConnection, isAnalysis, parentConnectionId, intl, onModerationConflict }: Props,
) => {
  const initialModerationDecision = isInitialModerationDecision(proposal)
  const publicationStatus = values.isHidden ? 'TRASHED_NOT_VISIBLE' : ('TRASHED' as ProposalPublicationStatus)
  const isModerationDecision = proposal.requiresPriorModeration
  const input = {
    proposalId: proposal.id,
    publicationStatus,
    trashedReason: values.trashedReason?.trim() || undefined,
    expectedModeratedAt: isModerationDecision ? proposal.moderatedAt : undefined,
    expectedUpdatedAt: initialModerationDecision ? proposal.updatedAt : undefined,
  }
  try {
    await ChangeProposalPublicationStatusMutation.commit({
      input,
      viewerIsAdmin: true,
      author: proposal.author,
      parametersConnection,
      parentConnectionId,
      isAnalysis,
    })
    onClose()
  } catch (error) {
    if (error.message === 'admin.proposal.moderation.already-moderated') {
      const conflict = {
        id: error.message,
        values: {
          administrator: error.extensions?.moderatedBy ?? '',
          date: intl.formatDate(error.extensions?.moderatedAt, {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
          }),
          time: intl.formatTime(error.extensions?.moderatedAt, {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
          }),
        },
      }
      if (onModerationConflict && proposal.adminUrl) {
        onModerationConflict(proposal.adminUrl, conflict)
        return
      }
      throw new SubmissionError({
        _error: conflict,
      })
    }

    if (error.message === 'admin.proposal.moderation.updated-since-displayed') {
      throw new SubmissionError({ _error: { id: error.message } })
    }

    throw error
  }
}

export const ModalDeleteProposal = ({
  proposal,
  onClose,
  show,
  handleSubmit,
  dispatch,
  valid,
  invalid,
  submitSucceeded,
  submitFailed,
  submitting,
  error,
  intl,
}: Props) => {
  const reasonIsRequired = isInitialModerationDecision(proposal) || !!proposal.form?.step?.isProposalModerationEnabled
  return (
    <ModalDeleteProposalContainer
      show={show}
      onClose={onClose}
      ariaLabel={intl.formatMessage({
        id: 'move.contribution.to.trash',
      })}
    >
      <Modal.Header>
        <Heading id="contained-modal-title-lg" fontSize="18px !important">
          <FormattedMessage id="move.contribution.to.trash" />
        </Heading>
      </Modal.Header>
      <Modal.Body>
        <form id={formName} onSubmit={handleSubmit}>
          <Field
            bold
            className="hide-content"
            component={toggle}
            name="isHidden"
            id="toggle-isVisible"
            normalize={val => !!val}
            label={
              <Flex direction="row" wrap="nowrap">
                <FormattedMessage id="toggle.hide.content" />
                <Tooltip
                  placement="bottom"
                  label={intl.formatMessage({
                    id: 'tooltip.explanation.hide.content',
                  })}
                  id="tooltip-description"
                  className="text-left"
                  style={{
                    wordBreak: 'break-word',
                  }}
                >
                  <div>
                    <Icon name={ICON_NAME.information} size={12} color={colors.iconGrayColor} className="ml-5" />
                  </div>
                </Tooltip>
              </Flex>
            }
          />

          <Field
            type="textarea"
            rows={4}
            name="trashedReason"
            component={renderInput}
            ariaRequired={reasonIsRequired}
            label={
              <div>
                <FormattedMessage id="proposal.show.trashed.reason" />
                {!reasonIsRequired && (
                  <span className="excerpt inline">
                    {intl.formatMessage({
                      id: 'global.optional',
                    })}
                  </span>
                )}
              </div>
            }
          />
        </form>
      </Modal.Body>
      <Modal.Footer spacing={2}>
        <CloseButton onClose={onClose} label="editor.undo" />

        <Button type="submit" bsStyle="danger" onClick={() => dispatch(submit(formName))}>
          <FormattedMessage id="move.contribution.to.trash" />
        </Button>
        <AlertForm
          valid={valid}
          invalid={invalid}
          submitSucceeded={submitSucceeded}
          submitFailed={submitFailed}
          submitting={submitting}
          errorMessage={error}
        />
      </Modal.Footer>
    </ModalDeleteProposalContainer>
  )
}

const form = reduxForm({
  onSubmit,
  validate: (values: Values, { proposal }: Props) => {
    if ((isInitialModerationDecision(proposal) || proposal.form?.step?.isProposalModerationEnabled) && !values.trashedReason?.trim()) {
      return { trashedReason: 'admin.proposal.moderation.reason-required' }
    }

    return {}
  },
  form: formName,
})(ModalDeleteProposal)
export default createFragmentContainer(injectIntl(form), {
  proposal: graphql`
    fragment ModalDeleteProposal_proposal on Proposal {
      id
      requiresPriorModeration
      form {
        step {
          isProposalModerationEnabled
        }
      }
      publicationStatus
      moderatedAt
      updatedAt
      adminUrl
      author {
        id
        email
        ... on User {
          isEmailConfirmed
          isViewer
        }
      }
    }
  `,
})
