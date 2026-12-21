<?php

namespace Capco\AppBundle\GraphQL\Mutation\Step;

use Capco\AppBundle\Entity\ProposalForm;
use Capco\AppBundle\Entity\Requirement;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\ProposalFormObjectType;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Service\AddStepService;
use Capco\AppBundle\Toggle\Manager;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class AddCollectStepMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly AddStepService $addStepService,
        private readonly TranslatorInterface $translator,
        private readonly EntityManagerInterface $em,
        private readonly Manager $toggleManager
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $projectId = $input->offsetGet(offset: 'projectId');
        $project = $this->addStepService->getProject(projectId: $projectId, viewer: $viewer);

        $owner = $project->getOwner() ?? $viewer;

        $proposalForm = (new ProposalForm())
            ->setTitle(title: "{$project->getTitle()} - {$this->translator->trans(id: 'proposal-form')}")
            ->setUsingCategories(usingCategories: true)
            ->setUsingAddress(usingAddress: true)
            ->setUsingDescription(usingDescription: true)
            ->setIsGridViewEnabled(isGridViewEnabled: true)
            ->setObjectType(objectType: ProposalFormObjectType::PROPOSAL)
            ->setUsingFacebook(usingFacebook: false)
            ->setUsingWebPage(usingWebPage: false)
            ->setUsingTwitter(usingTwitter: false)
            ->setUsingInstagram(usingInstagram: false)
            ->setUsingYoutube(usingYoutube: false)
            ->setUsingLinkedIn(usingLinkedIn: false)
            ->setUsingIllustration(usingIllustration: false)
            ->setCreator(creator: $viewer)
            ->setOwner(owner: $owner)
            ->setAllowAknowledge(allowAknowledge: true)
        ;

        /** * @var CollectStep $step */
        ['step' => $step] = $this->addStepService->addStep(input: $input, viewer: $viewer, stepType: 'COLLECT');
        $step->setProposalForm($proposalForm);
        $authenticationRequirement = (new Requirement())
            ->setType(
                type: $this->toggleManager->isActive(name: Manager::sso_by_pass_auth)
                    ? Requirement::SSO
                    : Requirement::EMAIL_VERIFIED
            )
            ->setPosition(position: 0)
        ;
        $step->addRequirement($authenticationRequirement);

        $this->em->persist($proposalForm);
        $this->em->persist($authenticationRequirement);
        $this->em->flush();

        return ['step' => $step];
    }
}
