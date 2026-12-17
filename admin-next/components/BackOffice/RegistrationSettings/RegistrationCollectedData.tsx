import { FieldInput, FormControl } from '@cap-collectif/form'
import { Box, Button, CapUIFontWeight, CapUIIcon, Flex, Switch, Text } from '@cap-collectif/ui'
import { useAppContext } from '@components/BackOffice/AppProvider/App.context'
import { QuestionnaireStepFormQuestionnaire } from '@components/BackOffice/Steps/QuestionnaireStep/QuestionnaireStepFormQuestionnaireTab'
import * as React from 'react'
import { useFormContext } from 'react-hook-form'
import { useIntl } from 'react-intl'
import type { FormValues } from './utils'

const RegistrationCollectedData: React.FC = () => {
  const intl = useIntl()
  const { viewerSession } = useAppContext()
  const { control } = useFormContext<FormValues>()
  const [isQuestionModalOpen, setIsQuestionModalOpen] = React.useState(false)

  // Content of the « Données recueillies » accordion
  return (
    <>
      <Flex direction="column" gap="sm">
        {/* Always collected: displayed for information */}
        <Switch id="toggle-fullname" checked disabled>
          {intl.formatMessage({ id: 'global.fullname' })}
        </Switch>
        <Switch id="toggle-password" checked disabled>
          {intl.formatMessage({ id: 'registration.password' })}
        </Switch>
        <FormControl name="features.zipcode_at_register" control={control} mb={0}>
          <FieldInput type="switch" id="toggle-zipcode" name="features.zipcode_at_register" control={control}>
            {intl.formatMessage({ id: 'user.register.zipcode' })}
          </FieldInput>
        </FormControl>
        <FormControl name="features.user_type" control={control} mb={0}>
          <FieldInput type="switch" id="toggle-userType" name="features.user_type" control={control}>
            {intl.formatMessage({ id: 'registration.type' })}
          </FieldInput>
        </FormControl>
      </Flex>
      {/* The additional fields can only be saved by a super admin */}
      {viewerSession.isSuperAdmin && (
        <Box role="group" aria-labelledby="registration-settings-more-fields" mt="lg">
          <Text id="registration-settings-more-fields" fontWeight={CapUIFontWeight.Semibold} mb="xs">
            {intl.formatMessage({ id: 'more-fields' })}
          </Text>
          {/* Above the list, as in a proposal form: the conditional jumps, with their own add button, follow it */}
          <Button
            id="js-btn-create-question"
            variant="secondary"
            variantColor="primary"
            variantSize="small"
            leftIcon={CapUIIcon.Add}
            onClick={() => setIsQuestionModalOpen(true)}
            mb="sm"
          >
            {intl.formatMessage({ id: 'question_modal.create.title' })}
          </Button>
          {/* Same editor as a proposal form, whose mode offers the private option and the conditional jumps,
              without sections */}
          <QuestionnaireStepFormQuestionnaire
            proposalFormKey="registrationForm"
            openQuestionModal={isQuestionModalOpen}
            setOpenQuestionModal={setIsQuestionModalOpen}
          />
        </Box>
      )}
    </>
  )
}

export default RegistrationCollectedData
