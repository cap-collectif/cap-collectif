<?php

namespace spec\Capco\AppBundle\Manager;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Argument;
use Capco\AppBundle\Entity\Comment;
use Capco\AppBundle\Entity\Debate\DebateArgument;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionVersion;
use Capco\AppBundle\Entity\OpinionVote;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Entity\Reply;
use Capco\AppBundle\Entity\Source;
use Capco\AppBundle\Manager\ContributionManager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument as Arg;
use Psr\Log\LoggerInterface;
use Swarrot\SwarrotBundle\Broker\Publisher;

class ContributionManagerSpec extends ObjectBehavior
{
    public function let(
        Indexer $indexer,
        LoggerInterface $logger,
        EntityManagerInterface $em,
        Publisher $publisher,
        EntityRepository $proposalRepository
    ) {
        $this->beConstructedWith($indexer, $logger, $em, $publisher);
        $em->getRepository(className: Proposal::class)->willReturn($proposalRepository);
        $proposalRepository->findBy(criteria: Arg::any())->willReturn([]);
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(ContributionManager::class);
    }

    public function it_can_publish_contributions_of_a_user(
        User $user,
        OpinionVote $vote,
        Proposal $proposal,
        Opinion $opinion,
        OpinionVersion $version,
        Comment $comment,
        Argument $argument,
        DebateArgument $debateArgument,
        Source $source,
        Reply $reply
    ) {
        $user->getId()->willReturn('user1');
        $vote->getId()->willReturn(null);
        $proposal->getId()->willReturn('proposal1');
        $proposal->requiresPriorModeration()->willReturn(false);
        $proposal->isPendingPriorModerationDecision()->willReturn(false);
        $opinion->getId()->willReturn('opinion1');
        $version->getId()->willReturn('version1');
        $comment->getId()->willReturn('opinion1');
        $argument->getId()->willReturn('argument1');
        $debateArgument->getId()->willReturn('debateArgument1');
        $source->getId()->willReturn('source1');
        $reply->getId()->willReturn('reply1');

        $contributions = [$vote, $proposal, $opinion, $version, $comment, $argument, $debateArgument, $source, $reply];
        foreach ($contributions as $contribution) {
            $contribution->getPublishedAt()->willReturn(null);
            $contribution->getStep()->willReturn(null);
            $contribution->setPublishedAt(publishedAt: Arg::any())->shouldBeCalled()->willReturn($contribution);
        }
        $user->getContributions()->willReturn($contributions);

        $this->publishContributions($user)->shouldReturn(true);
    }

    public function it_can_publish_contribution_of_a_user_with_nothing(User $user)
    {
        $user->getId()->willReturn('user1');
        $user->getContributions()->willReturn([]);
        $this->publishContributions($user)->shouldReturn(false);
    }
}
