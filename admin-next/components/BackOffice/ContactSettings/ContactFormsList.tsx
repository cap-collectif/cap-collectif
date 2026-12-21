import { ButtonGroup, CapUIFontSize, CapUIFontWeight, Flex, ListCard, Text } from '@cap-collectif/ui'
import type { ContactFormsList_query$key } from '@relay/ContactFormsList_query.graphql'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useFragment } from 'react-relay'
import ContactFormModal from './ContactFormModal'
import DeleteContactFormModal from './DeleteContactFormModal'
import type { ConfidentialityTexts, EditableLocale } from './utils'

const FRAGMENT = graphql`
  fragment ContactFormsList_query on Query {
    contactForms {
      id
      translations {
        locale
        title
      }
      ...ContactFormModal_contactForm
    }
  }
`

type Props = {
  query: ContactFormsList_query$key
  editableLocales: ReadonlyArray<EditableLocale>
  currentLocaleKey: string
  confidentialityTexts: ConfidentialityTexts
}

const ContactFormsList: React.FC<Props> = ({
  query: queryRef,
  editableLocales,
  currentLocaleKey,
  confidentialityTexts,
}) => {
  const intl = useIntl()
  const query = useFragment(FRAGMENT, queryRef)
  // A deleted form is removed from the store (@deleteRecord) and stays in the list as null
  const contactForms = (query.contactForms ?? []).filter(Boolean)

  return (
    <Flex as="section" direction="column" gap="sm" aria-labelledby="contact-forms-list-title">
      <Flex direction="column" gap="xxs">
        <Text
          id="contact-forms-list-title"
          color="blue.800"
          fontWeight={CapUIFontWeight.Semibold}
          fontSize={CapUIFontSize.BodyLarge}
        >
          {intl.formatMessage({ id: 'proposal_form_list' })}
        </Text>
        <Text color="gray.600">{intl.formatMessage({ id: 'forms-list-helptext' })}</Text>
      </Flex>
      {contactForms.length > 0 ? (
        <ListCard>
          {contactForms.map(contactForm => {
            const title =
              contactForm.translations.find(translation => translation.locale === currentLocaleKey)?.title ||
              intl.formatMessage({ id: 'translation-not-available' })

            return (
              <ListCard.Item key={contactForm.id}>
                <ListCard.Item.Label>{title}</ListCard.Item.Label>
                <ButtonGroup>
                  <ContactFormModal
                    contactForm={contactForm}
                    title={title}
                    editableLocales={editableLocales}
                    initialLocaleKey={currentLocaleKey}
                    confidentialityTexts={confidentialityTexts}
                  />
                  <DeleteContactFormModal contactFormId={contactForm.id} title={title} />
                </ButtonGroup>
              </ListCard.Item>
            )
          })}
        </ListCard>
      ) : (
        <Text>{intl.formatMessage({ id: 'admin.fields.step.no_proposal_form' })}</Text>
      )}
      <Flex>
        <ContactFormModal
          contactForm={null}
          editableLocales={editableLocales}
          initialLocaleKey={currentLocaleKey}
          confidentialityTexts={confidentialityTexts}
        />
      </Flex>
    </Flex>
  )
}

export default ContactFormsList
