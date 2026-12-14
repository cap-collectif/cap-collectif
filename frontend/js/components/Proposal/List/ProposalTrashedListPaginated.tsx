import React from 'react'
import { FormattedDate, FormattedMessage } from 'react-intl'
// TODO https://github.com/cap-collectif/platform/issues/7774
// eslint-disable-next-line no-restricted-imports
import { ListGroup, Button, Col } from 'react-bootstrap'
import type { RelayPaginationProp } from 'react-relay'
import { graphql, createPaginationContainer } from 'react-relay'
import type { ProposalTrashedListPaginated_project } from '~relay/ProposalTrashedListPaginated_project.graphql'
import Card from '../../Ui/Card/Card'
import ProposalPreview from '../Preview/ProposalPreview'

export const TRASHED_PROPOSAL_PAGINATOR_COUNT = 20

type Props = {
  readonly relay: RelayPaginationProp
  readonly project: ProposalTrashedListPaginated_project
}
type State = { readonly isLoading: boolean }

export class ProposalTrashedListPaginated extends React.Component<Props, State> {
  state = { isLoading: false }

  handleLoadMore = () => {
    this.setState({ isLoading: true })
    this.props.relay.loadMore(TRASHED_PROPOSAL_PAGINATOR_COUNT, () => this.setState({ isLoading: false }))
  }

  render() {
    const { project, relay } = this.props
    const connection = project.publicProposalTrash
    if (!connection || connection.totalCount === 0) return null

    const isOpinion = project.firstCollectStep?.form?.objectType === 'OPINION'
    return (
      <>
        <FormattedMessage
          id={isOpinion ? 'opinion.count' : 'count-proposal'}
          values={{ num: connection.totalCount, count: connection.totalCount }}
          tagName="h3"
        />
        <ListGroup bsClass="media-list proposal-preview-list" componentClass="ul">
          {connection.edges?.filter(Boolean).map(edge =>
            edge.node.visibleProposal ? (
              <ProposalPreview key={edge.cursor} proposal={edge.node.visibleProposal} step={null} viewer={null} />
            ) : (
              <Col componentClass="li" xs={12} sm={6} md={4} lg={3} key={edge.cursor}>
                <Card className="block--shadowed proposal-preview">
                  <Card.Body>
                    <div>{edge.node.authorName || <FormattedMessage id="global.anonymous" />}</div>
                    <div className="excerpt small">
                      <FormattedDate value={edge.node.date} day="numeric" month="long" year="numeric" />
                    </div>
                    <hr />
                    <h4>
                      <FormattedMessage id="proposal.show.trashed.contentDeleted" />
                    </h4>
                    {edge.node.reason && (
                      <p className="excerpt small">
                        <FormattedMessage id="admin.fields.reporting.body" />
                        <br />
                        {edge.node.reason}
                      </p>
                    )}
                  </Card.Body>
                  <Card.Status bgColor="DEFAULT">
                    <FormattedMessage id={edge.node.isOpinion ? 'global.deleted' : 'global.deleted.feminine'} />
                  </Card.Status>
                </Card>
              </Col>
            ),
          )}
        </ListGroup>
        {relay.hasMore() && (
          <div id="proposal-list-pagination-footer" className="text-center">
            <Button
              id="ProposalTrashedListPaginated-loadMore"
              disabled={this.state.isLoading}
              onClick={this.handleLoadMore}
            >
              <FormattedMessage id={this.state.isLoading ? 'global.loading' : 'see-more-proposals'} />
            </Button>
          </div>
        )}
      </>
    )
  }
}

export default createPaginationContainer(
  ProposalTrashedListPaginated,
  {
    project: graphql`
      fragment ProposalTrashedListPaginated_project on Project
      @argumentDefinitions(
        count: { type: "Int" }
        cursor: { type: "String" }
        stepId: { type: "ID!" }
        isAuthenticated: { type: "Boolean!" }
      ) {
        id
        publicProposalTrash(first: $count, after: $cursor)
          @connection(key: "ProposalTrashedListPaginated_publicProposalTrash") {
          totalCount
          edges {
            cursor
            node {
              hidden
              isOpinion
              visibleProposal {
                ...ProposalPreview_proposal
                  @arguments(isProfileView: true, stepId: $stepId, isAuthenticated: $isAuthenticated)
              }
              authorName
              date
              reason
            }
          }
          pageInfo {
            hasPreviousPage
            hasNextPage
            startCursor
            endCursor
          }
        }
        firstCollectStep {
          form {
            objectType
          }
        }
      }
    `,
  },
  {
    direction: 'forward',
    getConnectionFromProps(props: Props) {
      return props.project?.publicProposalTrash
    },
    getFragmentVariables(prevVars) {
      return { ...prevVars }
    },
    getVariables(props: Props, { count, cursor }, fragmentVariables) {
      return { ...fragmentVariables, count, cursor }
    },
    query: graphql`
      query ProposalTrashedListPaginatedQuery(
        $projectId: ID!
        $count: Int
        $cursor: String
        $stepId: ID!
        $isAuthenticated: Boolean!
      ) {
        project: node(id: $projectId) {
          ...ProposalTrashedListPaginated_project
            @arguments(count: $count, cursor: $cursor, stepId: $stepId, isAuthenticated: $isAuthenticated)
        }
      }
    `,
  },
)
