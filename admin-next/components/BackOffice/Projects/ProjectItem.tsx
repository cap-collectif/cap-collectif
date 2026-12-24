import { ButtonQuickAction, CapUIIcon, CapUIIconSize, Flex, Link, Menu, Table, Tag, Text } from '@cap-collectif/ui'
import type { ProjectItem_project$data, ProjectItem_project$key } from '@relay/ProjectItem_project.graphql'
import { ProjectItem_viewer$key } from '@relay/ProjectItem_viewer.graphql'
import { mutationErrorToast, successToast } from '@shared/utils/toasts'
import ProjectModalConfirmationDelete from 'components/BackOffice/Projects/ProjectModalConfirmationDelete'
import ExportModal from 'components/BackOffice/Projects/Export/ExportModal'
import DuplicateProjectMutation from 'mutations/DuplicateProjectMutation'
import * as React from 'react'
import type { IntlShape } from 'react-intl'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'

interface ProjectItemProps {
  project: ProjectItem_project$key
  viewer: ProjectItem_viewer$key
  connectionName: string
  isSuperAdmin?: boolean
  isOnlyProjectAdmin?: boolean
  isAdmin?: boolean
  isAdminOrganization?: boolean
}

const PROJECT_FRAGMENT = graphql`
  fragment ProjectItem_project on Project {
    id
    title
    themes {
      id
      title
      url
    }
    owner {
      __typename
      id
      username
      url
    }
    creator {
      __typename
      id
      username
      url
    }
    visibility
    publishedAt
    url
    adminAlphaUrl
    exportContributorsUrl
    exportableSteps {
      id
    }
    ...ProjectModalConfirmationDelete_project
    ...ExportModal_project
  }
`

const VIEWER_FRAGMENT = graphql`
  fragment ProjectItem_viewer on User {
    id
    isAdmin
    isAdminOrganization
    isSuperAdmin
    organizations {
      id
    }
  }
`

const onDuplicate = (intl: IntlShape, duplicatedProject: ProjectItem_project$data, connectionName: string) => {
  const input = {
    id: duplicatedProject.id,
  }
  DuplicateProjectMutation.commit(
    {
      input,
      connections: [connectionName],
    },
    duplicatedProject,
    intl,
  )
    .then(() => successToast(intl.formatMessage({ id: 'project.successfully.duplicated' })))
    .catch(() => mutationErrorToast(intl))
}
const ProjectItem: React.FC<ProjectItemProps> = ({
  project: projectFragment,
  viewer: viewerFragment,
  connectionName,
}) => {
  const project = useFragment(PROJECT_FRAGMENT, projectFragment)
  const viewer = useFragment(VIEWER_FRAGMENT, viewerFragment)
  const { isAdmin, isAdminOrganization, isSuperAdmin } = viewer
  const intl = useIntl()

  const viewerBelongsToAnOrganization = (viewer.organizations?.length ?? 0) > 0
  const canDuplicate = isAdmin || viewer?.isAdminOrganization || isSuperAdmin
  const canDelete = viewerBelongsToAnOrganization
    ? viewer?.isAdminOrganization || viewer.id === project.creator?.id
    : true

  return (
    <React.Fragment>
      <Table.Td>
        <Flex direction="column">
          {project && project.title && project.adminAlphaUrl && (
            <Link truncate={128} href={project.adminAlphaUrl}>
              {project.title}
            </Link>
          )}
          <Flex direction="row" color="gray.500">
            {!!project?.themes &&
              !!project?.themes?.length &&
              project?.themes?.length > 0 &&
              project?.themes?.map((theme, index) => {
                if (theme && theme.title && theme.url && project?.themes?.length) {
                  if (index + 1 < project?.themes?.length) {
                    return (
                      <React.Fragment key={theme.url}>
                        <Link href={theme?.url} color="gray.500">
                          {theme?.title}
                        </Link>
                        <span>, &nbsp; </span>
                      </React.Fragment>
                    )
                  }
                  return (
                    <Link key={theme.url} href={theme?.url} color="gray.500">
                      {theme?.title}
                    </Link>
                  )
                }
              })}
          </Flex>
        </Flex>
      </Table.Td>
      <Table.Td>
        {project?.creator?.url && project?.creator?.username && (
          <Link key={project?.creator?.id} href={project?.creator?.url}>
            {project?.creator?.username}
          </Link>
        )}
      </Table.Td>
      {isAdmin || isAdminOrganization ? (
        <Table.Td>
          {project?.owner?.url && (
            <Link key={project?.owner?.id} href={project?.owner?.url}>
              {project?.owner?.username}
            </Link>
          )}
        </Table.Td>
      ) : null}
      <Table.Td>
        {project.visibility === 'PUBLIC' && (
          <Tag variantColor="success">{intl.formatMessage({ id: 'public-everybody' })}</Tag>
        )}
        {project.visibility === 'CUSTOM' && (
          <Tag variantColor="info">{intl.formatMessage({ id: 'global.customized' })}</Tag>
        )}
        {(project.visibility === 'ME' || project.visibility === 'ADMIN') && (
          <Tag variantColor="infoGray">{intl.formatMessage({ id: 'private' })}</Tag>
        )}
      </Table.Td>

      <Table.Td>
        {project.publishedAt &&
          intl.formatDate(project.publishedAt, {
            day: 'numeric',
            month: 'numeric',
            year: 'numeric',
          })}
      </Table.Td>
      <Table.Td>
        <Flex className="cap-project-item-actions" justifyContent="center">
          <Menu
            disclosure={
              <ButtonQuickAction
                icon={CapUIIcon.More}
                size={CapUIIconSize.Md}
                variantColor="primary"
                label={intl.formatMessage({ id: 'global.plus' })}
              />
            }
          >
            <Menu.List>
              <Menu.Item onClick={() => window.open(project.url, '_self')}>
                <Text> {intl.formatMessage({ id: 'action_show' })} </Text>
              </Menu.Item>
              {(!!project.exportContributorsUrl ||
                (!!project.exportableSteps && project.exportableSteps.length > 0)) && (
                <ExportModal
                  project={project}
                  disclosure={
                    <Menu.Item closeOnSelect={false}>
                      <Text> {intl.formatMessage({ id: 'project.download.button' })} </Text>
                    </Menu.Item>
                  }
                />
              )}
              {canDuplicate && (
                <Menu.Item
                  onClick={() => {
                    onDuplicate(intl, project, connectionName)
                  }}
                >
                  <Text> {intl.formatMessage({ id: 'duplicate' })} </Text>
                </Menu.Item>
              )}
              {canDelete && <ProjectModalConfirmationDelete project={project} connectionName={connectionName} />}
            </Menu.List>
          </Menu>
        </Flex>
      </Table.Td>
    </React.Fragment>
  )
}

export default ProjectItem
