import React, { Component } from 'react'
import { connect } from 'react-redux'
import type { IntlShape } from 'react-intl'
import { FormattedMessage, injectIntl } from 'react-intl'
import { createFragmentContainer, graphql } from 'react-relay'
import { ToggleButton, Button, ButtonToolbar } from 'react-bootstrap'
import { Field, reduxForm, formValueSelector, change, SubmissionError } from 'redux-form'
import moment from 'moment'
import AlertForm from '../../Alert/AlertForm'
import component from '../../Form/Field'
import ChangeProposalPublicationStatusMutation from '../../../mutations/ChangeProposalPublicationStatusMutation'
import DeleteProposalMutation from '../../../mutations/DeleteProposalMutation'
import { toast } from '~ds/Toast'
import type {
  ProposalPublicationStatus,
  ProposalAdminStatusForm_proposal,
} from '~relay/ProposalAdminStatusForm_proposal.graphql'
import type { Dispatch, State } from '../../../types'

type DefaultProps = void
type RelayProps = {
  proposal: ProposalAdminStatusForm_proposal
}
type Props = RelayProps & {
  publicationStatus: string
  isSuperAdmin: boolean
  canChangeStatus?: boolean
  pristine: boolean
  invalid: boolean
  valid: boolean
  submitSucceeded: boolean
  submitFailed: boolean
  submitting: boolean
  dispatch: Dispatch
  handleSubmit: () => void
  intl: IntlShape
  error?: string | { id: string; values?: Record<string, string> }
  onProposalConflict?: (conflict: { id: string; values?: Record<string, string> }) => void
}
type FormValues = {
  publicationStatus: ProposalPublicationStatus
  trashedReason: string | null | undefined
}
export const formName = 'proposal-admin-status'

export const isInitialModerationDecision = (proposal: RelayProps['proposal']) =>
  proposal.requiresPriorModeration && proposal.publicationStatus === 'MODERATED' && proposal.moderatedAt === null

const isModerationDecision = (proposal: RelayProps['proposal'], publicationStatus: ProposalPublicationStatus) =>
  proposal.requiresPriorModeration && ['PUBLISHED', 'TRASHED', 'TRASHED_NOT_VISIBLE'].includes(publicationStatus)

export const validateProposalAdminStatusForm = (values: FormValues, { proposal }: RelayProps) => {
  const isModerationRefusal =
    (isInitialModerationDecision(proposal) || proposal.form?.step?.isProposalModerationEnabled) &&
    (values.publicationStatus === 'TRASHED' || values.publicationStatus === 'TRASHED_NOT_VISIBLE')

  if (isModerationRefusal && !values.trashedReason?.trim()) {
    return { trashedReason: 'admin.proposal.moderation.reason-required' }
  }

  return {}
}

export const onSubmit = async (values: FormValues, dispatch: Dispatch, props: Props) => {
  const input = {
    publicationStatus: values.publicationStatus,
    proposalId: props.proposal.id,
    trashedReason: values.trashedReason?.trim() || undefined,
    expectedModeratedAt: isModerationDecision(props.proposal, values.publicationStatus)
      ? props.proposal.moderatedAt
      : undefined,
    expectedUpdatedAt:
      isModerationDecision(props.proposal, values.publicationStatus) && isInitialModerationDecision(props.proposal)
        ? props.proposal.updatedAt
        : undefined,
  }
  try {
    const response = await ChangeProposalPublicationStatusMutation.commit({
      input,
      author: props.proposal.author,
      authorEmail: props.proposal.authorEmail,
    })
    return response
  } catch (error) {
    if (error.message === 'admin.proposal.moderation.already-moderated') {
      const conflict = {
        id: error.message,
        values: {
          administrator: error.extensions?.moderatedBy ?? '',
          date: props.intl.formatDate(error.extensions?.moderatedAt, {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
          }),
          time: props.intl.formatTime(error.extensions?.moderatedAt, {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false,
          }),
        },
      }
      if (props.onProposalConflict) {
        props.onProposalConflict(conflict)

        return
      }
      throw new SubmissionError({
        _error: conflict,
      })
    }

    if (error.message === 'admin.proposal.moderation.updated-since-displayed') {
      const conflict = { id: error.message }
      if (props.onProposalConflict) {
        props.onProposalConflict(conflict)

        return
      }
      throw new SubmissionError({ _error: conflict })
    }

    throw error
  }
}

