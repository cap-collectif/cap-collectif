import React from 'react'
import { Flex, toast } from '@cap-collectif/ui'
import { useIntl } from 'react-intl'
import RequirementItem from '@components/BackOffice/Requirements/RequirementItem'
import { ToggleRequirement } from '@components/BackOffice/Requirements/Requirements'
import PhoneRequirementItem from '@components/BackOffice/Requirements/PhoneRequirementItem'

type Props = {
  toggleRequirements: Array<ToggleRequirement>
  isCollectStep: boolean
  allowOptional: boolean
}

const ToggleRequirementsList: React.FC<Props> = ({ toggleRequirements, isCollectStep, allowOptional }) => {
  const intl = useIntl()

  const isSmsVoteEnabled = toggleRequirements.some(requirement => requirement.typename === 'PhoneVerifiedRequirement')

  return (
    <>
      <Flex direction="column" spacing={4}>
        {toggleRequirements.map((requirement, index) => {
          if (requirement.typename === 'PhoneRequirement') {
            return (
              <PhoneRequirementItem
                index={index}
                id={requirement.id}
                key={requirement.typename}
                typename={requirement.typename}
                disabled={requirement.disabled}
                isSmsVoteEnabled={isSmsVoteEnabled}
              />
            )
          }

          if (requirement.typename === 'PhoneVerifiedRequirement') return null
          if (requirement.typename === 'ConsentPrivacyPolicyRequirement') return null

          return (
            <RequirementItem
              allowOptional={allowOptional}
              index={index}
              id={requirement.id}
              key={requirement.typename}
              typename={requirement.typename}
              disabled={requirement.disabled}
              onChange={
                requirement.typename === 'EmailVerifiedRequirement'
                  ? ({ isChecked }) => {
                      if (!isChecked && isCollectStep)
                        toast({
                          variant: 'warning',
                          content: intl.formatMessage({ id: 'requirements.email_disabled' }),
                        })
                    }
                  : undefined
              }
            />
          )
        })}
      </Flex>
    </>
  )
}

export default ToggleRequirementsList
