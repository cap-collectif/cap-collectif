<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\Tests\IdentityWebTestCase;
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
 * @phpunit-reason Exercises HTTP outcomes and real domain data with transactional cleanup; replaces only external boundaries.
 */
final class DeleteAccountMutationTest extends IdentityWebTestCase
{
    public function testAccountAnonymizationKeepsAssociatedContent(): void
    {
        $user = $this->account();
        $id = $user->getId();
        $email = $user->getEmail();
        $neighbor = $this->account();
        $neighborId = $neighbor->getId();
        $neighborEmail = $neighbor->getEmail();
        $proposal = (new Proposal())->setProposalForm(proposalForm: $this->em->getRepository(ProposalForm::class)->findOneBy(criteria: []))->setAuthor(author: $user)->setTitle(title: 'Associated content')->setBody(body: 'Retained body');
        $this->em->persist($proposal);
        $this->em->flush();
        $proposalId = $proposal->getId();
        $this->login(email: $email);
        $result = $this->graphql(query: 'mutation($input: DeleteAccountInput!) { deleteAccount(input: $input) { userId errorCode } }', variables: ['input' => ['type' => 'SOFT']])['deleteAccount'];
        self::assertNull($result['errorCode']);
        self::assertSame(GlobalId::toGlobalId(type: 'User', id: $id), $result['userId']);
        $persisted = $this->reload(id: $id);
        self::assertNotSame($email, $persisted->getEmail());
        self::assertNotNull($persisted->getDeletedAccountAt());
        self::assertSame('global.user.anonymized', $persisted->getUsername());
        self::assertSame('global.user.anonymized', $persisted->getUsernameCanonical());
        $proposal = $this->em->find(className: Proposal::class, id: $proposalId);
        self::assertSame('Associated content', $proposal->getTitle());
        self::assertSame('Retained body', $proposal->getBody());
        self::assertSame($id, $proposal->getAuthor()->getId());
        $neighbor = $this->reload(id: $neighborId);
        self::assertSame($neighborEmail, $neighbor->getEmail());
        self::assertNull($neighbor->getDeletedAccountAt());
        $this->assertViewer(authenticated: false);
    }

    /** @dataProvider refusedDeletions */
    public function testRefusedDeletionPreservesTheProtectedAccount(bool $missing, string $type): void
    {
        $admin = $this->account()->addRole(role: 'ROLE_ADMIN');
        $target = $this->account()->addRole(role: 'ROLE_SUPER_ADMIN');
        $id = $target->getId();
        $email = $target->getEmail();
        $this->em->flush();
        $this->login(email: $admin->getEmail());
        $query = 'mutation($input: DeleteAccountInput!) { deleteAccount(input: $input) { userId errorCode } }';
        $input = ['type' => $type, 'userId' => GlobalId::toGlobalId(type: 'User', id: $missing ? 'missing' : $id)];
        if ($missing) {
            $result = $this->graphResponse(query: $query, variables: ['input' => $input]);
            self::assertSame('Can not find this userId !', $result['errors'][0]['message']);
        } else {
            $result = $this->graphql(query: $query, variables: ['input' => $input])['deleteAccount'];
            self::assertSame('CANNOT_DELETE_SUPER_ADMIN', $result['errorCode']);
            self::assertSame(GlobalId::toGlobalId(type: 'User', id: $id), $result['userId']);
        }
        $persisted = $this->reload(id: $id);
        self::assertSame($email, $persisted->getEmail());
        self::assertNull($persisted->getDeletedAccountAt());
    }

    /** @return iterable<string, array{bool, string}> */
    public static function refusedDeletions(): iterable
    {
        yield 'super administrator is protected from anonymization' => [false, 'SOFT'];

        yield 'super administrator is protected from content erasure' => [false, 'HARD'];

        yield 'missing account for anonymization' => [true, 'SOFT'];

        yield 'missing account for content erasure' => [true, 'HARD'];
    }

