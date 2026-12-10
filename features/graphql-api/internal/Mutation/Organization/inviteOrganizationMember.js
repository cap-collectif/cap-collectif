/* eslint-env jest */
import '../../../_setupDB'

const InviteOrganizationMember = /* GraphQL */ `
  mutation InviteOrganizationMember($input: InviteOrganizationMemberInput!) {
    inviteOrganizationMember(input: $input) {
      invitation {
        email
        user {
          email
        }
        role
      }
      errorCode
    }
  }
`

const input = {
  organizationId: toGlobalId('Organization', 'organization1'),
  role: 'USER',
}

const PendingInvitations = /* GraphQL */ `
  query PendingInvitations($id: ID!) {
    node(id: $id) {
      ... on Organization {
        pendingOrganizationInvitations(first: 100) {
          totalCount
          edges {
            node {
              email
              role
            }
          }
        }
      }
    }
  }
`

describe('Internal|inviteOrganizationMember mutation', () => {
  it.each(['internal', 'internal_user', 'internal_omar', 'internal_valerie'])(
    'refuses an ADMIN invitation from an unauthorized user (%s)',
    async viewer => {
      const before = await graphql(PendingInvitations, { id: input.organizationId }, 'internal_admin')
      await expect(
        graphql(
          InviteOrganizationMember,
          {
            input: {
              ...input,
              email: viewer === 'internal_user' ? 'user@test.com' : 'unauthorized-invite@example.com',
              role: 'ADMIN',
            },
          },
          viewer,
        ),
      ).rejects.toThrowError('Access denied to this field.')
      const after = await graphql(PendingInvitations, { id: input.organizationId }, 'internal_admin')
      expect(after.node.pendingOrganizationInvitations.totalCount).toBe(
        before.node.pendingOrganizationInvitations.totalCount,
      )
    },
  )

  it.each(['internal_admin', 'internal_mickael'])(
    'allows an authorized administrator to invite an ADMIN (%s)',
    async viewer => {
      const response = await graphql(
        InviteOrganizationMember,
        { input: { ...input, email: 'authorized-invite@example.com', role: 'ADMIN' } },
        viewer,
      )
      expect(response.inviteOrganizationMember.errorCode).toBeNull()
      expect(response.inviteOrganizationMember.invitation.role).toBe('ADMIN')
      const invitations = await graphql(PendingInvitations, { id: input.organizationId }, 'internal_admin')
      expect(invitations.node.pendingOrganizationInvitations.edges.map(edge => edge.node)).toContainEqual({
        email: 'authorized-invite@example.com',
        role: 'ADMIN',
      })
    },
  )
  /**
   * @jest-status non-compliant
   * @jest-reason Checks only a GraphQL response snapshot; add explicit assertions for the API contract.
   */
  it('should invite an unregistered user', async () => {
    const response = await graphql(
      InviteOrganizationMember,
      {
        input: {
          ...input,
          email: 'abc@cap-collectif.com',
        },
      },
      'internal_admin',
    )

    expect(response).toMatchSnapshot()
  })
  /**
   * @jest-status non-compliant
   * @jest-reason Checks mutation output without a failure-safe final restoration of the changed backend data;
   * the database helper runs only before each test.
   */
  it('should return USER_NOT_ONLY_ROLE_USER errorCode', async () => {
    const response = await graphql(
      InviteOrganizationMember,
      {
        input: {
          ...input,
          email: 'sfavot@cap-collectif.com',
        },
      },
      'internal_admin',
    )
    expect(response.inviteOrganizationMember.errorCode).toBe('USER_NOT_ONLY_ROLE_USER')
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks mutation output without a failure-safe final restoration of the changed backend data;
   * the database helper runs only before each test.
   */
  it('should return USER_ALREADY_INVITED errorCode', async () => {
    const response = await graphql(
      InviteOrganizationMember,
      {
        input: {
          ...input,
          organizationId: toGlobalId('Organization', 'organization2'),
          email: 'toto@cap-collectif.com',
        },
      },
      'internal_admin',
    )
    expect(response.inviteOrganizationMember.errorCode).toBe('USER_ALREADY_INVITED')
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks mutation output without a failure-safe final restoration of the changed backend data;
   * the database helper runs only before each test.
   */
  it('should return USER_ALREADY_MEMBER_OF_ANOTHER_ORGANIZATION errorCode', async () => {
    const response = await graphql(
      InviteOrganizationMember,
      {
        input: {
          ...input,
          organizationId: toGlobalId('Organization', 'organization2'),
          email: 'omar@cap-collectif.com',
        },
      },
      'internal_admin',
    )
    expect(response.inviteOrganizationMember.errorCode).toBe('USER_ALREADY_MEMBER_OF_ANOTHER_ORGANIZATION')
  })

  /**
   * @jest-status non-compliant
   * @jest-reason Checks mutation output without a failure-safe final restoration of the changed backend data;
   * the database helper runs only before each test.
   */
  it('should refuse an unknown organization', async () => {
    await expect(
      graphql(
        InviteOrganizationMember,
        {
          input: {
            ...input,
            organizationId: toGlobalId('Organization', 'notExist'),
            email: 'toto@cap-collectif.com',
          },
        },
        'internal_admin',
      ),
    ).rejects.toThrowError('Access denied to this field.')
  })
})
