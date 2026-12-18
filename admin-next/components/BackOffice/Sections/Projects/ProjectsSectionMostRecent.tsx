import { FieldInput, FormControl } from '@cap-collectif/form'
import { CapUIIconSize, Flex, FormLabel, Spinner } from '@cap-collectif/ui'
import { ProjectsSectionMostRecentQuery } from '@relay/ProjectsSectionMostRecentQuery.graphql'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { graphql, GraphQLTaggedNode, useLazyLoadQuery } from 'react-relay'
import ProjectsSectionProjectCard from './ProjectsSectionProjectCard'
import { MAX_PROJECTS_DISPLAYED, NUMBER_INPUT_WIDTH, ProjectsSectionFormValues, toSectionProjects } from './utils'

const QUERY: GraphQLTaggedNode = graphql`
  query ProjectsSectionMostRecentQuery($first: Int!) {
    projects(first: $first) {
      edges {
        node {
          ...ProjectsSectionProjectCard_project @relay(mask: false)
        }
      }
    }
  }
`

const getValidCount = (value: unknown): number | null => {
  const count = Number(value)
  return value !== '' && Number.isInteger(count) && count >= 1 && count <= MAX_PROJECTS_DISPLAYED ? count : null
}

const MostRecentProjectsPreview: React.FC<{ count: number }> = ({ count }) => {
  const { projects } = useLazyLoadQuery<ProjectsSectionMostRecentQuery>(QUERY, { first: count })

  return (
    <Flex id="projects-section-most-recent-projects" direction="column" gap="md">
      {toSectionProjects(projects).map(project => (
        <ProjectsSectionProjectCard key={project.id} project={project} />
      ))}
    </Flex>
  )
}

const ProjectsSectionMostRecent: React.FC = () => {
  const intl = useIntl()
  const { control, watch } = useFormContext<ProjectsSectionFormValues>()
  const nbObjects = watch('nbObjects')
  // The preview keeps the last valid number while the field is being edited
  const [previewCount, setPreviewCount] = React.useState<number | null>(() => getValidCount(nbObjects))
  // The previous preview stays displayed while the next one loads
  const deferredPreviewCount = React.useDeferredValue(previewCount)

  React.useEffect(() => {
    const count = getValidCount(nbObjects)
    if (count !== null) setPreviewCount(count)
  }, [nbObjects])

  return (
    <>
      <FormControl name="nbObjects" control={control}>
        <FormLabel htmlFor="nbObjects" label={intl.formatMessage({ id: 'projects-number' })} />
        <FieldInput type="number" id="nbObjects" name="nbObjects" control={control} width={NUMBER_INPUT_WIDTH} />
      </FormControl>
      {deferredPreviewCount !== null ? (
        <React.Suspense
          fallback={
            <Flex justify="center">
              <Spinner size={CapUIIconSize.Lg} color="gray.150" />
            </Flex>
          }
        >
          <MostRecentProjectsPreview count={deferredPreviewCount} />
        </React.Suspense>
      ) : null}
    </>
  )
}

export default ProjectsSectionMostRecent
