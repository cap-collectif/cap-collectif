import * as React from 'react'
import { QueryRenderer, graphql } from 'react-relay'
import { connect } from 'react-redux'
import { isDirty } from 'redux-form'
import environment, { graphqlError } from '../../../createRelayEnvironment'
import ProposalAdminPageTabs from './ProposalAdminPageTabs'
import { PROPOSAL_FOLLOWERS_TO_SHOW } from '../../../constants/ProposalConstants'
import Loader from '../../Ui/FeedbacksIndicators/Loader'
import type { State } from '../../../types'
import { consumeProposalModerationConflict } from '~/utils/proposalModerationConflict'

export type Props = {
  proposalId: number
  dirty: boolean
  proposalRevisionsEnabled: boolean
}

const onUnload = e => {
  e.returnValue = true
}

const component = ({ error, props }: { error: Error | null | undefined; props: any }) => {
  if (error) {
    console.log(error) // eslint-disable-line no-console

    return graphqlError
  }

  if (props) {
    if (props.proposal !== null) {
      return <ProposalAdminPageTabs {...props} />
    }

    return graphqlError
  }

  return <Loader />
}

export const ProposalAdminPage = ({ proposalId, proposalRevisionsEnabled, dirty }: Props) => {
  const [fetchKey, setFetchKey] = React.useState(0)
  const [proposalConflict, setProposalConflict] = React.useState(() => consumeProposalModerationConflict(window.location.href))
  React.useEffect(() => {
    if (dirty) window.addEventListener('beforeunload', onUnload)
    else window.removeEventListener('beforeunload', onUnload)
    return () => window.removeEventListener('beforeunload', onUnload)
  }, [dirty])
  return (
    <div className="admin_proposal_form">
      <QueryRenderer
        key={fetchKey}
        environment={environment}
        fetchKey={fetchKey}
        cacheConfig={{ force: true }}
        query={graphql`
          query ProposalAdminPageQuery(
            $id: ID!
            $count: Int!
            $proposalRevisionsEnabled: Boolean!
            $cursor: String
          ) {
            viewer {
              ...ProposalAdminPageTabs_viewer
            }
            proposal: node(id: $id) {
              ...ProposalAdminPageTabs_proposal
                @arguments(proposalRevisionsEnabled: $proposalRevisionsEnabled)
            }
          }
        `}
        variables={{
          id: proposalId,
          count: PROPOSAL_FOLLOWERS_TO_SHOW,
          proposalRevisionsEnabled,
          cursor: null,
        }}
        render={({ error, props }) =>
          component({
            error,
            props: props && {
              ...props,
              proposalConflict: proposalConflict ?? undefined,
              proposalRefreshKey: fetchKey,
              activeTab: proposalConflict ? 6 : undefined,
              onProposalConflict: (conflict: { id: string; values?: Record<string, string> }) => {
                setProposalConflict(conflict)
                setFetchKey(key => key + 1)
              },
            },
          })
        }
      />
    </div>
  )
}

const mapStateToProps = (state: State) => {
  return {
    proposalRevisionsEnabled: state.default.features.proposal_revisions ?? false,
    dirty:
      isDirty('proposal-admin-edit')(state) ||
      isDirty('proposal-admin-selections')(state) ||
      isDirty('proposal-admin-evaluation')(state) ||
      isDirty('proposal-admin-status')(state),
  }
}

export default connect(mapStateToProps)(ProposalAdminPage)
