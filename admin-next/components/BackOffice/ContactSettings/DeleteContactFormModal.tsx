import {
  Button,
  ButtonGroup,
  ButtonQuickAction,
  CapUIIcon,
  CapUIIconSize,
  CapUIModalSize,
  Heading,
  Modal,
  Text,
} from '@cap-collectif/ui'
import RemoveContactFormMutation from '@mutations/RemoveContactFormMutation'
import { dangerToast, mutationErrorToast } from '@shared/utils/toasts'
import * as React from 'react'
import { useIntl } from 'react-intl'

type Props = {
  contactFormId: string
  title: string
}

const DeleteContactFormModal: React.FC<Props> = ({ contactFormId, title }) => {
  const intl = useIntl()
  const [isDeleting, setIsDeleting] = React.useState(false)

  const onDelete = async (hide: () => void) => {
    setIsDeleting(true)
    try {
      await RemoveContactFormMutation.commit({ input: { id: contactFormId } })
      dangerToast(intl.formatMessage({ id: 'your-form-has-been-deleted' }))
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
      alwaysOpenInPortal
      disclosure={
        <ButtonQuickAction
          id={`delete-contact-form-${contactFormId}`}
          icon={CapUIIcon.Trash}
          size={CapUIIconSize.Md}
          variantColor="danger"
          label={intl.formatMessage({ id: 'admin.contact-forms.delete' }, { title })}
        />
      }
    >
      {({ hide }) => (
        <>
          <Modal.Header>
            <Heading>{intl.formatMessage({ id: 'delete-confirmation' })}</Heading>
          </Modal.Header>
          <Modal.Body>
            <Text>{intl.formatMessage({ id: 'group.admin.contactForm.modal.delete.content' })}</Text>
            <Text>{intl.formatMessage({ id: 'group-admin-parameters-modal-delete-content' })}</Text>
          </Modal.Body>
          <Modal.Footer spacing={2}>
            <ButtonGroup>
              <Button variantSize="medium" variant="secondary" variantColor="hierarchy" onClick={hide}>
                {intl.formatMessage({ id: 'global.cancel' })}
              </Button>
              <Button
                variantSize="medium"
                variant="primary"
                variantColor="danger"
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

export default DeleteContactFormModal
