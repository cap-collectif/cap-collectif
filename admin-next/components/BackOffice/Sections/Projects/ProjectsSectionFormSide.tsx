import { FieldInput, FormControl, Select } from '@cap-collectif/form'
import { Accordion, CapUIAccordionSize, Flex, FormLabel } from '@cap-collectif/ui'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import { ProjectsSectionFormValues } from './utils'

export type Locale = {
  readonly code: string
  readonly isDefault: boolean
  readonly traductionKey: string
}

type Props = {
  availableLocales: ReadonlyArray<Locale>
  currentLocale: string
  setCurrentLocale: (locale: string) => void
}

const ProjectsSectionFormSide: React.FC<Props> = ({ availableLocales, currentLocale, setCurrentLocale }) => {
  const intl = useIntl()
  const { control } = useFormContext<ProjectsSectionFormValues>()
  const multilangue = useFeatureFlag('multilangue')

  return (
    <Accordion
      allowMultiple
      size={CapUIAccordionSize.md}
      sx={{ '.cap-accordion__button p': { fontWeight: 600 } }}
      defaultAccordion={['publication']}
      color="white"
    >
      <Accordion.Item id="publication">
        <Accordion.Button>{intl.formatMessage({ id: 'global.publication' })}</Accordion.Button>
        <Accordion.Panel>
          <FormControl name="enabled" control={control}>
            <FormLabel htmlFor="enabled" label={intl.formatMessage({ id: 'global.published' })} />
            <FieldInput type="switch" id="enabled" name="enabled" control={control} />
          </FormControl>
        </Accordion.Panel>
      </Accordion.Item>

      {multilangue && (
        <Accordion.Item id="multilingual">
          <Accordion.Button>{intl.formatMessage({ id: 'capco.module.multilangue' })}</Accordion.Button>
          <Accordion.Panel>
            {/* Outside FormControl (no react-hook-form field), so the label/field spacing is set by hand */}
            <Flex direction="column" spacing="xxs">
              <FormLabel label={intl.formatMessage({ id: 'global.current-content-language' })} />
              {/* Display state of the page, not a submitted value: driven by hand, outside react-hook-form */}
              <Select
                options={availableLocales.map(locale => ({
                  value: locale.code,
                  label: intl.formatMessage({ id: locale.traductionKey }),
                }))}
                value={currentLocale}
                onChange={value => {
                  const locale = availableLocales.find(({ code }) => code === value)
                  if (locale) setCurrentLocale(locale.code)
                }}
              />
            </Flex>
          </Accordion.Panel>
        </Accordion.Item>
      )}
    </Accordion>
  )
}

export default ProjectsSectionFormSide