    /** @dataProvider anonymizationTypes */
    public function testSuperAdminCanAnonymizeAnotherSuperAdminAccount(string $type): void
    {
        $viewer = $this->account()->addRole(role: 'ROLE_SUPER_ADMIN');
        $viewerId = $viewer->getId();
        $viewerEmail = $viewer->getEmail();
        $target = $this->account()->addRole(role: 'ROLE_SUPER_ADMIN');
        $targetId = $target->getId();
        $targetEmail = $target->getEmail();
        $openForm = $this->em->find(className: ProposalForm::class, id: 'proposalForm1');
        self::assertNotNull($openForm);
        $openForm->getStep()->setTimeless(timeless: true)->setIsEnabled(isEnabled: true);
        $retainedForm = (new ProposalForm())->setTitle(title: 'Retained contribution structure');
        $this->em->persist($retainedForm);
        $removable = (new Proposal())->setProposalForm(proposalForm: $openForm)->setAuthor(author: $target)->setTitle(title: 'Removable content')->setBody(body: 'Removable body');
        $retained = (new Proposal())->setProposalForm(proposalForm: $retainedForm)->setAuthor(author: $target)->setTitle(title: 'Retained structure')->setBody(body: 'Retained personal content');
        $neighbor = (new Proposal())->setProposalForm(proposalForm: $openForm)->setAuthor(author: $viewer)->setTitle(title: 'Another authors content')->setBody(body: 'Unchanged neighboring body');
        foreach ([$removable, $retained, $neighbor] as $proposal) {
            $this->em->persist($proposal);
        }
        $this->em->flush();
        $removableId = $removable->getId();
        $retainedId = $retained->getId();
        $neighborId = $neighbor->getId();
        $this->login(email: $viewerEmail);

        $result = $this->graphql(query: 'mutation($input: DeleteAccountInput!) { deleteAccount(input: $input) { userId errorCode } }', variables: ['input' => ['type' => $type, 'userId' => GlobalId::toGlobalId(type: 'User', id: $targetId)]])['deleteAccount'];

        self::assertNull($result['errorCode']);
        self::assertSame(GlobalId::toGlobalId(type: 'User', id: $targetId), $result['userId']);
        $target = $this->reload(id: $targetId);
        self::assertNotSame($targetEmail, $target->getEmail());
        self::assertNotNull($target->getDeletedAccountAt());
        $viewer = $this->reload(id: $viewerId);
        self::assertSame($viewerEmail, $viewer->getEmail());
        self::assertNull($viewer->getDeletedAccountAt());
        $removable = $this->em->find(className: Proposal::class, id: $removableId);
        $retained = $this->em->find(className: Proposal::class, id: $retainedId);
        self::assertNotNull($retained);
        self::assertSame($targetId, $retained->getAuthor()->getId());
        if ('HARD' === $type) {
            self::assertNull($removable?->getId(), 'Removable content must no longer exist in SQL.');
            self::assertSame('deleted-title', $retained->getTitle());
            self::assertSame('deleted-content-by-author', $retained->getBody());
        } else {
            self::assertNotNull($removable);
            self::assertSame('Removable content', $removable->getTitle());
            self::assertSame('Removable body', $removable->getBody());
            self::assertSame('Retained structure', $retained->getTitle());
            self::assertSame('Retained personal content', $retained->getBody());
        }
        $neighbor = $this->em->find(className: Proposal::class, id: $neighborId);
        self::assertNotNull($neighbor);
        self::assertSame('Another authors content', $neighbor->getTitle());
        self::assertSame('Unchanged neighboring body', $neighbor->getBody());
        self::assertSame($viewerId, $neighbor->getAuthor()->getId());
        $this->assertViewer(authenticated: true, userId: $viewerId);
    }

    /** @return iterable<string, array{string}> */
    public static function anonymizationTypes(): iterable
    {
        yield 'account anonymization' => ['SOFT'];

        yield 'account anonymization with content erasure' => ['HARD'];
    }
}
