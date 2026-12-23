<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\GraphQL\Mutation\EvaluateProposalAssessmentMutation;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PhpSpec\ObjectBehavior;
use Psr\Log\LoggerInterface;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class EvaluateProposalAssessmentMutationSpec extends ObjectBehavior
{
    public function let(
        ProposalRepository $proposalRepository,
        AuthorizationCheckerInterface $authorizationChecker,
        EntityManagerInterface $entityManager,
        LoggerInterface $logger,
        Publisher $publisher
    ): void {
        $entityManager->persist(\Prophecy\Argument::any())->willReturn(null);
        $entityManager->transactional(func: \Prophecy\Argument::type(type: 'callable'))
            ->will(static fn (array $args) => $args[0]())
        ;
        $this->beConstructedWith(
            $proposalRepository,
            $authorizationChecker,
            $entityManager,
            $logger,
            $publisher
        );
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(EvaluateProposalAssessmentMutation::class);
    }

    public function it_publish_message_on_new_decision(
        ProposalRepository $proposalRepository,
        Proposal $proposal,
        AuthorizationCheckerInterface $authorizationChecker,
        Publisher $publisher,
        User $viewer
    ): void {
        $argument = new Argument();
        $argument->offsetSet(offset: 'proposalId', value: 'proposalId');
        $argument->offsetSet(offset: 'decision', value: ProposalStatementState::FAVOURABLE);
        $argument->offsetSet(offset: 'body', value: 'body');
        $argument->offsetSet(offset: 'estimatedCost', value: 0);
        $argument->offsetSet(offset: 'officialResponse', value: 'officialResponse');

        $this->fixtures(proposalRepository: $proposalRepository, authorizationChecker: $authorizationChecker, proposal: $proposal);

        $publisher->publish(messageType: \Prophecy\Argument::any(), message: \Prophecy\Argument::any())->shouldBeCalled();
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument, $viewer);
    }

    public function it_does_not_publish_message_on_if_no_decision(
        ProposalRepository $proposalRepository,
        Proposal $proposal,
        AuthorizationCheckerInterface $authorizationChecker,
        Publisher $publisher,
        User $viewer
    ): void {
        $argument = new Argument();
        $argument->offsetSet(offset: 'proposalId', value: 'proposalId');
        $argument->offsetSet(offset: 'decision', value: ProposalStatementState::IN_PROGRESS);
        $argument->offsetSet(offset: 'body', value: 'body');
        $argument->offsetSet(offset: 'estimatedCost', value: 0);
        $argument->offsetSet(offset: 'officialResponse', value: 'officialResponse');

        $this->fixtures(proposalRepository: $proposalRepository, authorizationChecker: $authorizationChecker, proposal: $proposal);

        $publisher
            ->publish(messageType: \Prophecy\Argument::any(), message: \Prophecy\Argument::any())
            ->shouldNotBeCalled()
        ;
        $argument->exchangeArray(array: ['input' => $argument->getArrayCopy()]);

        $this->__invoke($argument, $viewer);
    }

    private function fixtures(object $proposalRepository, object $authorizationChecker, object $proposal): void
    {
        $proposalRepository->find(\Prophecy\Argument::any())->willReturn($proposal);
        $proposalRepository->lockForAssessmentUpdate($proposal)->shouldBeCalledOnce();
        $authorizationChecker
            ->isGranted(ProposalAnalysisRelatedVoter::EVALUATE, $proposal)
            ->willReturn(true)
        ;
        $proposal->getAnalyses()->willReturn(new ArrayCollection(elements: []));
        $proposal->getAssessment()->willReturn(null);
        $proposal->getDecision()->willReturn(null);
        $proposal->addAnalysis(\Prophecy\Argument::any())->willReturn($proposal);
        $proposal->setAssessment(\Prophecy\Argument::any())->willReturn($proposal);
        $proposal->getId()->willReturn('proposalId');
    }
}
