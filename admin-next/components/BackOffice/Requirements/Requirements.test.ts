import { getRequirementsInput, RequirementsFormValues } from './Requirements'

const values: RequirementsFormValues = {
  requirementsReason: '',
  requirements: [
    { id: 'name', typename: 'FIRSTNAME', label: '', isChecked: true, optional: true, usageNameEnabled: true },
    { id: 'checkbox', typename: 'CHECKBOX', label: 'Accept', optional: true },
  ],
}

it('sends only mandatory requirements when optional information is disabled', () => {
  expect(getRequirementsInput(values, false).requirements).toEqual([
    { id: 'name', type: 'FIRSTNAME', label: '', optional: false },
    { id: 'checkbox', type: 'CHECKBOX', label: 'Accept', optional: false },
  ])
})

it('preserves optional requirements and usage names for other steps', () => {
  expect(getRequirementsInput(values).requirements.map(({ type, optional }) => ({ type, optional }))).toEqual([
    { type: 'FIRSTNAME', optional: true },
    { type: 'USAGE_FIRSTNAME', optional: true },
    { type: 'CHECKBOX', optional: true },
  ])
})
