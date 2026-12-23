/* eslint-env jest */
import '../../../../_setupDB'

const UpdateProfilePersonalDataMutation = /* GraphQL*/ `
    mutation UpdateProfilePersonalDataMutation($input: UpdateProfilePersonalDataInput!) {
        updateProfilePersonalData(input: $input) {
            user {
                firstname
                lastname
                username
                zipCode
                postalAddress {
                  formatted
                }
                phone
                phoneConfirmed
                gender
                dateOfBirth
                birthPlace
                media {
                    id
                    name
                    url
                }
                consentPrivacyPolicy
            }
            errorCode
        }
    }
`

const input = {
  firstname: 'firstname',
  lastname: 'lastname',
  username: 'username',
  postalAddress: null,
  address: null,
  address2: null,
  city: null,
  zipCode: null,
  phone: '+33611111111',
  gender: null,
  dateOfBirth: null,
  birthPlace: 'East blue',
  media: 'ProfilePicAgui',
  consentPrivacyPolicy: true,
}

const PhoneConfirmationQuery = /* GraphQL */ `
  query PhoneConfirmationQuery($userId: ID!) {
    viewer {
      phone
      phoneConfirmed
    }
    node(id: $userId) {
      ... on User {
        phone
        phoneConfirmed
      }
    }
  }
`

describe('mutations.updateProfilePersonalData', () => {
  /**
   * @jest-status compliant
   * @jest-reason Checks the persisted phone verification of both accounts after a super admin updates another user.
   */
  it.each([
    ['changes', '+33612345678', '+33612345678', false],
    ['clears with null', null, null, false],
    ['clears with an empty string', '', null, false],
    ['keeps', '+33635492871', '+33635492871', true],
  ])(
    '%s another user’s phone without changing the super admin’s confirmation',
    async (_action, phone, expectedPhone, confirmed) => {
      // Both user5 and the sfavot super admin have confirmed phones in the test fixtures.
      const userId = 'VXNlcjp1c2VyNQ=='
      const before = await graphql(PhoneConfirmationQuery, { userId }, 'internal_sfavot')
      expect(before.viewer.phoneConfirmed).toBe(true)
      expect(before.node).toEqual({ phone: '+33635492871', phoneConfirmed: true })

      const result = await graphql(UpdateProfilePersonalDataMutation, { input: { userId, phone } }, 'internal_sfavot')
      expect(result.updateProfilePersonalData.errorCode).toBeNull()
      expect(result.updateProfilePersonalData.user).toMatchObject({ phone: expectedPhone, phoneConfirmed: confirmed })

      const after = await graphql(PhoneConfirmationQuery, { userId }, 'internal_sfavot')
      expect(after.viewer).toEqual(before.viewer)
      expect(after.node).toEqual({ phone: expectedPhone, phoneConfirmed: confirmed })
    },
  )

  /**
   * @jest-status compliant
   * @jest-reason Verifies the real GraphQL input rejects direct phone verification before the mutation runs.
   */
  it('rejects direct phone confirmation', async () => {
    const response = await rawInternalGraphql(
      UpdateProfilePersonalDataMutation,
      { input: { phoneConfirmed: true } },
      { email: 'user@test.com', password: 'user' },
    )

    expect(response.errors).toEqual([
      expect.objectContaining({
        message: expect.stringContaining(
          'Field "phoneConfirmed" is not defined by type "UpdateProfilePersonalDataInput".',
        ),
      }),
    ])
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks mutation output without a failure-safe final restoration of the changed backend data;
   * the database helper runs only before each test.
   */
  it('should return PHONE_INVALID_LENGTH errorCode', async () => {
    const tooShortResponse = await graphql(
      UpdateProfilePersonalDataMutation,
      {
        input: {
          ...input,
          phone: '+33623',
        },
      },
      'internal_admin',
    )
    expect(tooShortResponse.updateProfilePersonalData.errorCode).toBe('PHONE_INVALID_LENGTH')

    const tooLongResponse = await graphql(
      UpdateProfilePersonalDataMutation,
      {
        input: {
          ...input,
          phone: '+336282323231',
        },
      },
      'internal_admin',
    )
    expect(tooLongResponse.updateProfilePersonalData.errorCode).toBe('PHONE_INVALID_LENGTH')
  })
  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('should return updated profile personal data', async () => {
    const updateProfilePersonalData = await graphql(
      UpdateProfilePersonalDataMutation,
      {
        input: {
          ...input,
        },
      },
      'internal_admin',
    )
    expect(updateProfilePersonalData).toMatchSnapshot()
  })
})
