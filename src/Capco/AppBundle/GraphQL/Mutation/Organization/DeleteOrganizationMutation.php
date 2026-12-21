<?php

namespace Capco\AppBundle\GraphQL\Mutation\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Enum\ProjectVisibilityMode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\Organization\OrganizationRepository;
use Capco\AppBundle\Repository\Organization\PendingOrganizationInvitationRepository;
use Capco\AppBundle\Repository\ProjectRepository;
use Capco\AppBundle\Repository\UserInviteRepository;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class DeleteOrganizationMutation implements MutationInterface
{
    use MutationTrait;

    final public const ORGANIZATION_NOT_FOUND = 'ORGANIZATION_NOT_FOUND';
    final public const ORGANIZATION_ALREADY_ANONYMIZED = 'ORGANIZATION_ALREADY_ANONYMIZED';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly ProjectRepository $projectRepository,
        private readonly TranslatorInterface $translator,
        private readonly SluggerInterface $slugger,
        private readonly OrganizationRepository $organizationRepository,
        private readonly PendingOrganizationInvitationRepository $pendingOrganizationInvitationRepository,
        private readonly UserInviteRepository $userInviteRepository
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Arg $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $organizationId = $input->offsetGet(offset: 'organizationId');
        $organization = $this->globalIdResolver->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer);
        if (!$organization instanceof Organization) {
            return ['errorCode' => self::ORGANIZATION_NOT_FOUND];
        }
        if (null !== $organization->getDeletedAt()) {
            return ['errorCode' => self::ORGANIZATION_ALREADY_ANONYMIZED];
        }

        $organization->removeMembers();
        $this->anonymize(organization: $organization);
        $this->removePendingOrganizationsInvitations(organization: $organization);
        $this->handleProjectsAfterOrganizationAnonymization(organization: $organization);
        $this->em->flush();

        return ['deletedOrganization' => $organization];
    }

    public function removePendingOrganizationsInvitations(Organization $organization): void
    {
        $pendingOrganizationInvitations = $this->pendingOrganizationInvitationRepository->findBy(criteria: ['organization' => $organization]);
        foreach ($pendingOrganizationInvitations as $pendingOrganizationInvitation) {
            $userInvite = $this->userInviteRepository->findOneBy(criteria: ['token' => $pendingOrganizationInvitation->getToken()]);
            if ($userInvite) {
                $this->em->remove($userInvite);
            }
            $this->em->remove($pendingOrganizationInvitation);
        }
    }

    private function anonymize(Organization $organization): void
    {
        $deletedOrganizationsCount = $this->organizationRepository->countDeletedOrganization();
        $title = "{$this->translator->trans(id: 'deleted-organization')} {$deletedOrganizationsCount}";
        $slug = strtolower(string: $this->slugger->slug(string: $title)->toString());

        $organization
            ->setTitle(title: $title)
            ->setBody(body: '')
            ->setSlug(slug: $slug)
            ->setEmail(email: '')
            ->setDeletedAt(deletedAt: new \DateTime())
            ->setLogo(logo: null)
            ->setBanner(banner: null)
            ->setOrganizationSocialNetworks(organizationSocialNetworks: null)
        ;
    }

    private function handleProjectsAfterOrganizationAnonymization(Organization $organization): void
    {
        $projects = $this->projectRepository->findBy(criteria: ['organizationOwner' => $organization]);

        foreach ($projects as $project) {
            $project->setArchived(true);
            $project->setVisibility(ProjectVisibilityMode::VISIBILITY_ADMIN);
        }
    }
}
