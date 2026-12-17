import {
  Button,
  ButtonGroup,
  ButtonQuickAction,
  CapUIIcon,
  CapUIModalSize,
  Heading,
  Modal,
  Text,
} from '@cap-collectif/ui'
import DeleteSenderEmailDomainMutation from '@mutations/DeleteSenderEmailDomainMutation'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import * as React from 'react'
import { useIntl } from 'react-intl'

type Props = {
  readonly senderEmailDomain: { readonly id: string; readonly value: string }
}

const DeleteSenderEmailDomainModal: React.FC<Props> = ({ senderEmailDomain }) => {
  const intl = useIntl()
  const [isDeleting, setIsDeleting] = React.useState(false)

  const onDelete = async (hide: () => void) => {
    setIsDeleting(true)
    try {
      const response = await DeleteSenderEmailDomainMutation.commit({ input: { id: senderEmailDomain.id } })
      if (response.deleteSenderEmailDomain?.errorCode) return mutationErrorToast(intl)
      successToast(intl.formatMessage({ id: 'domain-successfully-deleted' }))
      hide()
    } catch {
      mutationErrorToast(intl)
    } finally {
      setIsDeleting(false)
    }
  }

  return (
    <Modal
      size={CapUIModalSize.Md}
      ariaLabel={intl.formatMessage({ id: 'delete-confirmation' })}
      disclosure={
        <ButtonQuickAction
          className="cap-delete-sender-email-domain-modal-button"
          icon={CapUIIcon.Trash}
          label={`${intl.formatMessage({ id: 'global.delete' })} ${senderEmailDomain.value}`}
          variantColor="danger"
        />
      }
    >
      {({ hide }) => (
        <>
          <Modal.Header>
            <Heading>{intl.formatMessage({ id: 'delete-confirmation' })}</Heading>
          </Modal.Header>
          <Modal.Body>
            <Text>
              {intl.formatMessage({ id: 'are-you-sure-to-delete-something' }, { element: senderEmailDomain.value })}
            </Text>
          </Modal.Body>
          <Modal.Footer>
            <ButtonGroup>
              <Button variant="secondary" variantColor="hierarchy" variantSize="big" onClick={hide}>
                {intl.formatMessage({ id: 'global.cancel' })}
              </Button>
              <Button
                id="delete-sender-email-domain-modal-confirm"
                variant="primary"
                variantColor="danger"
                variantSize="big"
                isLoading={isDeleting}
                onClick={() => onDelete(hide)}
              >
                {intl.formatMessage({ id: 'global.delete' })}
              </Button>
            </ButtonGroup>
          </Modal.Footer>
        </>
      )}
    </Modal>
  )
}

export default DeleteSenderEmailDomainModal