const onDelete = (proposalId: string) =>
  DeleteProposalMutation.commit({
    input: {
      proposalId,
      asAdmin: true,
    },
  })

export class ProposalAdminStatusForm extends Component<Props> {
  static defaultProps: DefaultProps

  render() {
    const {
      isSuperAdmin,
      canChangeStatus = isSuperAdmin,
      proposal,
      pristine,
      invalid,
      valid,
      submitSucceeded,
      submitFailed,
      submitting,
      handleSubmit,
      publicationStatus,
      dispatch,
      intl,
      error,
    } = this.props
    const isAuthor = proposal.author.isViewer
    const isModerationRefusal =
      (isInitialModerationDecision(proposal) || proposal.form?.step?.isProposalModerationEnabled) &&
      (publicationStatus === 'TRASHED' || publicationStatus === 'TRASHED_NOT_VISIBLE')
    const isPendingModeration = proposal.requiresPriorModeration && publicationStatus === 'MODERATED'
    const canDelete = proposal.adminAccess?.canDelete && !proposal.deletedAt && !isInitialModerationDecision(proposal)
    return (
      <div className="box box-primary container-fluid">
        <div className="box-header">
          <h3 className="box-title">
            <FormattedMessage id="global.state" />
          </h3>
          <a
            className="pull-right link"
            target="_blank"
            rel="noopener noreferrer"
            href={intl.formatMessage({
              id: 'admin.help.link.proposal.state',
            })}
          >
            <i className="fa fa-info-circle" /> <FormattedMessage id="global.help" />
          </a>
        </div>
        <div className="box-content box-content__status-form">
          <form onSubmit={handleSubmit}>
            {!proposal.author.isEmailConfirmed && (
              <p>
                <FormattedMessage
                  id="author-email-waiting-confirmation"
                  values={{
                    email: proposal.authorEmail,
                  }}
                />
              </p>
            )}
            <Field
              type="radio-buttons"
              id="publicationStatus"
              name="publicationStatus"
              component={component}
              disabled={
                (publicationStatus === 'DELETED' && !isSuperAdmin) ||
                (publicationStatus === 'MODERATED' && !canChangeStatus)
              }
            >
              {isInitialModerationDecision(proposal) ? (
                <ToggleButton
                  onClick={() => {
                    dispatch(change(formName, 'trashedReason', proposal.trashedReason))
                    dispatch(change(formName, 'publicationStatus', 'MODERATED'))
                  }}
                  value="MODERATED"
                >
                  <FormattedMessage id="admin.proposal.state.to-moderate" />
                </ToggleButton>
              ) : (
                proposal.publicationStatus === 'UNPUBLISHED' && (
                  <ToggleButton value="UNPUBLISHED">
                    <FormattedMessage id="admin.fields.proposal.state.choices.unpublished" />
                  </ToggleButton>
                )
              )}
              {isAuthor && (
                <ToggleButton onClick={() => dispatch(change(formName, 'publicationStatus', 'DRAFT'))} value="DRAFT">
                  <FormattedMessage id="proposal.state.draft" />
                </ToggleButton>
              )}
              <ToggleButton
                onClick={() => dispatch(change(formName, 'publicationStatus', 'PUBLISHED'))}
                value="PUBLISHED"
              >
                <FormattedMessage id="global.published" />
              </ToggleButton>
              <ToggleButton
                id="proposal-archived-tab"
                onClick={() => dispatch(change(formName, 'publicationStatus', 'ARCHIVED'))}
                value="ARCHIVED"
              >
                <FormattedMessage id="global-archived" />
              </ToggleButton>
              <ToggleButton
                id="proposal-trashed-tab"
                onClick={() => dispatch(change(formName, 'publicationStatus', 'TRASHED'))}
                value="TRASHED"
              >
                <FormattedMessage id="project.trash" />
              </ToggleButton>
              <ToggleButton
                onClick={() => dispatch(change(formName, 'publicationStatus', 'TRASHED_NOT_VISIBLE'))}
                value="TRASHED_NOT_VISIBLE"
              >
                <FormattedMessage id="proposal.state.hidden_content" />
              </ToggleButton>
              {publicationStatus === 'DELETED' && (
                <ToggleButton
                  onClick={() => dispatch(change(formName, 'publicationStatus', 'DELETED'))}
                  value="DELETED"
                >
                  <FormattedMessage id="global.deleted" />
                </ToggleButton>
              )}
            </Field>
            {(publicationStatus === 'TRASHED' || publicationStatus === 'TRASHED_NOT_VISIBLE') && (
              <div>
                <Field
                  id="trashedReason"
                  name="trashedReason"
                  label={
                    isModerationRefusal ? (
                      <FormattedMessage id="admin.proposal.moderation.reason-label" />
                    ) : (
                      'Motif de la modération (facultatif)'
                    )
                  }
                  required={isModerationRefusal}
                  type="textarea"
                  component={component}
                />
                {isModerationRefusal && (
                  <p>
                    <FormattedMessage
                      id="admin.proposal.moderation.reason-public-help"
                      defaultMessage="Obligatoire. Affiché publiquement dans la corbeille du projet et envoyé à l'auteur."
                    />
                  </p>
                )}
              </div>
            )}
            {proposal.deletedAt && <p>Supprimé le {moment(proposal.deletedAt).format('ll')}</p>}
            <ButtonToolbar className="box-content__toolbar">
              <Button
                disabled={pristine || invalid || submitting || isPendingModeration}
                type="submit"
                bsStyle="primary"
                id="proposal-change-state"
              >
                <FormattedMessage id={submitting ? 'global.loading' : 'global.save'} />
              </Button>
              {canDelete && (
                <Button
                  bsStyle="danger"
                  onClick={() => {
                    if (
                      window.confirm(
                        intl.formatMessage({
                          id: 'opinion.delete.subtitle',
                        }),
                      )
                    ) {
                      onDelete(proposal.id).catch(() => {
                        toast({ content: intl.formatMessage({ id: 'global.failure' }), variant: 'warning' })
                      })
                    }
                  }}
                >
                  <FormattedMessage id="global.delete" />
                </Button>
              )}
              <AlertForm
                valid={valid}
                invalid={invalid}
                submitSucceeded={submitSucceeded}
                submitFailed={submitFailed}
                submitting={submitting}
                errorMessage={error}
              />
            </ButtonToolbar>
          </form>
        </div>
      </div>
    )
  }
}
export const StatusFormWithRedux = reduxForm({
  enableReinitialize: true,
  form: formName,
  validate: validateProposalAdminStatusForm,
})(ProposalAdminStatusForm)

