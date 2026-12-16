<?php

namespace Capco\AppBundle\GraphQL\Mutation\HomePageSection;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\LocaleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

/**
 * Only custom sections can be created.
 */
class CreateHomePageSectionMutation implements MutationInterface
{
    use HomePageSectionInputTrait;
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array{homePageSection: null|Section, errorCode: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $section = (new Section())->setType(type: 'custom');
        $translations = $input->offsetGet(offset: 'translations') ?? [];
        $errorCode = self::validateTranslations(
            translations: $translations,
            sectionType: (string) $section->getType(),
            defaultLocale: $this->localeRepository->getDefaultCode()
        );
        if ($errorCode) {
            return ['homePageSection' => null, 'errorCode' => $errorCode];
        }

        self::applyTranslations(section: $section, translations: $translations);
        $section
            ->setPosition(position: (int) $input->offsetGet(offset: 'position'))
            ->setEnabled(enabled: (bool) $input->offsetGet(offset: 'enabled'))
            // Stored as NULL, but readable by the feature checks before a reload
            ->setAssociatedFeatures(associatedFeatures: [])
        ;

        $this->em->persist($section);
        $this->em->flush();

        return ['homePageSection' => $section, 'errorCode' => null];
    }
}
