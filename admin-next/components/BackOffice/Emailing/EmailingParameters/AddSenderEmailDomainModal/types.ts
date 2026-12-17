import type { SenderEmailDomainService } from '@relay/CreateSenderEmailDomainMutation.graphql'

export type AddSenderEmailDomainFormValues = {
  service: Exclude<SenderEmailDomainService, '%future added value'>
  domain: string
}
