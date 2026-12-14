<?php

namespace Capco\AppBundle\GraphQL\Mutation\Organization;

use Capco\AppBundle\Entity\Organization\Organization;
use Capco\AppBundle\Form\OrganizationType;
use Capco\AppBundle\GraphQL\Exceptions\GraphQLException;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument as Arg;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

class AddOrganizationMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FormFactoryInterface $formFactory,
        private readonly SluggerInterface $slugger
    ) {}

    public function __invoke(Arg $input): array
    {
        $this->formatInput(input: $input);
        $data = $input->getArrayCopy();
        LocaleUtils::indexTranslations(values: $data);

        $organization = new Organization();
        $organization->mergeNewTranslations();

        if (isset($data['translations'])) {
            $this->updateSlug(organization: $organization, translations: $data['translations']);
        }

        $form = $this->formFactory->create(type: OrganizationType::class, data: $organization);
        $form->submit(submittedData: $data, clearMissing: false);
        if (!$form->isValid()) {
            throw GraphQLException::fromFormErrors(form: $form);
        }

        try {
            $this->em->persist($organization);
            $this->em->flush();
        } catch (DriverException $e) {
            throw new UserError(message: $e->getMessage());
        }

        return ['organization' => $organization];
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
