<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\Mutation\CreateProposalMutation;
use Capco\AppBundle\GraphQL\Mutation\ProposalMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Error\UserError;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Exercises the mutation business guard independently from GraphQL authorization.
 */
class ProposalMutationTest extends TestCase
{
    public function testDeferredProposalCannotChangePublicationStatusEvenWhenCalledDirectly(): void
    {
        $proposal = (new Proposal())
            ->setAuthor(author: (new User())->setConfirmationToken(confirmationToken: 'confirmation-token'))
            ->setRequiresPriorModeration(requiresPriorModeration: true)
        ;
        $resolver = $this->createMock(GlobalIdResolver::class);
        $resolver
            ->expects($this->once())
            ->method('resolve')
            ->with('proposal-id', null)
            ->willReturn($proposal)
        ;
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');

        $reflection = new \ReflectionClass(objectOrClass: ProposalMutation::class);

        /** @var ProposalMutation $mutation */
        $mutation = $reflection->newInstanceWithoutConstructor();
        $this->setInheritedProperty(mutation: $mutation, name: 'globalIdResolver', value: $resolver);
        $this->setInheritedProperty(mutation: $mutation, name: 'em', value: $em);

        $this->expectException(UserError::class);
        $this->expectExceptionMessage('admin.proposal.moderation.awaiting-email-confirmation');

        $mutation->changePublicationStatus(values: new Argument(rawArguments: ['input' => [
            'proposalId' => 'proposal-id',
            'publicationStatus' => 'PUBLISHED',
        ]]), user: null);
    }

    /**
     * @dataProvider invalidInitialModerationStatuses
     */
    public function testInitialModerationDecisionCannotUseAnUnrelatedStatus(string $publicationStatus): void
    {
        $proposal = (new Proposal())->setRequiresPriorModeration(requiresPriorModeration: true);
        $resolver = $this->createMock(GlobalIdResolver::class);
        $resolver
            ->expects($this->once())
            ->method('resolve')
            ->with('proposal-id', null)
            ->willReturn($proposal)
        ;
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');
        $em->expects($this->never())->method('transactional');

        $reflection = new \ReflectionClass(objectOrClass: ProposalMutation::class);

        /** @var ProposalMutation $mutation */
        $mutation = $reflection->newInstanceWithoutConstructor();
        $this->setInheritedProperty(mutation: $mutation, name: 'globalIdResolver', value: $resolver);
        $this->setInheritedProperty(mutation: $mutation, name: 'em', value: $em);

        $this->expectException(UserError::class);
        $this->expectExceptionMessage('admin.proposal.moderation.invalid-initial-decision');

        $mutation->changePublicationStatus(values: new Argument(rawArguments: ['input' => [
            'proposalId' => 'proposal-id',
            'publicationStatus' => $publicationStatus,
            'expectedModeratedAt' => null,
        ]]), user: null);
    }

    /** @return iterable<string, array{string}> */
    public static function invalidInitialModerationStatuses(): iterable
    {
        yield 'draft' => ['DRAFT'];

        yield 'archived' => ['ARCHIVED'];
    }

    private function setInheritedProperty(ProposalMutation $mutation, string $name, mixed $value): void
    {
        $property = new \ReflectionProperty(class: CreateProposalMutation::class, property: $name);
        $property->setValue(objectOrValue: $mutation, value: $value);
    }
}
