import { Heading, MultiStepModal } from '@cap-collectif/ui'
import * as React from 'react'
import { useIntl } from 'react-intl'

type Props = {
  // Translation key of the step title
  readonly title: string
}

const StepHeader: React.FC<Props> = ({ title }) => {
  const intl = useIntl()

  return (
    <MultiStepModal.Header closeIconLabel={intl.formatMessage({ id: 'global.close' })}>
      <MultiStepModal.Header.Label>
        {intl.formatMessage({ id: 'authentication-sender-domains' })}
      </MultiStepModal.Header.Label>
      <Heading>{intl.formatMessage({ id: title })}</Heading>
    </MultiStepModal.Header>
  )
}

export default StepHeader
