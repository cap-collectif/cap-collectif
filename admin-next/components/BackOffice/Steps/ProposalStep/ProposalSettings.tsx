import React from 'react'
import { FieldInput, FormControl } from '@cap-collectif/form'
import { FormLabel, Text, CapUIFontSize, Box, Flex, Switch } from '@cap-collectif/ui'
import { StepVisibilityTypeEnum } from '../CollectStep/CollectStepForm'
import { useIntl } from 'react-intl'
import { useFormContext } from 'react-hook-form'
import { graphql, useFragment } from 'react-relay'
import CollectStepImapConfig from '@components/BackOffice/Steps/CollectStep/CollectStepImapConfig'
import CollectStepImapConfigForm from '@components/BackOffice/Steps/CollectStep/CollectStepImapConfigForm'
import { ProposalSettings_step$key } from '@relay/ProposalSettings_step.graphql'
import useFeatureFlag from '@shared/hooks/useFeatureFlag'
import {
  getContributionObjectTypeTranslationKey,
  proposalStepObjectTypeOptions,
} from '@shared/constants/proposalStepObjectType'
import { useCollectStep } from '../CollectStep/CollectStepContext'

const STEP_FRAGMENT = graphql`
  fragment ProposalSettings_step on ProposalStep {
    statuses {
      id
      name
    }
    ...CollectStepImapConfigForm_collectStep
  }
`

type Props = {
  step: ProposalSettings_step$key
  canChangePriorModeration: boolean
}

