import { proposalVoteWorkflowMatrix } from '../../pages/proposal/proposalVoteWorkflowMatrix'
import { selectionVoteStep, setupSelectionVoteWorkflow } from '../../pages/proposal/selectionVoteWorkflow'
import { setupFeatureFlags } from '../../support/setupFeatureFlags'

describe('Selection vote participation contracts', () => {
  setupFeatureFlags({ turnstile_captcha: true, new_vote_step: true, new_new_vote_step: true })
  setupSelectionVoteWorkflow()
  proposalVoteWorkflowMatrix('selection', selectionVoteStep, 'reconciliation')
})
