<?php

declare(strict_types=1);

namespace Capco\Tests\GraphQL\Mutation;

use Capco\AppBundle\DBAL\Enum\ProposalRevisionStateType;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalRevision;
use Capco\AppBundle\Helper\RedisStorageHelper;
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
 * @phpunit-reason Checks proposal permissions after closure through GraphQL and persisted changes.
 */
final class ClosedProposalTest extends IdentityWebTestCase
{
    private const EDIT = 'mutation($input: ChangeProposalContentInput!) { changeProposalContent(input: $input) { proposal { title draft } } }';
    private const DELETE = 'mutation($input: DeleteProposalInput!) { deleteProposal(input: $input) { proposal { deletedAt access(asAdmin: true) { canDelete } } } }';

    /**
     * @dataProvider deletionCases
     */
    public function testDeletionAfterClosure(string $viewerId, bool $ownProposal, bool $asAdmin, bool $allowed, bool $unconfirmedDraft = false): void
    {
        $counters = $this->createMock(RedisStorageHelper::class);
        $counters->expects(self::exactly($allowed ? 1 : 0))->method('recomputeUserCounters');
        self::getContainer()->set(id: RedisStorageHelper::class, service: $counters);
        $viewer = $this->em->find(className: User::class, id: $viewerId);
        $proposal = $this->closedProposal();
        $author = $ownProposal ? $viewer : $this->em->find(className: User::class, id: 'userIan');
        $proposal->setContributor(contributor: $author);
        if ($unconfirmedDraft) {
            $author->setConfirmationToken(confirmationToken: 'unconfirmed');
            $proposal->setDraft(draft: true);
            $proposal->setRequiresPriorModeration(requiresPriorModeration: true);
        }
        $this->em->flush();
        $this->browser->loginUser(user: $viewer);
        $id = $proposal->getId();
        $input = ['proposalId' => GlobalId::toGlobalId(type: 'Proposal', id: $id)];
        if ($asAdmin) {
            $input['asAdmin'] = true;
            $data = $this->graphql(query: <<<'GRAPHQL'
                query ProposalDeletion($id: ID!) {
                    node(id: $id) {
                        ... on Proposal { adminAccess: access(asAdmin: true) { canDelete } }
                    }
                }
                GRAPHQL, variables: ['id' => $input['proposalId']]);
            self::assertSame($allowed, $data['node']['adminAccess']['canDelete']);
        }

        $response = $this->graphResponse(query: self::DELETE, variables: ['input' => $input]);

        $connection = $this->em->getConnection();
        $deletedAt = $connection->fetchOne(query: 'SELECT deleted_at FROM proposal WHERE id = ?', params: [$id]);
        if (!$allowed) {
            self::assertSame("Can't delete proposal", $response['errors'][0]['message']);
            self::assertNull($deletedAt);

            return;
        }

        self::assertArrayNotHasKey('errors', $response);
        self::assertNotNull($response['data']['deleteProposal']['proposal']['deletedAt']);
        self::assertFalse($response['data']['deleteProposal']['proposal']['access']['canDelete']);
        self::assertIsString($deletedAt);

        $this->em->clear();
        $retry = $this->graphResponse(query: self::DELETE, variables: ['input' => $input]);

        self::assertSame($deletedAt, $connection->fetchOne(query: 'SELECT deleted_at FROM proposal WHERE id = ?', params: [$id]));
        self::assertSame("Can't delete proposal", $retry['errors'][0]['message']);
        self::assertSame(['proposal.delete'], array_column(array: $this->messages, column_key: 'type'));
    }

    /** @return iterable<string, array{0: string, 1: bool, 2: bool, 3: bool, 4?: bool}> */
    public static function deletionCases(): iterable
    {
        yield 'admin own proposal in back office' => ['userAdmin', true, true, true];

        yield 'admin other proposal in back office' => ['userAdmin', false, true, true];

        yield 'admin draft awaiting confirmation' => ['userAdmin', false, true, false, true];

        yield 'super admin using existing deletion rights' => ['user1', false, false, true];

        yield 'admin own proposal in front office' => ['userAdmin', true, false, false];

        yield 'admin other proposal in front office' => ['userAdmin', false, false, false];

        yield 'author requesting admin privileges' => ['userIan', true, true, false];
    }

