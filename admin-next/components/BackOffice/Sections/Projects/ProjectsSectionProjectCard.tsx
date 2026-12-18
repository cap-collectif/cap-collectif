import {
  Box,
  ButtonQuickAction,
  CapUIFontWeight,
  CapUIIcon,
  CapUIIconSize,
  CapUIRadius,
  CapUIShadow,
  Flex,
  Icon,
  Text,
} from '@cap-collectif/ui'
import { pxToRem } from '@shared/utils/pxToRem'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql } from 'react-relay'
import { SectionProject } from './utils'

// Fields of a card, spread with @relay(mask: false): the projects are kept as plain data in the form values, see
// toSectionProjects
graphql`
  fragment ProjectsSectionProjectCard_project on Project {
    id
    title
    cover {
      url
    }
  }
`

const COVER_WIDTH = pxToRem(112)
const COVER_HEIGHT = pxToRem(69)

type Props = {
  project: SectionProject
  // Only the projects chosen by hand can be removed and reordered
  onRemove?: (projectId: string) => void
}

const ProjectsSectionProjectCard: React.FC<Props> = ({ project, onRemove }) => {
  const intl = useIntl()

  return (
    <Flex
      className="cap-projects-section-project-card"
      align="center"
      justify="space-between"
      gap="md"
      p="xs"
      bg="white"
      borderRadius={CapUIRadius.Card}
      boxShadow={CapUIShadow.Small}
    >
      <Flex align="center" gap="md" minWidth={0}>
        {onRemove ? (
          <Icon
            className="cap-projects-section-project-card-drag-icon"
            name={CapUIIcon.Drag}
            size={CapUIIconSize.Md}
            color="gray.700"
            flexShrink={0}
            sx={{ cursor: 'grab' }}
          />
        ) : null}
        {project.coverUrl ? (
          <Box
            as="img"
            className="cap-projects-section-project-card-cover"
            src={project.coverUrl}
            alt=""
            width={COVER_WIDTH}
            height={COVER_HEIGHT}
            flexShrink={0}
            borderRadius={CapUIRadius.Normal}
            sx={{ objectFit: 'cover' }}
          />
        ) : (
          <Flex
            className="cap-projects-section-project-card-cover-placeholder"
            align="center"
            justify="center"
            width={COVER_WIDTH}
            height={COVER_HEIGHT}
            flexShrink={0}
            bg="gray.100"
            borderRadius={CapUIRadius.Normal}
          >
            <Icon name={CapUIIcon.Picture} size={CapUIIconSize.Lg} color="gray.500" />
          </Flex>
        )}
        <Text
          className="cap-projects-section-project-card-title"
          fontWeight={CapUIFontWeight.Semibold}
          color="gray.900"
        >
          {project.title}
        </Text>
      </Flex>
      {onRemove ? (
        <ButtonQuickAction
          className="cap-projects-section-project-card-remove-button"
          icon={CapUIIcon.Trash}
          variantColor="danger"
          label={intl.formatMessage({ id: 'admin.sections.projects.remove-project' }, { title: project.title })}
          onClick={() => onRemove(project.id)}
        />
      ) : null}
    </Flex>
  )
}

export default ProjectsSectionProjectCard
