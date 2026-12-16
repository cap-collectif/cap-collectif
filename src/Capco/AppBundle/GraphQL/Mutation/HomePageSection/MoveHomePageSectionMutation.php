<?php

namespace Capco\AppBundle\GraphQL\Mutation\HomePageSection;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Enum\HomePageSectionErrorCode;
use Capco\AppBundle\Enum\HomePageSectionMoveDirection;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SectionRepository;
use Capco\AppBundle\Resolver\SectionResolver;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

/**
 * The section swaps with its neighbour among the sections whose features are enabled, then those sections are
 * renumbered from 0.
 */
class MoveHomePageSectionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SectionRepository $sectionRepository,
        private readonly SectionResolver $sectionResolver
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

        /** @var array<int, Section> $sections */
        $sections = $this->sectionResolver->getDisplayableOrdered();
        // A section whose features are disabled is not listed, so it cannot move either
        $index = array_search(needle: $section, haystack: $sections, strict: true);
        if (false === $index) {
            return ['homePageSection' => null, 'errorCode' => HomePageSectionErrorCode::NOT_FOUND];
        }

        $neighbourIndex = HomePageSectionMoveDirection::UP === $input->offsetGet(offset: 'direction') ? $index - 1 : $index + 1;
        if (!isset($sections[$neighbourIndex])) {
            return ['homePageSection' => null, 'errorCode' => HomePageSectionErrorCode::CANNOT_MOVE];
        }

        [$sections[$index], $sections[$neighbourIndex]] = [$sections[$neighbourIndex], $sections[$index]];
        foreach ($sections as $position => $displayedSection) {
            if ($displayedSection->getPosition() !== $position) {
                $displayedSection->setPosition(position: $position);
            }
        }
        $this->em->flush();

        return ['homePageSection' => $section, 'errorCode' => null];
    }
}
