<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\CapcoAppBundleMessagesTypes;
use Capco\AppBundle\Entity\Follower;
use Capco\AppBundle\Entity\Interfaces\FollowerNotifiedOfInterface;
use Capco\AppBundle\Entity\Opinion;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\Form\OpinionForm;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Requirement\StepRequirementsResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\ConsultationStepRepository;
use Capco\AppBundle\Repository\OpinionRepository;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Swarrot\Broker\Message;
use Swarrot\SwarrotBundle\Broker\Publisher;
use Symfony\Component\Form\FormFactoryInterface;

class CreateOpinionMutation implements MutationInterface
{
    use MutationTrait;

    final public const OPINION_TYPE_NOT_ENABLED = 'OPINION_TYPE_NOT_ENABLED';
    final public const OPINION_TYPE_NOT_FOUND = 'OPINION_TYPE_NOT_FOUND';
    final public const PROJECT_NOT_FOUND = 'PROJECT_NOT_FOUND';
    final public const UNKNOWN_STEP = 'UNKNOWN_STEP';
    final public const STEP_NOT_CONTRIBUABLE = 'STEP_NOT_CONTRIBUABLE';
    final public const REQUIREMENTS_NOT_MET = 'REQUIREMENTS_NOT_MET';
    final public const CONTRIBUTED_TOO_MANY_TIMES = 'CONTRIBUTED_TOO_MANY_TIMES';
    final public const INVALID_FORM = 'INVALID_FORM';

    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $em,
        private readonly ProjectRepository $projectRepository,
        private readonly OpinionTypeRepository $opinionTypeRepository,
        private readonly ConsultationStepRepository $consultationStepRepository,
        private readonly StepRequirementsResolver $stepRequirementsResolver,
        private readonly OpinionRepository $opinionRepository,
        private readonly Publisher $publisher,
        private readonly GlobalIdResolver $globalIdResolver
    ) {}

    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $projectId = $input->offsetGet(offset: 'projectId');
        $opinionTypeId = $input->offsetGet(offset: 'opinionTypeId');
        $data = $input->getArrayCopy();

        $project = $this->projectRepository->find(id: $projectId);
        $opinionType = $this->opinionTypeRepository->find(id: $opinionTypeId);

        if (!$project) {
            return ['opinion' => null, 'errorCode' => self::PROJECT_NOT_FOUND];
        }

        if (!$opinionType) {
            return ['opinion' => null, 'errorCode' => self::OPINION_TYPE_NOT_FOUND];
        }

        return $this->createOpinion(project: $project, type: $opinionType, viewer: $viewer, data: $data);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array{opinion: null, errorCode: string}|array{opinion: Opinion}
     */
    private function createOpinion(
        Project $project,
        OpinionType $type,
        User $viewer,
        array $data
    ): array {
        $stepId = $data['stepId'];
        unset($data['projectId'], $data['stepId'], $data['opinionTypeId']);

        if (!$type->getIsEnabled()) {
            return ['opinion' => null, 'errorCode' => self::OPINION_TYPE_NOT_ENABLED];
        }

        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);

        if (!$step) {
            return ['opinion' => null, 'errorCode' => self::UNKNOWN_STEP];
        }

        if (!$step->canContribute($viewer)) {
            return ['opinion' => null, 'errorCode' => self::STEP_NOT_CONTRIBUABLE];
        }

        if (!$this->stepRequirementsResolver->viewerMeetsTheRequirementsResolver(user: $viewer, step: $step)) {
            return ['opinion' => null, 'errorCode' => self::REQUIREMENTS_NOT_MET];
        }

        if (
            \count(value: $this->opinionRepository->findCreatedSinceIntervalByAuthor(author: $viewer, interval: 'PT1M')) >= 2
        ) {
            return ['opinion' => null, 'errorCode' => self::CONTRIBUTED_TOO_MANY_TIMES];
        }

        $opinion = (new Opinion())
            ->setAuthor(author: $viewer)
            ->setConsultation(consultation: $type->getConsultation())
            ->setOpinionType(OpinionType: $type)
        ;
        $form = $this->formFactory->create(type: OpinionForm::class, data: $opinion);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            return ['opinion' => null, 'errorCode' => self::INVALID_FORM];
        }

        if ($project->isOpinionCanBeFollowed()) {
            $follower = new Follower();
            $follower->setUser(user: $viewer);
            $follower->setOpinion(opinion: $opinion);
            $follower->setNotifiedOf(notifiedOf: FollowerNotifiedOfInterface::ALL);
            $opinion->addFollower(follower: $follower);
        }

        $this->em->persist($opinion);
        $this->em->flush();

        $this->publisher->publish(
            messageType: CapcoAppBundleMessagesTypes::OPINION_CREATE,
            message: new Message(body: json_encode(value: ['opinionId' => $opinion->getId()]))
        );

        return ['opinion' => $opinion];
    }
}
