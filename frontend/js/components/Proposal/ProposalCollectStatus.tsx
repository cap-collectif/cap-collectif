import * as React from 'react'
import { createFragmentContainer, graphql } from 'react-relay'
import classNames from 'classnames'
import { FormattedMessage } from 'react-intl'
import type { ProposalCollectStatus_proposal } from '~relay/ProposalCollectStatus_proposal.graphql'

type Props = {
  proposal: ProposalCollectStatus_proposal
}
export class ProposalCollectStatus extends React.Component<Props> {
  render() {
    const { proposal } = this.props
    const { status } = proposal
    const statusClasses = {
      proposal__status: true,
    }

    if (status) {
      statusClasses[`status--${status.color}`] = true
    }

    return (
      <div className={classNames(statusClasses)}>
        {proposal.notPublishedReason === 'WAITING_MODERATION' ? (
          <FormattedMessage id="front.proposal.awaiting-moderation" />
        ) : (
          status && status.name
        )}
      </div>
    )
  }
}
export default createFragmentContainer(ProposalCollectStatus, {
  proposal: graphql`
    fragment ProposalCollectStatus_proposal on Proposal {
      notPublishedReason
      status {
        color
        name
      }
    }
  `,
})
