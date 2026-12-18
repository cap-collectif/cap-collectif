import { useState, useEffect } from 'react'
type WindowSize = {
  readonly width: number
  readonly height: number
}
export function useWindowWidth(): WindowSize {
  const [size, setSize] = useState({ width: Infinity, height: Infinity })
  useEffect(() => {
    const handleResize = () => {
      setSize({
        width: window.innerWidth,
        height: window.innerHeight,
      })
    }

    handleResize()
    window.addEventListener('resize', handleResize)
    return () => {
      window.removeEventListener('resize', handleResize)
    }
  }, [])
  return size
}

export default useWindowWidth
