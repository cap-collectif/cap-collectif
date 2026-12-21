import { Box, Flex, Table, Tag, Text } from '@cap-collectif/ui'
import type { GlobalSettingsListQuery } from '@relay/GlobalSettingsListQuery.graphql'
import { useFeatureFlag } from '@shared/hooks/useFeatureFlag'
import { pxToRem } from '@shared/utils/pxToRem'
import { formatCodeToLocale } from '@utils/locale-helper'
import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useLazyLoadQuery } from 'react-relay'
import GlobalSettingModal from './GlobalSettingModal'
import { getDisplayedLocale, getSettingValue } from './utils'

export const QUERY = graphql`
  query GlobalSettingsListQuery {
    globalSettings {
      id
      keyname
      type
      isEnabled
      isTranslatable
      helpText
      value
      translations {
        locale
        value
      }
    }
    globalSettingsTimezones {
      label
      value
    }
    availableLocales(includeDisabled: false) {
      code
      isDefault
      traductionKey
    }
  }
`

const VALUE_MAX_LENGTH = 128

const GlobalSettingsList: React.FC = () => {
  const intl = useIntl()
  const multilangue = useFeatureFlag('multilangue')
  const { globalSettings, globalSettingsTimezones, availableLocales } = useLazyLoadQuery<GlobalSettingsListQuery>(
    QUERY,
    {},
  )
  const displayedLocaleKey = formatCodeToLocale(getDisplayedLocale(availableLocales, intl.locale, multilangue).code)

  return (
    <Box id="global-settings-list" bg="white" p="lg" borderRadius={pxToRem(8)}>
      <Table emptyMessage={<Box />} width="100%">
        <Table.Thead>
          <Table.Tr>
            <Table.Th>{intl.formatMessage({ id: 'admin.settings.header.name' })}</Table.Th>
            <Table.Th>{intl.formatMessage({ id: 'admin.settings.header.enabled' })}</Table.Th>
            <Table.Th>{intl.formatMessage({ id: 'global.value' })}</Table.Th>
            <Table.Th display="flex" justifyContent="center" />
          </Table.Tr>
        </Table.Thead>
        <Table.Tbody>
          {globalSettings.map(setting => {
            const value = getSettingValue(setting, displayedLocaleKey)

            return (
              // SiteParameter ids are integers: a numeric rowId makes the Table re-render endlessly
              <Table.Tr
                key={setting.id}
                rowId={`global-setting-${setting.id}`}
                className="cap-global-settings-list-row"
              >
                <Table.Td>{intl.formatMessage({ id: setting.keyname })}</Table.Td>
                <Table.Td>
                  <Tag variantColor={setting.isEnabled ? 'success' : 'infoGray'}>
                    {intl.formatMessage({ id: setting.isEnabled ? 'global.yes' : 'global.no' })}
                  </Tag>
                </Table.Td>
                <Table.Td>
                  {/* Scripts can be long, often without spaces: the full value is read in the modal */}
                  <Text
                    className="cap-global-settings-list-value"
                    truncate={VALUE_MAX_LENGTH}
                    sx={{ overflowWrap: 'anywhere' }}
                  >
                    {value || '-'}
                  </Text>
                </Table.Td>
                <Table.Td>
                  <Flex justifyContent="center">
                    <GlobalSettingModal
                      setting={setting}
                      availableLocales={availableLocales}
                      timezones={globalSettingsTimezones}
                    />
                  </Flex>
                </Table.Td>
              </Table.Tr>
            )
          })}
        </Table.Tbody>
      </Table>
    </Box>
  )
}

export default GlobalSettingsList
