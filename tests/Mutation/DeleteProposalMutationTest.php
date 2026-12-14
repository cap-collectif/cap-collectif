<?php

namespace Capco\Tests\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Participant;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\GraphQL\DataLoader\ProposalForm\ProposalFormProposalsDataLoader;
use Capco\AppBundle\GraphQL\Mutation\DeleteProposalMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Proposal\ProposalAccessResolver;
use Capco\AppBundle\Helper\RedisStorageHelper;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

/**
 * @internal
 *
 * @coversNothing
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Invokes GraphQL mutations directly with mocked dependencies instead of verifying the HTTP
 * contract and persisted effects.
 */
class DeleteProposalMutationTest extends TestCase
{
    private EntityManagerInterface&MockObject $em;
    private MockObject&RedisStorageHelper $redisHelper;
    private MockObject&Publisher $publisher;
    private Indexer&MockObject $indexer;
    private MockObject&ProposalFormProposalsDataLoader $dataloader;
    private GlobalIdResolver&MockObject $globalIdResolver;
    private MockObject&ProposalAccessResolver $proposalAccessResolver;

    private DeleteProposalMutation $deleteProposalMutation;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->redisHelper = $this->createMock(RedisStorageHelper::class);
        $this->publisher = $this->createMock(Publisher::class);
        $this->indexer = $this->createMock(Indexer::class);
        $this->dataloader = $this->createMock(ProposalFormProposalsDataLoader::class);
        $this->globalIdResolver = $this->createMock(GlobalIdResolver::class);
        $this->proposalAccessResolver = $this->createMock(ProposalAccessResolver::class);

