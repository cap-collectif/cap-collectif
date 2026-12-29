<?php

namespace Capco\Tests\GraphQL\Resolver\User;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationMember;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalCollectVote;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\Tests\IdentityWebTestCase;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;

/**
 * @internal
 *
 * @runTestsInSeparateProcesses
 *
 * @preserveGlobalState disabled
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the GraphQL authorization boundary against a private vote persisted in a rolled-back transaction.
 */
final class UserProposalVotesAccessTest extends IdentityWebTestCase
{
    /** @dataProvider viewers */
    public function testProposalVotesAreVisibleOnlyToTheirAuthorAndAdministrators(string $viewer, bool $allowed): void
    {
        $author = $this->account();
        $step = $this->em->find(className: CollectStep::class, id: 'collectstep1');
        self::assertInstanceOf(CollectStep::class, $step);
        $proposal = (new Proposal())
            ->setAuthor(author: $author)
            ->setTitle(title: 'Private vote proposal')
            ->setProposalForm(proposalForm: $step->getProposalForm())
            ->setDraft(draft: false)
            ->setPublishedAt(publishedAt: new \DateTime(datetime: '2026-12-16 12:00:00'))
        ;
        $vote = (new ProposalCollectVote())
            ->setCollectStep(collectStep: $step)
            ->setPrivate(private: true)
            ->setProposal(proposal: $proposal)
            ->setPublishedAt(publishedAt: new \DateTime(datetime: '2026-12-16 12:00:00'))
            ->setUser(author: $author)
        ;
        $this->em->persist($proposal);
        $this->em->persist($vote);
        $this->em->flush();
        $organizationMember = null;
        if ('organization member' === $viewer) {
            $organizationMember = $this->createOrganizationMember(author: $author);
        }
        $this->loginViewer(viewer: $viewer, author: $author, organizationMember: $organizationMember);

        $response = $this->graphResponse(query: <<<'GRAPHQL'
            query ($user: ID!, $step: ID!) {
                node(id: $user) {
                    ... on User {
                        proposalVotes(first: 1, stepId: $step) {
                            totalCount
                            edges { node { id } }
                        }
                    }
                }
            }
            GRAPHQL, variables: [
            'user' => GlobalId::toGlobalId(type: 'User', id: $author->getId()),
            'step' => GlobalId::toGlobalId(type: 'CollectStep', id: $step->getId()),
        ]);

        self::assertArrayNotHasKey('errors', $response);
        self::assertArrayHasKey('data', $response);
        $result = $response['data'];

        if (!$allowed) {
            $warning = $response['extensions']['warnings'][0] ?? null;
            self::assertNotNull($warning, 'Expected an access denial for User.proposalVotes.');
            self::assertSame('Access denied to this field.', $warning['message']);
            self::assertSame(['node', 'proposalVotes'], $warning['path']);
            self::assertNull($result['node']);

            return;
        }

        self::assertSame(1, $result['node']['proposalVotes']['totalCount']);
        self::assertSame((string) $vote->getId(), $result['node']['proposalVotes']['edges'][0]['node']['id']);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function viewers(): iterable
    {
        yield 'anonymous' => ['anonymous', false];

        yield 'unrelated account' => ['other', false];

        yield 'organization member' => ['organization member', false];

        yield 'project administrator' => ['project administrator', false];

        yield 'author' => ['author', true];

        yield 'administrator' => ['administrator', true];

        yield 'super administrator' => ['super administrator', true];
    }

    private function loginViewer(string $viewer, User $author, ?User $organizationMember): void
    {
        if ('anonymous' === $viewer) {
            return;
        }

        $account = $author;
        if ('organization member' === $viewer) {
            self::assertInstanceOf(User::class, $organizationMember);
            $account = $organizationMember;
        } elseif ('author' !== $viewer) {
            $account = $this->account();
        }
        $roles = [
            'project administrator' => 'ROLE_PROJECT_ADMIN',
            'administrator' => 'ROLE_ADMIN',
            'super administrator' => 'ROLE_SUPER_ADMIN',
        ];
        if (isset($roles[$viewer])) {
            $account->addRole(role: $roles[$viewer]);
            $this->em->flush();
        }

        $this->login(email: $account->getEmail());
    }

    private function createOrganizationMember(User $author): User
    {
        $organization = (new Organization())
            ->setEmail(email: $this->uniqueEmail())
            ->setTitle(title: 'Private vote organization')
        ;
        $member = $this->account();
        foreach ([$author, $member] as $user) {
            $this->em->persist((new OrganizationMember())
                ->setOrganization(organization: $organization)
                ->setRole(role: 'user')
                ->setUser(user: $user));
        }
        $this->em->persist($organization);
        $this->em->flush();

        return $member;
    }
}
