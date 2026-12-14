<?php

namespace Capco\Tests\Manager;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Manager\ContributionManager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;

/**
 * @internal
 *
 * @phpunit-status non-compliant
 *
 * @phpunit-reason Exercises the lock-protected promotion boundary directly; HTTP coverage belongs to ConfirmationControllerTest.
 */
final class ContributionManagerTest extends TestCase
{
    public function testPendingProposalIsNotRepublishedByTheGenericContributionFlow(): void
    {
        $proposal = (new Proposal())
            ->setId(id: 'proposal-id')
            ->setRequiresPriorModeration(requiresPriorModeration: true)
        ;
        $user = $this->createMock(User::class);
        $user->method('isEmailConfirmed')->willReturn(true);
        $user->method('getContributions')->willReturn([$proposal]);
        $proposal->setAuthor(author: $user);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');
        $indexer = $this->createMock(Indexer::class);
        $indexer->expects($this->never())->method('index');
        $publisher = $this->createMock(Publisher::class);
        $publisher->expects($this->never())->method('publish');

        $manager = new ContributionManager(indexer: $indexer, logger: $this->createMock(LoggerInterface::class), em: $em, publisher: $publisher);

        $manager->publishContributions(contributor: $user);

        self::assertTrue($proposal->requiresPriorModeration());
    }

    public function testOnlyTransferredPendingProposalIdsArePublished(): void
    {
        $author = $this->createMock(User::class);
        $author->method('isEmailConfirmed')->willReturn(true);
        $proposal = (new Proposal())
            ->setId(id: 'transferred-proposal-id')
            ->setAuthor(author: $author)
            ->setRequiresPriorModeration(requiresPriorModeration: true)
        ;
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())
            ->method('find')
            ->with(Proposal::class, 'transferred-proposal-id')
            ->willReturn($proposal)
        ;
        $indexer = $this->createMock(Indexer::class);
        $indexer->expects($this->once())->method('index')->with(Proposal::class, 'transferred-proposal-id');
        $indexer->expects($this->once())->method('finishBulk');
        $publisher = $this->createMock(Publisher::class);
        $publisher->expects($this->once())->method('publish')->with(
            CapcoAppBundleMessagesTypes::PROPOSAL_CREATE,
            $this->callback(static fn (Message $message): bool => '{"proposalId":"transferred-proposal-id"}' === $message->getBody())
        );

        $manager = new ContributionManager(indexer: $indexer, logger: $this->createMock(LoggerInterface::class), em: $em, publisher: $publisher);
        $manager->publishPendingModerationProposalIds(proposalIds: ['transferred-proposal-id']);
    }

    public function testNoProposalEventIsPublishedWhenNoProposalWasTransferred(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('find');
        $indexer = $this->createMock(Indexer::class);
        $indexer->expects($this->never())->method('index');
        $indexer->expects($this->once())->method('finishBulk');
        $publisher = $this->createMock(Publisher::class);
        $publisher->expects($this->never())->method('publish');

        $manager = new ContributionManager(indexer: $indexer, logger: $this->createMock(LoggerInterface::class), em: $em, publisher: $publisher);
        $manager->publishPendingModerationProposalIds(proposalIds: []);
    }
}
