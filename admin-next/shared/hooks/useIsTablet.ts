import { useMatchMedia } from '@liinkiing/react-hooks'

// From the end of mobile (see useIsMobile) to the start of desktop, at 1200px
const useIsTablet = (): boolean => useMatchMedia(`screen and (min-width: 768px) and (max-width: 1199px)`)

export default useIsTablet