export const mapStateToProps = (state: State, { proposal }: RelayProps) => {
  const publicationStatus = formValueSelector(formName)(state, 'publicationStatus')

  return {
    isSuperAdmin: !!(state.user.user && state.user.user.roles.includes('ROLE_SUPER_ADMIN')),
    canChangeStatus: !!(
      state.user.user &&
      (state.user.user.roles.includes('ROLE_ADMIN') || state.user.user.roles.includes('ROLE_SUPER_ADMIN'))
    ),
    onSubmit,
    initialValues: {
      publicationStatus: proposal.publicationStatus,
      trashedReason: proposal.trashedReason,
    },
    publicationStatus: publicationStatus ?? proposal.publicationStatus,
  }
}

// @ts-ignore
export const StatusFormWithConnect = connect(mapStateToProps)(StatusFormWithRedux)
export const StatusFormWithIntl = injectIntl(StatusFormWithConnect)
export default createFragmentContainer(StatusFormWithIntl, {
  proposal: graphql`
    fragment ProposalAdminStatusForm_proposal on Proposal {
      id
      adminAccess: access(asAdmin: true) {
        canDelete
      }
      publicationStatus
      trashedReason
      requiresPriorModeration
      form {
        step {
          isProposalModerationEnabled
        }
      }
      moderatedAt
      updatedAt
      deletedAt
      author {
        id
        ... on User {
          isEmailConfirmed
          isViewer
        }
      }
      authorEmail
    }
  `,
})
