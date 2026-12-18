import { useSyncExternalStore } from 'react'

const MOBILE_QUERY = 'screen and (max-width: 767px)'

const subscribe = (onChange: () => void) => {
  const mediaQuery = window.matchMedia(MOBILE_QUERY)
  mediaQuery.addEventListener('change', onChange)
  return () => mediaQuery.removeEventListener('change', onChange)
}

const getSnapshot = () => window.matchMedia(MOBILE_QUERY).matches
const getServerSnapshot = () => false

const useIsMobile = (): boolean => useSyncExternalStore(subscribe, getSnapshot, getServerSnapshot)

export default useIsMobile
