import { Text } from '@cap-collectif/ui'
import moment from 'moment'
import React from 'react'
import { FormattedDate } from 'react-intl'
import { createFragmentContainer, graphql } from 'react-relay'
import styled from 'styled-components'
import UserAvatar from '~/components/User/UserAvatar'
import { getProposalAuthorDisplayName } from '~/utils/proposalAuthor'
import { isTrashedContentHidden } from '~/utils/trashedContent'
import type { ProposalPreviewUser_proposal } from '~relay/ProposalPreviewUser_proposal.graphql'
import UnpublishedLabel from '../../Publishable/UnpublishedLabel'
import Media from '../../Ui/Medias/Media/Media'

type Props = {
  proposal: ProposalPreviewUser_proposal
}
const MediaBody = styled(Media.Body)`
  overflow: visible;
  .cap-popover {
    button {
      background-color: transparent !important;
      border: none !important;
    }
  }
`
export class ProposalPreviewUser extends React.Component<Props> {
  render() {
    const { proposal } = this.props
    const date = proposal.publishedAt || proposal.createdAt
    const authorName = getProposalAuthorDisplayName(proposal.author)
    // Hidden trashed content must not lead to its author: no avatar, no profile link.
    const isContentHidden = isTrashedContentHidden(proposal)
    return (
      <Media>
        {!isContentHidden && (
          <Media.Left>
            <UserAvatar user={proposal.author} />
          </Media.Left>
        )}
        <MediaBody>
          {isContentHidden ? (
            <span className="excerpt">{authorName}</span>
          ) : !proposal.author.slug || !proposal.author.url ? (
            <Text>{authorName}</Text>
          ) : (
            <a className="excerpt" href={proposal.author.url}>
              {authorName}
            </a>
          )}
          <div className="excerpt small">
            {/* @ts-ignore legacy won't be fixed */}
            <FormattedDate value={moment(date)} day="numeric" month="long" year="numeric" />
          </div>
          {!proposal.trashed && <UnpublishedLabel publishable={proposal} />}
        </MediaBody>
      </Media>
    )
  }
}
export default createFragmentContainer(ProposalPreviewUser, {
  proposal: graphql`
    fragment ProposalPreviewUser_proposal on Proposal {
      ...UnpublishedLabel_publishable
      trashed
      trashedStatus
      publishedAt
      createdAt
      author {
        ...UserAvatar_user
        id
        username
        displayName
        ... on User {
          url
          media {
            url
          }
          slug
        }
      }
    }
  `,
})
