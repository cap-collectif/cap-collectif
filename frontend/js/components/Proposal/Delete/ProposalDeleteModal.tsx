import * as React from 'react'
import { createFragmentContainer, graphql } from 'react-relay'
import { FormattedHTMLMessage, FormattedMessage, useIntl } from 'react-intl'
import { connect } from 'react-redux'
import { Modal } from 'react-bootstrap'
import SubmitButton from '../../Form/SubmitButton'
import CloseButton from '../../Form/CloseButton'
import { deleteProposal, closeDeleteProposalModal } from '../../../redux/modules/proposal'
import type { State, Dispatch } from '../../../types'
import type { ProposalDeleteModal_proposal$data } from '~relay/ProposalDeleteModal_proposal.graphql'
import { isInterpellationContextFromProposal } from '~/utils/interpellationLabelHelper'

type Props = {
  proposal: ProposalDeleteModal_proposal$data
  show: boolean
  isDeleting: boolean
  dispatch: Dispatch
  isAuthenticated?: boolean
}
export const ProposalDeleteModal = ({ proposal, show, isDeleting, dispatch, isAuthenticated }: Props) => {
  const intl = useIntl()
  const emailToken =
    typeof window === 'undefined' ? undefined : new URLSearchParams(window.location.search).get('token')

  if (!proposal) return null
  return (
    <div>
      <Modal
        animation={false}
        show={show}
        onHide={() => {
          dispatch(closeDeleteProposalModal())
        }}
        bsSize="large"
        aria-labelledby="contained-modal-title-lg"
      >
        <Modal.Header
          closeButton
          closeLabel={intl.formatMessage({
            id: 'close.modal',
          })}
        >
          <Modal.Title id="contained-modal-title-lg">
            <FormattedMessage
              id={
                isInterpellationContextFromProposal(proposal) ? 'interpellation.removeMessage' : 'global.removeMessage'
              }
            />
          </Modal.Title>
        </Modal.Header>
        <Modal.Body>
          <p>
            <FormattedHTMLMessage
              id={
                isInterpellationContextFromProposal(proposal)
                  ? 'interpellation.delete.confirm'
                  : 'proposal.delete.confirm'
              }
              values={{
                title: proposal.title,
              }}
            />
          </p>
        </Modal.Body>
        <Modal.Footer>
          <CloseButton
            onClose={() => {
              dispatch(closeDeleteProposalModal())
            }}
          />
          {/** @ts-ignore see component */}
          <SubmitButton
            id="confirm-proposal-delete"
            isSubmitting={isDeleting}
            onSubmit={() => {
              deleteProposal(proposal.id, dispatch, intl, isAuthenticated, emailToken)
            }}
            label="global.removeDefinitively"
            bsStyle="danger"
          />
        </Modal.Footer>
      </Modal>
    </div>
  )
}

const mapStateToProps = (state: State) => ({
  isDeleting: state.proposal.isDeleting,
  show: state.proposal.showDeleteModal,
  isAuthenticated: !!state.user.user,
})

const container = connect(mapStateToProps)(ProposalDeleteModal)
export default createFragmentContainer(container, {
  proposal: graphql`
    fragment ProposalDeleteModal_proposal on Proposal {
      id
      title
      ...interpellationLabelHelper_proposal @relay(mask: false)
    }
  `,
})
