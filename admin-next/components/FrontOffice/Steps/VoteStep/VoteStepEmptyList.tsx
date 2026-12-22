import { Box, Button, CapUIFontSize, Flex, Text } from '@cap-collectif/ui'
import { getContributionObjectTypeTranslationKey } from '@shared/constants/proposalStepObjectType'
import * as React from 'react'
import { useIntl } from 'react-intl'
import VoteStepEmptyListIllustration from './VoteStepEmptyListIllustration'

type Props = {
  objectType?: string | null
  // A filter, the search, the sort or the map area differs from the step defaults
  hasActiveFilters: boolean
  onResetFilters: () => void
}

const VoteStepEmptyList: React.FC<Props> = ({ objectType, hasActiveFilters, onResetFilters }) => {
  const intl = useIntl()

  return (
    <Flex
      id="empty-list"
      p="md"
      mx={[4, 0]}
      bg="white"
      border="none"
      borderRadius="accordion"
      alignItems="center"
      direction={['column', 'row']}
      gap="lg"
      position="relative"
      bottom="unset"
    >
      <Box textAlign="center" p="xs">
        <VoteStepEmptyListIllustration />
      </Box>
      <Box width={!hasActiveFilters ? '100%' : ''} p="md">
        <Text as="h2" mb="xxs" color="text.primary" fontSize={CapUIFontSize.Headline} fontWeight="700">
          {intl.formatMessage({
            id: !hasActiveFilters
              ? `front.contribution.${getContributionObjectTypeTranslationKey(objectType)}.empty-list`
              : 'no-results',
          })}
        </Text>
        {hasActiveFilters ? (
          <>
            <Text as="p" fontSize={CapUIFontSize.BodyLarge}>
              {intl.formatMessage({ id: 'no-results-change-search-params' })}
            </Text>
            <Button
              id="vote-step-empty-list-reset-filters"
              onClick={onResetFilters}
              variantSize="small"
              variant="secondary"
              mt="md"
            >
              {intl.formatMessage({ id: 'start-over' })}
            </Button>
          </>
        ) : null}
      </Box>
    </Flex>
  )
}

export default VoteStepEmptyList
