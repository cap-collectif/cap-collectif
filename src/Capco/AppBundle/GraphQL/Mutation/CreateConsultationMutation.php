<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Consultation;
use Capco\AppBundle\Entity\Steps\ConsultationStep;
use Capco\AppBundle\Enum\LogActionType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Logger\ActionLogger;
use Capco\AppBundle\Resolver\SettableOwnerResolver;
use Capco\AppBundle\Security\ConsultationVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class CreateConsultationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly SettableOwnerResolver $settableOwnerResolver,
        private readonly ActionLogger $actionLogger
    ) {}

    /**
     * @return array<string, Consultation>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);

        $title = $input->offsetGet(offset: 'title');

        $consultation = new Consultation();
        $consultation->setTitle(title: $title);

        $consultation->setCreator(creator: $viewer);
        $consultation->setOwner(
            owner: $this->settableOwnerResolver->__invoke(ownerId: $input->offsetGet(offset: 'owner'), viewer: $viewer)
        );

        $this->em->persist($consultation);
        $this->em->flush();

        $projectTitle = $consultation->getStep()?->getProject()?->getTitle();
        $actionDescription = sprintf('le formulaire de consultation %s', $consultation->getTitle());

        if (null !== $projectTitle) {
            $actionDescription .= sprintf(' du projet %s', $projectTitle);
        }

        $this->actionLogger->logGraphQLMutation(
            user: $viewer,
            actionType: LogActionType::CREATE,
            description: $actionDescription,
            entityType: ConsultationStep::class,
            entityId: $consultation->getId()
        );

        return ['consultation' => $consultation];
    }

    public function isGranted(?User $viewer = null): bool
    {
        if (!$viewer) {
            return false;
        }

        return $this->authorizationChecker->isGranted(
            ConsultationVoter::CREATE,
            new Consultation()
        );
    }
}
