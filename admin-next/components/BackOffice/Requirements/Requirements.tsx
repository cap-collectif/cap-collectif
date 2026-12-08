import React from 'react'
import { graphql, useFragment } from 'react-relay'
import { Box } from '@cap-collectif/ui'
import { FragmentRefs } from 'relay-runtime'
import CheckBoxRequirementsList from '@components/BackOffice/Requirements/CheckBoxRequirementsList'
import { Requirements_requirementStep$key } from '@relay/Requirements_requirementStep.graphql'
import ToggleRequirementsList from '@components/BackOffice/Requirements/ToggleRequirementsList'
import RequirementsReason from '@components/BackOffice/Requirements/RequirementsReason'
import { KeyTypeData } from 'react-relay/relay-hooks/helpers'

type Props = {
  requirementStep: Requirements_requirementStep$key
}

export type RequirementNode = {
  readonly id: string
  readonly __typename: string
  readonly ' $fragmentRefs': FragmentRefs<'RequirementItem_requirement'>
  readonly optional: boolean
  readonly label?: string | undefined
}

export type ToggleRequirement = {
  id: string
  typename: RequirementTypeName
  isChecked: boolean
  disabled: boolean
  isCollectedByFranceConnect?: boolean
  optional?: boolean
  usageNameEnabled?: boolean
  usageNameRequirementId?: string
}

const REQUIREMENT_STEP_FRAGMENT = graphql`
  fragment Requirements_requirementStep on RequirementStep {
    __typename
    requirements {
      edges {
        node {
          id
          optional
          __typename
          ... on CheckboxRequirement {
            label
          }
          ... on DataCollectedByFranceConnectRequirement {
            isCollectedByFranceConnect
          }
        }
      }
    }
    allRequirements {
      edges {
        node {
          __typename
          ... on CheckboxRequirement {
            label
          }
          ... on DataCollectedByFranceConnectRequirement {
            isCollectedByFranceConnect
          }
        }
      }
    }
  }
`

export type RequirementTypeName =
  | 'FirstnameRequirement'
  | 'LastnameRequirement'
  | 'PhoneRequirement'
  | 'DateOfBirthRequirement'
  | 'PostalAddressRequirement'
  | 'IdentificationCodeRequirement'
  | 'PhoneVerifiedRequirement'
  | 'FranceConnectRequirement'
  | 'EmailVerifiedRequirement'
  | 'ZipCodeRequirement'
  | 'SSORequirement'
  | 'ConsentPrivacyPolicyRequirement'

export type RequirementApiTypeName =
  | 'USAGE_FIRSTNAME'
  | 'USAGE_LASTNAME'
  | 'FIRSTNAME'
  | 'LASTNAME'
  | 'PHONE'
  | 'DATE_OF_BIRTH'
  | 'POSTAL_ADDRESS'
  | 'IDENTIFICATION_CODE'
  | 'PHONE_VERIFIED'
  | 'FRANCE_CONNECT'
  | 'CHECKBOX'
  | 'EMAIL_VERIFIED'
  | 'ZIP_CODE'
  | 'SSO'
  | 'CONSENT_PRIVACY_POLICY'

export type Requirement = {
  isCollectedByFranceConnect?: boolean
  isChecked?: boolean
  optional?: boolean
  usageNameEnabled?: boolean
  usageNameRequirementId?: string
  id: string
  label: string | undefined
  typename: RequirementApiTypeName
}

export const config: Record<
  RequirementTypeName,
  {
    title: string
    apiTypename: RequirementApiTypeName
    tooltip?: string
  }
> = {
  FirstnameRequirement: {
    title: 'global.requirements.first-names',
    apiTypename: 'FIRSTNAME',
  },
  LastnameRequirement: {
    title: 'global.requirements.family-name',
    apiTypename: 'LASTNAME',
  },
  PhoneRequirement: {
    title: 'filter.label_phone',
    apiTypename: 'PHONE',
  },
  PhoneVerifiedRequirement: {
    title: 'verify.number.sms',
    apiTypename: 'PHONE_VERIFIED',
  },
  DateOfBirthRequirement: {
    title: 'form.label_date_of_birth',
    apiTypename: 'DATE_OF_BIRTH',
  },
  PostalAddressRequirement: {
    title: 'admin.fields.event.address',
    apiTypename: 'POSTAL_ADDRESS',
  },
  IdentificationCodeRequirement: {
    title: 'identification_code',
    apiTypename: 'IDENTIFICATION_CODE',
  },
  FranceConnectRequirement: {
    title: 'france_connect',
    apiTypename: 'FRANCE_CONNECT',
  },
  EmailVerifiedRequirement: {
    title: 'user_email',
    apiTypename: 'EMAIL_VERIFIED',
    tooltip: 'verified-by-code-sent-by-email',
  },
  ZipCodeRequirement: {
    title: 'user.register.zipcode',
    apiTypename: 'ZIP_CODE',
  },
  SSORequirement: {
    title: 'SSO',
    apiTypename: 'SSO',
  },
  ConsentPrivacyPolicyRequirement: {
    title: 'CONSENT_PRIVACY_POLICY',
    apiTypename: 'CONSENT_PRIVACY_POLICY',
  },
}

export type RequirementsFormValues = {
  requirementsReason: string
  requirements: Array<Requirement>
}

