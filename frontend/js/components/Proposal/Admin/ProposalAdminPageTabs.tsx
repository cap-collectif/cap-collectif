import React, { Component } from 'react'
import { Tabs, Tab } from 'react-bootstrap'
import { connect } from 'react-redux'
import { change, initialize } from 'redux-form'
import type { IntlShape } from 'react-intl'
import { injectIntl, FormattedMessage } from 'react-intl'
import { createFragmentContainer, graphql } from 'react-relay'
import ProposalAdminSelections from './ProposalAdminSelections'
import ProposalAdminStatusForm from './ProposalAdminStatusForm'
import { formName as proposalAdminStatusFormName } from './ProposalAdminStatusForm'
import ProposalAdminContentForm from './ProposalAdminContentForm'
import ProposalAdminNewsForm from './ProposalAdminNewsForm'
import ProposalAdminFollowers from './ProposalAdminFollowers'
import ProposalAdminOfficialAnswer from './ProposalAdminOfficialAnswer'
import AlertForm from '../../Alert/AlertForm'
import type { ProposalAdminPageTabs_proposal } from '~relay/ProposalAdminPageTabs_proposal.graphql'
import type { ProposalAdminPageTabs_viewer } from '~relay/ProposalAdminPageTabs_viewer.graphql'
import type { Dispatch } from '../../../types'

type Props = {
  proposal: ProposalAdminPageTabs_proposal
  intl: IntlShape
  viewer: ProposalAdminPageTabs_viewer
  dispatch: Dispatch
  proposalConflict?: { id: string; values?: Record<string, string> }
  proposalRefreshKey?: number
  activeTab?: number
  onProposalConflict?: (conflict: { id: string; values?: Record<string, string> }) => void
}
type State = {
  activeKey: number
}
export class ProposalAdminPageTabs extends Component<Props, State> {
  state = {
    activeKey: this.props.activeTab ?? 1,
  }
  private lastPublicationStatus = this.props.proposal.publicationStatus
  private lastTrashedReason = this.props.proposal.trashedReason

  selectModerationAction = (publicationStatus: 'PUBLISHED' | 'TRASHED') => {
    this.setState({ activeKey: 6 }, () => {
      this.props.dispatch(change(proposalAdminStatusFormName, 'publicationStatus', publicationStatus))
    })
  }

  componentDidUpdate() {
    const { proposal, dispatch } = this.props
    if (
      this.lastPublicationStatus !== proposal.publicationStatus ||
      this.lastTrashedReason !== proposal.trashedReason
    ) {
      dispatch(
        initialize(proposalAdminStatusFormName, {
          publicationStatus: proposal.publicationStatus,
          trashedReason: proposal.trashedReason,
        }),
      )
    }
    this.lastPublicationStatus = proposal.publicationStatus
    this.lastTrashedReason = proposal.trashedReason
  }

  render() {
    const { intl, proposal, viewer, proposalConflict, proposalRefreshKey, onProposalConflict } = this.props
    return (
      <div>
        {proposalConflict && <AlertForm errorMessage={proposalConflict} />}
        <p>
          <strong>
            <FormattedMessage id="permalink" /> :{' '}
          </strong>{' '}
          <a href={proposal.url}>{proposal.url}</a> |{' '}
          <b>
            {intl.formatMessage({
              id: 'global.ref',
            })}{' '}
            :
          </b>{' '}
          {proposal.reference}
        </p>
        <Tabs
          activeKey={this.state.activeKey}
          onSelect={activeKey => this.setState({ activeKey })}
          id="proposal-admin-page-tabs"
        >
          <Tab
            eventKey={1}
            title={intl.formatMessage({
              id: 'global.contenu',
            })}
          >
            <ProposalAdminContentForm
              proposal={proposal}
              onModerationAction={this.selectModerationAction}
              onProposalConflict={onProposalConflict}
            />
          </Tab>
          <Tab
            eventKey={2}
            title={intl.formatMessage({
              id: 'proposal.admin.advancement',
            })}
          >
            <ProposalAdminSelections proposal={proposal} />
          </Tab>
          <Tab
            eventKey={3}
            title={intl.formatMessage({
              id: 'official.answer',
            })}
          >
            <ProposalAdminOfficialAnswer proposal={proposal} viewer={viewer} />
          </Tab>
          <Tab
            eventKey={4}
            title={intl.formatMessage({
              id: 'proposal.admin.news',
            })}
          >
            <ProposalAdminNewsForm proposal={proposal} />
          </Tab>
          <Tab
            eventKey={5}
            title={
              <div>
                <FormattedMessage id="proposal.tabs.followers" />
                <span className="badge ml-10">{proposal.allFollowers ? proposal.allFollowers.totalCount : 0}</span>
              </div>
            }
          >
            <ProposalAdminFollowers proposal={proposal} />
          </Tab>
          <Tab
            eventKey={6}
            title={intl.formatMessage({
              id: 'global.state',
            })}
          >
            <ProposalAdminStatusForm
              key={`${proposal.id}-${proposalRefreshKey ?? 0}`}
              proposal={proposal}
              onProposalConflict={onProposalConflict}
            />
          </Tab>
        </Tabs>
      </div>
    )
  }
}
const container = connect()(injectIntl(ProposalAdminPageTabs))
export default createFragmentContainer(container, {
  proposal: graphql`
    fragment ProposalAdminPageTabs_proposal on Proposal
    @argumentDefinitions(proposalRevisionsEnabled: { type: "Boolean!" }) {
      url
      reference
      ...ProposalAdminStatusForm_proposal
      ...ProposalAdminSelections_proposal
      ...ProposalAdminContentForm_proposal @arguments(proposalRevisionsEnabled: $proposalRevisionsEnabled)
      ...ProposalAdminNewsForm_proposal
      ...ProposalAdminFollowers_proposal
      ...ProposalAdminOfficialAnswer_proposal
      allFollowers: followers(first: 0) {
        totalCount
      }
    }
  `,
  viewer: graphql`
    fragment ProposalAdminPageTabs_viewer on User {
      ...ProposalAdminOfficialAnswer_viewer
    }
  `,
})
