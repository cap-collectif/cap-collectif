/* eslint-env jest */

const IntrospectionQuery = /* GraphQL */ `
  query PublicIntrospection {
    __schema {
      types {
        name
      }
    }
  }
`

/**
 * @jest-status compliant
 * @jest-reason Checks the schema type set with stable ordering and verifies introspection is denied when disabled.
 */
describe('Public|introspection query', () => {
  it('fetch schema if enabled', async () => {
    const result = await graphql(IntrospectionQuery)
    const typeNames = result.__schema.types.map(type => type.name).sort()

    expect(typeNames).toEqual(expect.arrayContaining(['Query', 'User', 'Project']))
    expect(typeNames).toMatchSnapshot()
  })

  it('doesnt fetch schema if disabled', async () => {
    await global.resetFeatureFlags({ graphql_introspection: false })

    await expect(graphql(IntrospectionQuery)).rejects.toThrowError(
      'GraphQL introspection is not allowed, but the query contained __schema or __type',
    )
  })
})
