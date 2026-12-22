import { Box, CapUIIcon, CapUIIconSize, CardContext, Icon, useTheme } from '@cap-collectif/ui'
import CategoryBackground from '@ui/CategoryBackground/CategoryBackground'
import * as React from 'react'

type Props = {
  icon?: CapUIIcon
  color?: string | null
}

/**
 * Cover of a proposal without image: the category color (the platform primary color by default) with white waves,
 * and the category icon in white on top. Rendered inside a CardCover, whose format and archived state it follows.
 */
const ProposalCoverPlaceholder: React.FC<Props> = ({ icon, color }) => {
  const { format, isArchived } = React.useContext(CardContext)
  const { colors } = useTheme()
  const isHorizontal = format === 'horizontal'

  return (
    <Box
      className="cap-proposal-cover-placeholder"
      position="relative"
      width="100%"
      height="100%"
      // Same border as the DS cover image and placeholder
      border="1px solid"
      borderColor="neutral-gray.150"
      borderRadius="xxs"
      overflow="hidden"
      sx={{
        // As the DS placeholder, in every format: without a height set by the card, the ratio gives the cover its height
        aspectRatio: '3 / 2',
        // Same archived look as a cover image
        filter: isArchived ? 'grayscale(1)' : undefined,
        opacity: isArchived ? 0.5 : undefined,
        // The waves fill the height with a 2:1 ratio, between their own 260:75 ratio and the 3:2 cover,
        // so they are only slightly stretched and cropped on both sides
        '& > svg#background': {
          position: 'absolute',
          top: 0,
          left: '50%',
          width: 'auto',
          height: '100%',
          aspectRatio: '2 / 1',
          transform: 'translateX(-50%)',
        },
      }}
    >
      <CategoryBackground color={color || colors.primary.base} />
      {icon ? (
        <Icon
          name={icon}
          color="white"
          size={isHorizontal ? CapUIIconSize.Lg : CapUIIconSize.Xxl}
          position="absolute"
          top="50%"
          left="50%"
          sx={{ transform: 'translate(-50%, -50%)' }}
        />
      ) : null}
    </Box>
  )
}

export default ProposalCoverPlaceholder
