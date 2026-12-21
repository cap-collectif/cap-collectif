<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\OpinionType;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\Form\ConsultationType;
use Capco\AppBundle\Form\OpinionTypeType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Repository\OpinionTypeRepository;
use Capco\AppBundle\Security\ProjectVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use GraphQL\Error\Error;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class CreateOrUpdateConsultationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly OpinionTypeRepository $opinionTypeRepository,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $consultationsInput = $input->offsetGet(offset: 'consultations');
        $stepId = $input->offsetGet(offset: 'stepId');
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);
        $owner = $viewer->getOrganization() ?? $viewer;
        $operationType = $input->offsetGet(offset: 'operationType');

        $consultations = new ArrayCollection();
        foreach ($consultationsInput as $consultationInput) {
            $id = $consultationInput['id'] ?? null;
            if ($id) {
                unset($consultationInput['id']);
            }

            $consultation = $this->getConsultation(viewer: $viewer, id: $id, step: $step);
            $consultation->setTitle(title: $consultationInput['title']);
            $consultation->setOwner(owner: $consultation->getOwner() ?? $owner);
            $this->em->flush();

            $this->removeSections(sections: $consultationInput['sections'], consultation: $consultation);
            $this->handleSections(sections: $consultationInput['sections'], consultation: $consultation);
            unset($consultationInput['sections']);

            $form = $this->formFactory->create(type: ConsultationType::class, data: $consultation);

            $form->submit(submittedData: $consultationInput);
            if (!$form->isValid()) {
                $this->logger->error(message: __METHOD__ . ' : ' . $form->getErrors(deep: true, flatten: false));

                throw GraphQLException::fromFormErrors(form: $form);
            }

            $consultation->setCreator(creator: $consultation->getCreator() ?? $viewer);
            $consultations->add(element: $consultation);

            $this->actionLogger->logGraphQLMutation(
                user: $viewer,
                actionType: LogActionType::CREATE === $operationType ? LogActionType::CREATE : LogActionType::EDIT,
                description: sprintf('l\'étape de consultation %s du projet %s', $step->getTitle(), $step->getProject()->getTitle()),
                entityType: ConsultationStep::class,
                entityId: $consultation->getId()
            );
        }

        $this->em->flush();

        return ['consultations' => $consultations];
    }

    public function isGranted(string $stepId, ?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        $step = $this->getStep(stepId: $stepId, viewer: $viewer);
        $project = $step->getProject();

        return $this->authorizationChecker->isGranted(
            ProjectVoter::EDIT,
            $project
        );
    }

    private function removeSections(array $sections, Consultation $consultation): void
    {
        $sectionsInputIds = $this->getAllSectionsIds(sections: $sections, ids: []);

        $currentSections = $this->opinionTypeRepository->findBy(criteria: ['consultation' => $consultation]);
        $currentSectionsIds = [];

        foreach ($currentSections as $key => $section2) {
            $currentSectionsIds[$key] = $section2->getId();
        }

        $idsToRemove = array_diff($currentSectionsIds, $sectionsInputIds);

        foreach ($idsToRemove as $id) {
            $section = $this->opinionTypeRepository->find(id: $id);
            $this->em->remove($section);
        }

        $this->em->flush();
    }

    private function getAllSectionsIds(array $sections, array $ids): array
    {
        foreach ($sections as $section) {
            $id = $section['id'] ?? null;
            if (!$id) {
                continue;
            }

            $subSections = $section['sections'] ?? null;
            $ids[] = $section['id'];
            if ($subSections) {
                return $this->getAllSectionsIds(sections: $subSections, ids: $ids);
            }
        }

        return $ids;
    }

    private function handleSections(array &$sections, Consultation $consultation, ?OpinionType $parent = null): void
    {
        foreach ($sections as $section) {
            $id = $section['id'] ?? null;

            $sectionObject = $id ? $this->opinionTypeRepository->find(id: $id) : new OpinionType();
            $sectionObject->setConsultation(consultation: $consultation);

            if ($parent) {
                $sectionObject->setParent(parent: $parent);
            }

            $subSections = $section['sections'] ?? null;
            if (isset($section['defaultOrderBy'])) {
                $section['defaultFilter'] = $section['defaultOrderBy'];
                unset($section['defaultOrderBy']);
            }
            if (isset($section['contribuable'])) {
                $section['isEnabled'] = $section['contribuable'];
                unset($section['contribuable']);
            }

            $section['consultation'] = $consultation->getId();

            $form = $this->formFactory->create(type: OpinionTypeType::class, data: $sectionObject);
            $form->submit(submittedData: $section);
            $this->em->persist($sectionObject);
            $this->em->flush();

            if ($subSections) {
                $this->handleSections(sections: $subSections, consultation: $consultation, parent: $sectionObject);
            }
        }
    }

    private function getConsultation(User $viewer, ?string $id = null, ?ConsultationStep $step = null): Consultation
    {
        if (!$id) {
            $consultation = new Consultation();
            $this->em->persist($consultation);

            return $consultation;
        }

        /** * @var Consultation $consultation  */
        $consultation = $this->globalIdResolver->resolve(uuidOrGlobalId: $id, userOrAnon: $viewer);
        $title = $consultation->getTitle();

        if ($step && $step !== $consultation->getStep()) {
            $clonedConsultation = clone $consultation;
            $clonedConsultation->setTitle('copy ' . $title);
            $this->em->persist($clonedConsultation);

            return $consultation;
        }

        if (false === $consultation instanceof Consultation) {
            throw new \Exception(message: "Object retreived with id : {$id} should be an instance of Consultation");
        }

        return $consultation;
    }

    private function getStep(string $stepId, User $viewer): ConsultationStep
    {
        $step = $this->globalIdResolver->resolve(uuidOrGlobalId: $stepId, userOrAnon: $viewer);

        if (!$step instanceof ConsultationStep) {
            throw new Error(message: "Given step with id: {$stepId} should be instance of ConsultationStep");
        }

        return $step;
    }
}
