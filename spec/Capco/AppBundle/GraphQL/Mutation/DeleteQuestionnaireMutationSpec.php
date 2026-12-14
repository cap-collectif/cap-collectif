<?php

namespace spec\Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\AnalysisConfiguration;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Entity\Steps\QuestionnaireStep;
use Capco\AppBundle\GraphQL\Mutation\DeleteQuestionnaireMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\AnalysisConfigurationRepository;
use Capco\AppBundle\Security\QuestionnaireVoter;
use Capco\Tests\phpspec\MockHelper\GraphQLMock;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class DeleteQuestionnaireMutationSpec extends ObjectBehavior
{
    use GraphQLMock;

    public function let(
        EntityManagerInterface $em,
        GlobalIdResolver $globalIdResolver,
        AuthorizationCheckerInterface $authorizationChecker,
        AnalysisConfigurationRepository $analysisConfigurationRepository,
        ActionLogger $actionLogger
    ) {
        $actionLogger->logGraphQLMutation(user: Argument::any(), actionType: Argument::any(), description: Argument::any(), entityType: Argument::any(), entityId: Argument::any())->willReturn(true);

        $this->beConstructedWith(
            $em,
            $globalIdResolver,
            $analysisConfigurationRepository,
            $authorizationChecker,
            $actionLogger
        );
    }

    public function it_is_initializable()
    {
        $this->shouldHaveType(DeleteQuestionnaireMutation::class);
    }

    public function it_should_delete_post(
        Arg $arguments,
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        User $viewer,
        Questionnaire $questionnaire
    ) {
        $id = 'abc';
        $this->getMockedGraphQLArgumentFormatted(argument: $arguments);
        $arguments->offsetGet(offset: 'id')->willReturn($id);

        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($questionnaire);

        $em->remove(Argument::type(type: Questionnaire::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();

        $this->__invoke($arguments, $viewer, new RequestStack())->shouldReturn([
            'deletedQuestionnaireId' => $id,
        ]);
    }

    public function it_should_set_proposal_form_evalutation_form_to_null_if_questionnaire_is_linked_to_the_form(
        Arg $arguments,
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        User $viewer,
        Questionnaire $questionnaire,
        ProposalForm $proposalForm
    ) {
        $id = 'abc';
        $this->getMockedGraphQLArgumentFormatted(argument: $arguments);
        $arguments->offsetGet(offset: 'id')->willReturn($id);

        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($questionnaire);

        $questionnaire->getProposalForm()->willReturn($proposalForm);
        $questionnaire->getStep()->shouldBeCalledOnce()->willReturn(null);
        $proposalForm->setEvaluationForm(evaluationForm: null)->shouldBeCalled();
        $questionnaire->getTitle()->willReturn('Titre du questionnaire');
        $questionnaire->getId()->willReturn(1);

        $em->remove(Argument::type(type: Questionnaire::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();

        $this->__invoke($arguments, $viewer, new RequestStack())->shouldReturn([
            'deletedQuestionnaireId' => $id,
        ]);
    }

    public function it_should_set_analysis_configuration_evalutation_form_to_null_if_questionnaire_is_linked_to_the_form(
        Arg $arguments,
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        User $viewer,
        Questionnaire $questionnaire,
        AnalysisConfigurationRepository $analysisConfigurationRepository,
        AnalysisConfiguration $analysisConfiguration
    ) {
        $id = 'abc';
        $this->getMockedGraphQLArgumentFormatted(argument: $arguments);
        $arguments->offsetGet(offset: 'id')->willReturn($id);

        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($questionnaire);

        $analysisConfigurationRepository
            ->findOneBy(criteria: ['evaluationForm' => $questionnaire])
            ->willReturn($analysisConfiguration)
        ;
        $analysisConfiguration->setEvaluationForm(evaluationForm: null)->shouldBeCalled();

        $em->remove(Argument::type(type: Questionnaire::class))->shouldBeCalled();
        $em->flush()->shouldBeCalled();

        $this->__invoke($arguments, $viewer, new RequestStack())->shouldReturn([
            'deletedQuestionnaireId' => $id,
        ]);
    }

    public function it_should_not_grant_access_if_no_post_found(
        User $viewer,
        GlobalIdResolver $globalIdResolver
    ) {
        $postId = 'abc';
        $globalIdResolver->resolve(uuidOrGlobalId: $postId, userOrAnon: $viewer)->willReturn(null);

        $this->isGranted($postId, $viewer)->shouldReturn(false);
    }

    public function it_should_call_voter_if_questionnaire_exist(
        User $viewer,
        GlobalIdResolver $globalIdResolver,
        Questionnaire $questionnaire,
        AuthorizationCheckerInterface $authorizationChecker
    ) {
        $postId = 'abc';
        $globalIdResolver->resolve(uuidOrGlobalId: $postId, userOrAnon: $viewer)->willReturn($questionnaire);
        $authorizationChecker
            ->isGranted(QuestionnaireVoter::DELETE, $questionnaire)
            ->shouldBeCalled()
            ->willReturn(true)
        ;

        $this->isGranted($postId, $viewer);
    }

    public function it_should_set_questionnaire_to_null_if_questionnaire_is_linked_to_a_step(
        Arg $arguments,
        GlobalIdResolver $globalIdResolver,
        EntityManagerInterface $em,
        User $viewer,
        Questionnaire $questionnaire,
        ProposalForm $proposalForm,
        QuestionnaireStep $questionnaireStep,
        Project $project
    ) {
        $id = 'abc';
        $this->getMockedGraphQLArgumentFormatted(argument: $arguments);
        $arguments->offsetGet(offset: 'id')->willReturn($id);

        $globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer)->willReturn($questionnaire);

        $questionnaire->getProposalForm()->willReturn($proposalForm);
        $questionnaire->getStep()->shouldBeCalledOnce()->willReturn($questionnaireStep);
        $questionnaireStep->setQuestionnaire(questionnaire: null)->shouldBeCalledOnce();
        $project->getTitle()->shouldBeCalledOnce()->willReturn('Mon projet');
        $questionnaireStep->getProject()->shouldBeCalledOnce()->willReturn($project);
        $proposalForm->setEvaluationForm(evaluationForm: null)->shouldBeCalled();
        $questionnaire->getTitle()->shouldBeCalled()->willReturn('Titre du questionnaire');
        $questionnaire->getId()->shouldBeCalled()->willReturn('1');

        $this->__invoke($arguments, $viewer, new RequestStack())->shouldReturn([
            'deletedQuestionnaireId' => $id,
        ]);
    }
}
