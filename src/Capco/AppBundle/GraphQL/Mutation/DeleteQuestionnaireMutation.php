<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Questionnaire;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\AnalysisConfigurationRepository;
use Capco\AppBundle\Security\QuestionnaireVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class DeleteQuestionnaireMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly AnalysisConfigurationRepository $analysisConfigurationRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $id = $input->offsetGet(offset: 'id');
        $questionnaire = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);
        $proposalForm = $questionnaire->getProposalForm();
        $step = $questionnaire->getStep();

        if ($step) {
            $step->setQuestionnaire(null);
        }

        if ($proposalForm) {
            $proposalForm->setEvaluationForm(null);
        }

        $analysisConfiguration = $this->analysisConfigurationRepository->findOneBy(criteria: [
            'evaluationForm' => $questionnaire,
        ]);

        if ($analysisConfiguration) {
            $analysisConfiguration->setEvaluationForm(evaluationForm: null);
        }

        $this->em->remove($questionnaire);
        $this->em->flush();

        $projectTitle = $step?->getProject()?->getTitle();

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::DELETE,
            description: sprintf('le formulaire de questionnaire %s%s', $questionnaire->getTitle(), null === $projectTitle ? '' : sprintf(' du projet %s', $projectTitle)),
            entityType: Questionnaire::class,
            entityId: $questionnaire->getId()
        );

        return ['deletedQuestionnaireId' => $id];
    }

    public function isGranted(string $id, User $viewer): bool
    {
        $questionnaire = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);

        if ($questionnaire) {
            return $this->authorizationChecker->isGranted(
                QuestionnaireVoter::DELETE,
                $questionnaire
            );
        }

        return false;
    }
}
