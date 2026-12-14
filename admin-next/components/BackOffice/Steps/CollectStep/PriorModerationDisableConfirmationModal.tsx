import { Button, ButtonGroup, CapUIModalSize, Heading, InfoMessage, Modal, Text } from '@cap-collectif/ui'
import * as React from 'react'
import { useIntl } from 'react-intl'

type Props = {
  isLoading: boolean
  onClose: () => void
  onConfirm: () => void
  pendingProposalsCount: number
  show: boolean
}

const PriorModerationDisableConfirmationModal: React.FC<Props> = ({
  isLoading,
  onClose,
  onConfirm,
  pendingProposalsCount,
  show,
}) => {
  const intl = useIntl()
  const title = intl.formatMessage({ id: 'admin.collect-step.prior-moderation.disable-confirmation-title' })

  return (
    <Modal show={show} onClose={onClose} size={CapUIModalSize.Md} ariaLabel={title}>
      <Modal.Header>
        <Heading>{title}</Heading>
      </Modal.Header>
      <Modal.Body>
        <InfoMessage variant="warning" role="alert">
          <InfoMessage.Content>
            {intl.formatMessage(
              { id: 'admin.collect-step.prior-moderation.disable-confirmation-description-count' },
              { count: pendingProposalsCount },
            )}
          </InfoMessage.Content>
        </InfoMessage>
        <Text mt={4}>
          {intl.formatMessage({
            id: 'admin.collect-step.prior-moderation.disable-future-publication-warning',
            defaultMessage: 'Les prochaines propositions déposées dans cette étape seront publiées sans modération.',
          })}
        </Text>
      </Modal.Body>
      <Modal.Footer spacing={2}>
        <ButtonGroup>
          <Button type="button" variant="secondary" variantColor="hierarchy" variantSize="medium" onClick={onClose}>
            {intl.formatMessage({ id: 'global.cancel' })}
          </Button>
          <Button
            type="button"
            variant="primary"
            variantColor="danger"
            variantSize="medium"
            isLoading={isLoading}
            onClick={onConfirm}
          >
            {intl.formatMessage({ id: 'admin.collect-step.prior-moderation.disable-confirmation-submit' })}
          </Button>
        </ButtonGroup>
      </Modal.Footer>
    </Modal>
  )
}

export default PriorModerationDisableConfirmationModal
