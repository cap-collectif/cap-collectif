import { Box, Flex, Radio } from '@cap-collectif/ui'
import { pxToRem } from '@shared/utils/pxToRem'
import * as React from 'react'
import IconMailjet from './IconMailjet.svg'
import IconMandrill from './IconMandrill.svg'

export type EmailingService = 'mandrill' | 'mailjet'

const SERVICES: Record<EmailingService, { label: string; logo: React.ElementType }> = {
  mandrill: { label: 'Mandrill', logo: IconMandrill },
  mailjet: { label: 'Mailjet', logo: IconMailjet },
}

type Props = {
  readonly id: string
  readonly name: string
  readonly value: string
  readonly service: EmailingService
  readonly checked: boolean
  readonly onChange: () => void
  readonly children?: React.ReactNode
}

/**
 * Radio button of an emailing service, labelled by the service logo.
 */
const ServiceRadioCard: React.FC<Props> = ({ id, name, value, service, checked, onChange, children }) => {
  const { label, logo } = SERVICES[service]

  return (
    <Flex
      className="cap-service-radio-card"
      direction="row"
      align="center"
      justify="space-between"
      px="lg"
      py="xl"
      border="normal"
      borderRadius="normal"
      borderColor={checked ? 'blue.200' : 'gray.200'}
      bg={checked ? 'blue.100' : 'white'}
      flex={1}
    >
      <Radio id={id} name={name} value={value} checked={checked} onChange={onChange} aria-label={label}>
        <Box as={logo} className="cap-service-radio-card-logo" width={pxToRem(100)} height={pxToRem(30)} aria-hidden />
      </Radio>
      {children}
    </Flex>
  )
}

export default ServiceRadioCard
