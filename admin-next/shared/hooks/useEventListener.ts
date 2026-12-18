import { useEffect, useRef } from 'react'

export const useEventListener = <TEvent extends Event = Event>(
  eventName: string,
  handler: (event: TEvent) => void,
  element?: EventTarget,
): void => {
  const savedHandler = useRef(handler)

  useEffect(() => {
    savedHandler.current = handler
  }, [handler])

  useEffect(() => {
    const target = element ?? window

    const eventListener = (event: Event) => savedHandler.current(event as TEvent)

    target.addEventListener(eventName, eventListener)

    return () => {
      target.removeEventListener(eventName, eventListener)
    }
  }, [eventName, element])
}
