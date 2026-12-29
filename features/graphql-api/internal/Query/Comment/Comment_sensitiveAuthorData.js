/* eslint-env jest */

const CommentSensitiveAuthorDataQuery = /* GraphQL */ `
  query CommentSensitiveAuthorDataQuery($commentId: ID!) {
    comment: node(id: $commentId) {
      ... on Comment {
        authorEmail
        authorIp
      }
    }
  }
`

const commentId = toGlobalId('Comment', 'proposalComment6')

/**
 * @jest-status compliant
 * @jest-reason Checks sensitive comment author data through the real GraphQL API for each permitted role.
 */
describe('Internal|Comment sensitive author data', () => {
  it.each([
    ['anonymous visitor', null],
    ['regular user', { email: 'user@test.com', password: 'user' }],
    ['project administrator', { email: 'theo@cap-collectif.com', password: 'toto' }],
  ])('hides sensitive data from a %s', async (_viewer, credentials) => {
    const response = await rawInternalGraphql(CommentSensitiveAuthorDataQuery, { commentId }, credentials)

    expect(response.data.comment).toEqual({ authorEmail: null, authorIp: null })
    expect(response.extensions.warnings).toEqual(
      expect.arrayContaining([
        expect.objectContaining({ message: 'Access denied to this field.', path: ['comment', 'authorEmail'] }),
        expect.objectContaining({ message: 'Access denied to this field.', path: ['comment', 'authorIp'] }),
      ]),
    )
  })

  it('returns sensitive data to an administrator', async () => {
    await expect(graphql(CommentSensitiveAuthorDataQuery, { commentId }, 'internal_admin')).resolves.toEqual({
      comment: {
        authorEmail: 'enjoyphoenix@gmail.com',
        authorIp: '192.168.1.1',
      },
    })
  })
})
