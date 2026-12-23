import '../../_setupDB'

const mutation = /* GraphQL */ `
  mutation GraphQLValidation($input: CreateUserTypeInput!) {
    createUserType(input: $input) {
      userType {
        id
      }
    }
  }
`

const userTypesQuery = /* GraphQL */ `
  query GraphQLValidationUserTypes {
    userTypes {
      edges {
        node {
          id
        }
      }
    }
  }
`

/**
 * @jest-status compliant
 * @jest-reason Checks real API error serialization and verifies rejected mutations leave user types unchanged.
 */
describe('GraphQL validation errors', () => {
  it.each([
    [
      'invalid form',
      { email: 'admin@test.com', password: 'admin' },
      'This value is not valid. {"{{ value }}":"nonexistent-graphql-validation-media"}',
    ],
    ['anonymous access', null, 'Access denied to this field.'],
  ])('preserves the error contract for %s', async (_scenario, credentials, message) => {
    const before = await graphql(userTypesQuery, {}, 'internal_admin')
    const result = await rawInternalGraphql(
      mutation,
      {
        input: {
          translations: [{ name: 'Rejected user type', locale: 'FR_FR' }],
          media: 'nonexistent-graphql-validation-media',
        },
      },
      credentials,
    )

    expect(result.data).toEqual({ createUserType: null })
    expect(result.errors).toEqual([{ message, locations: [{ line: 3, column: 5 }], path: ['createUserType'] }])
    await expect(graphql(userTypesQuery, {}, 'internal_admin')).resolves.toEqual(before)
  })
})