export const getRequirementsInput = <FormValues extends RequirementsFormValues>(
  values: FormValues,
  allowOptional = true,
) => {
  const franceConnectEnabled = values.requirements.some(r => r.typename === 'FRANCE_CONNECT' && r.isChecked)
  return {
    requirementsReason: values.requirementsReason,
    requirements: values.requirements
      .filter(requirement => {
        if (requirement?.typename === 'CHECKBOX') {
          return !!requirement.label
        }
        return requirement.isChecked || (franceConnectEnabled && requirement.isCollectedByFranceConnect)
      })
      .flatMap(requirement => {
        const parent = {
          id: requirement.id,
          label: requirement.label,
          type: requirement.typename,
          optional:
            !allowOptional || (franceConnectEnabled && requirement.isCollectedByFranceConnect)
              ? false
              : requirement.optional ?? false,
        }
        if (
          !allowOptional ||
          !requirement.usageNameEnabled ||
          !['FIRSTNAME', 'LASTNAME'].includes(requirement.typename)
        )
          return [parent]
        return [
          parent,
          {
            id: requirement.usageNameRequirementId,
            label: '',
            type: requirement.typename === 'FIRSTNAME' ? ('USAGE_FIRSTNAME' as const) : ('USAGE_LASTNAME' as const),
            optional: true,
          },
        ]
      }),
  }
}

const getToggleRequirements = (step: KeyTypeData<Requirements_requirementStep$key>) => {
  const order: RequirementTypeName[] = [
    'FirstnameRequirement',
    'LastnameRequirement',
    'DateOfBirthRequirement',
    'PostalAddressRequirement',
    'ZipCodeRequirement',
    'EmailVerifiedRequirement',
    'PhoneRequirement',
    'PhoneVerifiedRequirement',
    'IdentificationCodeRequirement',
    'FranceConnectRequirement',
    'SSORequirement',
    'ConsentPrivacyPolicyRequirement',
  ]
  const allRequirements = step.allRequirements.edges
    .map(edge => edge.node)
    .sort(
      (a, b) => order.indexOf(a.__typename as RequirementTypeName) - order.indexOf(b.__typename as RequirementTypeName),
    )

  const stepRequirements =
    step?.requirements?.edges?.map(edge => edge?.node).filter((node): node is RequirementNode => !!node) ?? []

  const toggleRequirements: Array<ToggleRequirement> = allRequirements.map(requirement => {
    const typename = requirement.__typename
    const stepRequirement = stepRequirements.find(requirement => requirement.__typename === typename)
    const usageRequirement = stepRequirements.find(
      r =>
        r.__typename ===
        (typename === 'FirstnameRequirement'
          ? 'UsageFirstnameRequirement'
          : typename === 'LastnameRequirement'
          ? 'UsageLastnameRequirement'
          : ''),
    )
    return {
      usageNameEnabled: !!usageRequirement,
      usageNameRequirementId: usageRequirement?.id,
      id: stepRequirement?.id ?? null,
      typename: typename as RequirementTypeName,
      isChecked: typename === 'ConsentPrivacyPolicyRequirement' ? true : !!stepRequirement,
      disabled: false,
      optional: stepRequirement?.optional ?? false,
      isCollectedByFranceConnect: requirement?.isCollectedByFranceConnect ?? false,
    }
  })
  return toggleRequirements
}

export const getDefaultRequirements = (step: KeyTypeData<Requirements_requirementStep$key>) => {
  const toggleRequirements = getToggleRequirements(step)

  const stepRequirements =
    step?.requirements?.edges?.map(edge => edge?.node).filter((node): node is RequirementNode => !!node) ?? []

  const defaultCheckBoxRequirements = stepRequirements
    .filter(requirement => requirement.__typename === 'CheckboxRequirement')
    .map(({ id, label, optional }) => {
      return {
        id,
        label: label ?? '',
        typename: 'CHECKBOX' as RequirementApiTypeName,
        optional,
      }
    })

  const defaultRequirements = toggleRequirements
    .map(requirement => {
      return {
        id: requirement.id,
        label: '',
        typename: config[requirement.typename].apiTypename,
        isCollectedByFranceConnect: requirement.isCollectedByFranceConnect,
        isChecked: requirement.isChecked,
        optional: requirement.optional,
        usageNameEnabled: requirement.usageNameEnabled,
        usageNameRequirementId: requirement.usageNameRequirementId,
      }
    })
    // @ts-ignore
    .concat(defaultCheckBoxRequirements)

  return defaultRequirements
}

const Requirements: React.FC<Props> = ({ requirementStep: requirementStepRef }) => {
  const step = useFragment<Requirements_requirementStep$key>(REQUIREMENT_STEP_FRAGMENT, requirementStepRef)

  const toggleRequirements = getToggleRequirements(step)

  const isCollectStep = step.__typename === 'CollectStep'

  return (
    <Box>
      {step.__typename === 'ConsultationStep' && <RequirementsReason />}
      <ToggleRequirementsList
        toggleRequirements={toggleRequirements}
        isCollectStep={isCollectStep}
        allowOptional={step.__typename !== 'ConsultationStep'}
      />
      <CheckBoxRequirementsList allowOptional={step.__typename !== 'ConsultationStep'} />
    </Box>
  )
}

export default Requirements
