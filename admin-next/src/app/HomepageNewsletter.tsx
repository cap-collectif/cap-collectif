'use client'

import { toast } from '@cap-collectif/ui'
import type { HomepageNewsletterSubscribeMutation } from '@relay/HomepageNewsletterSubscribeMutation.graphql'
import { CaptchaSwitch } from '@shared/form/Captcha'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import { FormEvent, useId, useState } from 'react'
import { useIntl } from 'react-intl'
import { graphql, useMutation } from 'react-relay'
import type { HomepageSectionData } from './Home'

const SUBSCRIBE = graphql`
  mutation HomepageNewsletterSubscribeMutation($input: SubscribeNewsletterInput!) {
    subscribeNewsletter(input: $input) {
      email
      errorCode
    }
  }
`

export default function HomepageNewsletter({
  section,
  organizationName,
}: {
  section: HomepageSectionData
  organizationName: string | null
}) {
  const intl = useIntl()
  const [subscribe, isPending] = useMutation<HomepageNewsletterSubscribeMutation>(SUBSCRIBE)
  const captchaEnabled = useFeatureFlag('captcha')
  const turnstileEnabled = useFeatureFlag('turnstile_captcha')
  const hasCaptcha = captchaEnabled || turnstileEnabled
  const captchaErrorId = useId()
  const [email, setEmail] = useState('')
  const [captcha, setCaptcha] = useState<string | null>(null)
  const [captchaError, setCaptchaError] = useState(false)
  const [captchaAttempt, setCaptchaAttempt] = useState(0)
  const text = (id: string) => intl.formatMessage({ id })
  const invalidCaptcha = text('registration.constraints.captcha.invalid')
  const emailLabel = text('homepage.newsletter.enter_email')

  const resetCaptcha = () => {
    setCaptcha(null)
    setCaptchaAttempt(attempt => attempt + 1)
  }

  const onSubmit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault()
    if (isPending) return
    if (hasCaptcha && !captcha) {
      setCaptchaError(true)
      return
    }

    setCaptchaError(false)
    subscribe({
      variables: { input: { email, captcha } },
      onCompleted: (data, errors) => {
        resetCaptcha()
        if (errors?.length || !data.subscribeNewsletter) {
          toast({ variant: 'danger', content: text('global.error.server.form') })
          return
        }

        setEmail('')
        switch (data.subscribeNewsletter.errorCode) {
          case 'INVALID_CAPTCHA':
            toast({ variant: 'danger', content: invalidCaptcha })
            break
          case 'EMAIL_ALREADY_SUBSCRIBED':
            toast({ variant: 'info', content: text('newsletter.already_subscribed') })
            break
          case null:
            toast({ variant: 'success', content: text('homepage.newsletter.success') })
            break
          default:
            toast({ variant: 'danger', content: text('global.error.server.form') })
        }
      },
      onError: () => {
        resetCaptcha()
        toast({ variant: 'danger', content: text('global.error.server.form') })
      },
    })
  }

  return (
    <section id="newsletter" className="section--custom">
      <div className="container text-center">
        <h2 className="h2">{section.title || text('capco.module.newsletter')}</h2>
        {section.teaser && <p className="block">{section.teaser}</p>}
        {section.body && <div dangerouslySetInnerHTML={{ __html: section.body }} />}
        <form id="newsletterSubscriptionForm" onSubmit={onSubmit}>
          <div className="homepage-newsletter-fields">
            <input
              type="email"
              id="newsletter_subscription_email"
              className="form-control"
              value={email}
              required
              placeholder={emailLabel}
              aria-label={emailLabel}
              onChange={event => setEmail(event.target.value)}
            />
            <button type="submit" className="btn btn-primary" disabled={!email || isPending}>
              {text('global.register')}
            </button>
          </div>
          {hasCaptcha && email.trim() && (
            <div className="form-group" aria-describedby={captchaError ? captchaErrorId : undefined}>
              <CaptchaSwitch
                key={captchaAttempt}
                onChange={value => {
                  setCaptcha(value)
                  setCaptchaError(false)
                }}
              />
              {captchaError && (
                <p id={captchaErrorId} className="error-block" role="alert">
                  {invalidCaptcha}
                </p>
              )}
            </div>
          )}
        </form>
        {organizationName && (
          <p className="excerpt">
            <i>
              {intl.formatMessage(
                { id: 'information-for-the-newsletter-registration-form' },
                { organisationName: organizationName },
              )}
            </i>
          </p>
        )}
      </div>
    </section>
  )
}
