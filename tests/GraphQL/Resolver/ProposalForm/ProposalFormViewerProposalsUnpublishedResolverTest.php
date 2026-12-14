<?php

namespace Capco\Tests\GraphQL\Resolver\ProposalForm;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\GraphQL\ConnectionBuilder;
use Capco\AppBundle\GraphQL\ConnectionBuilderInterface;
use Capco\AppBundle\GraphQL\Resolver\ProposalForm\ProposalFormViewerProposalsUnpublishedResolver;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\UserBundle\Entity\User;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Relay\Connection\ConnectionInterface;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @phpunit-status compliant
 *
 * @phpunit-reason Defines the token-scoped anonymous contract for unpublished proposals without exposing a form-wide list.
 */
final class ProposalFormViewerProposalsUnpublishedResolverTest extends TestCase
{
    public function testConnectedViewerKeepsTheirUnpublishedProposals(): void
    {
        $form = new ProposalForm();
        $viewer = new User();
        $proposal = new Proposal();
        $repository = $this->createMock(ProposalRepository::class);
        $repository->expects(self::once())
            ->method('getUnpublishedByFormAndAuthor')
            ->with($form, $viewer)
            ->willReturn([$proposal])
        ;

        $connection = $this->connectionFor(proposals: [$proposal]);
        $builder = $this->createMock(ConnectionBuilderInterface::class);
        $builder->expects(self::once())->method('connectionFromArray')->with([$proposal], self::isInstanceOf(Argument::class))->willReturn($connection);

        $result = (new ProposalFormViewerProposalsUnpublishedResolver(proposalRepo: $repository, builder: $builder))(form: $form, args: new Argument(rawArguments: []), viewer: $viewer);

        self::assertSame($connection, $result);
    }

    public function testAnonymousViewerWithoutTokenGetsAnEmptyConnection(): void
    {
        $repository = $this->createMock(ProposalRepository::class);
        $repository->expects(self::never())->method('getUnpublishedByFormAndAuthor');
        $connection = $this->connectionFor(proposals: []);
        $builder = $this->createMock(ConnectionBuilderInterface::class);
        $builder->expects(self::once())->method('connectionFromArray')->with([], self::isInstanceOf(Argument::class))->willReturn($connection);

        $result = (new ProposalFormViewerProposalsUnpublishedResolver(proposalRepo: $repository, builder: $builder))(form: new ProposalForm(), args: new Argument(rawArguments: []), viewer: null);

        self::assertSame($connection, $result);
    }

    public function testEmailTokenReturnsOnlyItsMatchingPendingProposal(): void
    {
        $form = new ProposalForm();
        $proposal = new Proposal();
        $proposal->setEmailToken(emailToken: 'email-token');
        $repository = $this->getMockBuilder(ProposalRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getUnpublishedByFormAndEmailToken'])
            ->getMock()
        ;
        $repository->expects(self::once())
            ->method('getUnpublishedByFormAndEmailToken')
            ->with($form, 'email-token')
            ->willReturn($proposal)
        ;
        $connection = $this->connectionFor(proposals: [$proposal]);
        $builder = $this->createMock(ConnectionBuilderInterface::class);
        $builder->expects(self::once())->method('connectionFromArray')->with([$proposal], self::isInstanceOf(Argument::class))->willReturn($connection);

        $result = (new ProposalFormViewerProposalsUnpublishedResolver(proposalRepo: $repository, builder: $builder))(form: $form, args: new Argument(rawArguments: ['emailToken' => 'email-token']), viewer: null);

        self::assertSame($connection, $result);
    }

    public function testParticipantTokenReturnsOnlyThatParticipantsPendingProposals(): void
    {
        $form = new ProposalForm();
        $proposal = new Proposal();
        $repository = $this->getMockBuilder(ProposalRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getUnpublishedByFormAndParticipantToken'])
            ->getMock()
        ;
        $repository->expects(self::once())
            ->method('getUnpublishedByFormAndParticipantToken')
            ->with($form, 'participant-token')
            ->willReturn([$proposal])
        ;
        $connection = $this->connectionFor(proposals: [$proposal]);
        $builder = $this->createMock(ConnectionBuilderInterface::class);
        $builder->expects(self::once())->method('connectionFromArray')->with([$proposal], self::isInstanceOf(Argument::class))->willReturn($connection);

        $result = (new ProposalFormViewerProposalsUnpublishedResolver(proposalRepo: $repository, builder: $builder))(
            form: $form,
            args: new Argument(rawArguments: ['participantToken' => 'participant-token']),
            viewer: null
        );

        self::assertSame($connection, $result);
    }

    public function testConnectedViewerCanLoadTheNextPage(): void
    {
        $form = new ProposalForm();
        $viewer = new User();
        $proposals = [];
        foreach (range(start: 1, end: 101) as $_) {
            $proposals[] = new Proposal();
        }
        $repository = $this->createMock(ProposalRepository::class);
        $repository->expects(self::exactly(2))
            ->method('getUnpublishedByFormAndAuthor')
            ->with($form, $viewer)
            ->willReturn($proposals)
        ;
        $resolver = new ProposalFormViewerProposalsUnpublishedResolver(proposalRepo: $repository, builder: new ConnectionBuilder());

        $first = $resolver(form: $form, args: new Argument(rawArguments: ['first' => 100]), viewer: $viewer);
        self::assertCount(100, $first->getEdges());
        self::assertTrue($first->getPageInfo()->getHasNextPage());
        $second = $resolver(form: $form, args: new Argument(rawArguments: ['first' => 100, 'after' => $first->getPageInfo()->getEndCursor()]), viewer: $viewer);

        self::assertCount(1, $second->getEdges());
        self::assertSame($proposals[100], $second->getEdges()[0]->getNode());
        self::assertFalse($second->getPageInfo()->getHasNextPage());
    }

    /** @param array<int, Proposal> $proposals */
    private function connectionFor(array $proposals): ConnectionInterface
    {
        $connection = $this->createMock(ConnectionInterface::class);
        $connection->expects(self::once())->method('setTotalCount')->with(\count(value: $proposals));

        return $connection;
    }
}
