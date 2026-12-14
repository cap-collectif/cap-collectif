<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Proposal;
use Capco\AppBundle\Enum\ProposalStatementState;
use Capco\AppBundle\GraphQL\Mutation\AnalyseProposalAnalysisMutation;
use Capco\AppBundle\Helper\ResponsesFormatter;
use Capco\AppBundle\Repository\ProposalAnalysisRepository;
use Capco\AppBundle\Repository\ProposalRepository;
use Capco\AppBundle\Security\ProposalAnalysisRelatedVoter;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use PhpSpec\ObjectBehavior;
use Psr\Log\LoggerInterface;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactory;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class AnalyseProposalAnalysisMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        ProposalRepository $proposalRepository,
        AuthorizationCheckerInterface $authorizationChecker,
        ProposalAnalysisRepository $analysisRepository,
        LoggerInterface $logger,
        ResponsesFormatter $responsesFormatter,
        EntityManagerInterface $entityManager,
        FormFactoryInterface $formFactory,
        Publisher $publisher
    ) {
        $this->beConstructedWith(
            $proposalRepository,
            $authorizationChecker,
            $analysisRepository,
            $logger,
            $responsesFormatter,
            $entityManager,
            $formFactory,
            $publisher
        );
    }

    public function it_is_initializable(): void
    {
        $this->shouldHaveType(AnalyseProposalAnalysisMutation::class);
    }

    public function it_publish_message_on_new_decision(
        Argument $argument,
        ProposalRepository $proposalRepository,
        Proposal $proposal,
        AuthorizationCheckerInterface $authorizationChecker,
        ProposalAnalysisRepository $analysisRepository,
        ResponsesFormatter $responsesFormatter,
        User $viewer,
        Publisher $publisher,
        FormFactory $formFactory,
        Form $form
    ): void {
        self::fixtures(
            viewer: $viewer,
            authorizationChecker: $authorizationChecker,
            analysisRepository: $analysisRepository,
            proposalRepository: $proposalRepository,
            proposal: $proposal,
            responsesFormatter: $responsesFormatter,
            formFactory: $formFactory,
            form: $form
        );

        $this->getMockedGraphQLArgumentFormatted(argument: $argument);

        $argument->offsetGet(offset: 'proposalId')->willReturn('proposalId');
        $argument->offsetGet(offset: 'decision')->willReturn(ProposalStatementState::FAVOURABLE);
        $argument->offsetGet(offset: 'responses')->willReturn([]);
        $argument->offsetGet(offset: 'comment')->willReturn(null);

        $publisher
            ->publish(messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ANALYSE, message: \Prophecy\Argument::any())
            ->shouldBeCalled()
        ;

        $this->__invoke($argument, $viewer);
    }

    public function it_does_not_publish_message_if_no_decision(
        Argument $argument,
        ProposalRepository $proposalRepository,
        Proposal $proposal,
        AuthorizationCheckerInterface $authorizationChecker,
        ProposalAnalysisRepository $analysisRepository,
        ResponsesFormatter $responsesFormatter,
        User $viewer,
        Publisher $publisher,
        FormFactory $formFactory,
        Form $form
    ): void {
        self::fixtures(
            viewer: $viewer,
            authorizationChecker: $authorizationChecker,
            analysisRepository: $analysisRepository,
            proposalRepository: $proposalRepository,
            proposal: $proposal,
            responsesFormatter: $responsesFormatter,
            formFactory: $formFactory,
            form: $form
        );

        $this->getMockedGraphQLArgumentFormatted(argument: $argument);

        $argument->offsetGet(offset: 'proposalId')->willReturn('proposalId');
        $argument->offsetGet(offset: 'decision')->willReturn(ProposalStatementState::IN_PROGRESS);
        $argument->offsetGet(offset: 'responses')->willReturn([]);
        $argument->offsetGet(offset: 'comment')->willReturn(null);

        $publisher
            ->publish(messageType: CapcoAppBundleMessagesTypes::PROPOSAL_ANALYSE, message: \Prophecy\Argument::any())
            ->shouldNotBeCalled()
        ;

        $this->__invoke($argument, $viewer);
    }

    private static function fixtures(
        $viewer,
        $authorizationChecker,
        $analysisRepository,
        $proposalRepository,
        $proposal,
        $responsesFormatter,
        $formFactory,
        $form
    ): void {
        $authorizationChecker
            ->isGranted(ProposalAnalysisRelatedVoter::ANALYSE, $proposal)
            ->willReturn(true)
        ;
        $analysisRepository
            ->findOneBy([
                'proposal' => $proposal,
                'updatedBy' => $viewer,
            ])
            ->willReturn(null)
        ;
        $proposalRepository->find('proposalId')->willReturn($proposal);
        $proposalRepository->find(null)->willReturn($proposal);
        $proposal->getDecision()->willReturn(null);
        $proposal->addAnalysis(\Prophecy\Argument::any())->willReturn($proposal);
        $proposal->getId()->willReturn('proposalId');
        $responsesFormatter->format([])->willReturn([]);
        $formFactory
            ->create(
                \Prophecy\Argument::any(),
                \Prophecy\Argument::any(),
                \Prophecy\Argument::any()
            )
            ->willReturn($form)
        ;
        $form->isValid()->willReturn(true);
        $form->submit(\Prophecy\Argument::any(), \Prophecy\Argument::any())->willReturn($form);
    }
}
