'use client'

import { VoteStepProjectHeroSkeleton, VoteStepWebLayoutSkeleton } from './VoteStepWebLayoutSkeleton'

const VoteStepLoading = () => (
  <>
    <VoteStepProjectHeroSkeleton />
    {/* The project is not loaded yet: most projects have several steps */}
    <VoteStepWebLayoutSkeleton hasMapView={false} hasMultipleSteps />
  </>
)

export default VoteStepLoading
