<?php

namespace Capco\AppBundle\GraphQL\Mutation\HomePageSection;

use Capco\AppBundle\Entity\Section\Section;
use Capco\AppBundle\Enum\HomePageSectionErrorCode;
use Capco\AppBundle\GraphQL\Resolver\Traits\MutationTrait;
use Capco\AppBundle\Repository\SectionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Overblog\GraphQLBundle\Definition\Argument;
use Overblog\GraphQLBundle\Definition\Resolver\MutationInterface;

/**
 * Only custom sections can be deleted.
 */
class DeleteHomePageSectionMutation implements MutationInterface
{
    use MutationTrait;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SectionRepository $sectionRepository
    ) {}

    /**
     * @return array{deletedHomePageSectionId: null|string, errorCode: null|string}
     */
    public function __invoke(Argument $input): array
    {
        $this->formatInput(input: $input);

        $id = (string) $input->offsetGet(offset: 'id');
        $section = $this->sectionRepository->find(id: $id);
        if (!$section instanceof Section) {
            return ['deletedHomePageSectionId' => null, 'errorCode' => HomePageSectionErrorCode::NOT_FOUND];
        }
        if (!$section->isCustom()) {
            return ['deletedHomePageSectionId' => null, 'errorCode' => HomePageSectionErrorCode::NOT_DELETABLE];
        }

        $this->em->remove($section);
        $this->em->flush();

        return ['deletedHomePageSectionId' => $id, 'errorCode' => null];
    }
}
