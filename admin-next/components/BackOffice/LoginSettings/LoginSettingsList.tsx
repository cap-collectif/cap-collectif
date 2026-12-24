import * as React from 'react'
import { useIntl } from 'react-intl'
import { graphql, useLazyLoadQuery } from 'react-relay'
import { Box, ButtonQuickAction, CapUIIcon, CapUIIconSize, Flex, Table, Tag } from '@cap-collectif/ui'
import type { LoginSettingsListQuery } from '@relay/LoginSettingsListQuery.graphql'
import LoginSettingModal from './LoginSettingModal'

export const QUERY = graphql`
  query LoginSettingsListQuery {
    loginSettings {
      id
      keyname
      value
      isEnabled
      translations {
        id
        locale
        value
      }
    }
    availableLocales(includeDisabled: false) {
      id
      code
      isDefault
      traductionKey
    }
  }
`

const LoginSettingsList: React.FC = () => {
  const intl = useIntl()
  const { loginSettings, availableLocales } = useLazyLoadQuery<LoginSettingsListQuery>(QUERY, {})

  return (
    <Box bg="white" p="lg" borderRadius="accordion">
      <Table emptyMessage={<Box />} width="100%">
        <Table.Thead>
          <Table.Tr>
            <Table.Th>{intl.formatMessage({ id: 'admin.settings.header.name' })}</Table.Th>
            <Table.Th>{intl.formatMessage({ id: 'admin.settings.header.enabled' })}</Table.Th>
            <Table.Th>{intl.formatMessage({ id: 'global.value' })}</Table.Th>
            <Table.Th id="login-settings-list-actions-header" width="10%" />
          </Table.Tr>
        </Table.Thead>
        <Table.Tbody>
          {loginSettings.map((siteParameter, index) => (
            <Table.Tr key={siteParameter.id} rowId={siteParameter.id} bg={index % 2 === 0 ? 'white' : 'gray.50'}>
              <Table.Td>{intl.formatMessage({ id: siteParameter.keyname })}</Table.Td>
              <Table.Td>
                <Tag variantColor={siteParameter.isEnabled ? 'success' : 'infoGray'}>
                  {intl.formatMessage({ id: siteParameter.isEnabled ? 'global.yes' : 'global.no' })}
                </Tag>
              </Table.Td>
              <Table.Td>{siteParameter.value}</Table.Td>
              <Table.Td>
                <Flex className="cap-login-settings-list-actions" justify="center">
                  <LoginSettingModal
                    siteParameter={siteParameter}
                    availableLocales={availableLocales}
                    disclosure={
                      <ButtonQuickAction
                        icon={CapUIIcon.Pencil}
                        size={CapUIIconSize.Md}
                        variantColor="hierarchy"
                        label={intl.formatMessage({ id: 'global.edit' })}
                      />
                    }
                  />
                </Flex>
              </Table.Td>
            </Table.Tr>
          ))}
        </Table.Tbody>
      </Table>
    </Box>
  )
}

export default LoginSettingsList
