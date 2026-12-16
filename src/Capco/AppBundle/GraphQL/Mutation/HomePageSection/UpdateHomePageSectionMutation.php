<?php

namespace Capco\AppBundle\GraphQL\Mutation\HomePageSection;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Entity\Steps\CollectStep;
use Capco\AppBundle\Enum\HomePageSectionErrorCode;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\CollectStepRepository;
use Capco\AppBundle\Repository\LocaleRepository;
use Capco\AppBundle\Repository\SectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Overblog\GraphQLBundle\Error\UserError;

/**
 * The edited fields depend on the section type (Section::$fieldsForType).
 * Projects, the projects map and both carousels are configured on dedicated pages.
 */
class UpdateHomePageSectionMutation implements MutationInterface
{
    use HomePageSectionInputTrait;
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SectionRepository $sectionRepository,
        private readonly CollectStepRepository $collectStepRepository,
        private readonly LocaleRepository $localeRepository
    ) {}

    /**
     * @return array{homePageSection: null|Section, errorCode: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $section = $this->sectionRepository->find(id: (string) $input->offsetGet(offset: 'id'));
        if (!$section instanceof Section) {
            return ['homePageSection' => null, 'errorCode' => HomePageSectionErrorCode::NOT_FOUND];
        }
        $type = (string) $section->getType();
        if ('projects' === $type || !isset(Section::$fieldsForType[$type])) {
            return ['homePageSection' => null, 'errorCode' => HomePageSectionErrorCode::NOT_EDITABLE];
        }

        $translations = $input->offsetGet(offset: 'translations') ?? [];
        $defaultLocale = $this->localeRepository->getDefaultCode();
        $errorCode = self::validateTranslations(
            translations: $translations,
            sectionType: $type,
            defaultLocale: $defaultLocale,
            existingDefaultTitle: self::findTranslation(section: $section, locale: $defaultLocale)?->getTitle()
        );
        if ($errorCode) {
            return ['homePageSection' => null, 'errorCode' => $errorCode];
        }

        $step = null;
        if ('proposals' === $type) {
            // A proposals section requires an enabled collect step
            $stepId = $input->offsetGet(offset: 'step');
            if (!$stepId) {
                return ['homePageSection' => null, 'errorCode' => HomePageSectionErrorCode::STEP_REQUIRED];
            }
            $step = $this->collectStepRepository->find(id: GlobalIdResolver::getDecodedId(uuidOrGlobalId: (string) $stepId, returnId: true));
            if (!$step instanceof CollectStep || !$step->getIsEnabled()) {
                throw new UserError(message: sprintf('Unknown collect step with id: %s', $stepId));
            }
        }

        if ([] !== $translations) {
            self::applyTranslations(section: $section, translations: $translations);
        }
        $section
            ->setPosition(position: (int) $input->offsetGet(offset: 'position'))
            ->setEnabled(enabled: (bool) $input->offsetGet(offset: 'enabled'))
        ;
        // A null value empties the field; an absent one keeps it
        if (self::getFieldsForType(sectionType: $type)['nbObjects'] && $input->offsetExists(offset: 'nbObjects')) {
            $nbObjects = $input->offsetGet(offset: 'nbObjects');
            $section->setNbObjects(nbObjects: null === $nbObjects ? null : (int) $nbObjects);
        }
        if ($step) {
            $section->setStep(step: $step);
        }
        if ('metrics' === $type) {
            $this->applyMetrics(section: $section, input: $input);
        }

        $this->em->flush();

        return ['homePageSection' => $section, 'errorCode' => null];
    }

    // An absent metric keeps its value: the events one is not offered when the platform has no event.
    private function applyMetrics(Section $section, Argument $input): void
    {
        if (null !== $input->offsetGet(offset: 'metricsToDisplayBasics')) {
            $section->setMetricsToDisplayBasics(metricsToDisplayBasics: (bool) $input->offsetGet(offset: 'metricsToDisplayBasics'));
        }
        if (null !== $input->offsetGet(offset: 'metricsToDisplayEvents')) {
            $section->setMetricsToDisplayEvents(metricsToDisplayEvents: (bool) $input->offsetGet(offset: 'metricsToDisplayEvents'));
        }
        if (null !== $input->offsetGet(offset: 'metricsToDisplayProjects')) {
            $section->setMetricsToDisplayProjects(metricsToDisplayProjects: (bool) $input->offsetGet(offset: 'metricsToDisplayProjects'));
        }
    }
}
