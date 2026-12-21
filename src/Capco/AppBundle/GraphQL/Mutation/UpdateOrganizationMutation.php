<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Entity\Organization\OrganizationSocialNetworks;
use Capco\AppBundle\Form\OrganizationType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Security\OrganizationVoter;
use Capco\UserBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

class UpdateOrganizationMutation implements MutationInterface
{
    use MutationTrait;

    final public const ORGANIZATION_NOT_FOUND = 'ORGANIZATION_NOT_FOUND';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly GlobalIdResolver $globalIdResolver,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly SluggerInterface $slugger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $input, User $viewer): array
    {
        $this->formatInput(input: $input);
        $organizationId = $input->offsetGet(offset: 'organizationId');
        $organization = $this->globalIdResolver->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer);

        if (!$organization) {
            return ['organization' => null, 'errorCode' => self::ORGANIZATION_NOT_FOUND];
        }

        $data = $input->getArrayCopy();
        unset($data['organizationId']);

        LocaleUtils::indexTranslations(values: $data);
        $this->handleSocialNetworks(organization: $organization, data: $data);

        if (isset($data['translations'])) {
            $this->updateSlug(organization: $organization, translations: $data['translations']);
        }

        $form = $this->formFactory->create(type: OrganizationType::class, data: $organization);
        $form->submit(submittedData: $data, clearMissing: false);

        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }
        $this->em->flush();

        return ['organization' => $organization, 'errorCode' => null];
    }

    public function handleSocialNetworks(Organization $organization, array &$data): void
    {
        $socialNetworks = $organization->getOrganizationSocialNetworks();

        if (!$socialNetworks) {
            $socialNetworks = (new OrganizationSocialNetworks())->setOrganization(organization: $organization);
        }

        $socialNetworksEnum = [
            'facebookUrl',
            'twitterUrl',
            'youtubeUrl',
            'linkedInUrl',
            'instagramUrl',
            'webPageUrl',
        ];

        foreach ($socialNetworksEnum as $name) {
            if (isset($data[$name]) && $data[$name]) {
                $method = "set{$name}";
                $socialNetworks->{$method}($data[$name]);
            }
            unset($data[$name]);
        }

        $organization->setOrganizationSocialNetworks(organizationSocialNetworks: $socialNetworks);
    }

    public function isGranted(string $organizationId, ?User $viewer): bool
    {
        if (!$viewer) {
            return false;
        }

        $organization = $this->globalIdResolver->resolve(uuidOrGlobalId: $organizationId, userOrAnon: $viewer);

        if (!$organization) {
            return false;
        }

        return $this->authorizationChecker->isGranted(OrganizationVoter::EDIT, $organization);
    }

    private function updateSlug(Organization $organization, array $translations): void
    {
        foreach ($translations as $translation) {
            if ($translation['title']) {
                $slug = strtolower(string: $this->slugger->slug(string: $translation['title'])->toString());
                $organization->setSlug(slug: $slug);

                return;
            }
        }
    }
}
