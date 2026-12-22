import {
  Box,
  Button,
  ButtonProps,
  CapUIFontSize,
  CapUIIcon,
  CapUIIconSize,
  CapUILineHeight,
  Icon,
} from '@cap-collectif/ui'
import { forwardRef, ReactNode } from 'react'

type Props = Omit<ButtonProps, 'children'> & {
  children: ReactNode
  icon: CapUIIcon
}

const StepVoteMobileActionBtn = forwardRef<HTMLButtonElement, Props>(({ children, icon, ...rest }, ref) => (
  <Button ref={ref} variant="tertiary" variantColor="hierarchy" flexDirection="column" flex="1 0 0" {...rest}>
    <Icon name={icon} size={CapUIIconSize.Md} />
    <Box as="span" fontSize={CapUIFontSize.BodySmall} lineHeight={CapUILineHeight.S} sx={{ whiteSpace: 'nowrap' }}>
      {children}
    </Box>
  </Button>
))

StepVoteMobileActionBtn.displayName = 'StepVoteMobileActionBtn'

export default StepVoteMobileActionBtn