        $this->deleteProposalMutation = new DeleteProposalMutation(
            em: $this->em,
            redisHelper: $this->redisHelper,
            publisher: $this->publisher,
            indexer: $this->indexer,
            dataloader: $this->dataloader,
            proposalAccessResolver: $this->proposalAccessResolver,
            globalIdResolver: $this->globalIdResolver,
        );
    }

    public function testDeleteProposalPublishesMessageWithSupervisorAndDecisionMaker(): void
    {
        $proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwxMTA=';
        $internalProposalId = 'proposal110';
        $supervisorId = 'userSupervisor';
        $decisionMakerId = 'userDecisionMaker';

        $user = $this->createMock(User::class);
        $author = $this->createMock(User::class);
        $supervisor = $this->createMock(User::class);
        $decisionMaker = $this->createMock(User::class);
        $proposal = $this->createMock(Proposal::class);
        $proposalForm = $this->createMock(ProposalForm::class);
        $step = $this->createMock(CollectStep::class);

        $supervisor->method('getId')->willReturn($supervisorId);
        $decisionMaker->method('getId')->willReturn($decisionMakerId);

        $proposal->method('getId')->willReturn($internalProposalId);
        $proposal->method('getAuthor')->willReturn($author);
        $proposal->method('getSupervisor')->willReturn($supervisor);
        $proposal->method('getDecisionMaker')->willReturn($decisionMaker);
        $proposal->method('getProposalForm')->willReturn($proposalForm);

        $proposalForm->method('getStep')->willReturn($step);

        $this->globalIdResolver
            ->method('resolve')
            ->with($proposalId, $user, self::callback(fn (\ArrayObject $options) => true === $options['disable_acl']))
            ->willReturn($proposal)
        ;

        $this->proposalAccessResolver
            ->method('__invoke')
            ->with($proposal, self::isInstanceOf(Argument::class), $user)
            ->willReturn(['canDelete' => true])
        ;

        $expectedMessage = json_encode(value: [
            'proposalId' => $internalProposalId,
            'supervisorId' => $supervisorId,
            'decisionMakerId' => $decisionMakerId,
        ]);

        $this->publisher
            ->expects($this->once())
            ->method('publish')
            ->with(
                'proposal.delete',
                self::callback(fn (Message $message) => $message->getBody() === $expectedMessage)
            )
        ;

        $arguments = new Argument(rawArguments: [
            'input' => [
                'proposalId' => $proposalId,
                'participantToken' => null,
            ],
        ]);

        $this->deleteProposalMutation->__invoke(arguments: $arguments, user: $user);
    }

    public function testDeleteProposalPublishesMessageWithoutSupervisorAndDecisionMaker(): void
    {
        $proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwxMg==';
        $internalProposalId = 'proposal12';

        $user = $this->createMock(User::class);
        $author = $this->createMock(User::class);
        $proposal = $this->createMock(Proposal::class);
        $proposalForm = $this->createMock(ProposalForm::class);
        $step = $this->createMock(CollectStep::class);

        $proposal->method('getId')->willReturn($internalProposalId);
        $proposal->method('getAuthor')->willReturn($author);
        $proposal->method('getSupervisor')->willReturn(null);
        $proposal->method('getDecisionMaker')->willReturn(null);
        $proposal->method('getProposalForm')->willReturn($proposalForm);

        $proposalForm->method('getStep')->willReturn($step);

        $this->globalIdResolver
            ->method('resolve')
            ->with($proposalId, $user, self::callback(fn (\ArrayObject $options) => true === $options['disable_acl']))
            ->willReturn($proposal)
        ;

        $this->proposalAccessResolver
            ->method('__invoke')
            ->with($proposal, self::isInstanceOf(Argument::class), $user)
            ->willReturn(['canDelete' => true])
        ;

        $expectedMessage = json_encode(value: [
            'proposalId' => $internalProposalId,
            'supervisorId' => null,
            'decisionMakerId' => null,
        ]);

        $this->publisher
            ->expects($this->once())
            ->method('publish')
            ->with(
                'proposal.delete',
                self::callback(fn (Message $message) => $message->getBody() === $expectedMessage)
            )
        ;

        $arguments = new Argument(rawArguments: [
            'input' => [
                'proposalId' => $proposalId,
                'participantToken' => null,
            ],
        ]);

        $this->deleteProposalMutation->__invoke(arguments: $arguments, user: $user);
    }

    public function testDeleteProposalDoesNotRecomputeCountersForAnonymousParticipantWithoutLinkedUser(): void
    {
        $proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwxMw==';
        $internalProposalId = 'proposal13';

        $user = $this->createMock(User::class);
        $participant = $this->createMock(Participant::class);
        $proposal = $this->createMock(Proposal::class);
        $proposalForm = $this->createMock(ProposalForm::class);
        $step = $this->createMock(CollectStep::class);

        $proposal->method('getId')->willReturn($internalProposalId);
        $proposal->method('getAuthor')->willReturn($participant);
        $proposal->method('getSupervisor')->willReturn(null);
        $proposal->method('getDecisionMaker')->willReturn(null);
        $proposal->method('getProposalForm')->willReturn($proposalForm);

        $proposalForm->method('getStep')->willReturn($step);

        $this->globalIdResolver
            ->method('resolve')
            ->with($proposalId, $user, self::callback(fn (\ArrayObject $options) => true === $options['disable_acl']))
            ->willReturn($proposal)
        ;

        $this->proposalAccessResolver
            ->method('__invoke')
            ->with($proposal, self::isInstanceOf(Argument::class), $user)
            ->willReturn(['canDelete' => true])
        ;

        $this->redisHelper
            ->expects($this->never())
            ->method('recomputeUserCounters')
        ;

        $this->publisher
            ->expects($this->once())
            ->method('publish')
        ;

        $arguments = new Argument(rawArguments: [
            'input' => [
                'proposalId' => $proposalId,
                'participantToken' => 'participant-token',
            ],
        ]);

        $this->deleteProposalMutation->__invoke(arguments: $arguments, user: $user);
    }

    public function testAnonymousAuthorCanDeletePendingProposalWithEmailToken(): void
    {
        $proposalId = 'UHJvcG9zYWw6cHJvcG9zYWwxNA==';
        $proposal = $this->createMock(Proposal::class);
        $proposalForm = $this->createMock(ProposalForm::class);
        $step = $this->createMock(CollectStep::class);
        $author = $this->createMock(Participant::class);

        $proposal->method('getId')->willReturn('proposal14');
        $proposal->method('getAuthor')->willReturn($author);
        $proposal->method('getSupervisor')->willReturn(null);
        $proposal->method('getDecisionMaker')->willReturn(null);
        $proposal->method('getProposalForm')->willReturn($proposalForm);
        $proposalForm->method('getStep')->willReturn($step);

        $this->globalIdResolver
            ->method('resolve')
            ->with($proposalId, null, self::callback(fn (\ArrayObject $options) => true === $options['disable_acl']))
            ->willReturn($proposal)
        ;

        $this->proposalAccessResolver
            ->expects($this->once())
            ->method('__invoke')
            ->with(
                $proposal,
                self::callback(
                    fn (Argument $arguments) => null === $arguments->offsetGet(offset: 'participantToken')
                        && 'email-token' === $arguments->offsetGet(offset: 'emailToken')
                ),
                null
            )
            ->willReturn(['canDelete' => true])
        ;

        $arguments = new Argument(rawArguments: [
            'input' => [
                'proposalId' => $proposalId,
                'participantToken' => null,
                'emailToken' => 'email-token',
            ],
        ]);

        $this->deleteProposalMutation->__invoke(arguments: $arguments);
    }
}
