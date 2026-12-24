import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { Flex, FormLabel, Text, Switch, CapUIFontSize } from '@cap-collectif/ui'
import { Section } from '@ui/Section'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { useIntl } from 'react-intl'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'

const ProjectConfigFormExternal: React.FC = () => {
  const intl = useIntl()
  const external_project = useFeatureFlag('external_project')
  const [isFocus, setIsFocus] = React.useState(false)

  const { watch, setValue, control } = useFormContext()

  const isExternal = watch('isExternal')
  const externalLink = watch('externalLink')

  if (!external_project) return null

  return (
    <Flex direction="column" bg="white" borderRadius="accordion" p="lg" mt={6}>
      <Flex justify="space-between" alignItems="center" mb={isExternal ? 4 : 0}>
        <Section.Title id="project-config-external-title">
          {intl.formatMessage({ id: 'admin.fields.project.group_external' })}
        </Section.Title>
        <Switch id="isExternal" checked={isExternal} onChange={() => setValue('isExternal', !isExternal)} />
      </Flex>
      {isExternal ? (
        <Flex direction="column">
          <FormControl name="externalLink" control={control} isInvalid={isFocus ? false : !externalLink}>
            <FormLabel
              htmlFor="externalLink"
              label={intl.formatMessage({
                id: 'admin.fields.project.externalLink',
              })}
            />
            <FieldInput
              name="externalLink"
              control={control}
              type="text"
              autoFocus
              onFocus={() => setIsFocus(true)}
              onBlur={() => setIsFocus(false)}
              required={isExternal}
              placeholder="https://"
            />
          </FormControl>
          <FormControl name="externalParticipantsCount" control={control}>
            <FormLabel
              label={intl.formatMessage({
                id: 'admin.fields.project.participantsCount',
              })}
              htmlFor="externalParticipantsCount"
            >
              <Text fontSize={CapUIFontSize.BodySmall} color="gray.500">
                {intl.formatMessage({ id: 'global.optional' })}
              </Text>
            </FormLabel>
            <FieldInput width="100%" name="externalParticipantsCount" control={control} type="number" min={0} />
          </FormControl>
          <FormControl name="externalContributionsCount" control={control}>
            <FormLabel
              label={intl.formatMessage({
                id: 'project.sort.contributions_nb',
              })}
              htmlFor="externalContributionsCount"
            >
              <Text fontSize={CapUIFontSize.BodySmall} color="gray.500">
                {intl.formatMessage({ id: 'global.optional' })}
              </Text>
            </FormLabel>
            <FieldInput width="100%" name="externalContributionsCount" control={control} type="number" min={0} />
          </FormControl>
          <FormControl name="externalVotesCount" control={control}>
            <FormLabel
              label={intl.formatMessage({
                id: 'global.vote.count.label',
              })}
              htmlFor="externalVotesCount"
            >
              <Text fontSize={CapUIFontSize.BodySmall} color="gray.500">
                {intl.formatMessage({ id: 'global.optional' })}
              </Text>
            </FormLabel>
            <FieldInput width="100%" name="externalVotesCount" control={control} type="number" min={0} />
          </FormControl>
        </Flex>
      ) : null}
    </Flex>
  )
}

export default ProjectConfigFormExternal
