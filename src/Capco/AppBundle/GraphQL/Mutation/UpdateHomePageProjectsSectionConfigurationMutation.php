<?php

namespace Capco\AppBundle\GraphQL\Mutation;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Form\SectionType;
use Capco\AppBundle\GraphQL\Mutation\Locale\LocaleUtils;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormFactoryInterface;

class UpdateHomePageProjectsSectionConfigurationMutation implements MutationInterface
{
    use MutationTrait;

    final public const TOO_MANY_PROJECTS = 'TOO_MANY_PROJECTS';
    final public const INVALID_FORM = 'INVALID_FORM';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SectionRepository $sectionRepository,
        private readonly FormFactoryInterface $formFactory,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Argument $args): array
    {
        $this->formatInput(input: $args);

        /**
         * @var Section $section
         */
        $section = $this->sectionRepository->findOneBy(criteria: ['type' => 'projects']);

        [$nbObjects, $projects] = [$args->offsetGet(offset: 'nbObjects'), $args->offsetGet(offset: 'projects')];

        $arguments = $args->getArrayCopy();

        $sectionProjectsFormInput = [];
        foreach ($projects as $index => $projectId) {
            $sectionProjectsFormInput[] = [
                'section' => $section->getId(),
                'project' => $projectId,
                'position' => $index,
            ];
        }

        unset($arguments['projects']);
        $arguments['sectionProjects'] = $sectionProjectsFormInput;
        LocaleUtils::indexTranslations(values: $arguments);

        $maxProjectsDisplay = 9;

        if ($nbObjects > $maxProjectsDisplay) {
            return [
                'homePageProjectsSectionConfiguration' => null,
                'errorCode' => self::TOO_MANY_PROJECTS,
            ];
        }

        $form = $this->formFactory->create(type: SectionType::class, data: $section);

        $form->submit(submittedData: $arguments, clearMissing: false);

        if ($form->isSubmitted() && !$form->isValid()) {
            return ['errorCode' => self::INVALID_FORM];
        }

        $this->em->persist($section);
        $this->em->flush();

        return ['homePageProjectsSectionConfiguration' => $section, 'errorCode' => null];
    }
}
