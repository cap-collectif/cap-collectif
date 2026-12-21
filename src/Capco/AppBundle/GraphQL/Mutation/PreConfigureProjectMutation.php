<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Elasticsearch\Indexer;
use Capco\AppBundle\Entity\Interfaces\Owner;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\Persister\PreConfigureProjectAnalysisFormPersister;
use Capco\AppBundle\Form\Persister\PreConfigureProjectProjectPersister;
use Capco\AppBundle\Form\Persister\PreConfigureProjectProposalFormPersister;
use Capco\AppBundle\Form\Persister\PreConfigureProjectQuestionnairePersister;
use Capco\AppBundle\GraphQL\Mutation\ProposalForm\DeleteProposalFormMutation;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\ProjectTypeRepository;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Util\ClassUtils;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\UserError;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Relay\Node\GlobalId;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class PreConfigureProjectMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly PreConfigureProjectQuestionnairePersister $preConfigureProjectQuestionnairePersister,
        private readonly PreConfigureProjectProposalFormPersister $preConfigureProjectProposalFormPersister,
        private readonly PreConfigureProjectProjectPersister $preConfigureProjectProjectPersister,
        private readonly PreConfigureProjectAnalysisFormPersister $preConfigureProjectAnalysisFormPersister,
        private readonly DeleteQuestionnaireMutation $deleteQuestionnaireMutation,
        private readonly DeleteProposalFormMutation $deleteProposalFormMutation,
        private readonly DeleteProjectMutation $deleteProjectMutation,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ProjectTypeRepository $projectTypeRepository,
        private readonly Indexer $indexer,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, Project>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $questionnairesInput = $input->offsetGet(offset: 'questionnaires') ?? [];
        $proposalFormsInput = $input->offsetGet(offset: 'proposalForms') ?? [];
        $projectInput = $input->offsetGet(offset: 'project');
        $analysisFormInput = $input->offsetGet(offset: 'analysisForm') ?? [];

        $questionnaireTitleToIdMap = [];
        $proposalFormTitleToIdMap = [];
        [$ownerId, $owner] = $this->getOwner(viewer: $viewer);
        $project = $this->createProject(title: $projectInput['title'], owner: $owner);

        if ($projectInput['projectType'] ?? null) {
            $projectInput['projectType'] = $this->projectTypeRepository
                ->findOneBy(criteria: ['slug' => $projectInput['projectType']])
                ->getId()
            ;
        }

        try {
            $questionnaireTitleToIdMap = $this->preConfigureProjectQuestionnairePersister->addQuestionnaire(
                questionnairesInput: $questionnairesInput,
                ownerId: $ownerId,
                viewer: $viewer,
                toLogUserAction: false
            );
            $proposalFormTitleToIdMap = $this->preConfigureProjectProposalFormPersister->addProposalForm(
                proposalFormsInput: $proposalFormsInput,
                ownerId: $ownerId,
                viewer: $viewer,
                toLogUserAction: false
            );

            $this->preConfigureProjectProjectPersister->updateProject(
                projectInput: $projectInput,
                viewer: $viewer,
                project: $project,
                proposalFormTitleToIdMap: $proposalFormTitleToIdMap,
                questionnaireTitleToIdMap: $questionnaireTitleToIdMap
            );
            $this->preConfigureProjectAnalysisFormPersister->configureAnalysisForm(
                input: $analysisFormInput,
                viewer: $viewer,
                project: $project,
                proposalFormTitleToIdMap: $proposalFormTitleToIdMap,
                questionnaireTitleToIdMap: $questionnaireTitleToIdMap
            );

            $this->em->flush();

            return ['project' => $project];
        } catch (\Exception $exception) {
            $this->rollback(
                questionnaireTitleToIdMap: $questionnaireTitleToIdMap,
                proposalFormTitleToIdMap: $proposalFormTitleToIdMap,
                project: $project,
                viewer: $viewer
            );

            throw new UserError(message: $exception->getMessage());
        }
    }

    public function isGranted(): bool
    {
        return $this->authorizationChecker->isGranted(ProjectVoter::CREATE, new Project());
    }

    private function createProject(string $title, Owner $owner): Project
    {
        $project = (new Project())->setTitle(title: $title)->setOwner(owner: $owner);
        $this->em->persist($project);
        $this->em->flush();

        $this->indexer->index(entityFQN: ClassUtils::getClass(object: $project), identifier: $project->getId());
        $this->indexer->finishBulk();

        $this->actionLogger->logGraphQLMutation(
            user: $project->getCreator(),
            actionType: LogActionType::CREATE,
            description: sprintf('le projet %s', $title),
            entityType: Project::class,
            entityId: $project->getId()
        );

        return $project;
    }

    private function getOwner(User $viewer): array
    {
        $ownerId = GlobalId::toGlobalId(type: 'User', id: $viewer->getId());
        if ($viewer->getOrganizationId()) {
            $ownerId = $viewer->getOrganizationId();
        }
        $owner = $this->globalIdResolver->resolve(uuidOrGlobalId: $ownerId, userOrAnon: $viewer);

        return [$ownerId, $owner];
    }

    private function rollback(
        array $questionnaireTitleToIdMap,
        array $proposalFormTitleToIdMap,
        Project $project,
        User $viewer
    ): void {
        $this->em->clear();
        foreach ($proposalFormTitleToIdMap as $proposalFormId) {
            $this->deleteProposalFormMutation->__invoke(
                input: new Argument(rawArguments: ['id' => $proposalFormId]),
                viewer: $viewer
            );
        }

        $this->em->clear();
        foreach ($questionnaireTitleToIdMap as $questionnaireId) {
            $questionnaireGlobalId = GlobalId::toGlobalId(type: 'Questionnaire', id: $questionnaireId);
            $this->deleteQuestionnaireMutation->__invoke(
                input: new Argument(rawArguments: ['id' => $questionnaireGlobalId]),
                viewer: $viewer
            );
        }

        $projectGlobalId = GlobalId::toGlobalId(type: 'Project', id: $project->getId());
        $this->deleteProjectMutation->__invoke(input: new Argument(rawArguments: ['id' => $projectGlobalId]), viewer: $viewer);
    }
}
