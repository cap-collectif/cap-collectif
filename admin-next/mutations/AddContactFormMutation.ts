import { graphql } from 'react-relay'
import { GraphQLTaggedNode } from 'relay-runtime'
import type {
  AddContactFormMutation,
  AddContactFormMutation$data,
  AddContactFormMutation$variables,
} from '@relay/AddContactFormMutation.graphql'
import { environment } from '@utils/relay-environement'
import commitMutation from './commitMutation'

const mutation = graphql`
  mutation AddContactFormMutation($input: AddContactFormInput!) {
    addContactForm(input: $input) {
      contactForm {
        id
        email
        bodyUsingJoditWysiwyg
        confidentialityUsingJoditWysiwyg
        translations {
          locale
          title
          body
          confidentiality
        }
      }
    }
  }
` as GraphQLTaggedNode

const commit = (variables: AddContactFormMutation$variables): Promise<AddContactFormMutation$data> =>
  commitMutation<AddContactFormMutation>(environment, {
    mutation,
    variables,
    // `contactForms` is a plain list on Query, not a connection: append the created form to it
    updater: store => {
      const contactForm = store.getRootField('addContactForm')?.getLinkedRecord('contactForm')
      if (!contactForm) return
      const root = store.getRoot()
      const contactForms = root.getLinkedRecords('contactForms') ?? []
      root.setLinkedRecords([...contactForms, contactForm], 'contactForms')
    },
  })

export default { commit }