const ProposalSettings: React.FC<Props> = ({ step: stepRef, canChangePriorModeration }) => {
  const step = useFragment(STEP_FRAGMENT, stepRef)
  const newVoteStep = useFeatureFlag('new_new_vote_step')
  const vocalContribution = useFeatureFlag('vocal_contribution')
  const intl = useIntl()
  const { control, setValue, watch } = useFormContext()
  const { proposalFormKey } = useCollectStep()
  const isProposalModerationEnabled = watch('isProposalModerationEnabled') ?? false
  const moderationObjectType = getContributionObjectTypeTranslationKey(watch(`${proposalFormKey}.objectType`))
  const moderationLabel = `admin.collect-step.activate-${moderationObjectType}-moderation`
  const moderationHelp = `admin.collect-step.activate-${moderationObjectType}-moderation-help`

  const sortOptions = [
    {
      label: intl.formatMessage({ id: 'global.random' }),
      value: 'RANDOM',
    },
    {
      label: intl.formatMessage({
        id: 'global.filter_f_comments',
      }),
      value: 'COMMENTS',
    },
    {
      label: intl.formatMessage({
        id: 'global.filter_f_last',
      }),
      value: 'LAST',
    },
    {
      label: intl.formatMessage({
        id: 'global.filter_f_old',
      }),
      value: 'OLD',
    },
    {
      label: intl.formatMessage({
        id: 'step.sort.votes',
      }),
      value: 'VOTES',
    },
    {
      label: intl.formatMessage({
        id: 'global.filter_f_least-votes',
      }),
      value: 'LEAST_VOTE',
    },
    {
      label: intl.formatMessage({
        id: 'global.filter_f_cheap',
      }),
      value: 'CHEAP',
    },
    {
      label: intl.formatMessage({
        id: 'global.filter_f_expensive',
      }),
      value: 'EXPENSIVE',
    },
  ]

  const objectTypeOptions = proposalStepObjectTypeOptions(intl)

  return (
    <>
      <CollectStepImapConfig>
        <CollectStepImapConfigForm step={step} />
      </CollectStepImapConfig>
      {canChangePriorModeration && (
        <Flex
          p="14px"
          my={4}
          bg="#F7F7F8"
          borderColor="#EBEBEB"
          borderRadius="0.25rem"
          borderWidth="1px"
          justifyContent="space-between"
          alignItems="center"
        >
          <Flex direction="column">
            <Text fontWeight={600}>{intl.formatMessage({ id: moderationLabel })}</Text>
            <Text>{intl.formatMessage({ id: moderationHelp })}</Text>
          </Flex>
          <Switch
            id="isProposalModerationEnabled"
            checked={isProposalModerationEnabled}
            onChange={() => setValue('isProposalModerationEnabled', !isProposalModerationEnabled)}
          />
        </Flex>
      )}
      {vocalContribution && (
        <FormControl name="isVocalContributionEnabled" control={control} mb={6}>
          <FieldInput
            id="isVocalContributionEnabled"
            name="isVocalContributionEnabled"
            control={control}
            type="checkbox"
          >
            {intl.formatMessage({ id: 'admin.step.vocal-contribution-enabled' })}
          </FieldInput>
          <Text color="gray.700" fontSize={CapUIFontSize.BodySmall}>
            {intl.formatMessage({ id: 'admin.step.vocal-contribution-enabled-help' })}
          </Text>
        </FormControl>
      )}
      <FormControl name="allowAuthorsToAddNews" control={control} mb={6}>
        <FormLabel htmlFor="allowAuthorsToAddNews" label={intl.formatMessage({ id: 'proposal-news-label' })} />
        <FieldInput id="allowAuthorsToAddNews" name="allowAuthorsToAddNews" control={control} type="checkbox">
          {intl.formatMessage({ id: 'admin.allow.proposal.news' })}
        </FieldInput>
      </FormControl>

      <Text color="gray.900" fontSize={CapUIFontSize.BodyRegular}>
        {intl.formatMessage({ id: 'author-actions-restrictions' })}
      </Text>
      <Text color="gray.700" fontSize={CapUIFontSize.BodySmall}>
        {intl.formatMessage({ id: 'proposal-author-actions-restrictions-help-text' })}
      </Text>

      <Box mb={6}>
        <FormControl name="preventProposalEdit" control={control} mb={0}>
          <FieldInput id="preventProposalEdit" name="preventProposalEdit" control={control} type="checkbox">
            {intl.formatMessage({ id: 'prevent-edit' })}
          </FieldInput>
        </FormControl>
        <FormControl name="preventProposalDelete" control={control} mb={0}>
          <FieldInput id="preventProposalDelete" name="preventProposalDelete" control={control} type="checkbox">
            {intl.formatMessage({ id: 'prevent-delete' })}
          </FieldInput>
        </FormControl>
      </Box>

      <FormControl name="stepVisibilityType" control={control} mb={6}>
        <FormLabel htmlFor="stepVisibilityType" label={intl.formatMessage({ id: 'project-visibility' })} />
        <FieldInput
          id="stepVisibilityType"
          name="stepVisibilityType"
          control={control}
          type="radio"
          choices={[
            {
              id: StepVisibilityTypeEnum.PUBLIC,
              label: `${intl.formatMessage({
                id: 'public',
              })} - (${intl.formatMessage({ id: 'everybody' })})`,
              useIdAsValue: true,
            },
            {
              id: StepVisibilityTypeEnum.RESTRICTED,
              label: `${intl.formatMessage({
                id: 'global-restricted',
              })} - (${intl.formatMessage({
                id: 'authors-and-administrators',
              })})`,
              useIdAsValue: true,
            },
          ]}
        />
      </FormControl>
      <FormControl name="defaultSort" control={control} maxWidth="256px">
        <FormLabel
          htmlFor="defaultSort"
          label={intl.formatMessage({
            id: 'admin_next.fields.step.default_sort',
          })}
        />
        <FieldInput
          id="defaultSort"
          name="defaultSort"
          control={control}
          type="select"
          options={sortOptions}
          defaultOptions
        />
      </FormControl>
      {newVoteStep && (
        <FormControl name={`${proposalFormKey}.objectType`} control={control}>
          <Box as="p" fontSize={CapUIFontSize.BodySmall}>
            {intl.formatMessage({
              id: 'proposal.step.fields.object_type.label',
            })}
          </Box>
          <FormLabel
            htmlFor={`${proposalFormKey}.objectType`}
            label={intl.formatMessage({
              id: 'proposal.step.fields.object_type.notice',
            })}
          />
          <Box maxWidth="256px">
            <FieldInput
              id={`${proposalFormKey}.objectType`}
              name={`${proposalFormKey}.objectType`}
              control={control}
              type="select"
              options={objectTypeOptions}
            />
          </Box>
        </FormControl>
      )}
      <FormControl name="defaultStatus" control={control} maxWidth="256px">
        <FormLabel
          htmlFor="defaultStatus"
          label={intl.formatMessage({
            id: 'admin.fields.step.default_status',
          })}
        />
        <FieldInput
          id="defaultStatus"
          name="defaultStatus"
          control={control}
          type="select"
          options={step.statuses.map(status => ({
            label: status.name,
            value: status.id,
          }))}
          defaultOptions
        />
      </FormControl>
    </>
  )
}

export default ProposalSettings
