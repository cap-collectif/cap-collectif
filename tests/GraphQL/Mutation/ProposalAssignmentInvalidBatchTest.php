<?php

declare(strict_types=1);

namespace Capco\Tests\GraphQL\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Mutation\AssignAnalystsToProposalsMutation;
use Capco\AppBundle\GraphQL\Mutation\AssignDecisionMakerToProposalsMutation;
use Capco\AppBundle\GraphQL\Mutation\AssignSupervisorToProposalsMutation;
use Capco\AppBundle\GraphQL\Mutation\RevokeAnalystsToProposalsMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\ProposalAnalysisRepository;
use Capco\AppBundle\Repository\ProposalAnalystRepository;
use Capco\AppBundle\Repository\ProposalDecisionMakerRepository;
use Capco\AppBundle\Repository\ProposalSupervisorRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/** @internal */
final class ProposalAssignmentInvalidBatchTest extends TestCase
{
    /**
     * @dataProvider invalidBatches
     *
     * @param 'assignAnalysts'|'decisionMaker'|'revokeAnalysts'|'supervisor' $kind
     */
    public function testRejectsUnresolvedBatchBeforeChangingAssignments(string $kind, string $failedType): void
    {
        $viewer = (new User())->addRole(role: 'ROLE_ADMIN');
        $analyst = new User();
        $proposal = (new Proposal())->addAnalysts(analysts: [$analyst]);
        $resolver = $this->createStub(GlobalIdResolver::class);
        $resolver->method('resolveTypeByIds')->willReturnCallback(
            static fn ($ids, $user, $type) => $type === $failedType ? null : [$proposal]
        );
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('flush');
        $publisher = $this->createMock(Publisher::class);
        $publisher->expects(self::never())->method('publish');
        $builder = $this->createStub(ConnectionBuilderInterface::class);
        $builder->method('connectionFromArray')->willReturn($this->createStub(ConnectionInterface::class));
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(true);
        $supervisorRepository = $this->createMock(ProposalSupervisorRepository::class);
        $supervisorRepository->expects(self::never())->method('deleteByProposalIds');
        $decisionRepository = $this->createMock(ProposalDecisionMakerRepository::class);
        $decisionRepository->expects(self::never())->method('deleteByProposals');
        $mutation = match ($kind) {
            'assignAnalysts' => new AssignAnalystsToProposalsMutation(globalIdResolver: $resolver, em: $em, builder: $builder, authorizationChecker: $authorization, proposalAnalysisRepository: $this->createStub(ProposalAnalysisRepository::class), publisher: $publisher),
            'revokeAnalysts' => new RevokeAnalystsToProposalsMutation(globalIdResolver: $resolver, em: $em, builder: $builder, authorizationChecker: $authorization, proposalAnalystRepository: $this->createStub(ProposalAnalystRepository::class), proposalAnalysisRepository: $this->createStub(ProposalAnalysisRepository::class), logger: new NullLogger(), publisher: $publisher),
            'supervisor' => new AssignSupervisorToProposalsMutation(globalIdResolver: $resolver, em: $em, builder: $builder, proposalSupervisorRepository: $supervisorRepository, authorizationChecker: $authorization, publisher: $publisher),
            'decisionMaker' => new AssignDecisionMakerToProposalsMutation(globalIdResolver: $resolver, em: $em, builder: $builder, authorizationChecker: $authorization, proposalDecisionMakerRepository: $decisionRepository, publisher: $publisher),
        };
        $values = ['proposalIds' => ['proposal-id'], 'analystIds' => ['analyst-id']];
        if ('SingleUser' === $failedType) {
            $values['supervisor' === $kind ? 'supervisorId' : 'decisionMakerId'] = 'missing-user';
        }
        $input = new Argument(rawArguments: ['input' => $values]);

        try {
            $mutation(input: $input, viewer: $viewer);
            self::fail('An unresolved batch must be rejected.');
        } catch (UserError $error) {
            self::assertSame('Access denied to this field.', $error->getMessage());
        }

        self::assertTrue($proposal->getAnalysts()->contains(element: $analyst));
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidBatches(): iterable
    {
        yield 'analyst assignment: proposals' => ['assignAnalysts', 'Proposal'];

        yield 'analyst assignment: analysts' => ['assignAnalysts', 'User'];

        yield 'analyst revocation: proposals' => ['revokeAnalysts', 'Proposal'];

        yield 'analyst revocation: analysts' => ['revokeAnalysts', 'User'];

        yield 'supervisor: proposals' => ['supervisor', 'Proposal'];

        yield 'decision maker: proposals' => ['decisionMaker', 'Proposal'];

        yield 'supervisor: missing user' => ['supervisor', 'SingleUser'];

        yield 'decision maker: missing user' => ['decisionMaker', 'SingleUser'];
    }

    public function testAnExplicitEmptyAnalystListStillRevokesAllAnalysts(): void
    {
        $viewer = (new User())->addRole(role: 'ROLE_ADMIN');
        $analyst = new User();
        $proposal = (new Proposal())->addAnalysts(analysts: [$analyst]);
        $resolver = $this->createStub(GlobalIdResolver::class);
        $resolver->method('resolveTypeByIds')->willReturn([$proposal]);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('flush');
        $builder = $this->createStub(ConnectionBuilderInterface::class);
        $builder->method('connectionFromArray')->willReturn($this->createStub(ConnectionInterface::class));
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(true);
        $analystRepository = $this->createStub(ProposalAnalystRepository::class);
        $analystRepository->method('findBy')->willReturn([]);
        $analysisRepository = $this->createStub(ProposalAnalysisRepository::class);
        $analysisRepository->method('findBy')->willReturn([]);
        $publisher = $this->createMock(Publisher::class);
        $publisher->expects(self::never())->method('publish');
        $mutation = new RevokeAnalystsToProposalsMutation(globalIdResolver: $resolver, em: $em, builder: $builder, authorizationChecker: $authorization, proposalAnalystRepository: $analystRepository, proposalAnalysisRepository: $analysisRepository, logger: new NullLogger(), publisher: $publisher);
        $input = new Argument(rawArguments: ['input' => ['proposalIds' => ['proposal-id'], 'analystIds' => []]]);

        $payload = $mutation(input: $input, viewer: $viewer);

        self::assertNull($payload['errorCode']);
        self::assertCount(0, $proposal->getAnalysts());
    }
}
