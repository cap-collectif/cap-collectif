import { Text, toast } from '@cap-collectif/ui'
import React from 'react'
import { FormattedMessage } from 'react-intl'

const TOAST_VARIANTS = ['success', 'danger', 'info', 'warning', 'loading'] as const
type UrlToast = {
  variant: typeof TOAST_VARIANTS[number]
  message: string
  values?: Record<string, string>
}

// Shows the toast passed by `buildToastUrl` to the page reached after a full page redirection
export const useUrlToast = (key = 'toast') => {
  React.useEffect(() => {
    const url = new URL(window.location.href)
    const urlToast = url.searchParams.get(key)
    if (urlToast === null) return

    url.searchParams.delete(key)
    window.history.replaceState(window.history.state, '', url)

    let toastParams: UrlToast | null
    try {
      toastParams = JSON.parse(urlToast)
    } catch {
      return
    }

    if (
      !toastParams ||
      !TOAST_VARIANTS.includes(toastParams.variant) ||
      typeof toastParams.message !== 'string' ||
      !toastParams.message
    ) {
      return
    }

    toast({
      variant: toastParams.variant,
      content: React.createElement(
        Text,
        null,
        React.createElement(FormattedMessage, { id: toastParams.message, values: toastParams.values }),
      ),
    })
  }, [key])
}
