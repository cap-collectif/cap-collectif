import { IntlShape } from 'react-intl'

export const proposalStepObjectTypeOptions = (intl: IntlShape) => [
  { label: intl.formatMessage({ id: 'proposal.step.object_type.proposition' }), value: 'PROPOSAL' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.petition' }), value: 'PETITION' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.project' }), value: 'PROJECT' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.mission' }), value: 'MISSION' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.opinion' }), value: 'OPINION' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.idea' }), value: 'IDEA' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.question' }), value: 'QUESTION' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.reporting' }), value: 'REPORTING' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.testimony' }), value: 'TESTIMONY' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.picture' }), value: 'PICTURE' },
  { label: intl.formatMessage({ id: 'proposal.step.object_type.interpellation' }), value: 'INTERPELLATION' },
]

const proposalLikeObjectTypes = new Set([
  'PROPOSAL',
  'PETITION',
  'PROJECT',
  'MISSION',
  'IDEA',
  'REPORTING',
  'TESTIMONY',
  'PICTURE',
  'INTERPELLATION',
])
const feminineObjectTypes = new Set([
  'PROPOSAL',
  'PETITION',
  'MISSION',
  'IDEA',
  'QUESTION',
  'PICTURE',
  'INTERPELLATION',
])

const contributionObjectTypes = new Set([
  'PROPOSAL',
  'PETITION',
  'PROJECT',
  'MISSION',
  'OPINION',
  'IDEA',
  'QUESTION',
  'REPORTING',
  'TESTIMONY',
  'PICTURE',
  'INTERPELLATION',
])

export const isProposalLikeObjectType = (objectType: string | null | undefined): boolean =>
  !!objectType && proposalLikeObjectTypes.has(objectType)

export const getContributionObjectTypeTranslationKey = (objectType: string | null | undefined): string =>
  objectType && contributionObjectTypes.has(objectType) ? objectType.toLowerCase() : 'proposal'

export const isFeminineObjectType = (objectType: string | null | undefined): boolean =>
  !!objectType && feminineObjectTypes.has(objectType)

export const isFeminineContributionObjectType = isFeminineObjectType
