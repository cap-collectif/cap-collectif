import {
  BoxProps,
  CapUIIcon,
  Card,
  CardContent,
  CardCover,
  CardCoverImage,
  CardCoverPlaceholder,
  CardProps,
  CardTagList,
} from '@cap-collectif/ui'
import type {
  ProjectCardshared_project$data,
  ProjectCardshared_project$key,
} from '@relay/ProjectCardshared_project.graphql'
import { getSrcSet, ImageOriginContext } from '@shared/ui/Image'
import htmlDecode from '@shared/utils/htmlDecode'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import { formatCounter, renderTag } from './ProjectCard.utils'

type Props = BoxProps & {
  project: ProjectCardshared_project$key
  format?: CardProps['format']
  primaryInfoTag?: React.ElementType
}

const FRAGMENT = graphql`
  fragment ProjectCardshared_project on Project {
    id
    title
    type {
      title
      color
    }
    themes {
      title
    }
    cover {
      url
    }
    isExternal
    externalLink
    url
    isVotesCounterDisplayable
    isContributionsCounterDisplayable
    isParticipantsCounterDisplayable
    archived
    votes {
      totalCount
    }
    status
    paperVotesTotalCount
    contributions(first: 0) {
      totalCount
    }
    contributors(first: 0) {
      totalCount
    }
    hasParticipativeStep
    externalParticipantsCount
    externalContributionsCount
    externalVotesCount
    districts {
      totalCount
      edges {
        node {
          name
        }
      }
    }
    visibility
    publishedAt
    steps {
      state
      __typename
    }
    currentStep {
      id
      timeless
      state
      timeRange {
        endAt
      }
    }
  }
`

export const ProjectCardContent = ({
  project,
  title,
  primaryInfoTag,
  ...props
}: Omit<Props, 'project'> & { project: Omit<ProjectCardshared_project$data, ' $fragmentType'>; title: string }) => {
  const intl = useIntl()

  const imageOrigin = React.useContext(ImageOriginContext)

  const { isExternal, externalParticipantsCount, archived, externalVotesCount, paperVotesTotalCount, id } = project

  const showCounters = project.hasParticipativeStep || isExternal
  const numericVotesTotalCount = project.votes?.totalCount ?? 0
  const votesTotalCount = isExternal ? externalVotesCount || 0 : numericVotesTotalCount + paperVotesTotalCount || 0

  return (
    <Card id={`cap-project-card-${id}`} className="cap-project-card" isArchived={archived} {...props}>
      <CardCover>
        {project.cover?.url ? (
          <CardCoverImage {...getSrcSet(project.cover.url, imageOrigin)} />
        ) : (
          <CardCoverPlaceholder icon={CapUIIcon.FolderO} color="primary.base" />
        )}
        {renderTag(project, intl)}
      </CardCover>
      <CardContent
        primaryInfo={title}
        href={project.externalLink || project.url}
        primaryInfoTag={primaryInfoTag}
        sx={{
          '& .cap-card-link:focus': { outline: 'none' },
          '& .cap-card-link:focus-visible': { outline: '2px solid', outlineColor: 'primary.base', borderRadius: '2px' },
        }}
      >
        {showCounters ? (
          <CardTagList>
            {((project.isVotesCounterDisplayable || isExternal) &&
              votesTotalCount &&
              formatCounter(
                CapUIIcon.ThumbUpO,
                votesTotalCount,
                intl.formatMessage({ id: 'project.votes.widget.votes' }),
              )) ||
              null}
            {((project.isContributionsCounterDisplayable || (isExternal && project.externalContributionsCount)) &&
              formatCounter(
                CapUIIcon.BubbleO,
                isExternal ? project.externalContributionsCount || 0 : project.contributions.totalCount,
                intl.formatMessage({ id: 'global.contribution' }),
              )) ||
              null}
            {((project.isParticipantsCounterDisplayable || (isExternal && externalParticipantsCount)) &&
              formatCounter(
                CapUIIcon.UserO,
                isExternal ? externalParticipantsCount || 0 : project.contributors.totalCount,
                intl.formatMessage({ id: 'capco.section.metrics.participants' }),
              )) ||
              null}
          </CardTagList>
        ) : null}
      </CardContent>
    </Card>
  )
}

export const ProjectCard = ({ project: projectKey, ...props }: Props) => {
  const project = useFragment(FRAGMENT, projectKey)
  return <ProjectCardContent project={project} title={htmlDecode(project.title)} {...props} />
}

export default ProjectCard
