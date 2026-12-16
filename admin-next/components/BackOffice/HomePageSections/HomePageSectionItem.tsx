import { Box, ButtonQuickAction, CapUIIcon, CapUIIconSize, Flex, Link, Table, Tag, Text } from '@cap-collectif/ui'
import { useDisclosure } from '@liinkiing/react-hooks'
import MoveHomePageSectionMutation from '@mutations/MoveHomePageSectionMutation'
import type { HomePageSectionMoveDirection } from '@relay/MoveHomePageSectionMutation.graphql'
import type { HomePageSectionItem_section$key } from '@relay/HomePageSectionItem_section.graphql'
import { mutationErrorToast } from '@shared/utils/toasts'
import * as React from 'react'
import type { IntlShape } from 'react-intl'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import DeleteHomePageSectionConfirmationModal from './DeleteHomePageSectionConfirmationModal'
import { refreshHomePageSectionList } from './HomePageSectionListRefresh'
import HomePageSectionModal from './HomePageSectionModal'
import { FIELDS_BY_TYPE, getDedicatedEditUrl } from './utils'

const FRAGMENT = graphql`
  fragment HomePageSectionItem_section on HomePageSection {
    id
    type
    title
    enabled
    createdAt
    updatedAt
    ...HomePageSectionModal_section
  }
`

type Props = {
  section: HomePageSectionItem_section$key
  connectionId: string
  search: string
  canMoveUp: boolean
  canMoveDown: boolean
}

const formatDate = (date: string, intl: IntlShape): string =>
  intl.formatDate(date, { day: 'numeric', month: 'numeric', year: 'numeric' })

const HomePageSectionItem: React.FC<Props> = ({
  section: sectionRef,
  connectionId,
  search,
  canMoveUp,
  canMoveDown,
}) => {
  const section = useFragment(FRAGMENT, sectionRef)
  const intl = useIntl()
  const { isOpen, onOpen, onClose } = useDisclosure(false)
  const [isMoving, setIsMoving] = React.useState(false)
  const title = section.title ?? ''
  const dedicatedEditUrl = getDedicatedEditUrl(section.type, section.id)
  const isEditableInModal = !dedicatedEditUrl && section.type in FIELDS_BY_TYPE
  const editLabel = intl.formatMessage({ id: 'admin.sections.edit' }, { title })

  const onMove = async (direction: HomePageSectionMoveDirection) => {
    setIsMoving(true)
    try {
      const response = await MoveHomePageSectionMutation.commit({ input: { id: section.id, direction } })
      if (response.moveHomePageSection?.errorCode) {
        setIsMoving(false)
        return mutationErrorToast(intl)
      }
    } catch {
      setIsMoving(false)
      return mutationErrorToast(intl)
    }
    // Outside the try: a failed refresh must not report the move, which succeeded, as an error
    await refreshHomePageSectionList(search)
    setIsMoving(false)
  }

  return (
    <>
      <Table.Td>
        <Flex justifyContent="center" gap="xxs">
          <ButtonQuickAction
            icon={CapUIIcon.ArrowUp}
            size={CapUIIconSize.Md}
            variantColor="hierarchy"
            label={intl.formatMessage({ id: 'admin.sections.move-up' }, { title })}
            disabled={!canMoveUp || isMoving}
            onClick={() => onMove('UP')}
          />
          <ButtonQuickAction
            icon={CapUIIcon.ArrowDown}
            size={CapUIIconSize.Md}
            variantColor="hierarchy"
            label={intl.formatMessage({ id: 'admin.sections.move-down' }, { title })}
            disabled={!canMoveDown || isMoving}
            onClick={() => onMove('DOWN')}
          />
        </Flex>
      </Table.Td>
      <Table.Td>
        {dedicatedEditUrl ? (
          <Link href={dedicatedEditUrl}>{title}</Link>
        ) : isEditableInModal ? (
          // A button, not a link: it opens the edition modal instead of navigating
          <Box
            as="button"
            type="button"
            onClick={onOpen}
            textAlign="left"
            sx={{ '.cap-table__tr:hover &': { textDecoration: 'underline' }, '&:hover': { color: 'primary.base' } }}
          >
            {title}
          </Box>
        ) : (
          <Text>{title}</Text>
        )}
      </Table.Td>
      <Table.Td>
        {section.enabled ? (
          <Tag variantColor="success">{intl.formatMessage({ id: 'global.yes' })}</Tag>
        ) : (
          <Tag variantColor="infoGray">{intl.formatMessage({ id: 'global.no' })}</Tag>
        )}
      </Table.Td>
      <Table.Td>{formatDate(section.createdAt, intl)}</Table.Td>
      <Table.Td>{formatDate(section.updatedAt, intl)}</Table.Td>
      <Table.Td>
        <Flex justifyContent="center" gap="xs">
          {dedicatedEditUrl ? (
            <ButtonQuickAction
              as="a"
              href={dedicatedEditUrl}
              icon={CapUIIcon.Pencil}
              size={CapUIIconSize.Md}
              variantColor="primary"
              label={editLabel}
            />
          ) : null}
          {isEditableInModal ? (
            <ButtonQuickAction
              icon={CapUIIcon.Pencil}
              size={CapUIIconSize.Md}
              variantColor="primary"
              label={editLabel}
              onClick={onOpen}
            />
          ) : null}
          {/* Only the custom sections can be deleted */}
          {section.type === 'custom' ? (
            <DeleteHomePageSectionConfirmationModal
              title={title}
              sectionId={section.id}
              connectionId={connectionId}
              search={search}
            />
          ) : null}
        </Flex>
        {isEditableInModal ? (
          <HomePageSectionModal section={section} show={isOpen} onClose={onClose} search={search} />
        ) : null}
      </Table.Td>
    </>
  )
}

export default HomePageSectionItem
