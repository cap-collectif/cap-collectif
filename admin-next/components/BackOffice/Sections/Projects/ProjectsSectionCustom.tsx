import { Box, DragnDrop, DropResult, Flex, Select, Text } from '@cap-collectif/ui'
import { pxToRem } from '@shared/utils/pxToRem'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import ProjectsSectionProjectCard from './ProjectsSectionProjectCard'
import { MAX_PROJECTS_DISPLAYED, ProjectsSectionFormValues, SectionProject } from './utils'

type Option = { value: string; label: string }

type Props = {
  // Public projects that can be chosen
  availableProjects: ReadonlyArray<SectionProject>
}

// Shown in place of the list while no project is chosen
const EmptyListPlaceholder: React.FC = () => (
  <Flex
    id="projects-section-custom-projects-placeholder"
    align="center"
    gap="md"
    p="xs"
    border="1px dashed"
    borderColor="gray.300"
    borderRadius="card"
    aria-hidden
  >
    <Box width={pxToRem(140)} height={pxToRem(73)} flexShrink={0} bg="gray.100" borderRadius="normal" />
    <Flex direction="column" gap="xs" flex={1}>
      <Box height={pxToRem(16)} width="90%" bg="gray.100" borderRadius="normal" />
      <Box height={pxToRem(16)} width="45%" bg="gray.100" borderRadius="normal" />
    </Flex>
  </Flex>
)

const ProjectsSectionCustom: React.FC<Props> = ({ availableProjects }) => {
  const intl = useIntl()
  const { watch, setValue } = useFormContext<ProjectsSectionFormValues>()
  const projects = watch('projects')
  const isLimitReached = projects.length >= MAX_PROJECTS_DISPLAYED
  const searchLabel = intl.formatMessage({ id: 'search.by.project.title' })

  const options: Option[] = availableProjects
    .filter(project => !projects.some(({ id }) => id === project.id))
    .map(project => ({ value: project.id, label: project.title }))

  const updateProjects = (nextProjects: SectionProject[]) => setValue('projects', nextProjects, { shouldDirty: true })

  const onSelect = (option: Option | null) => {
    const project = availableProjects.find(({ id }) => id === option?.value)
    if (project && !isLimitReached) updateProjects([...projects, project])
  }

  const onDragEnd = ({ source, destination }: DropResult) => {
    if (!destination || destination.index === source.index) return
    const reorderedProjects = [...projects]
    const [movedProject] = reorderedProjects.splice(source.index, 1)
    reorderedProjects.splice(destination.index, 0, movedProject)
    updateProjects(reorderedProjects)
  }

  return (
    <Flex direction="column" gap="md">
      <Box>
        {/* Always empty: choosing a project adds it to the list below */}
        <Select
          inputId="projects-section-project-search"
          aria-label={searchLabel}
          placeholder={searchLabel}
          options={options}
          value={null}
          isDisabled={isLimitReached}
          noOptionsMessage={() => intl.formatMessage({ id: 'search.no.project.found' })}
          onChange={option => onSelect(option as Option | null)}
        />
        {isLimitReached ? (
          <Text id="projects-section-projects-limit-reached" mt="xs" color="gray.600">
            {intl.formatMessage({ id: 'nb.projects.limit.reached' })}
          </Text>
        ) : null}
      </Box>
      {projects.length === 0 ? (
        <EmptyListPlaceholder />
      ) : (
        <DragnDrop onDragEnd={onDragEnd}>
          <DragnDrop.List id="projects-section-custom-projects" droppableId="projects-section-custom-projects">
            {projects.map((project, index) => (
              <DragnDrop.Item key={project.id} draggableId={project.id} index={index}>
                <ProjectsSectionProjectCard
                  project={project}
                  onRemove={projectId => updateProjects(projects.filter(({ id }) => id !== projectId))}
                />
              </DragnDrop.Item>
            ))}
          </DragnDrop.List>
        </DragnDrop>
      )}
    </Flex>
  )
}

export default ProjectsSectionCustom