    public function testAdminCanEditOwnProposalAfterClosure(): void
    {
        $this->setFeatureFlags(overrides: ['proposal_revisions' => true]);
        $admin = $this->em->find(className: User::class, id: 'userAdmin');
        $proposal = $this->closedProposal();
        $proposal->setContributor(contributor: $admin);
        $revision = $this->em->find(className: ProposalRevision::class, id: 'proposalRevision1');
        $proposal->addRevision(revision: $revision);
        $revision->setExpiresAt(expiresAt: new \DateTime(datetime: '-2 days'));
        $this->em->flush();
        $this->browser->loginUser(user: $admin);

        $data = $this->graphql(query: self::EDIT, variables: $this->edit(proposal: $proposal, title: 'Edited by admin'));

        self::assertSame('Edited by admin', $data['changeProposalContent']['proposal']['title']);
        $this->em->refresh($proposal);
        self::assertSame('Edited by admin', $proposal->getTitle());
        $this->em->refresh($revision);
        self::assertSame(ProposalRevisionStateType::EXPIRED, $revision->getState());
    }

    public function testActiveRevisionAllowsEditingButNotPublishingAClosedDraft(): void
    {
        $this->setFeatureFlags(overrides: ['proposal_revisions' => true]);
        $author = $this->em->find(className: User::class, id: 'userIan');
        $proposal = $this->closedProposal();
        $proposal->setContributor(contributor: $author);
        $proposal->setDraft(draft: true);
        $revision = $this->em->find(className: ProposalRevision::class, id: 'proposalRevision1');
        $proposal->addRevision(revision: $revision);
        $revision->setExpiresAt(expiresAt: new \DateTime(datetime: '+1 day'));
        $this->em->flush();
        $this->browser->loginUser(user: $author);
        $variables = $this->edit(proposal: $proposal, title: 'Revised draft');
        $variables['input']['draft'] = false;

        $response = $this->graphResponse(query: self::EDIT, variables: $variables);

        self::assertSame("Can't edit proposal", $response['errors'][0]['message'] ?? null);
        $this->em->refresh($proposal);
        self::assertTrue($proposal->isDraft());
        $variables['input']['draft'] = true;
        $this->graphql(query: self::EDIT, variables: $variables);
        $this->em->clear();
        $proposal = $this->em->find(className: Proposal::class, id: $proposal->getId());
        self::assertSame('Revised draft', $proposal->getTitle());
        self::assertTrue($proposal->isDraft());
    }

    public function testExpiredRevisionDoesNotAllowEditingAfterClosure(): void
    {
        $this->setFeatureFlags(overrides: ['proposal_revisions' => true]);
        $author = $this->em->find(className: User::class, id: 'userIan');
        $proposal = $this->closedProposal(id: 'proposal10');
        $proposal->setContributor(contributor: $author);
        $revision = $this->em->find(className: ProposalRevision::class, id: 'proposalRevision1');
        self::assertSame($proposal, $revision->getProposal());
        $revision->setExpiresAt(expiresAt: new \DateTime(datetime: '-2 days'));
        $this->em->flush();
        $title = $proposal->getTitle();
        $this->browser->loginUser(user: $author);

        $response = $this->graphResponse(query: self::EDIT, variables: $this->edit(proposal: $proposal, title: 'Too late'));

        self::assertSame("Can't edit proposal", $response['errors'][0]['message']);
        $this->em->refresh($proposal);
        $this->em->refresh($revision);
        self::assertSame($title, $proposal->getTitle());
        self::assertSame(ProposalRevisionStateType::EXPIRED, $revision->getState());
    }

    private function closedProposal(string $id = 'proposal1'): Proposal
    {
        $proposal = $this->em->find(className: Proposal::class, id: $id);
        $step = $proposal->getStep();
        $step->setStartAt(startAt: new \DateTime(datetime: '-2 days'));
        $step->setEndAt(endAt: new \DateTime(datetime: '-1 day'));
        $step->setPreventProposalEdit(preventProposalEdit: false);
        $step->setPreventProposalDelete(preventProposalDelete: false);

        return $proposal;
    }

    /** @return array{input: array{id: string, title: string}} */
    private function edit(Proposal $proposal, string $title): array
    {
        return ['input' => ['id' => GlobalId::toGlobalId(type: 'Proposal', id: $proposal->getId()), 'title' => $title]];
    }
}
