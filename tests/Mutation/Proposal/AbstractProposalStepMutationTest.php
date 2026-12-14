<?php

namespace Capco\Tests\Mutation\Proposal;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Mutation\Proposal\AbstractProposalStepMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\SelectionRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use PHPUnit\Framework\TestCase;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Verifies the proposal-selection boundary through the protected domain operation.
 */
final class AbstractProposalStepMutationTest extends TestCase
{
    public function testProposalAwaitingEmailConfirmationCannotEnterASelectionStep(): void
    {
        $proposal = (new Proposal())
            ->setAuthor(author: (new User())->setConfirmationToken(confirmationToken: 'confirmation-token'))
            ->setRequiresPriorModeration(requiresPriorModeration: true)
        ;
        $globalIdResolver = $this->createMock(GlobalIdResolver::class);
        $globalIdResolver->method('resolve')->willReturn($proposal);

        $mutation = new class(entityManager: $this->createMock(EntityManagerInterface::class), globalIdResolver: $globalIdResolver, selectionRepository: $this->createMock(SelectionRepository::class), connectionBuilder: $this->createMock(ConnectionBuilderInterface::class), publisher: $this->createMock(Publisher::class), indexer: $this->createMock(Indexer::class), authorizationChecker: $this->createMock(AuthorizationCheckerInterface::class)) extends AbstractProposalStepMutation {
            /**
             * @param array<int, string> $proposalIds
             *
             * @return array<string, Proposal>
             */
            public function resolveProposals(array $proposalIds, User $viewer): array
            {
                return $this->getProposals(ids: $proposalIds, user: $viewer);
            }
        };

        $this->expectException(UserError::class);
        $this->expectExceptionMessage('NO_VALID_PROPOSAL');
        $mutation->resolveProposals(proposalIds: ['proposal-id'], viewer: new User());
    }
}
