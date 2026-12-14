<?php

namespace Capco\AppBundle\Form\Persister;

use Capco\AppBundle\Entity\District\ProjectDistrictPositioner;
use Capco\AppBundle\Entity\Project;
use Capco\AppBundle\GraphQL\Resolver\GlobalIdResolver;
use Capco\AppBundle\Repository\GlobalDistrictRepository;
use Capco\AppBundle\Repository\ProjectDistrictPositionerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;

class GlobalDistrictsPersister
{
    public function __construct(
        private readonly ProjectDistrictPositionerRepository $districtPositionerRepository,
        private readonly GlobalDistrictRepository $globalDistrictRepository,
        private readonly EntityManagerInterface $em
    ) {}

    public function persist(array $districtsIds, Project $project): void
    {
        $mappedDistrictsIds = [];

        foreach ($districtsIds as $key2 => $districtGlobalId) {
            $mappedDistrictsIds[$key2] = GlobalIdResolver::getDecodedId(uuidOrGlobalId: $districtGlobalId, returnId: true);
        }

        $districtsIds = $mappedDistrictsIds;
        $districtEntities = $this->globalDistrictRepository->findByIds(ids: $districtsIds);

        $oldPositioners = $this->districtPositionerRepository->findBy(criteria: [
            'project' => $project,
        ]);

        if (
            [] === $districtsIds
            && [] === $districtEntities
            && [] === $oldPositioners
        ) {
            return;
        }

        foreach ($oldPositioners as $key => $oldPositioner) {
            if (!\in_array(needle: $oldPositioner->getDistrict()->getId(), haystack: $districtsIds, strict: true)) {
                $oldPositioner->setProject(null);
                $oldPositioner->setDistrict(null);
                $this->em->remove($oldPositioner);
                unset($oldPositioners[$key]);
            }
        }

        if ([] !== $oldPositioners) {
            $project->setProjectDistrictPositioners(projectDistrictPositioners: new ArrayCollection(elements: $oldPositioners));
        }

        $this->recomputePositions(oldPositioners: $oldPositioners);

        $nextPosition = $this->districtPositionerRepository->getNextAvailablePosition(project: $project);
        foreach ($districtEntities as $district) {
            $hasPosition = array_filter(
                array: $oldPositioners,
                callback: fn (ProjectDistrictPositioner $positioner) => $positioner->getDistrict()->getId() === $district->getId()
            );

            if ($hasPosition) {
                continue;
            }

            $positioner = new ProjectDistrictPositioner();
            $positioner
                ->setProject(project: $project)
                ->setDistrict(district: $district)
                ->setPosition(position: $nextPosition++)
            ;

            $this->em->persist($positioner);
        }
    }

    private function recomputePositions(array $oldPositioners): void
    {
        $firstPosition = 1;
        foreach ($oldPositioners as $key => $positioner) {
            $positioner->setPosition($firstPosition++);

            $this->em->persist($positioner);
        }
    }
}
