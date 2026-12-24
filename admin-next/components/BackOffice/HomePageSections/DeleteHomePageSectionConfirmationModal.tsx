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
import DeleteHomePageSectionMutation from '@mutations/DeleteHomePageSectionMutation'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import type { IntlShape } from 'react-intl'
import { useIntl } from 'react-intl'
import { refreshHomePageSectionList } from './HomePageSectionListRefresh'

type Props = {
  readonly title: string
  readonly sectionId: string
  readonly connectionId: string
  readonly search: string
}

const deleteSection = async (
  sectionId: string,
  connectionId: string,
  search: string,
  hide: () => void,
  intl: IntlShape,
) => {
  hide()
  try {
    const response = await DeleteHomePageSectionMutation.commit({
      input: { id: sectionId },
      connections: [connectionId],
    })
    if (response.deleteHomePageSection?.errorCode) return mutationErrorToast(intl)
    successToast(intl.formatMessage({ id: 'your-section-has-been-deleted' }))
  } catch {
    return mutationErrorToast(intl)
  }
  // The cursors are offsets in the server list: once a row is removed, the end cursor of the loaded pages points
  // one row too far and the next page would skip a section. Outside the try: a failed refresh must not report the
  // deletion, which succeeded, as an error
  await refreshHomePageSectionList(search)
}

const DeleteHomePageSectionConfirmationModal = ({ title, sectionId, connectionId, search }: Props): JSX.Element => {
  const intl = useIntl()

  return (
    <Modal
      size={CapUIModalSize.Md}
      ariaLabel={intl.formatMessage({ id: 'delete-confirmation' })}
      disclosure={
        <ButtonQuickAction
          icon={CapUIIcon.Trash}
          size={CapUIIconSize.Md}
          variantColor="danger"
          label={intl.formatMessage({ id: 'admin.sections.delete' }, { title })}
        />
      }
    >
      {({ hide }) => (
        <>
          <Modal.Header>
            <Heading>{intl.formatMessage({ id: 'delete-confirmation' })}</Heading>
          </Modal.Header>
          <Modal.Body>
            <Text>{intl.formatMessage({ id: 'are-you-sure-to-delete-something' }, { element: title })}</Text>
          </Modal.Body>
          <Modal.Footer>
            <ButtonGroup>
              <Button variantSize="medium" variant="secondary" variantColor="hierarchy" onClick={hide}>
                {intl.formatMessage({ id: 'global.cancel' })}
              </Button>
              <Button
                variantSize="medium"
                variant="primary"
                variantColor="danger"
                data-cy="deletion-confirmation"
                onClick={() => deleteSection(sectionId, connectionId, search, hide, intl)}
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

export default DeleteHomePageSectionConfirmationModal
