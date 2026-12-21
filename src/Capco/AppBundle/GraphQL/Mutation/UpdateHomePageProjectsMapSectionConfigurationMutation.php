<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Form\SectionType;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateHomePageProjectsMapSectionConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    final public const INVALID_FORM = 'INVALID_FORM';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SectionRepository $sectionRepository,
        private readonly FormFactoryInterface $formFactory
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);
        $section = $this->sectionRepository->findOneBy(criteria: ['type' => 'projectsMap']);

        $arguments = $args->getArrayCopy();
        LocaleUtils::indexTranslations(values: $arguments);

        $form = $this->formFactory->create(type: SectionType::class, data: $section);
        $form->submit(submittedData: $arguments, clearMissing: false);

        if ($form->isSubmitted() && !$form->isValid()) {
            return ['errorCode' => self::INVALID_FORM];
        }

        $this->em->persist($section);
        $this->em->flush();

        return ['homePageProjectsMapSectionConfiguration' => $section, 'errorCode' => null];
    }
}
